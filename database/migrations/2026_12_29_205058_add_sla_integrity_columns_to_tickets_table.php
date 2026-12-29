<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            // What the requester asked for. The real priority may be lower until staff confirm it.
            $table->string('requested_priority', 20)->nullable()->after('priority');
            // When staff first confirmed the priority (null = not looked at yet).
            $table->timestamp('triaged_at')->nullable()->after('requested_priority');
            // A breach is remembered for good, even if the deadline is moved later.
            $table->boolean('sla_ever_breached')->default(false)->after('sla_breached_at');
            // Start of the current SLA window (null = when the ticket was created).
            $table->timestamp('sla_started_at')->nullable()->after('sla_ever_breached');
        });

        // Tickets that already exist: their priority counts as confirmed, and past breaches are remembered.
        DB::table('tickets')->update([
            'requested_priority' => DB::raw('priority'),
            'triaged_at' => DB::raw('created_at'),
        ]);

        DB::table('tickets')->whereNotNull('sla_breached_at')->update(['sla_ever_breached' => true]);
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn(['requested_priority', 'triaged_at', 'sla_ever_breached', 'sla_started_at']);
        });
    }
};
