@props(['filters' => [], 'clearUrl' => request()->url()])

@php
    $filters = array_filter($filters, fn ($value) => filled($value));
@endphp

@if ($filters)
    <div {{ $attributes->class(['applied-filters', 'no-print']) }} data-filter-count="{{ count($filters) }}">
        <ul class="applied-filters-list" role="list" aria-label="Applied filters">
            @foreach ($filters as $label => $value)
                <li><span class="fw-semibold">{{ $label }}:</span> {{ $value }}</li>
            @endforeach
        </ul>
        <a href="{{ $clearUrl }}" class="btn btn-sm btn-light border flex-shrink-0">Clear filters</a>
    </div>
@endif
