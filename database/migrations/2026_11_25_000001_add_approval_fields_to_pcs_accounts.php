<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pcs_accounts', function (Blueprint $table) {
            $table->string('status', 20)->default('ACTIVE')->index();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamp('created_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users');
            $table->timestamp('reviewed_at')->nullable();
        });

        DB::table('pcs_accounts')->where('active', false)->update(['status' => 'INACTIVE']);
    }

    public function down(): void
    {
        Schema::table('pcs_accounts', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropForeign(['reviewed_by']);
            $table->dropIndex(['status']);
            $table->dropColumn(['status', 'created_by', 'created_at', 'reviewed_by', 'reviewed_at']);
        });
    }
};
