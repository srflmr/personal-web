<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->listFilters($request);

        $blogs = Blog::with('category')
            ->withCount(['comments' => fn (Builder $query) => $query->approved()])
            ->search($filters['search'])
            ->sorted($filters['sort'])
            ->paginate(9)
            ->withQueryString();

        return view('blog.index', [
            'blogs' => $blogs,
            'filters' => $filters,
        ]);
    }

    public function show(string $slug): View
    {
        $blog = Blog::with(['category', 'sources'])->where('slug', $slug)->firstOrFail();

        // Only approved comments are public, oldest first so a conversation reads in order.
        $comments = $blog->comments()->approved()->oldest()->oldest('id')->get();

        $otherBlogs = Blog::with('category')
            ->withCount(['comments' => fn (Builder $query) => $query->approved()])
            ->whereKeyNot($blog->id)
            ->sorted('latest')
            ->take(2)
            ->get();

        return view('blog.show', [
            'blog' => $blog,
            'comments' => $comments,
            'otherBlogs' => $otherBlogs,
        ]);
    }
}
