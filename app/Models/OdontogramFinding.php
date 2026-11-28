<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OdontogramFinding extends Model
{
    protected $fillable = [
        'patient_id', 'cabinet_id', 'doctor_id', 'created_by', 'target_type',
        'target_code', 'surface', 'condition_code', 'condition_label',
        'severity', 'status', 'notes', 'observed_at', 'resolved_at', 'resolved_by',
    ];

    protected $casts = [
        'patient_id' => 'integer',
        'cabinet_id' => 'integer',
        'doctor_id' => 'integer',
        'created_by' => 'integer',
        'observed_at' => 'datetime',
        'resolved_at' => 'datetime',
        'resolved_by' => 'integer',
    ];
}
