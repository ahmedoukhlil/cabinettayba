<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PatientAnnouncement extends Model
{
    protected $fillable = [
        'cabinet_id', 'token', 'title', 'body', 'created_by', 'published_at',
        'expires_at', 'queued_count', 'success_count', 'failed_count', 'expired_count',
    ];

    protected $casts = [
        'cabinet_id' => 'integer',
        'created_by' => 'integer',
        'published_at' => 'datetime',
        'expires_at' => 'datetime',
        'queued_count' => 'integer',
        'success_count' => 'integer',
        'failed_count' => 'integer',
        'expired_count' => 'integer',
    ];
}
