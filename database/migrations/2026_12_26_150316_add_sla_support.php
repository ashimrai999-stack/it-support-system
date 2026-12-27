<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sla_policies', function (Blueprint $table) {
            $table->id();
            $table->string('priority', 20)->unique();
            $table->unsignedInteger('response_minutes');
            $table->unsignedInteger('resolution_minutes');
            $table->timestamps();
        });

        // Starting targets. The admin can change them under Admin > SLA.
        $now = now();

        DB::table('sla_policies')->insert([
            ['priority' => 'critical', 'response_minutes' => 30, 'resolution_minutes' => 240, 'created_at' => $now, 'updated_at' => $now],
            ['priority' => 'high', 'response_minutes' => 60, 'resolution_minutes' => 480, 'created_at' => $now, 'updated_at' => $now],
            ['priority' => 'medium', 'response_minutes' => 240, 'resolution_minutes' => 1440, 'created_at' => $now, 'updated_at' => $now],
            ['priority' => 'low', 'response_minutes' => 480, 'resolution_minutes' => 4320, 'created_at' => $now, 'updated_at' => $now],
        ]);

        Schema::table('tickets', function (Blueprint $table) {
            $table->timestamp('response_due_at')->nullable();
            $table->timestamp('resolution_due_at')->nullable();
            $table->timestamp('first_response_at')->nullable();
            $table->timestamp('sla_warned_at')->nullable();
            $table->timestamp('sla_breached_at')->nullable();
            $table->timestamp('escalated_at')->nullable();
            $table->index(['status', 'resolution_due_at'], 'tickets_sla_index');
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex('tickets_sla_index');
            $table->dropColumn([
                'response_due_at', 'resolution_due_at', 'first_response_at',
                'sla_warned_at', 'sla_breached_at', 'escalated_at',
            ]);
        });

        Schema::dropIfExists('sla_policies');
    }
};
