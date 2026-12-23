<?php

namespace App\Actions\TreeIssues;

use App\Models\TreeIssue;
use App\Models\User;

class RejectTreeIssue extends CloseTreeIssue
{
    public function handle(User $actor, TreeIssue $issue, string $reason): TreeIssue
    {
        return $this->close($actor, $issue, $reason, rejected: true);
    }
}
