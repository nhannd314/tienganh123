<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Audio clips pinned on a lesson image; `audio` is a path on the public disk.
     */
    public function up(): void
    {
        Schema::create('lesson_image_audios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lesson_image_id')->constrained()->cascadeOnDelete();
            $table->string('audio');
            // Where the audio is pinned, as fractions (0 to 1) of the picture width and height.
            $table->decimal('x', 7, 6);
            $table->decimal('y', 7, 6);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['lesson_image_id', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lesson_image_audios');
    }
};
