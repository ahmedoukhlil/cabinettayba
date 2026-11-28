<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('patient_announcements')) {
            Schema::create('patient_announcements', function (Blueprint $table) {
                $table->id();
                $table->unsignedInteger('cabinet_id')->index();
                $table->char('token', 36)->unique();
                $table->string('title', 150);
                $table->text('body');
                $table->unsignedInteger('created_by')->index();
                $table->dateTime('published_at')->index();
                $table->dateTime('expires_at')->nullable()->index();
                $table->unsignedInteger('queued_count')->default(0);
                $table->unsignedInteger('success_count')->default(0);
                $table->unsignedInteger('failed_count')->default(0);
                $table->unsignedInteger('expired_count')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('patient_announcements');
    }
};
