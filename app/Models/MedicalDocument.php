<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicalDocument extends Model
{
    protected $fillable = [
        'patient_id', 'cabinet_id', 'finding_id', 'uploaded_by', 'category',
        'original_name', 'mime_type', 'file_size', 'sha256', 'storage_path', 'caption',
    ];

    protected $casts = [
        'patient_id' => 'integer',
        'cabinet_id' => 'integer',
        'finding_id' => 'integer',
        'uploaded_by' => 'integer',
        'file_size' => 'integer',
    ];
}
