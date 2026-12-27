<?php

namespace App\Enums;

/**
 * What a learner hands in as homework: a voice recording or a photo.
 */
enum HomeworkSubmissionType: string
{
    case Audio = 'audio';
    case Image = 'image';

    public function label(): string
    {
        return match ($this) {
            self::Audio => 'Ghi âm',
            self::Image => 'Ảnh',
        };
    }
}
