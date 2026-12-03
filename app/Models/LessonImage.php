<?php

namespace App\Models;

use Database\Factories\LessonImageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * A picture of a lesson, with audio clips pinned on it (see LessonImageAudio).
 */
#[Fillable(['lesson_id', 'image', 'sort_order'])]
class LessonImage extends Model
{
    /** @use HasFactory<LessonImageFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Lesson, $this>
     */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /**
     * The audio clips pinned on the picture, in the order they are listed.
     *
     * @return HasMany<LessonImageAudio, $this>
     */
    public function audios(): HasMany
    {
        return $this->hasMany(LessonImageAudio::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Public URL of the picture stored on the public disk, or null when absent.
     *
     * @return Attribute<string|null, never>
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->image ? Storage::disk('public')->url($this->image) : null);
    }
}
