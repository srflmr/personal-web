@extends('layout.admin')

{{-- One form for writing ($article is new) and editing ($article exists). --}}
@section('title', $article->exists ? 'Edit article' : 'Write article')

{{-- The editor is loaded only on this page. Pinned version with Subresource Integrity; update the hash together with the version. --}}
@push('styles')
    <link href="https://cdn.jsdelivr.net/npm/easymde@2.21.0/dist/easymde.min.css" rel="stylesheet" integrity="sha384-ZoLYv3S+AsZX+zhbN1D1+WPpc8f+DmLfxfgw+qn0Nq8wJPOYQQXEW5ZrRhcGozlG" crossorigin="anonymous">
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/easymde@2.21.0/dist/easymde.min.js" integrity="sha384-mTM6vzy+/UiHrMBClNGViM9qEv0/26iCGqpJKhSzdnjrxbKjO3vkT62ujXQ8B5iv" crossorigin="anonymous"></script>
    <x-code-highlight />
    <script src="{{ asset('js/article-editor.js') }}"></script>
@endpush

@section('content')
    <x-admin.topbar :section="$article->exists ? 'Blog / Articles / Edit' : 'Blog'" :title="$article->exists ? $article->title : 'New article'">
        @if ($article->exists)
            <a class="btn btn-outline-dark" href="{{ route('blog.show', $article->slug) }}" target="_blank" rel="noopener noreferrer">View on site<i class="bi bi-box-arrow-up-right ms-2" aria-hidden="true"></i><span class="visually-hidden"> (opens in new tab)</span></a>
        @endif
    </x-admin.topbar>

    {{-- multipart/form-data is needed to send the cover image. novalidate: the server checks every field and shows all errors at once. --}}
    <form method="POST" action="{{ $article->exists ? route('manage.blogs.update', $article->id) : route('manage.blogs.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        @if ($article->exists)
            @method('PUT')
        @endif

        <div class="admin-content">
            <x-flash />
            <x-admin.error-summary />

            <div class="row g-3 align-items-start">
                <div class="col-xl-8 d-flex flex-column gap-3">
                    <section class="panel" aria-labelledby="general-heading">
                        <div class="panel-header"><h2 id="general-heading">General</h2></div>
                        <div class="panel-body">
                            <x-form.input name="title" label="Title" :value="$article->title" maxlength="150" required :help="$article->exists ? null : 'The URL is created from the title, for example /blog/what-the-article-is-about.'" />

                            @if ($article->exists)
                                <div>
                                    <label class="form-label" for="slug">URL</label>
                                    <div class="input-group">
                                        <span class="input-group-text">/blog/</span>
                                        <input class="form-control" id="slug" value="{{ $article->slug }}" readonly aria-describedby="slug-help">
                                    </div>
                                    <div class="form-text" id="slug-help">Set from the title when the article was added. It stays the same so shared links keep working.</div>
                                </div>
                            @endif

                            <x-form.textarea name="excerpt" label="Summary" :value="$article->excerpt" rows="2" maxlength="300" help="Shown on cards and under the title. Up to 300 characters." required />
                            {{-- article-editor.js turns this into the Markdown editor; without JavaScript it stays a plain textarea. --}}
                            <x-form.textarea name="content" label="Content" :value="$article->content" rows="14" maxlength="50000" class="font-monospace" :data-preview-url="route('manage.blogs.preview')" help="Markdown, up to 50,000 characters. Preview shows the article exactly as visitors will see it: raw HTML is removed and code blocks are highlighted. Images inside the text are not shown; use the cover image. Previewing also keeps you signed in." required />
                        </div>
                    </section>

                    {{-- tabindex="-1" lets the error summary link move focus here. --}}
                    <section class="panel" id="sources" tabindex="-1" aria-labelledby="sources-heading">
                        <div class="panel-header"><h2 id="sources-heading">Sources</h2><span class="small text-body-secondary">Up to 5. Empty rows are ignored.</span></div>
                        <div class="panel-body">
                            @foreach ($sources as $index => $source)
                                <div class="row g-2">
                                    <div class="col-md-5">
                                        <label class="form-label small mb-1" for="sources-{{ $index }}-title">Source {{ $index + 1 }} title</label>
                                        <input @class(['form-control', 'is-invalid' => $errors->has("sources.{$index}.title") || $errors->has("sources.{$index}")]) id="sources-{{ $index }}-title" name="sources[{{ $index }}][title]" value="{{ $source['title'] }}" maxlength="150" @error("sources.{$index}.title") aria-describedby="sources-{{ $index }}-title-error" aria-invalid="true" @enderror>
                                        @error("sources.{$index}.title")
                                            <div class="invalid-feedback" id="sources-{{ $index }}-title-error">{{ $message }}</div>
                                        @enderror
                                        @error("sources.{$index}")
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </div>
                                    <div class="col-md-7">
                                        <label class="form-label small mb-1" for="sources-{{ $index }}-url">Source {{ $index + 1 }} URL</label>
                                        <input @class(['form-control', 'is-invalid' => $errors->has("sources.{$index}.url")]) id="sources-{{ $index }}-url" name="sources[{{ $index }}][url]" type="url" value="{{ $source['url'] }}" maxlength="2048" placeholder="https://" @error("sources.{$index}.url") aria-describedby="sources-{{ $index }}-url-error" aria-invalid="true" @enderror>
                                        @error("sources.{$index}.url")
                                            <div class="invalid-feedback" id="sources-{{ $index }}-url-error">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            @endforeach
                            @error('sources')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                    </section>
                </div>

                <div class="col-xl-4 d-flex flex-column gap-3">
                    <section class="panel" aria-labelledby="details-heading">
                        <div class="panel-header"><h2 id="details-heading">Details</h2></div>
                        <div class="panel-body">
                            <x-form.select name="category_id" label="Category" :options="$categories" :value="$article->category_id" placeholder="Choose a category" required />
                            <x-form.input type="date" name="published_at" label="Published on" :value="$article->published_at?->toDateString()" :max="today()->toDateString()" help="Today or earlier." required />
                        </div>
                    </section>

                    <section class="panel" aria-labelledby="image-heading">
                        <div class="panel-header"><h2 id="image-heading">Cover image</h2></div>
                        <div class="panel-body">
                            @if ($article->image)
                                <div class="image-preview">
                                    <img src="{{ $article->image_url }}" alt="Current cover image" width="160" height="90">
                                    <div class="form-check">
                                        <input class="form-check-input" id="remove_image" name="remove_image" type="checkbox" value="1" @checked(old('remove_image'))>
                                        <label class="form-check-label" for="remove_image">Remove current cover</label>
                                    </div>
                                </div>
                            @endif

                            <x-form.input
                                type="file"
                                name="image"
                                :label="$article->image ? 'Replace cover' : 'Upload'"
                                :optional="! $article->image"
                                accept="image/jpeg,image/png,image/webp"
                                :help="'JPG, PNG, or WebP, up to 5 MB and 6000 × 6000 px. Saved as WebP without photo metadata such as location. Without a cover, the category illustration is shown.'.($article->image ? ' Leave empty to keep the current cover.' : '')"
                            />
                        </div>
                    </section>
                </div>
            </div>
        </div>

        {{-- Stays at the bottom of the screen, so Save is always within reach on a long form. --}}
        <div class="form-actions">
            @if ($article->exists)
                <span class="hint">Last updated <time datetime="{{ $article->updated_at?->toIso8601String() }}">{{ $article->updated_at?->format('j M Y, H:i') }}</time></span>
            @endif
            <a class="btn btn-outline-dark" href="{{ route('manage.blogs.index') }}">Cancel</a>
            <button class="btn btn-dark" type="submit">{{ $article->exists ? 'Save changes' : 'Publish article' }}</button>
        </div>
    </form>
@endsection
