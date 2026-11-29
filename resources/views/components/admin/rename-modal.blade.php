@props(['id', 'title', 'action', 'value'])

{{-- Rename dialog with one field. Opened by a button with data-bs-toggle="modal" and data-bs-target; no inline JavaScript. --}}
<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content panel">
            <form class="panel-body" method="POST" action="{{ $action }}">
                @csrf
                @method('PUT')
                <h2 class="h5 fw-bold mb-0" id="{{ $id }}-title">{{ $title }}</h2>
                <div>
                    <label class="form-label" for="{{ $id }}-name">New name</label>
                    <input class="form-control" id="{{ $id }}-name" name="rename_name" value="{{ $value }}" maxlength="50" required>
                </div>
                <div class="d-flex flex-wrap justify-content-end gap-2">
                    <button class="btn btn-outline-dark" type="button" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-dark" type="submit">Save</button>
                </div>
            </form>
        </div>
    </div>
</div>
