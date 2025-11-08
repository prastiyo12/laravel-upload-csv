<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Upload extends Model
{
    protected $fillable = [
        'original_name',
        'stored_path',
        'content_sha256',
        'status',
        'processed_rows',
        'failed_rows',
        'error_message'
    ];
}
