<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Portfolio;
use App\Models\Technology;
use App\Support\ImageStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class PortfolioController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->listFilters($request);

        // Only two known values; anything else shows the active projects.
        $status = $request->query('status') === 'trash' ? 'trash' : 'active';

        $projects = Portfolio::with('technologies')
            ->when($status === 'trash', fn ($query) => $query->onlyTrashed())
            ->search($filters['search'])
            ->sorted($filters['sort'])
            ->paginate(10)
            ->withQueryString();

        return view('manage.portfolios.index', [
            'projects' => $projects,
            'filters' => $filters,
            'status' => $status,
            'counts' => [
                'active' => Portfolio::count(),
                'trash' => Portfolio::onlyTrashed()->count(),
            ],
        ]);
    }

    public function create(): View
    {
        return view('manage.portfolios.form', [
            'project' => new Portfolio,
            'technologies' => Technology::orderBy('name')->get(),
            'selectedTechnologies' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateProject($request);

        // The slug is made once, from the title, and never taken from the form.
        $project = new Portfolio;
        $project->slug = Portfolio::uniqueSlug($validated['title']);

        if (! $this->saveProject($request, $project, $validated)) {
            return back()->withInput()->with('error', 'The project could not be saved. Please try again; if it fails again, the reason is in storage/logs/laravel.log.');
        }

        return redirect()->route('manage.portfolios.index')->with('status', "Project “{$project->title}” added.");
    }

    // Projects in the trash are not found here (404), so they cannot be edited.
    public function edit(string $id): View
    {
        $project = Portfolio::with('technologies')->findOrFail($id);

        return view('manage.portfolios.form', [
            'project' => $project,
            'technologies' => Technology::orderBy('name')->get(),
            'selectedTechnologies' => $project->technologies->pluck('id')->all(),
        ]);
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $project = Portfolio::findOrFail($id);
        $validated = $this->validateProject($request);

        if (! $this->saveProject($request, $project, $validated)) {
            return back()->withInput()->with('error', 'The project could not be saved. Please try again; if it fails again, the reason is in storage/logs/laravel.log.');
        }

        return redirect()->route('manage.portfolios.index')->with('status', "Project “{$project->title}” updated.");
    }

    // Soft delete: the project leaves the public site, but its data and image are kept.
    public function destroy(string $id): RedirectResponse
    {
        $project = Portfolio::findOrFail($id);
        $project->delete();

        $message = "“{$project->title}” moved to trash.";

        if ($project->image) {
            $message .= ' Its image is kept until you delete it permanently.';
        }

        return redirect()->route('manage.portfolios.index')->with('status', $message);
    }

    public function restore(string $id): RedirectResponse
    {
        $project = Portfolio::onlyTrashed()->findOrFail($id);
        $project->restore();

        return redirect()->route('manage.portfolios.index', ['status' => 'trash'])->with('status', "“{$project->title}” restored.");
    }

    // Only projects already in the trash can be deleted permanently; an active project gives 404.
    // The image folder is deleted by the forceDeleted event in the Portfolio model.
    public function forceDestroy(Request $request, string $id): RedirectResponse
    {
        $project = Portfolio::onlyTrashed()->findOrFail($id);
        $project->forceDelete();

        Log::notice('Project deleted permanently', [
            'id' => $project->id,
            'title' => $project->title,
            'user_id' => $request->user()->id,
        ]);

        return redirect()->route('manage.portfolios.index', ['status' => 'trash'])->with('status', "“{$project->title}” deleted permanently.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateProject(Request $request): array
    {
        $this->normalizeText($request, ['title', 'description', 'context'], ['body']);

        return $request->validate([
            // Single-line fields: no control characters at all.
            'title' => ['required', 'string', 'max:150', 'not_regex:/[\x00-\x1F\x7F]/'],
            'description' => ['required', 'string', 'max:300', 'not_regex:/[\x00-\x1F\x7F]/'],
            'context' => ['nullable', 'string', 'max:50', 'not_regex:/[\x00-\x1F\x7F]/'],
            // Multi-line text: line breaks and tabs are allowed, other control characters are not.
            'body' => ['required', 'string', 'max:20000', 'not_regex:/[\x00-\x08\x0B-\x1F\x7F]/'],
            // Only http and https, so javascript: and data: links are rejected.
            'repository_url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'demo_url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'published_at' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'technologies' => ['required', 'array', 'min:1', 'max:20'],
            'technologies.*' => ['integer', 'distinct', 'exists:technologies,id'],
            // "image" rejects SVG; mimes checks the file contents, not the file name.
            'image' => ['nullable', 'bail', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=6000,max_height=6000'],
            'remove_image' => ['nullable', 'boolean'],
        ], [
            'not_regex' => 'The :attribute field may not contain control characters.',
            'url' => 'The :attribute field must be a full address that starts with http:// or https://.',
            'published_at.before_or_equal' => 'The :attribute field must be today or earlier.',
            'technologies.required' => 'Select at least one technology.',
            'image.uploaded' => 'The image could not be uploaded. It may be larger than the server allows.',
            'image.max' => 'The image may not be larger than 5 MB.',
            'image.dimensions' => 'The image may not be wider or taller than 6000 pixels.',
        ], [
            'repository_url' => 'repository URL',
            'demo_url' => 'demo URL',
            'published_at' => 'publish date',
            'body' => 'full description',
            'description' => 'short description',
            'technologies.*' => 'technology',
        ]);
    }

    /**
     * Save the project, its technologies, and a new image together. The old image is deleted
     * only after everything is saved, so a failed save never loses the current image.
     *
     * @param  array<string, mixed>  $validated
     */
    private function saveProject(Request $request, Portfolio $project, array $validated): bool
    {
        $oldImage = $project->image;
        $newImage = null;

        try {
            DB::transaction(function () use ($request, $project, $validated, &$newImage) {
                $project->fill([
                    'title' => $validated['title'],
                    'description' => $validated['description'],
                    'body' => $validated['body'],
                    'context' => $validated['context'] ?? null,
                    'repository_url' => $validated['repository_url'] ?? null,
                    'demo_url' => $validated['demo_url'] ?? null,
                    'published_at' => $validated['published_at'],
                ]);

                if (! empty($validated['remove_image'])) {
                    $project->image = null;
                }

                $project->save();
                $project->technologies()->sync($validated['technologies']);

                // Stored after the first save, because a new project needs its id for the folder name.
                if ($request->hasFile('image')) {
                    $newImage = ImageStore::store($request->file('image'), 'portfolios/'.$project->id);
                    $project->image = $newImage;
                    $project->save();
                }
            });
        } catch (Throwable $exception) {
            if ($newImage !== null) {
                Storage::disk('public')->delete($newImage);
            }

            Log::error('Project could not be saved', ['id' => $project->id, 'exception' => $exception]);

            return false;
        }

        if ($oldImage !== null && $oldImage !== $project->image) {
            Storage::disk('public')->delete($oldImage);
        }

        return true;
    }
}
