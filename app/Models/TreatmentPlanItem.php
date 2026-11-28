<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TreatmentPlanItem extends Model
{
    protected $fillable = [
        'treatment_plan_id', 'act_id', 'target_type', 'target_code', 'label',
        'unit_price', 'quantity', 'status', 'sort_order', 'notes',
    ];

    protected $casts = [
        'treatment_plan_id' => 'integer',
        'act_id' => 'integer',
        'unit_price' => 'float',
        'quantity' => 'integer',
        'sort_order' => 'integer',
    ];
}
