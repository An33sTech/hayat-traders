@props(['id', 'title', 'confirmLabel', 'reasonName', 'action' => null, 'reference' => null, 'minlength' => null, 'maxlength' => 1000])

<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-labelledby="{{ $id }}Title" aria-describedby="{{ $id }}Impact"
    aria-hidden="true" data-reason-dialog>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form method="POST" class="modal-content" @if ($action) action="{{ $action }}" @else data-record-action @endif>
            @csrf
            @include('components.financial-operation-key')
            <div class="modal-header">
                <h2 class="modal-title h5" id="{{ $id }}Title">{{ $title }}<span data-record-reference>{{ $reference ? ' · '.$reference : '' }}</span></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning small" id="{{ $id }}Impact">{{ $slot }}</div>
                <label for="{{ $id }}Reason" class="form-label">Reason</label>
                <textarea id="{{ $id }}Reason" name="{{ $reasonName }}" class="form-control" rows="3" required
                    @if ($minlength !== null) minlength="{{ $minlength }}" @endif maxlength="{{ $maxlength }}"></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Go back</button>
                <button type="submit" class="btn btn-danger">{{ $confirmLabel }}</button>
            </div>
        </form>
    </div>
</div>
