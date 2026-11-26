<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pcs_account_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pcs_account_id')->constrained('pcs_accounts');
            $table->string('bank', 100);
            $table->string('account_no', 100);
            $table->string('account_name', 255);
            $table->string('status', 20)->index();
            $table->foreignId('requested_by')->constrained('users');
            $table->timestamp('requested_at')->useCurrent();
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->timestamp('reviewed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pcs_account_changes');
    }
};
