<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('tickets')) {
            return;
        }

        $driver = DB::getDriverName();
        if ($driver !== 'mysql') {
            // Em SQLite o "enum" normalmente vira TEXT e não precisa ajuste.
            return;
        }

        DB::statement(
            "ALTER TABLE `tickets` MODIFY COLUMN `status` ENUM(
                'open',
                'in_progress',
                'accepted',
                'waiting_user',
                'finalized',
                'resolved',
                'closed'
            ) NOT NULL DEFAULT 'open'"
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (!Schema::hasTable('tickets')) {
            return;
        }

        $driver = DB::getDriverName();
        if ($driver !== 'mysql') {
            return;
        }

        // Volta para o enum original da migration base (mantendo compatibilidade com bancos antigos).
        DB::statement(
            "ALTER TABLE `tickets` MODIFY COLUMN `status` ENUM(
                'open',
                'in_progress',
                'waiting_user',
                'resolved',
                'closed'
            ) NOT NULL DEFAULT 'open'"
        );
    }
};
