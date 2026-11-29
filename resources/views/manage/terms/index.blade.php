@extends('layout.admin')

{{-- One screen for Portfolio › Technologies and Blog › Categories. The controller passes the labels and the route names. --}}
@section('title', $title)

@section('content')
    <x-admin.topbar :section="$section" :title="$title" />

    <div class="admin-content">
        <x-flash />

        <div class="row g-3 align-items-start">
            <div class="col-xl-8">
                <div class="panel">
                    @if ($terms->isEmpty())
                        <div class="panel-body">
                            <p class="text-body-secondary mb-0">No {{ Str::plural($singular) }} yet.</p>
                        </div>
                    @else
                        <div class="table-responsive">
                            <table class="table admin-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Name</th>
                                        <th scope="col">Used by</th>
                                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($terms as $term)
                                        <tr>
                                            <td><span class="title">{{ $term->name }}</span></td>
                                            <td class="cell-extra"><span class="num">{{ $term->{$countColumn} }} {{ Str::plural($usedBy, $term->{$countColumn}) }}</span></td>
                                            <td class="cell-actions text-end">
                                                <div class="row-actions">
                                                    <button class="btn btn-sm btn-outline-dark" type="button" data-bs-toggle="modal" data-bs-target="#rename-{{ $term->id }}">Rename<span class="visually-hidden"> {{ $term->name }}</span></button>
                                                    <div class="dropdown">
                                                        <button class="icon-btn" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="More actions for {{ $term->name }}"><i class="bi bi-three-dots" aria-hidden="true"></i></button>
                                                        <ul class="dropdown-menu dropdown-menu-end">
                                                            @if ($term->{$countColumn} > 0)
                                                                <li><span class="dropdown-item-text small text-body-secondary">In use, cannot be deleted</span></li>
                                                            @else
                                                                <li><button class="dropdown-item text-danger" type="button" data-bs-toggle="modal" data-bs-target="#delete-{{ $term->id }}"><i class="bi bi-trash3 me-2" aria-hidden="true"></i>Delete</button></li>
                                                            @endif
                                                        </ul>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Below 1200 px the add form comes first, so it (and its error message) is in view without scrolling past the list. --}}
            <div class="col-xl-4 order-first order-xl-last">
                <section class="panel" aria-labelledby="add-heading">
                    <div class="panel-header"><h2 id="add-heading">Add {{ $singular }}</h2></div>
                    <form class="panel-body" method="POST" action="{{ route($routes.'.store') }}" novalidate>
                        @csrf
                        <x-form.input name="name" label="Name" maxlength="50" :placeholder="$placeholder" required />
                        <div><button class="btn btn-dark" type="submit">Add</button></div>
                    </form>
                </section>
            </div>
        </div>
    </div>

    {{-- One dialog per row, placed at the end of the page by @stack('modals') in layout.admin. --}}
    @push('modals')
        @foreach ($terms as $term)
            <x-admin.rename-modal :id="'rename-'.$term->id" :title="'Rename “'.$term->name.'”'" :action="route($routes.'.update', $term->id)" :value="$term->name" />
            @if ($term->{$countColumn} === 0)
                <x-admin.confirm-modal :id="'delete-'.$term->id" :title="'Delete “'.$term->name.'”?'" :action="route($routes.'.destroy', $term->id)" method="DELETE" confirm="Delete">
                    No {{ Str::plural($usedBy) }} use it. This cannot be undone.
                </x-admin.confirm-modal>
            @endif
        @endforeach
    @endpush
@endsection
