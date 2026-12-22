<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations: the day the tuition was paid; empty means the day the record was created.
     */
    public function up(): void
    {
        Schema::table('tuition_payments', function (Blueprint $table) {
            $table->date('paid_on')->nullable()->after('amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tuition_payments', function (Blueprint $table) {
            $table->dropColumn('paid_on');
        });
    }
};
