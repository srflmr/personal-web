@extends('layout.admin')

@section('title', 'Projects')

@section('content')
    <x-admin.topbar section="Portfolio" title="Projects">
        <a class="btn btn-dark" href="{{ route('manage.portfolios.create') }}"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>New project</a>
    </x-admin.topbar>

    <div class="admin-content">
        <x-flash />

        <div class="panel">
            <x-admin.toolbar
                :action="route('manage.portfolios.index')"
                :filters="$filters"
                :status="$status"
                :tabs="[
                    'active' => ['label' => 'Active', 'count' => $counts['active'], 'url' => route('manage.portfolios.index')],
                    'trash' => ['label' => 'Trash', 'count' => $counts['trash'], 'url' => route('manage.portfolios.index', ['status' => 'trash'])],
                ]"
                id="projects"
                placeholder="Search title, description, or technology"
            />

            @if ($status === 'trash')
                <p class="small text-body-secondary mb-0 px-3 pt-3">Projects in the trash are hidden from the public site. They are deleted permanently, with their images, {{ \App\Models\Portfolio::TRASH_DAYS }} days after they were moved here.</p>
            @endif

            @if ($projects->isEmpty())
                <div class="panel-body">
                    <p class="text-body-secondary mb-0">
                        @if ($projects->total() > 0)
                            This page is empty. <a href="{{ $projects->url(1) }}">Go to the first page</a>.
                        @elseif ($filters['search'] !== '')
                            No projects match “{{ $filters['search'] }}”.
                        @elseif ($status === 'trash')
                            The trash is empty.
                        @else
                            No projects yet.
                        @endif
                    </p>
                </div>
            @else
                <div class="table-responsive">
                    <table @class(['table', 'admin-table', 'table-hover' => $status === 'active'])>
                        <thead>
                            <tr>
                                <th scope="col"><span class="visually-hidden">Image</span></th>
                                <th scope="col">Title</th>
                                @if ($status === 'trash')
                                    <th scope="col">Moved to trash</th>
                                @else
                                    <th scope="col" class="cell-hide-sm">Technologies</th>
                                    <th scope="col">Published</th>
                                @endif
                                <th scope="col"><span class="visually-hidden">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($projects as $project)
                                <tr>
                                    <td class="cell-thumb"><img class="admin-thumb" src="{{ $project->image_url }}" alt="" width="56" height="32" loading="lazy"></td>
                                    @if ($status === 'trash')
                                        <td>
                                            <span class="title">{{ $project->title }}</span>
                                            <div class="sub">Deleted permanently on {{ $project->prunes_on->format('j M Y') }}</div>
                                        </td>
                                        <td class="cell-extra"><time class="num" datetime="{{ $project->deleted_at->toIso8601String() }}">{{ $project->deleted_at->format('j M Y, H:i') }}</time></td>
                                        <td class="cell-actions text-end">
                                            <div class="row-actions">
                                                <form method="POST" action="{{ route('manage.portfolios.restore', $project->id) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button class="btn btn-sm btn-outline-dark" type="submit">Restore<span class="visually-hidden"> {{ $project->title }}</span></button>
                                                </form>
                                                <div class="dropdown">
                                                    <button class="icon-btn" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="More actions for {{ $project->title }}"><i class="bi bi-three-dots" aria-hidden="true"></i></button>
                                                    <ul class="dropdown-menu dropdown-menu-end">
                                                        <li><button class="dropdown-item text-danger" type="button" data-bs-toggle="modal" data-bs-target="#force-delete-{{ $project->id }}"><i class="bi bi-x-octagon me-2" aria-hidden="true"></i>Delete permanently</button></li>
                                                    </ul>
                                                </div>
                                            </div>
                                        </td>
                                    @else
                                        <td>
                                            <span class="title">{{ $project->title }}</span>
                                            @if ($project->context)
                                                <div class="sub">{{ $project->context }}</div>
                                            @endif
                                        </td>
                                        <td class="cell-hide-sm">
                                            <span class="sub">
                                                {{ $project->technologies->take(3)->pluck('name')->implode(', ') }}
                                                @if ($project->technologies->count() > 3)
                                                    +{{ $project->technologies->count() - 3 }}
                                                @endif
                                            </span>
                                        </td>
                                        <td class="cell-extra"><time class="num" datetime="{{ $project->published_at->toDateString() }}">{{ $project->published_at->format('j M Y') }}</time></td>
                                        <td class="cell-actions text-end">
                                            <div class="row-actions">
                                                <a class="btn btn-sm btn-outline-dark" href="{{ route('manage.portfolios.edit', $project->id) }}">Edit<span class="visually-hidden"> {{ $project->title }}</span></a>
                                                <div class="dropdown">
                                                    <button class="icon-btn" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="More actions for {{ $project->title }}"><i class="bi bi-three-dots" aria-hidden="true"></i></button>
                                                    <ul class="dropdown-menu dropdown-menu-end">
                                                        <li><a class="dropdown-item" href="{{ route('portfolio.show', $project->slug) }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-box-arrow-up-right me-2" aria-hidden="true"></i>View on site<span class="visually-hidden"> (opens in new tab)</span></a></li>
                                                        <li><button class="dropdown-item text-danger" type="button" data-bs-toggle="modal" data-bs-target="#trash-{{ $project->id }}"><i class="bi bi-trash3 me-2" aria-hidden="true"></i>Move to trash</button></li>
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
                    @foreach ($projects as $project)
                        @if ($status === 'trash')
                            <x-admin.confirm-modal :id="'force-delete-'.$project->id" title="Delete permanently?" :action="route('manage.portfolios.force-destroy', $project->id)" method="DELETE" confirm="Delete permanently">
                                “{{ $project->title }}”{{ $project->image ? ', its technology links, and its image file are' : ' and its technology links are' }} removed. This cannot be undone.
                            </x-admin.confirm-modal>
                        @else
                            <x-admin.confirm-modal :id="'trash-'.$project->id" title="Move to trash?" :action="route('manage.portfolios.destroy', $project->id)" method="DELETE" confirm="Move to trash">
                                “{{ $project->title }}” disappears from the public site. You can restore it from the trash for {{ \App\Models\Portfolio::TRASH_DAYS }} days.
                            </x-admin.confirm-modal>
                        @endif
                    @endforeach
                @endpush

                @if ($projects->hasPages())
                    <div class="panel-footer">{{ $projects->links() }}</div>
                @endif
            @endif
        </div>
    </div>
@endsection
