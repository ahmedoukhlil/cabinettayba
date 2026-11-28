<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('odontogram_findings')) {
            Schema::create('odontogram_findings', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('patient_id')->index();
                $table->unsignedInteger('cabinet_id')->index();
                $table->unsignedInteger('doctor_id')->nullable()->index();
                $table->unsignedInteger('created_by')->index();
                $table->string('target_type', 30)->index();
                $table->string('target_code', 30)->index();
                $table->string('surface', 10)->nullable();
                $table->string('condition_code', 50)->index();
                $table->string('condition_label', 100);
                $table->string('severity', 20)->default('moderate');
                $table->string('status', 20)->default('active')->index();
                $table->text('notes')->nullable();
                $table->dateTime('observed_at');
                $table->dateTime('resolved_at')->nullable();
                $table->unsignedInteger('resolved_by')->nullable();
                $table->timestamps();

                $table->index(
                    ['patient_id', 'status', 'observed_at'],
                    'odontogram_patient_status_index'
                );
            });
        }

        if (!Schema::hasTable('medical_documents')) {
            Schema::create('medical_documents', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('patient_id')->index();
                $table->unsignedInteger('cabinet_id')->index();
                $table->unsignedBigInteger('finding_id')->nullable()->index();
                $table->unsignedInteger('uploaded_by')->index();
                $table->string('category', 40)->default('other')->index();
                $table->string('original_name', 191);
                $table->string('mime_type', 100);
                $table->unsignedBigInteger('file_size');
                $table->char('sha256', 64);
                $table->text('storage_path');
                $table->text('caption')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('treatment_plans')) {
            Schema::create('treatment_plans', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('patient_id')->index();
                $table->unsignedInteger('cabinet_id')->index();
                $table->unsignedInteger('doctor_id')->nullable()->index();
                $table->string('status', 30)->default('draft')->index();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('treatment_plan_items')) {
            Schema::create('treatment_plan_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('treatment_plan_id')->index();
                $table->unsignedInteger('act_id')->nullable()->index();
                $table->string('target_type', 30)->default('full_mouth');
                $table->string('target_code', 30)->default('all');
                $table->string('label', 191);
                $table->decimal('unit_price', 14, 2)->default(0);
                $table->unsignedInteger('quantity')->default(1);
                $table->string('status', 30)->default('planned')->index();
                $table->unsignedInteger('sort_order')->default(0);
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('treatment_plan_items');
        Schema::dropIfExists('treatment_plans');
        Schema::dropIfExists('medical_documents');
        Schema::dropIfExists('odontogram_findings');
    }
};
