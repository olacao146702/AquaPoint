<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    /**
     * Display all customers with optional search.
     */
    public function index(Request $request)
    {
        $term = trim($request->query('q', ''));

        $customers = Customer::search($term)
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('customers.index', compact('customers', 'term'));
    }

    /**
     * Show the form for adding a customer.
     */
    public function create()
    {
        $customer = new Customer();

        return view('customers.form', compact('customer'));
    }

    /**
     * Save a new customer.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_type' => ['required', Rule::in(Customer::TYPES)],
            'contact_number' => [
                'nullable',
                'string',
                'max:15',
                'regex:/^[0-9+\-\s]{7,15}$/',
            ],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        Customer::create($data);

        return redirect()
            ->route('customers.index')
            ->with('ok', 'Customer added successfully.');
    }

    /**
     * Show the form for editing a customer.
     */
    public function edit(Customer $customer)
    {
        return view('customers.form', compact('customer'));
    }

    /**
     * Update an existing customer.
     */
    public function update(Request $request, Customer $customer)
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'max:100'],
            'customer_type' => ['required', Rule::in(Customer::TYPES)],
            'contact_number' => [
                'nullable',
                'string',
                'max:15',
                'regex:/^[0-9+\-\s]{7,15}$/',
            ],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $customer->update($data);

        return redirect()
            ->route('customers.index')
            ->with('ok', 'Customer updated successfully.');
    }

    /**
     * Delete a customer only if they have no sales.
     */
    public function destroy(Customer $customer)
    {
        if ($customer->sales()->exists()) {
            return back()->withErrors([
                'customer' => 'This customer cannot be deleted because they have existing sales records.',
            ]);
        }

        $customer->delete();

        return redirect()
            ->route('customers.index')
            ->with('ok', 'Customer deleted successfully.');
    }
}
