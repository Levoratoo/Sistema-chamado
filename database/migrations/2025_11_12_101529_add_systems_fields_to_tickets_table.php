<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            if (!Schema::hasColumn('tickets', 'sistema')) {
                $table->string('sistema')->nullable()->after('request_type');
            }
            if (!Schema::hasColumn('tickets', 'impacto')) {
                $table->enum('impacto', ['baixo', 'medio', 'alto', 'critico'])->nullable()->after('sistema');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn(['sistema', 'impacto']);
        });
    }
};
