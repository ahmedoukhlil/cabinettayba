<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TreatmentPlan extends Model
{
    protected $fillable = ['patient_id', 'cabinet_id', 'doctor_id', 'status', 'notes'];

    protected $casts = [
        'patient_id' => 'integer',
        'cabinet_id' => 'integer',
        'doctor_id' => 'integer',
    ];

    public function items()
    {
        return $this->hasMany(TreatmentPlanItem::class)->orderBy('sort_order');
    }
}
