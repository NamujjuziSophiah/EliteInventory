<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use App\Models\Concerns\BelongsToBusiness;

class Customer extends Model
{
    use HasFactory;
    use SoftDeletes;
    use BelongsToBusiness;

    protected $fillable = [
        'name', 'email', 'phone', 'notes', 'address', 'credit_limit', 'balance'
    ];

    public function credits()
    {
        return $this->hasMany(\App\Models\CustomerCredit::class);
    }
}
