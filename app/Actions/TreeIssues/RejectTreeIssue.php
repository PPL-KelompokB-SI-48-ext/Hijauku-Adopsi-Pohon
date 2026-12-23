<?php

namespace App\Actions\TreeIssues;

use App\Models\TreeIssue;
use App\Models\User;

class RejectTreeIssue
{
    public function handle(User $actor, TreeIssue $issue, string $reason): TreeIssue
    {
        return app(TransitionTreeIssue::class)->handle($actor, $issue, 'reject', $reason);
    }
}
