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
        Schema::table('password_reset_codes', function (Blueprint $table) {
            
            $table->timestamp('reset_expira_em')->nullable()->after('reset_token_hash');
            $table->timestamp('consumido_em')->nullable()->after('reset_expira_em');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('password_reset_codes', function (Blueprint $table) {
            $table->dropColumn('reset_expira_em');
            $table->dropColumn('consumido_em');
        });
    }
};
