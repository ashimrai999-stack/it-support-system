<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Adds only the columns that are still missing.
        Schema::table('tickets', function (Blueprint $table) {
            if (! Schema::hasColumn('tickets', 'is_guest')) {
                $table->boolean('is_guest')->default(false)->after('requester_id');
            }
            if (! Schema::hasColumn('tickets', 'guest_name')) {
                $table->string('guest_name', 100)->nullable();
            }
            if (! Schema::hasColumn('tickets', 'guest_email')) {
                $table->string('guest_email', 150)->nullable();
            }
            if (! Schema::hasColumn('tickets', 'guest_ip')) {
                $table->string('guest_ip', 45)->nullable();
            }
        });

        if (! Schema::hasIndex('tickets', 'tickets_guest_limit_index')) {
            Schema::table('tickets', function (Blueprint $table) {
                $table->index(['is_guest', 'guest_ip', 'created_at'], 'tickets_guest_limit_index');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasIndex('tickets', 'tickets_guest_limit_index')) {
            Schema::table('tickets', function (Blueprint $table) {
                $table->dropIndex('tickets_guest_limit_index');
            });
        }

        Schema::table('tickets', function (Blueprint $table) {
            foreach (['guest_ip', 'guest_email', 'guest_name', 'is_guest'] as $column) {
                if (Schema::hasColumn('tickets', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
