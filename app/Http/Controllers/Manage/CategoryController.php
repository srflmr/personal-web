<?php

namespace App\Http\Controllers\Manage;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        // Articles in the trash still belong to their category (the foreign key stays), so they are counted too.
        $categories = Category::withCount(['blogs' => fn ($query) => $query->withTrashed()])
            ->orderBy('name')
            ->get();

        return view('manage.terms.index', [
            'terms' => $categories,
            'section' => 'Blog',
            'title' => 'Categories',
            'singular' => 'category',
            'usedBy' => 'article',
            'countColumn' => 'blogs_count',
            'routes' => 'manage.categories',
            'placeholder' => 'For example, Cloud Security',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normalizeText($request, ['name']);
        $validated = $request->validate(['name' => $this->nameRules()], $this->nameMessages());

        // The slug is made once, from the name, and never taken from the form. Renaming keeps it.
        $category = new Category;
        $category->name = $validated['name'];
        $category->slug = Category::uniqueSlug($validated['name']);
        $category->save();

        return redirect()->route('manage.categories.index')->with('status', "“{$category->name}” added.");
    }

    // Renaming happens in a dialog, so a failed rename is reported as a message at the top of the page.
    public function update(Request $request, string $id): RedirectResponse
    {
        $category = Category::findOrFail($id);

        $this->normalizeText($request, ['rename_name']);
        $validator = Validator::make($request->all(), ['rename_name' => $this->nameRules($category->id)], $this->nameMessages(), ['rename_name' => 'name']);

        if ($validator->fails()) {
            return redirect()->route('manage.categories.index')->with('error', "“{$category->name}” was not renamed. ".$validator->errors()->first('rename_name'));
        }

        $old = $category->name;
        $category->name = $validator->validated()['rename_name'];
        $category->save();

        return redirect()->route('manage.categories.index')->with('status', "“{$old}” renamed to “{$category->name}”.");
    }

    // Only a category that no article uses (including articles in the trash) can be deleted.
    public function destroy(Request $request, string $id): RedirectResponse
    {
        $category = Category::findOrFail($id);
        $used = $category->blogs()->withTrashed()->count();

        if ($used > 0) {
            return redirect()->route('manage.categories.index')->with('error', "“{$category->name}” is used by {$used} ".Str::plural('article', $used).', so it cannot be deleted. Move those articles to another category first; articles in the trash count too.');
        }

        try {
            $category->delete();
        } catch (QueryException $exception) {
            // The foreign key (restrict) is the last safeguard, for an article that started using it meanwhile.
            Log::error('Category could not be deleted', ['id' => $category->id, 'exception' => $exception]);

            return redirect()->route('manage.categories.index')->with('error', "“{$category->name}” could not be deleted because it is in use.");
        }

        Log::notice('Category deleted', ['id' => $category->id, 'name' => $category->name, 'user_id' => $request->user()->id]);

        return redirect()->route('manage.categories.index')->with('status', "“{$category->name}” deleted.");
    }

    /**
     * unique uses the column collation (utf8mb4_unicode_ci), so "python" and "Python" are the same name.
     *
     * @return list<mixed>
     */
    private function nameRules(?int $ignoreId = null): array
    {
        return ['required', 'string', 'max:50', 'not_regex:/[\x00-\x1F\x7F]/', Rule::unique('categories', 'name')->ignore($ignoreId)];
    }

    /**
     * @return array<string, string>
     */
    private function nameMessages(): array
    {
        return [
            'not_regex' => 'The :attribute field may not contain control characters.',
            'unique' => 'A category with this name already exists.',
        ];
    }
}
