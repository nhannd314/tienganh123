<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations: a slot can give several lessons as homework, so class_sessions.lesson_id moves to a pivot table.
     */
    public function up(): void
    {
        Schema::create('class_session_lesson', function (Blueprint $table) {
            $table->foreignId('class_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lesson_id')->constrained()->cascadeOnDelete();

            $table->primary(['class_session_id', 'lesson_id']);
        });

        DB::table('class_session_lesson')->insertUsing(
            ['class_session_id', 'lesson_id'],
            DB::table('class_sessions')->whereNotNull('lesson_id')->select(['id', 'lesson_id']),
        );

        Schema::table('class_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('lesson_id');
        });
    }

    /**
     * Reverse the migrations. A slot keeps only one of its lessons.
     */
    public function down(): void
    {
        Schema::table('class_sessions', function (Blueprint $table) {
            $table->foreignId('lesson_id')->nullable()->after('homework')->constrained()->nullOnDelete();
        });

        DB::table('class_session_lesson')
            ->selectRaw('class_session_id, min(lesson_id) as lesson_id')
            ->groupBy('class_session_id')
            ->get()
            ->each(fn (object $row) => DB::table('class_sessions')->where('id', $row->class_session_id)->update(['lesson_id' => $row->lesson_id]));

        Schema::dropIfExists('class_session_lesson');
    }
};
