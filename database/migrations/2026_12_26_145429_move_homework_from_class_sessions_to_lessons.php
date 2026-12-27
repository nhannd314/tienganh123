<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations: homework is now written in the lesson; the text of a timetable slot becomes a note for its learners.
     */
    public function up(): void
    {
        Schema::table('class_sessions', function (Blueprint $table) {
            $table->renameColumn('homework', 'student_note');
        });

        Schema::table('lessons', function (Blueprint $table) {
            $table->longText('homework')->nullable()->after('content');
        });
    }

    /**
     * Reverse the migrations. The homework written in the lessons is lost.
     */
    public function down(): void
    {
        Schema::table('lessons', function (Blueprint $table) {
            $table->dropColumn('homework');
        });

        Schema::table('class_sessions', function (Blueprint $table) {
            $table->renameColumn('student_note', 'homework');
        });
    }
};
