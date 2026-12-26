<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\CompanySetting;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function __invoke(Request $request): View
    {
        $product = $this->slug($request, 'product');
        $category = $this->slug($request, 'category');
        $selected = $product !== '' ? Product::query()->published()->where('slug', $product)->first() : null;
        $selected ??= $category !== '' ? Category::query()->where('slug', $category)->first() : null;

        $project = $request->query('project', '');
        $project = is_string($project) ? trim($project) : '';
        if (preg_match('/[\r\n]/', $project) || strlen($project) > 180) {
            $project = '';
        }

        return view('contact', [
            'company' => CompanySetting::current(),
            'selected' => $selected,
            'project' => $project,
            'active' => 'contact',
            'title' => 'Let’s find your stone | Royal Indian Stones',
            'description' => 'Send your stone requirements for a quotation. Share sizes, finish, quantity and destination.',
        ]);
    }

    private function slug(Request $request, string $key): string
    {
        $slug = $request->query($key, '');

        return is_string($slug) && preg_match('/^[A-Za-z0-9_-]+$/', $slug) ? $slug : '';
    }
}
