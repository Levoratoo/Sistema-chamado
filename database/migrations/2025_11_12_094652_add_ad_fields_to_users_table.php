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
        Schema::table('users', function (Blueprint $table) {
            $table->string('ad_guid', 64)->nullable()->unique()->after('password');
            $table->text('ad_dn')->nullable()->after('ad_guid');
            $table->timestamp('ad_sync_at')->nullable()->after('ad_dn');
            $table->boolean('is_ad_user')->default(false)->after('ad_sync_at');
            
            // Índices para melhor performance
            $table->index('ad_guid');
            $table->index('is_ad_user');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['ad_guid']);
            $table->dropIndex(['is_ad_user']);
            $table->dropColumn(['ad_guid', 'ad_dn', 'ad_sync_at', 'is_ad_user']);
        });
    }
};
