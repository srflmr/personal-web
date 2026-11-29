<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /**
     * Sort options for lists, value => label. The value is never used as a column name;
     * the model scopes map each value to a fixed column and direction.
     */
    public const SORT_OPTIONS = [
        'latest' => 'Newest first',
        'oldest' => 'Oldest first',
        'title_asc' => 'Title A–Z',
        'title_desc' => 'Title Z–A',
    ];

    /**
     * Search and sort from the query string, cleaned so any URL is safe to handle:
     * values that are not strings (for example ?search[]=x) are ignored, invalid UTF-8
     * is repaired, control characters are removed, and the search is cut to 100 characters.
     *
     * @return array{search: string, sort: string}
     */
    protected function listFilters(Request $request): array
    {
        $search = $request->query('search');
        $search = is_string($search)
            ? mb_substr(trim(preg_replace('/[\x00-\x1F\x7F]/', '', mb_scrub($search))), 0, 100)
            : '';

        $sort = $request->query('sort');
        $sort = is_string($sort) && array_key_exists($sort, self::SORT_OPTIONS) ? $sort : 'latest';

        return ['search' => $search, 'sort' => $sort];
    }

    /**
     * Clean form text before validation. Laravel already trims every field and turns empty
     * strings into null. Here, invalid UTF-8 is repaired in all listed fields; single-line
     * fields get one space between words (line breaks included); multi-line fields get "\n"
     * line endings. Values that are not strings are left for the validation rules to reject.
     *
     * @param  list<string>  $singleLine
     * @param  list<string>  $multiLine
     */
    protected function normalizeText(Request $request, array $singleLine, array $multiLine = []): void
    {
        $clean = [];

        foreach ($singleLine as $field) {
            if (is_string($value = $request->input($field))) {
                $clean[$field] = $this->singleLine($value);
            }
        }

        foreach ($multiLine as $field) {
            if (is_string($value = $request->input($field))) {
                $clean[$field] = preg_replace('/\r\n?/', "\n", mb_scrub($value));
            }
        }

        $request->merge($clean);
    }

    /**
     * One line of text: invalid UTF-8 repaired, one space between words, null when empty.
     */
    protected function singleLine(string $value): ?string
    {
        $value = trim(preg_replace('/\s+/u', ' ', mb_scrub($value)));

        return $value === '' ? null : $value;
    }
}
