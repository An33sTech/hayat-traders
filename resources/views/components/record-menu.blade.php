@props(['label', 'viewUrl', 'editUrl' => null, 'printUrl' => null])

<div class="dropdown d-inline-block">
    <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown"
        aria-expanded="false" aria-label="{{ $label }}">Actions</button>
    <ul class="dropdown-menu dropdown-menu-end shadow-sm">
        <li><a class="dropdown-item" href="{{ $viewUrl }}"><i class="bi bi-eye me-2" aria-hidden="true"></i>View</a></li>
        @if ($editUrl)
            <li><a class="dropdown-item" href="{{ $editUrl }}"><i class="bi bi-pencil me-2" aria-hidden="true"></i>Edit</a></li>
        @endif
        @if ($printUrl)
            <li><a class="dropdown-item" href="{{ $printUrl }}" target="_blank" rel="noopener"><i class="bi bi-printer me-2" aria-hidden="true"></i>Print</a></li>
        @endif
        {{ $slot }}
    </ul>
</div>
