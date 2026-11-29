<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Technology;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class TechnologyController extends Controller
{
    public function index(): View
    {
        // Projects in the trash still use their technologies (their pivot rows stay), so they are counted too.
        $technologies = Technology::withCount(['portfolios' => fn ($query) => $query->withTrashed()])
            ->orderBy('name')
            ->get();

        return view('manage.terms.index', [
            'terms' => $technologies,
            'section' => 'Portfolio',
            'title' => 'Technologies',
            'singular' => 'technology',
            'usedBy' => 'project',
            'countColumn' => 'portfolios_count',
            'routes' => 'manage.technologies',
            'placeholder' => 'For example, Laravel',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normalizeText($request, ['name']);
        $validated = $request->validate(['name' => $this->nameRules()], $this->nameMessages());

        $technology = new Technology;
        $technology->name = $validated['name'];
        $technology->save();

        return redirect()->route('manage.technologies.index')->with('status', "“{$technology->name}” added.");
    }

    // Renaming happens in a dialog, so a failed rename is reported as a message at the top of the page.
    public function update(Request $request, string $id): RedirectResponse
    {
        $technology = Technology::findOrFail($id);

        $this->normalizeText($request, ['rename_name']);
        $validator = Validator::make($request->all(), ['rename_name' => $this->nameRules($technology->id)], $this->nameMessages(), ['rename_name' => 'name']);

        if ($validator->fails()) {
            return redirect()->route('manage.technologies.index')->with('error', "“{$technology->name}” was not renamed. ".$validator->errors()->first('rename_name'));
        }

        $old = $technology->name;
        $technology->name = $validator->validated()['rename_name'];
        $technology->save();

        return redirect()->route('manage.technologies.index')->with('status', "“{$old}” renamed to “{$technology->name}”.");
    }

    // Only a technology that no project uses (including projects in the trash) can be deleted.
    public function destroy(Request $request, string $id): RedirectResponse
    {
        $technology = Technology::findOrFail($id);
        $used = $technology->portfolios()->withTrashed()->count();

        if ($used > 0) {
            return redirect()->route('manage.technologies.index')->with('error', "“{$technology->name}” is used by {$used} ".Str::plural('project', $used).', so it cannot be deleted. Remove it from those projects first; projects in the trash count too.');
        }

        try {
            $technology->delete();
        } catch (QueryException $exception) {
            // The foreign key (restrict) is the last safeguard, for a project that started using it meanwhile.
            Log::error('Technology could not be deleted', ['id' => $technology->id, 'exception' => $exception]);

            return redirect()->route('manage.technologies.index')->with('error', "“{$technology->name}” could not be deleted because it is in use.");
        }

        Log::notice('Technology deleted', ['id' => $technology->id, 'name' => $technology->name, 'user_id' => $request->user()->id]);

        return redirect()->route('manage.technologies.index')->with('status', "“{$technology->name}” deleted.");
    }

    /**
     * unique uses the column collation (utf8mb4_unicode_ci), so "python" and "Python" are the same name.
     *
     * @return list<mixed>
     */
    private function nameRules(?int $ignoreId = null): array
    {
        return ['required', 'string', 'max:50', 'not_regex:/[\x00-\x1F\x7F]/', Rule::unique('technologies', 'name')->ignore($ignoreId)];
    }

    /**
     * @return array<string, string>
     */
    private function nameMessages(): array
    {
        return [
            'not_regex' => 'The :attribute field may not contain control characters.',
            'unique' => 'A technology with this name already exists.',
        ];
    }
}
