<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MedicalHistoryAnswer extends Model
{
    protected $fillable = [
        'patient_id', 'cabinet_id', 'question_code', 'question_label', 'answer',
        'details', 'answered_by', 'answered_at',
    ];

    protected $casts = [
        'patient_id' => 'integer',
        'cabinet_id' => 'integer',
        'answered_by' => 'integer',
        'answered_at' => 'datetime',
    ];
}
