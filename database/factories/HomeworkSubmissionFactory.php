<?php

namespace Database\Factories;

use App\Enums\HomeworkSubmissionType;
use App\Models\HomeworkSubmission;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HomeworkSubmission>
 */
class HomeworkSubmissionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'lesson_id' => Lesson::factory(),
            'type' => HomeworkSubmissionType::Image,
            'path' => 'homework-submissions/'.fake()->uuid().'.jpg',
        ];
    }
}
