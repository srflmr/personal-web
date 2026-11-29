<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\BlogComment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class CommentController extends Controller
{
    /**
     * Sort options for comments, value => label.
     */
    public const SORT_OPTIONS = [
        'latest' => 'Newest first',
        'oldest' => 'Oldest first',
    ];

    /**
     * Comments are moderated only while their article is on the site: comments of an article
     * in the trash leave this page with it and come back when the article is restored.
     */
    public function index(Request $request): View
    {
        $filters = $this->listFilters($request);

        // Only three known values; anything else shows the pending comments.
        $status = in_array($request->query('status'), ['approved', 'trash'], true) ? $request->query('status') : 'pending';

        $comments = BlogComment::with('blog')
            ->whereHas('blog')
            ->when($status === 'pending', fn ($query) => $query->pending())
            ->when($status === 'approved', fn ($query) => $query->approved())
            ->when($status === 'trash', fn ($query) => $query->onlyTrashed())
            ->search($filters['search'])
            ->sorted($filters['sort'])
            ->paginate(10)
            ->withQueryString();

        return view('manage.comments.index', [
            'comments' => $comments,
            'filters' => $filters,
            'status' => $status,
            'counts' => [
                'pending' => BlogComment::pending()->whereHas('blog')->count(),
                'approved' => BlogComment::approved()->whereHas('blog')->count(),
                'trash' => BlogComment::onlyTrashed()->whereHas('blog')->count(),
            ],
        ]);
    }

    // Only a pending comment can be approved; the time is set by the server, never by the form.
    public function approve(string $id): RedirectResponse
    {
        $comment = BlogComment::pending()->whereHas('blog')->findOrFail($id);
        $comment->approved_at = now();
        $comment->save();

        return redirect()->route('manage.comments.index')->with('status', "Comment by {$comment->author_name} approved. It is now visible on the article.");
    }

    // Soft delete: the comment leaves the article (or the review list) but can be restored.
    public function destroy(string $id): RedirectResponse
    {
        $comment = BlogComment::whereHas('blog')->findOrFail($id);
        $comment->delete();

        return redirect()->route('manage.comments.index', $comment->approved_at ? ['status' => 'approved'] : [])
            ->with('status', "Comment by {$comment->author_name} moved to trash.");
    }

    // A restored comment goes back to the tab it came from (pending or approved).
    public function restore(string $id): RedirectResponse
    {
        $comment = BlogComment::onlyTrashed()->whereHas('blog')->findOrFail($id);
        $comment->restore();

        return redirect()->route('manage.comments.index', ['status' => 'trash'])
            ->with('status', "Comment by {$comment->author_name} restored.");
    }

    // Only comments already in the trash can be deleted permanently; others give 404.
    public function forceDestroy(Request $request, string $id): RedirectResponse
    {
        $comment = BlogComment::onlyTrashed()->whereHas('blog')->findOrFail($id);
        $comment->forceDelete();

        Log::notice('Comment deleted permanently', [
            'id' => $comment->id,
            'blog_id' => $comment->blog_id,
            'user_id' => $request->user()->id,
        ]);

        return redirect()->route('manage.comments.index', ['status' => 'trash'])
            ->with('status', "Comment by {$comment->author_name} deleted permanently.");
    }
}
