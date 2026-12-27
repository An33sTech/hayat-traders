@props(['width'])

@vite('resources/js/print-preview.js')

<div class="print-preview" data-print-preview>
    <div class="print-preview-controls" role="group" aria-label="Preview zoom" data-preview-controls hidden>
        <button type="button" data-preview-fit aria-pressed="true">Fit width</button>
        <button type="button" data-preview-zoom-out aria-label="Zoom out">&minus;</button>
        <output data-preview-scale aria-label="Preview scale">100%</output>
        <button type="button" data-preview-zoom-in aria-label="Zoom in">+</button>
    </div>
    <div class="print-preview-viewport" role="region" aria-label="Document preview" tabindex="0" data-preview-viewport>
        <div class="print-preview-paper" style="--preview-paper-width: {{ $width }};" data-preview-paper>
            {{ $slot }}
        </div>
    </div>
</div>
