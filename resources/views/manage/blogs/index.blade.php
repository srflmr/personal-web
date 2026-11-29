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

            @if ($status === 'trash')
                <p class="small text-body-secondary mb-0 px-3 pt-3">Articles in the trash are hidden from the public site. They are deleted permanently, with their sources, comments, and cover images, {{ \App\Models\Blog::TRASH_DAYS }} days after they were moved here.</p>
            @endif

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
                                        <td>
                                            <span class="title">{{ $article->title }}</span>
                                            <div class="sub">Deleted permanently on {{ $article->prunes_on->format('j M Y') }}</div>
                                        </td>
                                        <td class="cell-extra"><time class="num" datetime="{{ $article->deleted_at->toIso8601String() }}">{{ $article->deleted_at->format('j M Y, H:i') }}</time></td>
                                        <td class="cell-actions text-end">
                                            <div class="row-actions">
                                                <form method="POST" action="{{ route('manage.blogs.restore', $article->id) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button class="btn btn-sm btn-outline-dark" type="submit">Restore<span class="visually-hidden"> {{ $article->title }}</span></button>
                                                </form>
                                                <div class="dropdown">
                                                    <button class="icon-btn" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="More actions for {{ $article->title }}"><i class="bi bi-three-dots" aria-hidden="true"></i></button>
                                                    <ul class="dropdown-menu dropdown-menu-end">
                                                        <li><button class="dropdown-item text-danger" type="button" data-bs-toggle="modal" data-bs-target="#force-delete-{{ $article->id }}"><i class="bi bi-x-octagon me-2" aria-hidden="true"></i>Delete permanently</button></li>
                                                    </ul>
                                                </div>
                                            </div>
                                        </td>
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
                                                        <li><button class="dropdown-item text-danger" type="button" data-bs-toggle="modal" data-bs-target="#trash-{{ $article->id }}"><i class="bi bi-trash3 me-2" aria-hidden="true"></i>Move to trash</button></li>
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

                {{-- One confirmation per row, placed at the end of the page by @stack('modals') in layout.admin. --}}
                @push('modals')
                    @foreach ($articles as $article)
                        @if ($status === 'trash')
                            <x-admin.confirm-modal :id="'force-delete-'.$article->id" title="Delete permanently?" :action="route('manage.blogs.force-destroy', $article->id)" method="DELETE" confirm="Delete permanently">
                                “{{ $article->title }}”, its sources and comments{{ $article->image ? ', and its cover image are' : ' are' }} removed. This cannot be undone.
                            </x-admin.confirm-modal>
                        @else
                            <x-admin.confirm-modal :id="'trash-'.$article->id" title="Move to trash?" :action="route('manage.blogs.destroy', $article->id)" method="DELETE" confirm="Move to trash">
                                “{{ $article->title }}” and its comments disappear from the public site. You can restore it from the trash for {{ \App\Models\Blog::TRASH_DAYS }} days.
                            </x-admin.confirm-modal>
                        @endif
                    @endforeach
                @endpush

                @if ($articles->hasPages())
                    <div class="panel-footer">{{ $articles->links() }}</div>
                @endif
            @endif
        </div>
    </div>
@endsection
