<?php

namespace App\Actions\TreeIssues;

use App\Models\TreeIssue;
use App\Models\User;

class ResolveTreeIssue
{
    public function handle(User $actor, TreeIssue $issue, string $resolution): TreeIssue
    {
        return app(TransitionTreeIssue::class)->handle($actor, $issue, 'resolve', $resolution);
    }
}
