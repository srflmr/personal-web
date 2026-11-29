<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BlogCommentController extends Controller
{
    /**
     * Save a comment from the article page. It is stored with approved_at empty, so it
     * appears only after the admin approves it.
     */
    public function store(Request $request, string $slug): RedirectResponse
    {
        // Articles in the trash are not found (404), so they cannot receive comments.
        $blog = Blog::where('slug', $slug)->firstOrFail();
        $form = route('blog.show', $blog->slug).'#comment-form';

        $this->normalizeText($request, ['author_name'], ['content']);

        $validator = Validator::make($request->all(), [
            'author_name' => ['required', 'string', 'min:2', 'max:80', 'not_regex:/[\x00-\x1F\x7F]/'],
            // Line breaks and tabs are allowed, other control characters are not.
            'content' => ['required', 'string', 'min:3', 'max:1000', 'not_regex:/[\x00-\x08\x0B-\x1F\x7F]/'],
            // Honeypot: hidden from people, so only bots fill it in.
            'website' => ['prohibited'],
        ], [
            'not_regex' => 'The :attribute may not contain control characters.',
            'website.prohibited' => 'Your comment could not be sent. Please try again.',
        ], [
            'author_name' => 'name',
            'content' => 'comment',
        ]);

        // Back to the form itself, not the top of the article, with the errors and the text kept.
        if ($validator->fails()) {
            return redirect()->to($form)->withErrors($validator)->withInput();
        }

        $validated = $validator->validated();

        // approved_at is not fillable, so a comment can never approve itself.
        $blog->comments()->create([
            'author_name' => $validated['author_name'],
            'content' => $validated['content'],
        ]);

        return redirect()->to($form)->with('status', 'Thanks, your comment was received. It will appear here after review.');
    }
}
