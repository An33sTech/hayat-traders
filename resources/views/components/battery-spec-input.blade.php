@props(['name', 'unit', 'value' => null, 'id' => null, 'label' => null, 'compact' => false])
@php
    $number = \App\Support\BatterySpecification::input($value, $unit);
    $needsCorrection = \App\Support\BatterySpecification::needsCorrection($value, $unit);
    $label = $label ?? ($unit === 'AH' ? 'Ampere' : 'Voltage');
@endphp
<div class="input-group {{ $compact ? 'input-group-sm' : '' }}" @if($compact) style="min-width:120px" @endif>
    <input type="number" name="{{ $name }}" @if($id) id="{{ $id }}" @endif
        class="form-control {{ $attributes->get('class') }}{{ $needsCorrection ? ' is-invalid' : '' }}"
        value="{{ $number }}" min="{{ \App\Support\BatterySpecification::MIN }}"
        max="{{ \App\Support\BatterySpecification::MAX }}" step="0.001" inputmode="decimal"
        aria-label="{{ $label }} ({{ $unit }})" placeholder="{{ $unit === 'AH' ? '110' : '12' }}"
        @required($needsCorrection)>
    <span class="input-group-text" aria-hidden="true">{{ $unit }}</span>
</div>
@if($needsCorrection)
    <div class="small text-danger mt-1">Enter a positive numeric {{ strtolower($label) }} to replace the previous value: {{ is_scalar($value) ? $value : 'invalid input' }}.</div>
@endif
