<?php

namespace App\Http\Controllers;

use App\Models\ClassSession;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Open one notification of the signed-in user from the bell of the header: it counts as read from then on. The popup of
     * the bell asks for its details by script; a plain visit leads to the timetable it is about.
     */
    public function show(Request $request, string $notification): View|RedirectResponse
    {
        $user = $request->user();
        $notification = $user->notifications()->findOrFail($notification);
        $notification->markAsRead();

        if (! $request->ajax()) {
            return redirect()->route('admin.schedule.index');
        }

        return view('notifications.detail', [
            'notification' => $notification,
            // Nothing of a slot that was removed, or given to another class since.
            'session' => ClassSession::query()
                ->with('lessons.unit.course')
                ->where('classroom_id', $user->classroom_id)
                ->find($notification->data['class_session_id'] ?? null),
        ]);
    }
}
