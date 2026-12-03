<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToBusiness;

class Category extends Model
{
    use BelongsToBusiness;
    protected $guarded = [];

    public function products()
    {
        return $this->hasMany(Product::class);
    }
}
