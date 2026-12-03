<?php

namespace Database\Factories;

use App\Models\LessonImage;
use App\Models\LessonImageAudio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LessonImageAudio>
 */
class LessonImageAudioFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lesson_image_id' => LessonImage::factory(),
            'audio' => 'lesson-images/audio/'.fake()->uuid().'.mp3',
            'x' => 0.25,
            'y' => 0.5,
            'sort_order' => 0,
        ];
    }
}
