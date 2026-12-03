<?php

namespace App\Models;

use Database\Factories\LessonImageAudioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * An audio clip pinned on a lesson image, at a point given as fractions (0 to 1) of the picture width and height.
 */
#[Table('lesson_image_audios')]
#[Fillable(['lesson_image_id', 'audio', 'x', 'y', 'sort_order'])]
class LessonImageAudio extends Model
{
    /** @use HasFactory<LessonImageAudioFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'x' => 'float',
            'y' => 'float',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<LessonImage, $this>
     */
    public function lessonImage(): BelongsTo
    {
        return $this->belongsTo(LessonImage::class);
    }

    /**
     * Public URL of the audio stored on the public disk, or null when absent.
     *
     * @return Attribute<string|null, never>
     */
    protected function audioUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->audio ? Storage::disk('public')->url($this->audio) : null);
    }
}
