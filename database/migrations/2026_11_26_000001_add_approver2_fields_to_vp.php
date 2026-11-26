<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vp', function (Blueprint $table): void {
            $table->foreignId('approver2_id')->nullable()->after('approver1_id')->constrained('users');
            $table->timestamp('endorsed_at')->nullable()->after('approved_at');
        });
    }

    public function down(): void
    {
        Schema::table('vp', function (Blueprint $table): void {
            $table->dropForeign(['approver2_id']);
            $table->dropColumn(['approver2_id', 'endorsed_at']);
        });
    }
};
