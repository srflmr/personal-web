@props(['id', 'title', 'action', 'method', 'confirm'])

{{-- Confirmation for a destructive action. Opened by a button with data-bs-toggle="modal" and data-bs-target, so no inline JavaScript is needed. --}}
<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content panel">
            <form class="panel-body" method="POST" action="{{ $action }}">
                @csrf
                @method($method)
                <h2 class="h5 fw-bold mb-0" id="{{ $id }}-title">{{ $title }}</h2>
                <p class="text-body-secondary mb-0">{{ $slot }}</p>
                <div class="d-flex flex-wrap justify-content-end gap-2">
                    <button class="btn btn-outline-dark" type="button" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-danger" type="submit">{{ $confirm }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
