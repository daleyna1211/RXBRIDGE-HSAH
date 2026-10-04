<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->boolean('specialist_attested')->default(false);
            $table->boolean('department_head_attested')->default(false);
        });
        Schema::table('quota_requests', function (Blueprint $table) {
            $table->boolean('requester_attested')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('applications', function (Blueprint $table) {
            $table->dropColumn(['specialist_attested', 'department_head_attested']);
        });
        Schema::table('quota_requests', function (Blueprint $table) {
            $table->dropColumn('requester_attested');
        });
    }
};
