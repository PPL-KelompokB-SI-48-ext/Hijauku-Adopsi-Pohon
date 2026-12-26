<?php

namespace App\Actions\TreeIssues;

use App\Models\TreeIssue;
use App\Models\User;

class ResolveTreeIssue extends CloseTreeIssue
{
    public function handle(User $actor, TreeIssue $issue, string $resolution): TreeIssue
    {
        return $this->close($actor, $issue, $resolution, rejected: false);
    }
}
