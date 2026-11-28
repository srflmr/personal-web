@extends('layout.admin')

@section('title', 'Projects')

@section('content')
    <x-admin.topbar section="Portfolio" title="Projects" />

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
                    <table class="table table-hover admin-table">
                        <thead>
                            <tr>
                                <th scope="col"><span class="visually-hidden">Image</span></th>
                                <th scope="col">Title</th>
                                <th scope="col" class="cell-hide-sm">Technologies</th>
                                <th scope="col">Published</th>
                                <th scope="col"><span class="visually-hidden">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($projects as $project)
                                <tr>
                                    <td class="cell-thumb"><img class="admin-thumb" src="{{ $project->image_url }}" alt="" width="56" height="32" loading="lazy"></td>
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
                                        @unless ($project->trashed())
                                            <a class="btn btn-sm btn-outline-dark" href="{{ route('portfolio.show', $project->slug) }}" target="_blank" rel="noopener noreferrer">View<span class="visually-hidden"> {{ $project->title }} on the site (opens in new tab)</span></a>
                                        @endunless
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($projects->hasPages())
                    <div class="panel-footer">{{ $projects->links() }}</div>
                @endif
            @endif
        </div>
    </div>
@endsection
