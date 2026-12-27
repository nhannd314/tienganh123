<?php

namespace App\Policies;

use App\Models\HomeworkSubmission;
use App\Models\User;

class HomeworkSubmissionPolicy
{
    /**
     * The list of every submission, in the admin panel.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, HomeworkSubmission $submission): bool
    {
        return $user->isAdmin() || $submission->user_id === $user->id;
    }

    public function delete(User $user, HomeworkSubmission $submission): bool
    {
        return $this->view($user, $submission);
    }

    public function deleteAny(User $user): bool
    {
        return $user->isAdmin();
    }
}
