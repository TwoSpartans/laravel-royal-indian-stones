<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminSearch;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SearchController extends Controller
{
    private const MINIMUM_LENGTH = 2;

    public function __invoke(Request $request, AdminSearch $search): View
    {
        $term = Str::limit(trim($request->string('q')->toString()), 100, '');
        $longEnough = mb_strlen($term) >= self::MINIMUM_LENGTH;

        return view('admin.search', [
            'term' => $term,
            'longEnough' => $longEnough,
            'groups' => $longEnough ? $search->find($term) : [],
        ]);
    }
}
