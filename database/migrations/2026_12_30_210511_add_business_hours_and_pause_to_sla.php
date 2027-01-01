<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sla_policies', function (Blueprint $table) {
            $table->boolean('business_hours_only')->default(true)->after('resolution_minutes');
        });

        // Critical tickets keep running day and night. The other priorities count working hours only.
        DB::table('sla_policies')->where('priority', 'critical')->update(['business_hours_only' => false]);

        Schema::table('tickets', function (Blueprint $table) {
            $table->timestamp('sla_paused_at')->nullable()->after('sla_started_at');
        });

        Schema::create('sla_holidays', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('name', 100);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sla_holidays');

        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn('sla_paused_at');
        });

        Schema::table('sla_policies', function (Blueprint $table) {
            $table->dropColumn('business_hours_only');
        });
    }
};
