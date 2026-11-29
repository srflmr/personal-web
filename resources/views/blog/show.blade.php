@extends('layout.default')

@section('title', $blog->title . ' | ' . config('site.name'))

@section('content')
    <section class="tile tile-dark d-flex flex-column gap-3">
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb meta mb-0">
                <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                <li class="breadcrumb-item"><a href="{{ route('blog.index') }}">Blog</a></li>
                <li class="breadcrumb-item active text-body" aria-current="page">{{ $blog->category->name }}</li>
            </ol>
        </nav>

        <h1 class="page-title mb-0">{{ $blog->title }}</h1>
        <p class="lead-text mb-0">{{ $blog->excerpt }}</p>
    </section>

    <div class="row g-tiles align-items-start">
        <div class="col-lg-8 stack">
            <article class="tile article-body-tile">
                {{-- Decorative cover or category illustration, so the alt text is empty. --}}
                <img class="tile-image mb-4" src="{{ $blog->image_url }}" alt="" width="640" height="360">

                <div class="article-body">
                    {{-- Safe to print unescaped: Blog::renderMarkdown() strips raw HTML and unsafe links. --}}
                    {!! $blog->content_html !!}
                </div>
            </article>

            <section class="tile" aria-labelledby="comments-heading">
                <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2 mb-3">
                    <h2 class="tile-label" id="comments-heading">Comments</h2>
                    <p class="meta mb-0">{{ $comments->count() }} {{ Str::plural('comment', $comments->count()) }}</p>
                </div>

                @forelse ($comments as $comment)
                    <article class="comment">
                        <p class="meta mb-0">
                            <span class="fw-semibold text-body">{{ $comment->author_name }}</span>
                            &middot; <time datetime="{{ $comment->created_at->toIso8601String() }}">{{ $comment->created_at->format('j M Y') }}</time>
                        </p>
                        {{-- Plain text: escaped, line breaks kept by CSS, links not clickable. --}}
                        <p class="comment-body">{{ $comment->content }}</p>
                    </article>
                @empty
                    <p class="text-body-secondary mb-0">No comments yet.</p>
                @endforelse
            </section>

            {{-- tabindex="-1" so the page can jump here after sending, with the message or the errors in view. --}}
            <section class="tile" id="comment-form" tabindex="-1" aria-labelledby="comment-form-heading">
                <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2 mb-3">
                    <h2 class="tile-label" id="comment-form-heading">Leave a comment</h2>
                </div>

                <x-flash />
                @error('website')
                    <div class="flash flash-error mb-3" role="alert"><i class="bi bi-exclamation-circle" aria-hidden="true"></i><div>{{ $message }}</div></div>
                @enderror

                <form class="stack" method="POST" action="{{ route('blog.comments.store', $blog->slug) }}" novalidate>
                    @csrf
                    <x-form.input name="author_name" label="Name" maxlength="80" autocomplete="name" required />
                    <x-form.textarea name="content" label="Comment" rows="4" maxlength="1000" help="Plain text, up to 1,000 characters. Links are not clickable. Comments are reviewed before they appear." required />

                    {{-- Honeypot: moved off screen and hidden from screen readers and the Tab key. People leave it empty; bots that fill every field are rejected. --}}
                    <div class="hp-field" aria-hidden="true">
                        <label for="website">Website</label>
                        <input id="website" name="website" type="text" tabindex="-1" autocomplete="off">
                    </div>

                    <div><button class="btn btn-dark" type="submit">Post comment</button></div>
                </form>
            </section>
        </div>

        <aside class="col-lg-4 stack">
            <section class="tile tile-sm">
                <x-section-heading title="Article" />

                <dl class="mb-0">
                    <div class="d-flex justify-content-between gap-3 py-2 border-top">
                        <dt class="fw-normal text-body-secondary">Category</dt>
                        <dd class="fw-medium mb-0">{{ $blog->category->name }}</dd>
                    </div>
                    <div class="d-flex justify-content-between gap-3 py-2 border-top">
                        <dt class="fw-normal text-body-secondary">Published</dt>
                        <dd class="meta text-body mb-0"><time datetime="{{ $blog->published_at->toDateString() }}">{{ $blog->published_at->format('j M Y') }}</time></dd>
                    </div>
                    <div class="d-flex justify-content-between gap-3 py-2 border-top">
                        <dt class="fw-normal text-body-secondary">Reading time</dt>
                        <dd class="meta text-body mb-0">{{ $blog->reading_minutes }} min</dd>
                    </div>
                    <div class="d-flex justify-content-between gap-3 py-2 border-top">
                        <dt class="fw-normal text-body-secondary">Comments</dt>
                        <dd class="meta text-body mb-0">{{ $comments->count() }}</dd>
                    </div>
                </dl>
            </section>

            @if ($blog->sources->isNotEmpty())
                <section class="tile tile-sm tile-accent">
                    <x-section-heading title="Sources" />

                    <ol class="ps-3 mb-0 d-flex flex-column gap-2">
                        @foreach ($blog->sources as $source)
                            <li><a href="{{ $source->url }}" target="_blank" rel="noopener noreferrer">{{ $source->title }}<span class="visually-hidden"> (opens in new tab)</span></a></li>
                        @endforeach
                    </ol>
                </section>
            @endif
        </aside>
    </div>

    @if ($otherBlogs->isNotEmpty())
        <section class="pt-3">
            <div class="d-flex flex-wrap align-items-baseline justify-content-between gap-2 px-2 mb-3">
                <h2 class="tile-label">More articles</h2>
                <a class="fw-semibold" href="{{ route('blog.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i> Back to blog</a>
            </div>

            <div class="row row-cols-1 row-cols-md-2 g-tiles">
                @foreach ($otherBlogs as $other)
                    <div class="col">
                        <x-blog-card :blog="$other" />
                    </div>
                @endforeach
            </div>
        </section>
    @endif
@endsection

@push('scripts')
    <x-code-highlight />
@endpush
