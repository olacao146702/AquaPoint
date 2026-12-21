<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliveryRequest extends Model
{
    protected $fillable = [
        'customer_id',
        'source',
        'product_id',
        'assigned_to',
        'sale_id',
        'quantity',
        'delivery_address',
        'preferred_date',
        'preferred_time',
        'status',
        'completed_at',
        'remarks',
        'decided_by',
        'decided_at',
        'decision_note',
        'latitude',
        'longitude',

    ];

    protected $casts = [
        'preferred_date' => 'date',
        'completed_at' => 'datetime',
        'decided_at' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function total(): float
    {
        return round($this->product->unit_price * $this->quantity, 2);
    }

    public function rider()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function decisionMaker()
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
