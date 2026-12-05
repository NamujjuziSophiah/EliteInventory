<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\BelongsToBusiness;

class Sale extends Model
{
    use HasFactory;
    use BelongsToBusiness;

    protected $fillable = ['user_id', 'customer_id', 'total', 'payment_type', 'status', 'discount'];

    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function customer()
    {
        return $this->belongsTo(\App\Models\Customer::class, 'customer_id');
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function payments()
    {
        return $this->hasMany(\App\Models\SalePayment::class, 'sale_id');
    }
    
}
