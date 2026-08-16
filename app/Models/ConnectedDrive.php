<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConnectedDrive extends Model
{
    protected $fillable = [
        'access_token',
        'refresh_token',
        'expires_in',
        'user_id',
        'email',
        'color'
    ];

    protected $casts = [
        'access_token' => 'encrypted',
        'refresh_token' => 'encrypted',
    ];

    public static function generateColor(): string
    {
        $angle = 137.5;
        $connectedDrivesCount = ConnectedDrive::count();
        $hue = ($connectedDrivesCount * $angle) % 360;
        return "hsl({$hue}, 70%, 50%)";
    }
}
