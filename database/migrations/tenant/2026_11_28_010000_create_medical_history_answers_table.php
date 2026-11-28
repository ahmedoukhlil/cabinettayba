<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('medical_history_answers')) {
            Schema::create('medical_history_answers', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('patient_id')->index();
                $table->unsignedInteger('cabinet_id')->index();
                $table->string('question_code', 60);
                $table->string('question_label', 191);
                $table->string('answer', 15)->default('unknown')->index();
                $table->text('details')->nullable();
                $table->unsignedInteger('answered_by')->nullable()->index();
                $table->dateTime('answered_at')->nullable();
                $table->timestamps();

                $table->unique(
                    ['patient_id', 'cabinet_id', 'question_code'],
                    'medical_history_patient_question_unique'
                );
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('medical_history_answers');
    }
};
