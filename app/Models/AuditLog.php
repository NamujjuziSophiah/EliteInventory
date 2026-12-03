<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\BelongsToBusiness;

class AuditLog extends Model
{
    use BelongsToBusiness;
    protected $fillable = ['user_id', 'action', 'ip', 'user_agent', 'meta'];

    protected $casts = [
        'meta' => 'array',
    ];
}
