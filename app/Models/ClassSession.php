<?php

namespace App\Models;

use App\Enums\ClassShift;
use Database\Factories\ClassSessionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['classroom_id', 'date', 'shift', 'note', 'student_note'])]
class ClassSession extends Model
{
    /** @use HasFactory<ClassSessionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date' => 'date',
            'shift' => ClassShift::class,
        ];
    }

    /**
     * @return BelongsTo<Classroom, $this>
     */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /**
     * The lessons to do, in the order of their course, then unit, then lesson.
     *
     * @return BelongsToMany<Lesson, $this>
     */
    public function lessons(): BelongsToMany
    {
        return $this->belongsToMany(Lesson::class)
            ->orderBy(Course::query()->select('courses.sort_order')->join('units', 'units.course_id', '=', 'courses.id')->whereColumn('units.id', 'lessons.unit_id'))
            ->orderBy(Unit::query()->select('units.sort_order')->whereColumn('units.id', 'lessons.unit_id'))
            ->orderBy('lessons.unit_id')
            ->orderBy('lessons.sort_order')->orderBy('lessons.created_at')->orderBy('lessons.id');
    }
}
