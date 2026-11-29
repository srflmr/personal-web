# personal-web

Personal website of Isrofil Amar, a cyber threat detection engineer, built with Laravel 13, Blade, and Bootstrap 5.3. Projects, articles, and comments are stored in MySQL and managed from a private admin area.

![Home page on a desktop screen](docs/screenshots/home.png)

| Blog article (desktop) | Home page (phone) |
| --- | --- |
| <img src="docs/screenshots/blog-detail.png" alt="Blog article page on a desktop screen" width="480"> | <img src="docs/screenshots/home-mobile.png" alt="Home page on a phone screen" width="240"> |

| Comments under an article | Admin sign-in |
| --- | --- |
| <img src="docs/screenshots/blog-comments.png" alt="Approved comments and the comment form under an article" width="400"> | <img src="docs/screenshots/login.png" alt="Admin sign-in page" width="480"> |

| Admin: projects | Admin: article form |
| --- | --- |
| <img src="docs/screenshots/admin-projects.png" alt="Admin list of projects with search, sort, and trash" width="480"> | <img src="docs/screenshots/admin-article-editor.png" alt="Admin article form with the Markdown editor" width="480"> |

| Admin: comment moderation | |
| --- | --- |
| <img src="docs/screenshots/admin-comments.png" alt="Admin list of comments waiting for approval" width="480"> | |

The screenshots were taken with the seeded data: the real projects and articles, plus demo projects, articles, and comments with placeholder text and made-up names.

## Features

### Public site

- **Home**: name, role, tagline, focus areas, featured projects, latest articles, and links to Portfolio, Blog, and About.
- **About**: profile, background, skills, experience, education, and certifications.
- **Portfolio**: projects with search, sort, and pagination; each has an image, description, technologies, links, and a detail page.
- **Blog**: articles with search, sort, and pagination; each has a detail page with reading time, sources, related articles, and comments. Article bodies are written in Markdown.
- **Comments**: visitors can comment on an article with a name and a short text. Comments appear after the admin approves them.
- **Contact**: email address and professional profiles.
- **Theme**: light, dark, or auto (follows the operating system), chosen from the navigation bar and remembered in the browser.
- **Custom 404 page** for unknown URLs and unknown slugs.
- Responsive layout from phone to desktop, with a skip link and visible keyboard focus.

### Admin area (`/manage`, sign-in required)

- **Projects**: add, edit, and delete projects, with technologies, links, and an image upload.
- **Articles**: write articles in a Markdown editor with a live preview, choose a category, add up to five sources, and upload a cover image.
- **Trash**: deleted projects, articles, and comments go to a trash first. They can be restored, deleted permanently, or are deleted automatically after 30 days.
- **Comments**: approve or delete comments, grouped as Pending, Approved, and Trash. The menu shows how many are waiting.
- **Technologies and categories**: add, rename, and delete them. Items that are still in use cannot be deleted.

## Tech stack

| Area | Choice |
| --- | --- |
| Language | PHP 8.3 or newer |
| Framework | Laravel 13 with Blade templates |
| CSS framework | Bootstrap 5.3.9 and Bootstrap Icons 1.13.2, loaded from jsDelivr with Subresource Integrity |
| Fonts | Geist Sans and Geist Mono, self-hosted in `public/fonts` |
| Styles and scripts | Plain CSS in `public/css/style.css` and plain JavaScript in `public/js/`, no build step; code blocks in articles are coloured by highlight.js 11.12.0, and the admin article form uses the EasyMDE 2.21.0 Markdown editor, both from jsDelivr with Subresource Integrity |
| Content | Projects, articles, sources, and comments in MySQL; profile and navigation in `config/site.php` |
| Database | MySQL 9.7, run locally with Docker Compose (`compose.yaml`) |
| Tests and style | Pest 4 on an in-memory SQLite database, Laravel Pint |

## Getting started

### Requirements

- PHP 8.3 or newer (the dependency lock file targets PHP 8.3) with these extensions:
  - `pdo_mysql` for the database;
  - `gd` with WebP support, used to re-encode uploaded images;
  - `pdo_sqlite`, used only by the tests.
- Composer
- MySQL: either Docker with Docker Compose (option A below) or a MySQL server you already have (option B)

Node.js and npm are not needed.

### PHP settings (`php.ini`)

Run `php --ini` to see which `php.ini` the command line uses; `php artisan serve` uses the same one. Check the settings with:

```bash
php -m | grep -E '^(gd|pdo_mysql|pdo_sqlite)$'               # prints all three names
php -r 'var_dump(gd_info()["WebP Support"]);'                 # bool(true)
php -r 'var_dump(defined("PASSWORD_ARGON2ID"));'               # bool(true), see HASH_DRIVER below
php -i | grep -E '^(upload_max_filesize|post_max_size) '      # at least 6M and 8M
```

- `upload_max_filesize` must be at least `6M`, because admin images can be up to 5 MB. The PHP default is `2M`. Change the line in `php.ini` to `upload_max_filesize = 6M`.
- `post_max_size` must be at least `8M` (the PHP default) so a form with an image fits in one request.
- A missing extension is installed with the system's PHP packages (on Ubuntu, `php8.x-mysql`, `php8.x-gd`, and `php8.x-sqlite3`) or, on Windows, enabled with its `extension=` line in `php.ini`.

Restart `php artisan serve` after changing `php.ini`.

### Install

```bash
git clone https://github.com/srflmr/personal-web.git
cd personal-web
composer install
cp .env.example .env
php artisan key:generate
```

Then prepare MySQL with option A or option B.

#### Option A: MySQL with Docker

In `.env`, choose your own `DB_PASSWORD` and `DB_ROOT_PASSWORD`. The database name and user are already set (`personal_web`). Then start MySQL:

```bash
docker compose up -d --wait    # starts MySQL 9.7 on 127.0.0.1:3306 and waits until it is ready
```

The data is kept in a Docker volume, so it survives `docker compose down`. `docker compose down -v` deletes it.

#### Option B: MySQL without Docker

Use a MySQL server you already have (MySQL 8.0 or newer). Sign in as an administrator and create an empty database and a user for it, with a password you choose:

```sql
CREATE DATABASE personal_web CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'personal_web'@'localhost' IDENTIFIED BY 'choose-a-password';
GRANT ALL PRIVILEGES ON personal_web.* TO 'personal_web'@'localhost';
```

In `.env`, set `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, and `DB_PASSWORD` to match. `DB_ROOT_PASSWORD` is only read by `compose.yaml` and can stay empty.

### Admin account

The admin account is created from `.env`; there is no default password. Set:

- `ADMIN_NAME` and `ADMIN_EMAIL`;
- `ADMIN_PASSWORD`: 16 to 128 characters, not found in known data breaches. When the account is created, the seeder checks it with the Pwned Passwords service, which only receives the first five characters of the password's SHA-1 hash. If the service cannot be reached, the seeder says so and the check is skipped.

Put a value with spaces or symbols in single quotes, for example `ADMIN_NAME='Jane Doe'`.

### Create the tables and run the site

```bash
php artisan migrate --seed     # creates the tables, adds the real projects and articles plus demo data, and the admin account
php artisan storage:link       # makes images in storage/app/public reachable at /storage
php artisan serve
```

Open http://127.0.0.1:8000 in a browser. The admin pages are at http://127.0.0.1:8000/login; the site does not link to them.

- To start over with a clean database, run `php artisan migrate:fresh --seed`. This deletes all data in the database; uploaded images stay in `storage/app/public`.
- To change the admin password, set a new `ADMIN_PASSWORD` in `.env` and run `php artisan db:seed --class=AdminSeeder`. Browsers that are still signed in are signed out.
- Passwords are hashed with Argon2id (`HASH_DRIVER=argon2id`). If `PASSWORD_ARGON2ID` is not defined (see the checks above), set `HASH_DRIVER=bcrypt` instead.
- Projects, articles, and comments moved to the trash are deleted permanently, with their images, after 30 days by `php artisan model:prune`. Laravel's scheduler runs it once a day (`routes/console.php`) while `php artisan schedule:work` is running; on a server, add the cron entry for `php artisan schedule:run` from the Laravel documentation.

### Run the checks

```bash
php artisan test               # Pest feature and unit tests
./vendor/bin/pint --test       # code style
```

The tests run on an in-memory SQLite database (`phpunit.xml`), so they need neither MySQL nor the data in it, and they never change it. They cover sign-in and its rate limit, admin-only access, the project, article, technology, and category forms (validation, uploads, trash), the comment form (honeypot, rate limit, approval, escaping), and the Markdown renderer. To run one file or one test:

```bash
php artisan test --filter=CommentFeatureTest
php artisan test --filter="a filled honeypot field is rejected"
```

## Project structure

```text
app/Http/Controllers/          HomeController, PortfolioController, BlogController, BlogCommentController (comment form),
                               AuthController (sign-in)
app/Http/Controllers/Manage/   admin controllers: PortfolioController (projects), BlogController (articles),
                               CommentController (moderation), TechnologyController, CategoryController
app/Support/ImageStore.php     re-encodes uploaded images as WebP without metadata
app/Http/Middleware/           SecurityHeaders (response security headers)
bootstrap/app.php              registers SecurityHeaders for every response
config/site.php                name, role, tagline, email, navigation (site and admin), social links
config/admin.php               the admin account, read from ADMIN_NAME, ADMIN_EMAIL, ADMIN_PASSWORD in .env
app/Models/                    Portfolio, Technology, Blog, Category, BlogSource, BlogComment
database/migrations/           tables for projects, articles, sources, and comments
database/factories/            demo data for projects, articles, and comments
database/seeders/              ContentSeeder (real content), DemoSeeder (demo data)
database/seeders/data/         the real projects and articles, as PHP arrays read by ContentSeeder
database/seeders/images/       project images, copied to public storage by ContentSeeder
docs/screenshots/              images used in this README
tests/Pest.php                 test setup: Laravel test case and a fresh database for every test
tests/Feature/                 feature tests (HTTP requests, validation, database)
tests/Unit/                    unit tests (one method on its own)
public/css/style.css           design tokens, tile layout, light and dark themes
public/css/admin.css           admin layout, loaded only by layout.admin
public/js/theme.js             light, dark, and auto theme switcher
public/js/code-highlight.js    colours code blocks on the article page and in the editor preview
public/js/article-editor.js    Markdown editor on the admin article form, with a server-rendered preview
public/fonts/                  Geist Sans and Geist Mono (woff2) and their license
public/images/                 profile photo, certification badges, illustrations
resources/views/layout/        default.blade.php (public site) and admin.blade.php (sign-in and admin pages)
resources/views/components/    navbar, footer, section-heading, portfolio-card, blog-card, filter-form, empty-results,
                               flash, form/input, form/textarea, form/select, admin/sidebar, admin/topbar, admin/toolbar,
                               admin/error-summary, admin/confirm-modal, admin/rename-modal
resources/views/               home, about, contact, portfolio/, blog/, auth/login, manage/, errors/ (403, 404, 419, 429)
routes/web.php                 named routes for the site, sign-in, and the admin pages
routes/console.php             daily schedule for model:prune (empties the trashes after 30 days)
```

## Laravel features map

| Feature | Where it is used |
| --- | --- |
| Routing | `routes/web.php`: named routes, `Route::group` with `prefix` and `controller` for Portfolio and Blog, slug parameters constrained with `->where('slug', '[a-z0-9-]{1,170}')` |
| Controllers | `app/Http/Controllers/HomeController.php`, `PortfolioController.php`, `BlogController.php`: read content through the Eloquent models with search, sort, and pagination, find items by slug with `firstOrFail()` (404 when missing), and pass data to the views |
| Views and Blade | `resources/views/`: `{{ }}` output, `@foreach`, `@forelse`, `@if` / `@elseif` / `@else`, `@isset`, `@unless`, `@empty`, `@class` |
| Layout | `resources/views/layout/default.blade.php` (public) and `layout/admin.blade.php` (sign-in and admin) with `@yield`; every page starts with `@extends(...)` and fills `@section('title')` and `@section('content')` |
| Components | Anonymous components in `resources/views/components/` with `@props`, used as `<x-navbar>`, `<x-footer>`, `<x-section-heading>`, `<x-portfolio-card>`, `<x-blog-card>`, `<x-filter-form>`, `<x-empty-results>`, `<x-flash>`, `<x-form.input>`, `<x-form.textarea>`, `<x-form.select>`, and `<x-admin.sidebar>` / `<x-admin.topbar>` / `<x-admin.toolbar>` / `<x-admin.error-summary>` / `<x-admin.confirm-modal>` / `<x-admin.rename-modal>` |

Output of `php artisan route:list --except-vendor`:

```text
 GET|HEAD / .. home › HomeController@index
 GET|HEAD about .. about › HomeController@about
 GET|HEAD blog .. blog.index › BlogController@index
 GET|HEAD blog/{slug} .. blog.show › BlogController@show
 POST blog/{slug}/comments .. blog.comments.store › BlogCommentController@store
 GET|HEAD contact .. contact › HomeController@contact
 GET|HEAD login .. login › AuthController@showLogin
 POST login .. login.store › AuthController@login
 POST logout .. logout › AuthController@logout
 ANY manage .. manage.index › Illuminate\Routing › RedirectController
 GET|HEAD manage/blogs .. manage.blogs.index › Manage\BlogController@index
 POST manage/blogs .. manage.blogs.store › Manage\BlogController@store
 GET|HEAD manage/blogs/create .. manage.blogs.create › Manage\BlogController@create
 POST manage/blogs/preview .. manage.blogs.preview › Manage\BlogController@preview
 PUT manage/blogs/{id} .. manage.blogs.update › Manage\BlogController@update
 DELETE manage/blogs/{id} .. manage.blogs.destroy › Manage\BlogController@destroy
 GET|HEAD manage/blogs/{id}/edit .. manage.blogs.edit › Manage\BlogController@edit
 DELETE manage/blogs/{id}/force .. manage.blogs.force-destroy › Manage\BlogController@forceDestroy
 PATCH manage/blogs/{id}/restore .. manage.blogs.restore › Manage\BlogController@restore
 GET|HEAD manage/categories .. manage.categories.index › Manage\CategoryController@index
 POST manage/categories .. manage.categories.store › Manage\CategoryController@store
 PUT manage/categories/{id} .. manage.categories.update › Manage\CategoryController@update
 DELETE manage/categories/{id} .. manage.categories.destroy › Manage\CategoryController@destroy
 GET|HEAD manage/comments .. manage.comments.index › Manage\CommentController@index
 DELETE manage/comments/{id} .. manage.comments.destroy › Manage\CommentController@destroy
 PATCH manage/comments/{id}/approve .. manage.comments.approve › Manage\CommentController@approve
 DELETE manage/comments/{id}/force .. manage.comments.force-destroy › Manage\CommentController@forceDestroy
 PATCH manage/comments/{id}/restore .. manage.comments.restore › Manage\CommentController@restore
 GET|HEAD manage/portfolios .. manage.portfolios.index › Manage\PortfolioController@index
 POST manage/portfolios .. manage.portfolios.store › Manage\PortfolioController@store
 GET|HEAD manage/portfolios/create .. manage.portfolios.create › Manage\PortfolioController@create
 PUT manage/portfolios/{id} .. manage.portfolios.update › Manage\PortfolioController@update
 DELETE manage/portfolios/{id} .. manage.portfolios.destroy › Manage\PortfolioController@destroy
 GET|HEAD manage/portfolios/{id}/edit .. manage.portfolios.edit › Manage\PortfolioController@edit
 DELETE manage/portfolios/{id}/force .. manage.portfolios.force-destroy › Manage\PortfolioController@forceDestroy
 PATCH manage/portfolios/{id}/restore .. manage.portfolios.restore › Manage\PortfolioController@restore
 GET|HEAD manage/technologies .. manage.technologies.index › Manage\TechnologyController@index
 POST manage/technologies .. manage.technologies.store › Manage\TechnologyController@store
 PUT manage/technologies/{id} .. manage.technologies.update › Manage\TechnologyController@update
 DELETE manage/technologies/{id} .. manage.technologies.destroy › Manage\TechnologyController@destroy
 GET|HEAD portfolio .. portfolio.index › PortfolioController@index
 GET|HEAD portfolio/{slug} .. portfolio.show › PortfolioController@show

 Showing [42] routes
```

## Architecture

The site follows Laravel's MVC structure. Projects and articles are stored in MySQL and read through Eloquent models.

```mermaid
flowchart LR
    A[Browser request] --> B[routes/web.php]
    B --> C[Controller]
    C --> D["Eloquent models (MySQL) and config/site.php"]
    D --> C
    C --> E[Blade view]
    E --> F[Layout and components]
    F --> G[HTML response]
    G --> H[SecurityHeaders middleware]
    H --> I[Browser]
```

1. A route matches the URL and calls a controller method.
2. The controller asks a model for the data. Lists use the model's `search` and `sorted` scopes and `paginate()`; a single item is found with `where('slug', ...)->firstOrFail()`, which returns 404 when it is missing.
3. For articles, the model renders the Markdown body (`Blog::renderMarkdown()`) and computes the reading time.
4. The view only displays the data it receives. It extends the shared layout and uses components for repeated parts.
5. The `SecurityHeaders` middleware adds the security headers to every response, including 404 pages.

## Security

- **Security headers** (`app/Http/Middleware/SecurityHeaders.php`, registered globally in `bootstrap/app.php`): `Content-Security-Policy`, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, and `Cross-Origin-Opener-Policy: same-origin`. The `X-Powered-By` header is removed.
- **Content Security Policy without `unsafe-inline`**: scripts, styles, and fonts load only from the site itself and jsDelivr. The views contain no inline scripts, inline styles, or `style` attributes, and the theme switcher is the external file `public/js/theme.js`, which sets the theme before the first paint.
- **Output escaping**: all output uses `{{ }}`. The one exception is the article body, which is produced by `Blog::renderMarkdown()` with `html_input => 'strip'`, `allow_unsafe_links => false`, and limits on nesting depth and delimiters.
- **Editor preview**: the admin editor does not render Markdown in the browser. It sends the text to `POST /manage/blogs/preview` (admin only, CSRF token in the `X-CSRF-TOKEN` header, at most 60 requests per minute), which answers with the HTML from `Blog::renderMarkdown()`, the same function as the public page. The editor does not save drafts in the browser.
- **Input constraints**: slug parameters only accept `[a-z0-9-]{1,170}`, and unknown slugs return 404.
- **Admin sign-in** (`AuthController`): Laravel's `Auth::attempt()`, one error message for every failure, a new session id after sign-in, and no "remember me". Attempts are limited to 5 per minute for one email from one address and 20 per minute from one address. Failed attempts are logged without the password.
- **Admin password**: 16 to 128 characters, checked against known data breaches when the account is created, and hashed with Argon2id.
- **Authorization**: the `/manage` pages need a signed-in user whose `is_admin` flag is set (Gate `manage-content`); other users get 403. `is_admin` is not mass assignable. Open sessions are signed out when the admin password changes (`auth.session`).
- **Admin forms**: every field has a type and a maximum length, and only validated values are saved. Text is normalized first (invalid UTF-8 repaired, line endings unified, extra spaces removed from single-line fields), control characters are rejected, links must use `http` or `https`, and dates cannot be in the future. Slugs are made by the server from the title and never read from the form. Article sources are up to five rows of a title and a link; empty rows are ignored.
- **Image uploads** (`App\Support\ImageStore`): JPG, PNG, or WebP only (detected from the file contents; SVG is rejected), up to 5 MB and 6000 × 6000 px. Every image is decoded and saved again as a new WebP file with a random name, at most 2400 px on the longest side, so photo metadata such as GPS location and anything hidden in the original file are dropped. A project with its technologies, or an article with its sources, is saved together with its image in one database transaction; the previous image is deleted only after the save succeeds.
- **Comments**: anyone can post a name (2 to 80 characters) and a comment (3 to 1,000 characters, no control characters) on an article. Only the name and the text are stored, no email or IP address. New comments wait for the admin's approval (`approved_at` is not mass assignable) and are shown as escaped plain text, so links in them are not clickable. The form allows 3 comments per minute and 20 per day from one address (`throttle:comments`) and has a hidden honeypot field that only bots fill in. In the admin, comments are listed as Pending, Approved, or Trash; "Approve" (`PATCH`) sets `approved_at` on the server and only works on pending comments. The menu shows how many comments are waiting.
- **Technologies and categories**: names are required, at most 50 characters, without control characters, and unique regardless of upper or lower case (the column collation). A category's slug is made once from its name and stays when it is renamed. A technology or category can be deleted only when no project or article uses it, including those in the trash; the database foreign keys (`restrictOnDelete`) are the last safeguard.
- **Deleting** uses three steps, for projects, articles, and comments alike. "Move to trash" is a soft delete: the item leaves the public site, its image (and an article's sources and comments) stay. "Restore" brings it back. "Delete permanently" only works on items already in the trash, is logged, and removes the image folder through the model's `forceDeleted` event; an article's sources and comments are removed by the database (`cascadeOnDelete`). Pruning after 30 days goes through the same event. Every destructive action is a `DELETE` form with a CSRF token, confirmed in a dialog first.
- **Admin pages** are sent with `Cache-Control: no-store, private` and a `noindex, nofollow` robots tag, and the session data is encrypted (`SESSION_ENCRYPT=true`).
- **Third-party assets** are pinned to exact versions and loaded with `integrity` hashes. Fonts are self-hosted.
- **External links** that open in a new tab use `rel="noopener noreferrer"`.
- **Secrets**: `.env` is not committed, and `.env.example` contains no secrets.
- **HTTPS deployments** should also send `Strict-Transport-Security`. It is not set here because the local server runs over HTTP.

With `APP_DEBUG=true`, Laravel's error page may look unstyled because the Content Security Policy blocks its inline styles. This is expected.

## Development workflow

- `main` holds released versions only, and each release is tagged (`v1.0.0`). `develop` is the integration branch.
- Work happens on short-lived branches (`feat/*`, `fix/*`, `docs/*`, `chore/*`, `refactor/*`) created from `develop`.
- Every change reaches `develop` through a pull request that references its issue and is merged with a merge commit. Both protected branches block force pushes and deletion.
- Commit messages follow Conventional Commits.
- A release is a pull request from `develop` to `main`, followed by a GitHub Release that creates the tag.

The full conventions are in [CONTRIBUTING.md](CONTRIBUTING.md).

## AI assistance

Claude, Anthropic's AI assistant, was used through the Claude app and Claude Code for these parts of the work:

- **Brainstorming**: options for features, data design, page layout, and security controls, with their trade-offs.
- **Research**: reading the Laravel, Bootstrap, and library documentation, and security guidance such as the OWASP cheat sheets, to check each decision against a source.
- **Planning**: splitting each version into issues and pull requests, with the steps and checks for each one.
- **Implementation**: writing the code, views, styles, tests, and documentation of each pull request.
- **Testing and review**: running the test suite, HTTP and browser checks at several screen widths, and reviewing changes before they were proposed.
- **Git operations**: creating issues, branches, commits, and pull requests, each only after the author approved the plan.
- **Writing**: drafting the blog articles from the sources cited in each article.

The author made the decisions, reviewed every change and article, tested the site in the browser, chose all passwords and kept them out of the assistant's reach, and merged each pull request. The conventions given to the assistant are in [CONTRIBUTING.md](CONTRIBUTING.md) and [CLAUDE.md](CLAUDE.md).

## Project context

Built as coursework for a web development course. v1.0.0 serves static content; v2.0.0 adds database-backed content management.

## Credits

- [Laravel](https://laravel.com/) (MIT License)
- [Bootstrap](https://getbootstrap.com/) and [Bootstrap Icons](https://icons.getbootstrap.com/) (MIT License)
- [Geist Sans and Geist Mono](https://vercel.com/font) by Vercel (SIL Open Font License 1.1, see [public/fonts/OFL.txt](public/fonts/OFL.txt))
- MITRE ATT&CK®, referenced in the article "Mapping Detections to MITRE ATT&CK Without Fooling Yourself": © 2026 The MITRE Corporation. This work is reproduced and distributed with the permission of The MITRE Corporation.
- Certification badge images belong to their issuing organizations.
