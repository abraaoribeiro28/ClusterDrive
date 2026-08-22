<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Upload extends Model
{
    protected $fillable = [
        'connected_drive_id',
        'name',
        'size',
        'session_uri',
        'status',
        'drive_file_id',
    ];
}
