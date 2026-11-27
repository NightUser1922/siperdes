<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tb_audit_log', function (Blueprint $table) {
            $table->string('subjek_tipe', 50)->nullable()->after('aktivitas');
            $table->unsignedBigInteger('subjek_id')->nullable()->after('subjek_tipe');
            $table->index(['subjek_tipe', 'subjek_id']);
        });
    }

    public function down(): void
    {
        Schema::table('tb_audit_log', function (Blueprint $table) {
            $table->dropIndex(['subjek_tipe', 'subjek_id']);
            $table->dropColumn(['subjek_tipe', 'subjek_id']);
        });
    }
};
