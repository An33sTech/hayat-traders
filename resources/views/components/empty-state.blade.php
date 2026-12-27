@props(['title', 'description' => null, 'icon' => 'bi-inbox', 'actionUrl' => null, 'actionLabel' => null, 'filtered' => false, 'paginator' => null])
@php
    $pastLastPage = $paginator instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator && $paginator->total() > 0 && $paginator->currentPage() > $paginator->lastPage();
@endphp
<div {{ $attributes->class(['empty-state']) }}>
    <i class="bi {{ $icon }}" aria-hidden="true"></i>
    @if ($pastLastPage)
        <div class="empty-state-title">No records on this page</div>
        <a href="{{ $paginator->url(1) }}" class="btn btn-outline-primary btn-sm no-print">Go to first page</a>
    @elseif ($filtered)
        <div class="empty-state-title">No records match your filters</div>
        <div class="empty-state-text no-print">Adjust or clear your filters and try again.</div>
    @else
        <div class="empty-state-title">{{ $title }}</div>
        @if ($description)
            <div class="empty-state-text">{{ $description }}</div>
        @endif
        @if ($actionUrl && $actionLabel)
            <a href="{{ $actionUrl }}" class="btn btn-outline-primary btn-sm">{{ $actionLabel }}</a>
        @endif
    @endif
</div>
