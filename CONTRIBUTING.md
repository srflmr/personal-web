# Contributing

This document describes how the project is built, reviewed, and released. It applies to every change, whether written by hand or with a coding assistant.

## Stack

- PHP 8.3 or newer, Laravel 13, Blade
- Bootstrap 5.3.9 and Bootstrap Icons 1.13.2, loaded from jsDelivr with Subresource Integrity
- Plain CSS in `public/css` and plain JavaScript in `public/js` (no build step)
- highlight.js 11.12.0 from jsDelivr with Subresource Integrity, loaded on the article page and the admin article form (`<x-code-highlight>`)
- EasyMDE 2.21.0 from jsDelivr with Subresource Integrity, loaded on the admin article form only
- Projects and articles are stored in MySQL (see README); profile and navigation come from `config/site.php`
- Tests with Pest 4 on an in-memory SQLite database

## Branches

| Branch | Purpose |
| --- | --- |
| `main` | Released versions only. Every release is tagged (`v1.0.0`, `v2.0.0`, ...). |
| `develop` | Integration branch. All feature work is merged here first. |
| `feat/*`, `fix/*`, `docs/*`, `chore/*`, `refactor/*` | Short-lived work branches, created from `develop`. |

- `main` and `develop` are protected: changes arrive only through pull requests, force pushes and deletion are blocked.
- Every pull request is merged with **Create a merge commit**. Squash and rebase merging are disabled so the history of each pull request stays visible.
- A release is a pull request from `develop` to `main`, followed by a GitHub Release that creates the tag. Versions follow [Semantic Versioning](https://semver.org/).

## Commits

Commit messages follow [Conventional Commits](https://www.conventionalcommits.org/):

```
<type>(<scope>): <summary in imperative mood>
```

- Types: `feat`, `fix`, `docs`, `style`, `refactor`, `test`, `chore`
- Scopes (optional): `home`, `about`, `portfolio`, `blog`, `contact`, `layout`, `ui`, `security`, `deps`, `release`
- Write in English, keep the summary under 72 characters, no trailing period, no emoji.
- One logical change per commit.
- No `Co-Authored-By` or other attribution trailers.

Examples: `feat(blog): add article detail page`, `fix(layout): keep navbar links visible on tablets`.

## Pull requests

- Target `develop` (except release pull requests, which target `main`).
- Use the pull request template and reference the issue with `Closes #<number>`. Because `main` is the default branch, GitHub only closes issues automatically when changes reach `main`; close the issue manually after merging into `develop`.
- Keep each pull request focused on one issue.
- The author reviews the diff and runs the site locally before merging.

## Code conventions

### Routes and controllers

- Every route has a name. Collections use `.index`, single items use `.show` (`blog.index`, `blog.show`). Admin routes use Laravel's resource names (`.create`, `.store`, `.edit`, `.update`, `.destroy`), plus `.restore` and `.force-destroy` for the trash and `.approve` for comments. Technologies and categories have `.index`, `.store`, `.update`, and `.destroy` only.
- Route parameters for slugs are constrained: `->where('slug', '[a-z0-9-]{1,170}')`. Admin `{id}` parameters use `->whereNumber('id')`.
- Controllers live in `App\Http\Controllers`, are created with `php artisan make:controller`, and declare return types (`: View`).
- Controllers prepare data; views only display it. No business logic in Blade.
- Content is read through Eloquent models; search and sort logic lives in model scopes.
- A missing item returns 404: find it with `where('slug', ...)->firstOrFail()` on the public site and `findOrFail($id)` in the admin.
- Form input is validated with `$request->validate()` (or `Validator::make()` when a failed form must return to an anchor further down the page, like `#comment-form`): a type and a maximum length on every field, control characters rejected with `not_regex`. Text is cleaned first with `normalizeText()` from the base controller. Models are filled from `$validated` field by field, never from `$request->all()`.
- Deleting moves an item to the trash (soft delete). Files are deleted only when the item is deleted permanently, in the model's `forceDeleted` event. Destructive actions are `DELETE` forms confirmed with `<x-admin.confirm-modal>`.
- Writes that touch more than one table run in `DB::transaction()`. A failure is logged with `Log::error()`; the user sees a general message, never the exception text.

### Blade

- Every page starts with `@extends(...)` on the first line: `layout.default` for the public site, `layout.admin` for the sign-in and admin pages.
- Output uses `{{ }}`. The only `{!! !!}` in the project renders article HTML produced by `Str::markdown()` with `html_input => 'strip'` and `allow_unsafe_links => false`.
- No `@php` blocks, no inline `<script>` or `<style>`, and no `style="..."` attributes. The Content Security Policy blocks them.
- Components are anonymous components in `resources/views/components` and declare their data with `@props`.
- Form fields use `<x-form.input>`, `<x-form.textarea>`, and `<x-form.select>`. These take simple field names; fields with array names (`sources[0][url]`) are written in the view, with the error key in dot notation (`@error('sources.0.url')`).
- Internal links use `route()`. Files in `public/` use `asset()`.
- External links that open in a new tab use `target="_blank" rel="noopener noreferrer"`.
- Images have meaningful `alt` text, explicit `width` and `height`, and `loading="lazy"` when they are below the fold.

### CSS and JavaScript

- Styling uses Bootstrap utilities first, then `public/css/style.css`. Colors and fonts are set through Bootstrap CSS variables.
- Animations respect `prefers-reduced-motion`.
- JavaScript lives in `public/js` and is loaded with `<script src>`.
- Scripts that send requests use `fetch()` with the token from `<meta name="csrf-token">` in the `X-CSRF-TOKEN` header, and add HTML to the page only when it comes from the server's Markdown renderer; anything else is added with `textContent`.

### Comments

- Written in English, short, and explain *why* rather than *what*.

### Tests

- Tests use [Pest](https://pestphp.com/): feature tests in `tests/Feature` (routes, validation, database), unit tests in `tests/Unit` (one method on its own). File names end in `FeatureTest.php` or `UnitTest.php`.
- Every test runs on a fresh in-memory SQLite database (`RefreshDatabase` in `tests/Pest.php`, connection in `phpunit.xml`), so it never touches the MySQL data. Uploads use `Storage::fake('public')`.
- A change to a rule in a controller or model comes with a test for the accepted and the rejected case.
- SQLite compares text case-sensitively, unlike the MySQL collation, so "names are unique regardless of case" is checked in the browser, not in the tests.

## Verification

Run these before opening a pull request:

```bash
php artisan route:list --except-vendor   # routes and names are as expected
php artisan test                         # test suite passes
./vendor/bin/pint --test                 # code style is clean
composer audit                           # no known vulnerable dependencies
```

Then check the changed pages in a browser at 375 px, 768 px, and 1280 px wide, with the developer console open (no errors, no Content Security Policy violations).

## Security

- `.env` is never committed. `.env.example` contains no secrets.
- Third-party assets are pinned to exact versions and loaded with an `integrity` hash.
- Uploaded images are saved through `App\Support\ImageStore`, never stored as uploaded.
- Response security headers are set in `app/Http/Middleware/SecurityHeaders.php`, registered globally in `bootstrap/app.php`.
