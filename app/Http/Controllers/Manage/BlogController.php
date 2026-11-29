<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Blog;
use App\Models\Category;
use App\Support\ImageStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class BlogController extends Controller
{
    /**
     * Number of source rows in the form.
     */
    private const SOURCE_ROWS = 5;

    public function index(Request $request): View
    {
        $filters = $this->listFilters($request);

        // Only two known values; anything else shows the active articles.
        $status = $request->query('status') === 'trash' ? 'trash' : 'active';

        $articles = Blog::with('category')
            ->withCount('comments')
            ->when($status === 'trash', fn ($query) => $query->onlyTrashed())
            ->search($filters['search'])
            ->sorted($filters['sort'])
            ->paginate(10)
            ->withQueryString();

        return view('manage.blogs.index', [
            'articles' => $articles,
            'filters' => $filters,
            'status' => $status,
            'counts' => [
                'active' => Blog::count(),
                'trash' => Blog::onlyTrashed()->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('manage.blogs.form', [
            'article' => new Blog,
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
            'sources' => $this->sourceRows([]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateArticle($request);

        // The slug is made once, from the title, and never taken from the form.
        $article = new Blog;
        $article->slug = Blog::uniqueSlug($validated['title']);

        if (! $this->saveArticle($request, $article, $validated)) {
            return back()->withInput()->with('error', 'The article could not be saved. Please try again; if it fails again, the reason is in storage/logs/laravel.log.');
        }

        return redirect()->route('manage.blogs.index')->with('status', "Article “{$article->title}” published.");
    }

    // Articles in the trash are not found here (404), so they cannot be edited.
    public function edit(string $id): View
    {
        $article = Blog::with('sources')->findOrFail($id);

        return view('manage.blogs.form', [
            'article' => $article,
            'categories' => Category::orderBy('name')->pluck('name', 'id'),
            'sources' => $this->sourceRows($article->sources->map->only(['title', 'url'])->all()),
        ]);
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $article = Blog::findOrFail($id);
        $validated = $this->validateArticle($request);

        if (! $this->saveArticle($request, $article, $validated)) {
            return back()->withInput()->with('error', 'The article could not be saved. Please try again; if it fails again, the reason is in storage/logs/laravel.log.');
        }

        return redirect()->route('manage.blogs.index')->with('status', "Article “{$article->title}” updated.");
    }

    // Soft delete: the article leaves the public site, but its data, comments, and cover are kept.
    public function destroy(string $id): RedirectResponse
    {
        $article = Blog::findOrFail($id);
        $article->delete();

        $message = "“{$article->title}” moved to trash.";

        if ($article->image) {
            $message .= ' Its cover image is kept until you delete it permanently.';
        }

        return redirect()->route('manage.blogs.index')->with('status', $message);
    }

    public function restore(string $id): RedirectResponse
    {
        $article = Blog::onlyTrashed()->findOrFail($id);
        $article->restore();

        return redirect()->route('manage.blogs.index', ['status' => 'trash'])->with('status', "“{$article->title}” restored.");
    }

    // Only articles already in the trash can be deleted permanently; an active article gives 404.
    // Sources and comments are deleted by the database (cascade); the cover folder by the
    // forceDeleted event in the Blog model.
    public function forceDestroy(Request $request, string $id): RedirectResponse
    {
        $article = Blog::onlyTrashed()->findOrFail($id);
        $article->forceDelete();

        Log::notice('Article deleted permanently', [
            'id' => $article->id,
            'title' => $article->title,
            'user_id' => $request->user()->id,
        ]);

        return redirect()->route('manage.blogs.index', ['status' => 'trash'])->with('status', "“{$article->title}” deleted permanently.");
    }

    /**
     * HTML for the editor preview, made by the same function as the public article page,
     * so raw HTML and unsafe links are removed the same way.
     */
    public function preview(Request $request): JsonResponse
    {
        $this->normalizeText($request, [], ['content']);

        $validated = $request->validate([
            'content' => ['nullable', 'string', 'max:50000'],
        ]);

        // cache.headers skips POST requests, so the draft HTML is marked as not storable here.
        return response()->json(['html' => Blog::renderMarkdown($validated['content'] ?? '')])
            ->header('Cache-Control', 'no-store, private');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateArticle(Request $request): array
    {
        $this->normalizeText($request, ['title', 'excerpt'], ['content']);
        $request->merge(['sources' => $this->cleanSources($request->input('sources'))]);

        return $request->validate([
            'title' => ['required', 'string', 'max:150', 'not_regex:/[\x00-\x1F\x7F]/'],
            'excerpt' => ['required', 'string', 'max:300', 'not_regex:/[\x00-\x1F\x7F]/'],
            // Markdown: line breaks and tabs are allowed, other control characters are not.
            'content' => ['required', 'string', 'max:50000', 'not_regex:/[\x00-\x08\x0B-\x1F\x7F]/'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'published_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            // Each row has exactly two keys, and both are needed; empty rows were removed above.
            'sources' => ['nullable', 'array', 'max:'.self::SOURCE_ROWS],
            'sources.*' => ['array:title,url'],
            'sources.*.title' => ['required', 'string', 'max:150', 'not_regex:/[\x00-\x1F\x7F]/'],
            'sources.*.url' => ['required', 'string', 'max:2048', 'url:http,https'],
            'image' => ['nullable', 'bail', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=6000,max_height=6000'],
            'remove_image' => ['nullable', 'boolean'],
        ], [
            'not_regex' => 'The :attribute field may not contain control characters.',
            'url' => 'The :attribute field must be a full address that starts with http:// or https://.',
            'published_at.before_or_equal' => 'The :attribute field must be today or earlier.',
            'sources.*.title.required' => 'Add a title for this source, or clear its URL.',
            'sources.*.url.required' => 'Add a URL for this source, or clear its title.',
            'image.uploaded' => 'The image could not be uploaded. It may be larger than the server allows.',
            'image.max' => 'The image may not be larger than 5 MB.',
            'image.dimensions' => 'The image may not be wider or taller than 6000 pixels.',
        ], [
            'excerpt' => 'summary',
            'category_id' => 'category',
            'published_at' => 'publish date',
            'sources.*' => 'source',
            'sources.*.title' => 'source title',
            'sources.*.url' => 'source URL',
            'image' => 'cover image',
        ]);
    }

    /**
     * Remove empty source rows and tidy the titles before validation. Row keys are kept,
     * so an error still shows under the row it belongs to. Anything that is not an array
     * is left for the validation rules to reject.
     */
    private function cleanSources(mixed $sources): mixed
    {
        if (! is_array($sources)) {
            return $sources;
        }

        foreach ($sources as $key => $row) {
            if (! is_array($row)) {
                continue;
            }

            if (is_string($row['title'] ?? null)) {
                $row['title'] = $this->singleLine($row['title']);
            }

            if (($row['title'] ?? null) === null && ($row['url'] ?? null) === null) {
                unset($sources[$key]);
            } else {
                $sources[$key] = $row;
            }
        }

        return $sources === [] ? null : $sources;
    }

    /**
     * Five source rows for the form: what was sent after a failed save, otherwise what is saved.
     * Only text values are shown, so unexpected input cannot break the page.
     *
     * @param  array<int, array<string, mixed>>  $saved
     * @return list<array{title: string, url: string}>
     */
    private function sourceRows(array $saved): array
    {
        $rows = session()->hasOldInput() ? old('sources') : $saved;
        $rows = is_array($rows) ? $rows : [];

        return array_map(fn ($index) => [
            'title' => is_string($rows[$index]['title'] ?? null) ? $rows[$index]['title'] : '',
            'url' => is_string($rows[$index]['url'] ?? null) ? $rows[$index]['url'] : '',
        ], range(0, self::SOURCE_ROWS - 1));
    }

    /**
     * Save the article, its sources, and a new cover together. The old cover is deleted
     * only after everything is saved, so a failed save never loses the current cover.
     *
     * @param  array<string, mixed>  $validated
     */
    private function saveArticle(Request $request, Blog $article, array $validated): bool
    {
        $oldImage = $article->image;
        $newImage = null;

        try {
            DB::transaction(function () use ($request, $article, $validated, &$newImage) {
                $article->fill([
                    'category_id' => $validated['category_id'],
                    'title' => $validated['title'],
                    'excerpt' => $validated['excerpt'],
                    'content' => $validated['content'],
                    'published_at' => $validated['published_at'],
                ]);

                if (! empty($validated['remove_image'])) {
                    $article->image = null;
                }

                $article->save();

                // Sources are replaced as a whole, numbered in the order they appear in the form.
                $article->sources()->delete();

                foreach (array_values($validated['sources'] ?? []) as $position => $source) {
                    $article->sources()->create([
                        'title' => $source['title'],
                        'url' => $source['url'],
                        'position' => $position,
                    ]);
                }

                // Stored after the first save, because a new article needs its id for the folder name.
                if ($request->hasFile('image')) {
                    $newImage = ImageStore::store($request->file('image'), 'blogs/'.$article->id);
                    $article->image = $newImage;
                    $article->save();
                }
            });
        } catch (Throwable $exception) {
            if ($newImage !== null) {
                Storage::disk('public')->delete($newImage);
            }

            Log::error('Article could not be saved', ['id' => $article->id, 'exception' => $exception]);

            return false;
        }

        if ($oldImage !== null && $oldImage !== $article->image) {
            Storage::disk('public')->delete($oldImage);
        }

        return true;
    }
}
