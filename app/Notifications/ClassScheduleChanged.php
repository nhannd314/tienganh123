<?php

namespace App\Notifications;

use App\Models\ClassSession;
use Illuminate\Notifications\Notification;

/**
 * Tells the learners of a class that a slot of their timetable was added or changed. Kept in the database only, for the
 * bell of the site header (x-notification-bell), and written at once so it needs no queue worker.
 */
class ClassScheduleChanged extends Notification
{
    public function __construct(private ClassSession $session, private bool $isNew) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{title: string, body: string, class_session_id: int}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'class_session_id' => $this->session->id,
            'title' => $this->isNew ? 'Lịch học và bài tập' : 'Lịch học và bài tập đã được cập nhật',
            'body' => $this->session->shift->getLabel().' ('.$this->session->shift->getTimeRange().') ngày '.$this->session->date->format('d/m/Y'),
        ];
    }
}
