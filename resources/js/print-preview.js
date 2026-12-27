import '../css/print-preview.css';

function initPrintPreview(preview) {
    const viewport = preview.querySelector('[data-preview-viewport]');
    const paper = preview.querySelector('[data-preview-paper]');
    const controls = preview.querySelector('[data-preview-controls]');
    const fit = preview.querySelector('[data-preview-fit]');
    const minus = preview.querySelector('[data-preview-zoom-out]');
    const plus = preview.querySelector('[data-preview-zoom-in]');
    const output = preview.querySelector('[data-preview-scale]');
    const zoomStep = .25;
    const maxZoom = 2;
    let zoomSteps = 0;

    const update = () => {
        const { paddingLeft, paddingRight } = getComputedStyle(viewport);
        const availableWidth = viewport.clientWidth - parseFloat(paddingLeft) - parseFloat(paddingRight);
        if (availableWidth <= 1 || !paper.offsetWidth) return;

        const fitZoom = Math.min(1, (availableWidth - 1) / paper.offsetWidth);
        const maxSteps = Math.ceil((maxZoom - fitZoom) / zoomStep);
        zoomSteps = Math.min(zoomSteps, maxSteps);
        const currentZoom = Math.min(maxZoom, fitZoom + zoomSteps * zoomStep);
        paper.style.setProperty('--preview-zoom', currentZoom);
        output.value = `${Math.round(currentZoom * 100)}%`;
        fit.setAttribute('aria-pressed', String(zoomSteps === 0));
        minus.disabled = zoomSteps === 0;
        plus.disabled = zoomSteps === maxSteps;
        viewport.tabIndex = viewport.scrollWidth > viewport.clientWidth + 1 ? 0 : -1;
    };

    fit.addEventListener('click', () => {
        zoomSteps = 0;
        update();
        viewport.scrollLeft = 0;
    });
    minus.addEventListener('click', () => {
        zoomSteps--;
        update();
    });
    plus.addEventListener('click', () => {
        zoomSteps++;
        update();
    });

    const screen = matchMedia('screen');
    const updateScreen = () => { if (screen.matches) update(); };
    new ResizeObserver(updateScreen).observe(viewport);
    screen.addEventListener('change', updateScreen);
    controls.hidden = false;
    updateScreen();
}

if (CSS.supports('zoom', '1')) {
    document.querySelectorAll('[data-print-preview]').forEach(initPrintPreview);
}
