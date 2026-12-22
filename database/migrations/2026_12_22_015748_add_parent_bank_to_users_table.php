<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations: the parent's name and the bank account they pay tuition from, used to match transfers into the
     * tuition account to the learner.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('parent_name')->nullable()->after('parent_phone');
            $table->string('parent_bank_name')->nullable()->after('parent_name');
            $table->string('parent_bank_account_number', 50)->nullable()->after('parent_bank_name');
            $table->string('parent_bank_account_name')->nullable()->after('parent_bank_account_number');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['parent_name', 'parent_bank_name', 'parent_bank_account_number', 'parent_bank_account_name']);
        });
    }
};
