<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\BelongsToBusiness;

class SalePayment extends Model
{
    use HasFactory;
    use BelongsToBusiness;

    protected $table = 'sale_payments';

    protected $fillable = ['sale_id','method','amount'];

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }
}

