<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

class ConnectedDrive extends Model
{
    protected $fillable = [
        'access_token',
        'refresh_token',
        'expires_in',
        'user_id',
        'email'
    ];

    protected $casts = [
        'access_token' => 'encrypted',
        'refresh_token' => 'encrypted',
    ];
}
