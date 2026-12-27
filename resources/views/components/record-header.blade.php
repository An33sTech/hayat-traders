@props(['title', 'backUrl' => null, 'backLabel' => null])

<div {{ $attributes->class(['record-header', 'd-flex', 'flex-wrap', 'justify-content-between', 'align-items-end', 'gap-3', 'mb-4']) }}>
    <div class="text-break">
        @if ($backUrl && $backLabel)
            <a href="{{ $backUrl }}" class="small text-secondary d-inline-block mb-2">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>{{ $backLabel }}
            </a>
        @endif
        <div class="d-flex flex-wrap align-items-center gap-2">
            <h1 class="page-title mb-0">{{ $title }}</h1>
            {{ $status ?? '' }}
        </div>
        @isset($subtitle)
            <div class="page-subtitle">{{ $subtitle }}</div>
        @endisset
    </div>
    @isset($actions)
        @unless ($actions->isEmpty())
            <div class="record-header-actions d-flex flex-wrap gap-2">{{ $actions }}</div>
        @endunless
    @endisset
</div>
