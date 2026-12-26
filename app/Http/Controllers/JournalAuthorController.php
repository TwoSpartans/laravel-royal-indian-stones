<?php

namespace App\Http\Controllers;

use App\Models\PostAuthor;
use App\Services\JournalIndex;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JournalAuthorController extends Controller
{
    public function __invoke(Request $request, JournalIndex $journal, PostAuthor $author): View|RedirectResponse
    {
        return $journal->author($author, $request);
    }
}
