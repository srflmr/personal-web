@extends('layout.admin')

@section('title', 'Articles')

@section('content')
    <x-admin.topbar section="Blog" title="Articles">
        <a class="btn btn-dark" href="{{ route('manage.blogs.create') }}"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>New article</a>
    </x-admin.topbar>

    <div class="admin-content">
        <x-flash />

        <div class="panel">
            <x-admin.toolbar
                :action="route('manage.blogs.index')"
                :filters="$filters"
                :status="$status"
                :tabs="[
                    'active' => ['label' => 'Active', 'count' => $counts['active'], 'url' => route('manage.blogs.index')],
                    'trash' => ['label' => 'Trash', 'count' => $counts['trash'], 'url' => route('manage.blogs.index', ['status' => 'trash'])],
                ]"
                id="articles"
                placeholder="Search title, content, or category"
            />

            @if ($articles->isEmpty())
                <div class="panel-body">
                    <p class="text-body-secondary mb-0">
                        @if ($articles->total() > 0)
                            This page is empty. <a href="{{ $articles->url(1) }}">Go to the first page</a>.
                        @elseif ($filters['search'] !== '')
                            No articles match “{{ $filters['search'] }}”.
                        @elseif ($status === 'trash')
                            The trash is empty.
                        @else
                            No articles yet.
                        @endif
                    </p>
                </div>
            @else
                <div class="table-responsive">
                    <table @class(['table', 'admin-table', 'table-hover' => $status === 'active'])>
                        <thead>
                            <tr>
                                <th scope="col"><span class="visually-hidden">Cover</span></th>
                                <th scope="col">Title</th>
                                @if ($status === 'trash')
                                    <th scope="col">Moved to trash</th>
                                @else
                                    <th scope="col" class="cell-hide-sm">Category</th>
                                    <th scope="col" class="cell-hide-sm">Comments</th>
                                    <th scope="col">Published</th>
                                @endif
                                <th scope="col"><span class="visually-hidden">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($articles as $article)
                                <tr>
                                    <td class="cell-thumb"><img class="admin-thumb" src="{{ $article->image_url }}" alt="" width="56" height="32" loading="lazy"></td>
                                    @if ($status === 'trash')
                                        <td><span class="title">{{ $article->title }}</span></td>
                                        <td class="cell-extra"><time class="num" datetime="{{ $article->deleted_at->toIso8601String() }}">{{ $article->deleted_at->format('j M Y, H:i') }}</time></td>
                                        <td class="cell-actions"></td>
                                    @else
                                        <td><span class="title">{{ $article->title }}</span></td>
                                        <td class="cell-hide-sm"><span class="sub">{{ $article->category->name }}</span></td>
                                        <td class="cell-hide-sm"><span class="num">{{ $article->comments_count }}</span></td>
                                        <td class="cell-extra"><time class="num" datetime="{{ $article->published_at->toDateString() }}">{{ $article->published_at->format('j M Y') }}</time></td>
                                        <td class="cell-actions text-end">
                                            <div class="row-actions">
                                                <a class="btn btn-sm btn-outline-dark" href="{{ route('manage.blogs.edit', $article->id) }}">Edit<span class="visually-hidden"> {{ $article->title }}</span></a>
                                                <div class="dropdown">
                                                    <button class="icon-btn" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="More actions for {{ $article->title }}"><i class="bi bi-three-dots" aria-hidden="true"></i></button>
                                                    <ul class="dropdown-menu dropdown-menu-end">
                                                        <li><a class="dropdown-item" href="{{ route('blog.show', $article->slug) }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-right me-2" aria-hidden="true"></i>View on site<span class="visually-hidden"> (opens in new tab)</span></a></li>
                                                    </ul>
                                                </div>
                                            </div>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($articles->hasPages())
                    <div class="panel-footer">{{ $articles->links() }}</div>
                @endif
            @endif
        </div>
    </div>
@endsection
