<?php

namespace App\Enums;

/**
 * What a learner hands in as homework: a voice recording, a photo, or (without a file) word that it was given to the
 * teacher directly.
 */
enum HomeworkSubmissionType: string
{
    case Audio = 'audio';
    case Image = 'image';
    case Manual = 'manual';

    public function label(): string
    {
        return match ($this) {
            self::Audio => 'Ghi âm',
            self::Image => 'Ảnh',
            self::Manual => 'Nộp tay',
        };
    }
}
