<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Open one notification of the signed-in user from the bell of the header: it counts as read from then on, and leads to
     * the timetable it is about.
     */
    public function show(Request $request, string $notification): RedirectResponse
    {
        $request->user()->notifications()->findOrFail($notification)->markAsRead();

        return redirect()->route('admin.schedule.index');
    }
}
