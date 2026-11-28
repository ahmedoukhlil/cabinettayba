<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('patient_announcements', function (Blueprint $table) {
            $table->string('image_path')->nullable()->after('body');
            $table->string('video_url', 2048)->nullable()->after('image_path');
        });
    }

    public function down()
    {
        Schema::table('patient_announcements', function (Blueprint $table) {
            $table->dropColumn(['image_path', 'video_url']);
        });
    }
};
