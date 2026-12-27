@props([
    'name',
    'url',
    'placeholder' => 'Search...',
    'value' => '',
    'text' => '',
    'subtitle' => '',
    'required' => false,
    'id' => null,
    'quickCreate' => null,
    'quickLabel' => null,
])
@php
    $fieldId = $id ?: 'remote_'.preg_replace('/[^A-Za-z0-9_\-]/', '_', $name).'_'.substr(md5($name.$url), 0, 6);
@endphp
<div class="remote-select" data-remote-select data-url="{{ $url }}" data-name="{{ $name }}" @if($quickCreate) data-quick-create="{{ $quickCreate }}" @endif>
    <div class="input-group">
        <span class="input-group-text"><i class="bi bi-search"></i></span>
        <input type="text" id="{{ $fieldId }}_search" class="form-control remote-select-search" autocomplete="off" placeholder="{{ $placeholder }}" value="{{ $text }}" @if($required) aria-required="true" @endif>
        @if($quickCreate)
            <button type="button" class="btn btn-outline-secondary remote-quick-create" aria-label="{{ $quickLabel ?: 'Quick add' }}" title="{{ $quickLabel ?: 'Quick add' }}"><i class="bi bi-plus-lg" aria-hidden="true"></i><span class="d-none d-md-inline ms-1">{{ $quickLabel ?: 'Add' }}</span></button>
        @endif
    </div>
    <input type="hidden" class="remote-select-value" id="{{ $fieldId }}" name="{{ $name }}" value="{{ $value }}" @if($required) required @endif>
    <div class="remote-select-results shadow-sm" hidden></div>
    <div class="form-text remote-select-selected">{{ $subtitle }}</div>
</div>
