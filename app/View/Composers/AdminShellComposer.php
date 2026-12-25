<?php

namespace App\View\Composers;

use App\Support\AdminNavigation;
use Illuminate\View\View;

class AdminShellComposer
{
    /**
     * @var array{inbox: int, messages: int, inquiries: int, orders: int, comments: int}|null
     */
    private ?array $counts = null;

    public function compose(View $view): void
    {
        $this->counts ??= AdminNavigation::counts();

        $view->with([
            'navGroups' => AdminNavigation::groups(),
            'navCounts' => $this->counts,
            'pendingCommentCount' => $this->counts['comments'],
        ]);
    }
}
