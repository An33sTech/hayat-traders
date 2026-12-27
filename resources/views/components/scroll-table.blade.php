@props(['label'])

<div data-scroll-table>
    <div class="px-3 py-2 small text-secondary no-print" data-scroll-hint hidden>
        <i class="bi bi-arrow-left-right me-1" aria-hidden="true"></i> Scroll for more columns
    </div>
    <div {{ $attributes->class(['table-responsive', 'table-scroll-region']) }} role="region" aria-label="{{ $label }}" tabindex="0">
        {{ $slot }}
    </div>
</div>
