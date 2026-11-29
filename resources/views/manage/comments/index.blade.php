@extends('layout.admin')

@section('title', 'Comments')

@section('content')
    <x-admin.topbar section="Blog" title="Comments" />

    <div class="admin-content">
        <x-flash />

        <div class="panel">
            <x-admin.toolbar
                :action="route('manage.comments.index')"
                :filters="$filters"
                :status="$status"
                :tabs="[
                    'pending' => ['label' => 'Pending', 'count' => $counts['pending'], 'url' => route('manage.comments.index')],
                    'approved' => ['label' => 'Approved', 'count' => $counts['approved'], 'url' => route('manage.comments.index', ['status' => 'approved'])],
                    'trash' => ['label' => 'Trash', 'count' => $counts['trash'], 'url' => route('manage.comments.index', ['status' => 'trash'])],
                ]"
                :sorts="\App\Http\Controllers\Manage\CommentController::SORT_OPTIONS"
                id="comments"
                placeholder="Search name, comment, or article"
            />

            @if ($status === 'pending')
                <p class="small text-body-secondary mb-0 px-3 pt-3">New comments appear on the article only after you approve them. Comments of articles in the trash are not listed.</p>
            @elseif ($status === 'trash')
                <p class="small text-body-secondary mb-0 px-3 pt-3">Comments in the trash are deleted permanently {{ \App\Models\BlogComment::TRASH_DAYS }} days after they were moved here. A restored comment goes back to Pending or Approved.</p>
            @endif

            @if ($comments->isEmpty())
                <div class="panel-body">
                    <p class="text-body-secondary mb-0">
                        @if ($comments->total() > 0)
                            This page is empty. <a href="{{ $comments->url(1) }}">Go to the first page</a>.
                        @elseif ($filters['search'] !== '')
                            No comments match “{{ $filters['search'] }}”.
                        @elseif ($status === 'pending')
                            No comments are waiting for review.
                        @elseif ($status === 'trash')
                            The trash is empty.
                        @else
                            No approved comments yet.
                        @endif
                    </p>
                </div>
            @else
                <div class="table-responsive">
                    <table class="table admin-table">
                        <thead>
                            <tr>
                                <th scope="col">Comment</th>
                                <th scope="col" class="cell-hide-sm">Article</th>
                                <th scope="col">{{ $status === 'trash' ? 'Moved to trash' : 'Received' }}</th>
                                <th scope="col" class="cell-hide-sm">Status</th>
                                <th scope="col"><span class="visually-hidden">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($comments as $comment)
                                <tr>
                                    <td>
                                        <span class="title">{{ $comment->author_name }}</span>
                                        {{-- Escaped plain text with line breaks kept, the same as on the article. --}}
                                        <div class="comment-body mt-1">{{ $comment->content }}</div>
                                    </td>
                                    <td class="cell-hide-sm"><a href="{{ route('blog.show', $comment->blog->slug) }}#comments" target="_blank" rel="noopener noreferrer">{{ $comment->blog->title }}<span class="visually-hidden"> (opens in new tab)</span></a></td>
                                    @if ($status === 'trash')
                                        <td class="cell-extra">
                                            <time class="num" datetime="{{ $comment->deleted_at->toIso8601String() }}">{{ $comment->deleted_at->format('j M Y, H:i') }}</time>
                                            <div class="sub">Deleted permanently on {{ $comment->prunes_on->format('j M Y') }}</div>
                                        </td>
                                    @else
                                        <td class="cell-extra"><time class="num" datetime="{{ $comment->created_at->toIso8601String() }}">{{ $comment->created_at->format('j M Y, H:i') }}</time></td>
                                    @endif
                                    <td class="cell-hide-sm">
                                        @if ($comment->approved_at)
                                            <span class="status status-approved">Approved</span>
                                        @else
                                            <span class="status status-pending">Pending</span>
                                        @endif
                                    </td>
                                    <td class="cell-actions text-end">
                                        <div class="row-actions">
                                            @if ($status === 'trash')
                                                <form method="POST" action="{{ route('manage.comments.restore', $comment->id) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button class="btn btn-sm btn-outline-dark" type="submit">Restore<span class="visually-hidden"> comment by {{ $comment->author_name }}</span></button>
                                                </form>
                                            @elseif ($status === 'pending')
                                                <form method="POST" action="{{ route('manage.comments.approve', $comment->id) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button class="btn btn-sm btn-dark" type="submit">Approve<span class="visually-hidden"> comment by {{ $comment->author_name }}</span></button>
                                                </form>
                                            @endif
                                            <div class="dropdown">
                                                <button class="icon-btn" type="button" data-bs-toggle="dropdown" data-bs-popper-config='{"strategy":"fixed"}' aria-expanded="false" aria-label="More actions for the comment by {{ $comment->author_name }}"><i class="bi bi-three-dots" aria-hidden="true"></i></button>
                                                <ul class="dropdown-menu dropdown-menu-end">
                                                    @if ($status === 'trash')
                                                        <li><button class="dropdown-item text-danger" type="button" data-bs-toggle="modal" data-bs-target="#force-delete-{{ $comment->id }}"><i class="bi bi-x-octagon me-2" aria-hidden="true"></i>Delete permanently</button></li>
                                                    @else
                                                        <li><button class="dropdown-item text-danger" type="button" data-bs-toggle="modal" data-bs-target="#trash-{{ $comment->id }}"><i class="bi bi-trash3 me-2" aria-hidden="true"></i>Move to trash</button></li>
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

                {{-- One confirmation per row, placed at the end of the page by @stack('modals') in layout.admin. --}}
                @push('modals')
                    @foreach ($comments as $comment)
                        @if ($status === 'trash')
                            <x-admin.confirm-modal :id="'force-delete-'.$comment->id" title="Delete permanently?" :action="route('manage.comments.force-destroy', $comment->id)" method="DELETE" confirm="Delete permanently">
                                The comment by {{ $comment->author_name }} is removed. This cannot be undone.
                            </x-admin.confirm-modal>
                        @else
                            <x-admin.confirm-modal :id="'trash-'.$comment->id" title="Move to trash?" :action="route('manage.comments.destroy', $comment->id)" method="DELETE" confirm="Move to trash">
                                The comment by {{ $comment->author_name }}{{ $comment->approved_at ? ' disappears from the article.' : ' leaves the review list.' }} You can restore it from the trash for {{ \App\Models\BlogComment::TRASH_DAYS }} days.
                            </x-admin.confirm-modal>
                        @endif
                    @endforeach
                @endpush

                @if ($comments->hasPages())
                    <div class="panel-footer">{{ $comments->links() }}</div>
                @endif
            @endif
        </div>
    </div>
@endsection
