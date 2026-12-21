<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\DeliveryRequest;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StoreStatus;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** The main flow: customer orders -> staff approves/rejects -> assign -> rider delivers -> sale recorded. */
class OrderFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    private function as(string $username): static
    {
        return $this->actingAs(User::where('username', $username)->first());
    }

    private function order(array $override = []): array
    {
        return $override + [
            'product_id' => Product::where('product_name', 'Refill - round')->first()->id,
            'quantity' => 3,
            'delivery_address' => 'Purok Durian, Visayan Village, Tagum City',
            'preferred_date' => today()->toDateString(),
        ];
    }

    private function placeOrder(array $override = []): DeliveryRequest
    {
        $this->as('customer')->post('/customer/order', $this->order($override));

        return DeliveryRequest::latest('id')->firstOrFail();
    }

    // ---- Steps 1 to 3: customer side ------------------------------------------------------

    public function test_customer_can_sign_up_and_lands_on_the_order_page(): void
    {
        $this->post('/register', [
            'full_name' => 'Ana Reyes', 'username' => 'anareyes', 'password' => 'secret123', 'password_confirmation' => 'secret123',
            'contact_number' => '09171112222', 'address' => 'Purok Mabini, Visayan Village, Tagum City',
        ])->assertRedirect('/');

        $user = User::where('username', 'anareyes')->first();
        $this->assertSame('customer', $user->role);
        $this->assertDatabaseHas('customers', ['user_id' => $user->id, 'customer_name' => 'Ana Reyes']);
        $this->assertAuthenticatedAs($user);
    }

    public function test_sign_up_validation_gives_clear_messages(): void
    {
        $this->post('/register', [
            'full_name' => '', 'username' => 'owner', 'password' => 'short', 'password_confirmation' => 'different',
            'contact_number' => 'abc', 'address' => '',
        ])->assertSessionHasErrors(['full_name', 'username', 'password', 'contact_number', 'address']);
        $this->assertSame(0, User::where('role', 'customer')->where('username', '!=', 'customer')->count());
    }

    public function test_customer_sees_store_status_and_review_screen_shows_the_total(): void
    {
        $this->as('customer')->get('/customer/order')->assertOk()->assertSee('We are OPEN');

        $this->as('customer')->post('/customer/order/review', $this->order())
            ->assertOk()->assertSee('Confirm Order')->assertSee('â‚±75.00'); // 3 x â‚±25
    }

    public function test_confirmed_order_is_saved_as_pending_for_the_customer(): void
    {
        $order = $this->placeOrder();

        $this->assertSame('Pending', $order->status);
        $this->assertSame(Customer::where('customer_name', 'Maria Santos')->first()->id, $order->customer_id);
        $this->assertEquals(75.00, $order->total());
    }

    public function test_closed_store_does_not_accept_orders(): void
    {
        StoreStatus::set('Closed');

        $this->as('customer')->get('/customer/order')->assertSee('We are CLOSED');
        $this->as('customer')->post('/customer/order', $this->order())->assertSessionHasErrors('store');
        $this->as('customer')->post('/customer/order/review', $this->order())->assertSessionHasErrors('store');
        $this->assertSame(0, DeliveryRequest::count());
    }

    public function test_order_validation_covers_quantity_date_and_product(): void
    {
        $this->as('customer')->post('/customer/order', $this->order(['quantity' => 0]))->assertSessionHasErrors('quantity');
        $this->as('customer')->post('/customer/order', $this->order(['quantity' => 501]))->assertSessionHasErrors('quantity');
        $this->as('customer')->post('/customer/order', $this->order(['product_id' => 9999]))->assertSessionHasErrors('product_id');
        $this->as('customer')->post('/customer/order', $this->order(['delivery_address' => '']))->assertSessionHasErrors('delivery_address');
        $this->assertSame(0, DeliveryRequest::count());
    }

    public function test_edge_delivery_date_today_is_allowed_but_yesterday_is_not(): void
    {
        $this->as('customer')->post('/customer/order', $this->order(['preferred_date' => today()->toDateString()]))->assertSessionDoesntHaveErrors();
        $this->assertSame(1, DeliveryRequest::count());

        $this->as('customer')->post('/customer/order', $this->order(['preferred_date' => today()->subDay()->toDateString()]))
            ->assertSessionHasErrors('preferred_date');
        $this->assertSame(1, DeliveryRequest::count());
    }

    // ---- Step 4: approval workflow --------------------------------------------------------

    public function test_staff_can_approve_and_the_customer_sees_it(): void
    {
        $order = $this->placeOrder();

        $this->as('counter')->post("/deliveries/{$order->id}/approve")->assertSessionHas('ok');
        $this->assertSame('Approved', $order->fresh()->status);
        $this->assertNotNull($order->fresh()->decided_by);
        $this->as('customer')->get('/customer/order')->assertSee('Approved');
    }

    public function test_rejection_needs_a_reason_and_the_customer_sees_it(): void
    {
        $order = $this->placeOrder();

        $this->as('counter')->post("/deliveries/{$order->id}/reject", ['decision_note' => ''])->assertSessionHasErrors('decision_note');
        $this->assertSame('Pending', $order->fresh()->status);

        $this->as('counter')->post("/deliveries/{$order->id}/reject", ['decision_note' => 'Outside our delivery area']);
        $this->assertSame('Rejected', $order->fresh()->status);
        $this->as('customer')->get('/customer/order')->assertSee('Outside our delivery area');
    }

    public function test_edge_cannot_approve_an_order_that_was_already_rejected(): void
    {
        $order = $this->placeOrder();
        $this->as('counter')->post("/deliveries/{$order->id}/reject", ['decision_note' => 'No stock today']);

        $this->as('counter')->post("/deliveries/{$order->id}/approve")->assertSessionHasErrors('status');
        $this->assertSame('Rejected', $order->fresh()->status);
    }

    public function test_edge_cannot_reject_an_order_that_was_already_approved(): void
    {
        $order = $this->placeOrder();
        $this->as('counter')->post("/deliveries/{$order->id}/approve");

        $this->as('counter')->post("/deliveries/{$order->id}/reject", ['decision_note' => 'Changed my mind'])->assertSessionHasErrors('status');
        $this->assertSame('Approved', $order->fresh()->status);
    }

    public function test_edge_approval_needs_enough_stock_exactly_at_the_limit(): void
    {
        $newRound = Product::where('product_name', 'New filled round')->first(); // stock-using product, 40 filled
        $this->assertSame(40, $newRound->item->filled_qty);

        $exact = $this->placeOrder(['product_id' => $newRound->id, 'quantity' => 40]);
        $this->as('counter')->post("/deliveries/{$exact->id}/approve")->assertSessionDoesntHaveErrors();
        $this->assertSame('Approved', $exact->fresh()->status);

        $tooMany = $this->placeOrder(['product_id' => $newRound->id, 'quantity' => 41]);
        $this->as('counter')->post("/deliveries/{$tooMany->id}/approve")->assertSessionHasErrors('status');
        $this->assertSame('Pending', $tooMany->fresh()->status);
    }

    public function test_an_unapproved_order_cannot_be_assigned(): void
    {
        $order = $this->placeOrder();
        $rider = User::where('username', 'rider')->first();

        $this->as('counter')->post("/deliveries/{$order->id}/assign", ['assigned_to' => $rider->id])->assertSessionHasErrors('status');
        $this->assertNull($order->fresh()->assigned_to);
    }

    // ---- Steps 5 to 7: assign, deliver, record the sale -----------------------------------

    public function test_main_flow_from_order_to_recorded_sale(): void
    {
        $order = $this->placeOrder();
        $rider = User::where('username', 'rider')->first();

        $this->as('counter')->post("/deliveries/{$order->id}/approve");
        $this->as('counter')->post("/deliveries/{$order->id}/assign", ['assigned_to' => $rider->id])->assertSessionHasNoErrors();
        $this->as('rider')->post("/deliveries/{$order->id}/status", ['status' => 'Out for Delivery']);
        $this->as('rider')->post("/deliveries/{$order->id}/status", ['status' => 'Delivered']);

        $order = $order->fresh();
        $this->assertSame('Delivered', $order->status);
        $this->assertNotNull($order->sale_id);
        $this->assertEquals(75.00, Sale::find($order->sale_id)->total_amount);
        $this->as('customer')->get('/customer/order')->assertSee('Delivered');
    }

    public function test_edge_delivered_cannot_skip_out_for_delivery(): void
    {
        $order = $this->placeOrder();
        $rider = User::where('username', 'rider')->first();
        $this->as('counter')->post("/deliveries/{$order->id}/approve");
        $this->as('counter')->post("/deliveries/{$order->id}/assign", ['assigned_to' => $rider->id]);

        $this->as('rider')->post("/deliveries/{$order->id}/status", ['status' => 'Delivered'])->assertSessionHasErrors('status');
        $this->assertSame('Assigned', $order->fresh()->status);
    }

    public function test_staff_screen_shows_the_right_buttons_for_each_status(): void
    {
        $pending = $this->placeOrder();
        $approved = $this->placeOrder();
        $this->as('counter')->post("/deliveries/{$approved->id}/approve");

        $this->as('counter')->get('/deliveries')->assertOk()
            ->assertSee("/deliveries/{$pending->id}/approve", false)
            ->assertSee("/deliveries/{$pending->id}/reject", false)
            ->assertSee("/deliveries/{$approved->id}/assign", false)
            ->assertDontSee("/deliveries/{$approved->id}/approve", false);
    }

    public function test_login_and_register_pages_load_for_guests(): void
    {
        $this->get('/login')->assertOk()->assertSee('Create an account');
        $this->get('/register')->assertOk()->assertSee('Create account');
    }

    // ---- Store availability ---------------------------------------------------------------

    public function test_staff_can_close_and_reopen_the_store(): void
    {
        $this->assertTrue(StoreStatus::isOpen());

        $this->as('counter')->post('/store/status', ['status' => 'Closed'])->assertSessionHas('ok');
        $this->assertSame('Closed', StoreStatus::current());
        $this->assertSame(User::where('username', 'counter')->first()->id, StoreStatus::latest('id')->first()->updated_by);

        $this->as('owner')->post('/store/status', ['status' => 'Open']);
        $this->assertTrue(StoreStatus::isOpen());
    }

    public function test_store_status_rejects_other_values_and_other_roles(): void
    {
        $this->as('counter')->post('/store/status', ['status' => 'Maybe'])->assertSessionHasErrors('status');
        $this->as('customer')->post('/store/status', ['status' => 'Closed'])->assertForbidden();
        $this->as('rider')->post('/store/status', ['status' => 'Closed'])->assertForbidden();
        $this->assertTrue(StoreStatus::isOpen());
    }

    // ---- Roles and access control (by URL) ------------------------------------------------

    public function test_customers_cannot_open_staff_pages_by_url(): void
    {
        foreach (['/dashboard', '/deliveries', '/customers', '/customers/import', '/sales', '/inventory', '/users', '/reports'] as $url) {
            $this->as('customer')->get($url)->assertForbidden();
        }
    }

    public function test_staff_cannot_open_admin_pages_by_url(): void
    {
        foreach (['/dashboard', '/users', '/users/create', '/reports', '/products'] as $url) {
            $this->as('counter')->get($url)->assertForbidden();
        }
    }

    public function test_riders_and_staff_cannot_use_the_customer_order_page(): void
    {
        $this->as('rider')->get('/customer/order')->assertForbidden();
        $this->as('counter')->get('/customer/order')->assertForbidden();

        $order = $this->placeOrder();
        $this->as('rider')->post("/deliveries/{$order->id}/approve")->assertForbidden();
        $this->as('customer')->post("/deliveries/{$order->id}/approve")->assertForbidden();
        $this->assertSame('Pending', $order->fresh()->status);
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/customer/order')->assertRedirect('/login');
        $this->get('/deliveries')->assertRedirect('/login');
    }
}

