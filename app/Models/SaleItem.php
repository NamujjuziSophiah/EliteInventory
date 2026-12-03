<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\BelongsToBusiness;

class SaleItem extends Model
{
    use HasFactory;
    use BelongsToBusiness;

    protected $fillable = ['sale_id', 'product_id', 'qty', 'price', 'cost_per_unit', 'discount'];

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
