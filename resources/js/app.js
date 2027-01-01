import * as bootstrap from 'bootstrap';
import $ from 'jquery';

window.bootstrap = bootstrap;
window.$ = window.jQuery = $;

const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.content || '';
const escapeHtml = (value = '') => String(value).replace(/[&<>'"]/g, ch => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;' }[ch]));
let remoteId = 0;
let openRemote = null;

// Keep the existing public _remoteSelect API and selection events for transaction forms.
class RemoteSelect {
    constructor(root) {
        this.root = root;
        this.search = root.querySelector('.remote-select-search');
        this.hidden = root.querySelector('.remote-select-value');
        this.results = root.querySelector('.remote-select-results');
        this.selected = root.querySelector('.remote-select-selected');
        this.items = [];
        this.activeIndex = -1;
        this.generation = 0;
        this.id = `ht-lookup-${++remoteId}`;
        this.results.id = this.id;
        this.results.setAttribute('role', 'listbox');
        this.search.setAttribute('role', 'combobox');
        this.search.setAttribute('aria-autocomplete', 'list');
        this.search.setAttribute('aria-expanded', 'false');
        this.search.setAttribute('aria-controls', this.id);
        if (!this.search.labels?.length && !this.search.hasAttribute('aria-label')) {
            this.search.setAttribute('aria-label', this.search.placeholder || 'Search records');
        }
        this.status = document.createElement('span');
        this.status.className = 'visually-hidden';
        this.status.setAttribute('role', 'status');
        this.root.append(this.status);
        this.feedback = document.createElement('div');
        this.feedback.id = `${this.id}-error`;
        this.feedback.className = 'invalid-feedback d-none';
        this.feedback.textContent = 'Choose a record from the search results.';
        this.root.append(this.feedback);
        this.clearButton = document.createElement('button');
        this.clearButton.type = 'button';
        this.clearButton.className = 'btn btn-outline-secondary remote-select-clear';
        this.clearButton.setAttribute('aria-label', 'Clear selected record');
        this.clearButton.title = 'Clear selection';
        this.clearButton.innerHTML = '<i class="bi bi-x-lg" aria-hidden="true"></i>';
        this.search.after(this.clearButton);
        this.updateClear();
        this.bind();
    }
    get url() { return this.root.dataset.url || ''; }
    set url(value) {
        if (this.root.dataset.url !== value) this.root.dataset.url = value;
        this.close();
    }
    cancel() {
        clearTimeout(this.timer);
        this.abort?.abort();
        this.generation++;
    }
    updateClear() { this.clearButton.hidden = !(this.search.value || this.hidden.value); }
    clearError() {
        this.search.setCustomValidity('');
        this.search.classList.remove('is-invalid');
        this.search.removeAttribute('aria-invalid');
        const ids = (this.search.getAttribute('aria-describedby') || '').split(/\s+/).filter(x => x && x !== this.feedback.id);
        if (ids.length) this.search.setAttribute('aria-describedby', ids.join(' '));
        else this.search.removeAttribute('aria-describedby');
        this.feedback.classList.remove('d-block');
        this.feedback.classList.add('d-none');
    }
    markInvalid() {
        this.search.classList.add('is-invalid');
        this.search.setAttribute('aria-invalid', 'true');
        const ids = new Set((this.search.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean));
        ids.add(this.feedback.id);
        this.search.setAttribute('aria-describedby', [...ids].join(' '));
        this.feedback.classList.remove('d-none');
        this.feedback.classList.add('d-block');
        this.search.focus();
    }
    bind() {
        this.search.addEventListener('input', () => {
            const hadValue = Boolean(this.hidden.value);
            this.hidden.value = '';
            this.clearError();
            if (this.selected) this.selected.textContent = '';
            this.cancel();
            this.items = [];
            this.activeIndex = -1;
            this.updateClear();
            if (hadValue) this.emitCleared('typing');
            this.show();
            this.message('Searching…');
            this.timer = setTimeout(() => this.load(this.search.value), 220);
        });
        this.search.addEventListener('focus', () => {
            if (!this.hidden.value && this.results.hidden) this.load(this.search.value);
        });
        this.search.addEventListener('keydown', event => this.onKeydown(event));
        this.clearButton.addEventListener('click', () => { this.clear('button'); this.search.focus(); });
        // Prevent mouse focus loss; click also handles touch and assistive technology.
        this.results.addEventListener('mousedown', event => {
            if (event.target.closest('[data-remote-option]')) event.preventDefault();
        });
        this.results.addEventListener('click', event => {
            const option = event.target.closest('[data-remote-option]');
            if (option && !option.disabled) this.select(this.items[Number(option.dataset.index)]);
        });
        this.root.querySelector('.remote-quick-create')?.addEventListener('click', () => openQuickCreate(this));
    }
    show() {
        if (openRemote && openRemote !== this) openRemote.close();
        openRemote = this;
        this.results.hidden = false;
        this.search.setAttribute('aria-expanded', 'true');
        this.position();
    }
    position() {
        if (this.results.hidden) return;
        if (!this.root.isConnected || !this.search.getClientRects().length) { this.close(); return; }
        const rect = this.search.closest('.input-group').getBoundingClientRect();
        // A fixed-position overlay avoids changing the table's scroll/overflow state.
        const vv = window.visualViewport;
        const top = vv?.offsetTop || 0, left = vv?.offsetLeft || 0;
        const height = vv?.height || window.innerHeight, width = vv?.width || window.innerWidth;
        const bottom = top + height, right = left + width;
        const below = bottom - rect.bottom - 12, above = rect.top - top - 12;
        if (rect.bottom < top || rect.top > bottom || rect.right < left || rect.left > right) { this.close(); return; }
        const placeAbove = below < 180 && above > below;
        const maxHeight = Math.max(48, Math.min(290, placeAbove ? above : below));
        const panelWidth = Math.min(Math.max(rect.width, 240), Math.max(0, width - 16));
        Object.assign(this.results.style, {
            width: `${panelWidth}px`, left: `${Math.max(left + 8, Math.min(rect.left, right - panelWidth - 8))}px`,
            maxHeight: `${maxHeight}px`, right: 'auto', bottom: 'auto',
            top: `${placeAbove ? Math.max(top + 8, rect.top - Math.min(this.results.scrollHeight, maxHeight) - 4) : rect.bottom + 4}px`,
        });
    }
    message(text, error = false) {
        this.search.removeAttribute('aria-activedescendant');
        this.results.innerHTML = `<div class="remote-select-message${error ? ' text-danger' : ''}">${escapeHtml(text)}</div>`;
        this.status.textContent = text;
        this.position();
    }
    async load(query = '') {
        if (!this.url) return;
        this.cancel();
        const generation = this.generation;
        const controller = new AbortController();
        this.abort = controller;
        const url = new URL(this.url, document.baseURI);
        url.searchParams.set('q', query.trim());
        this.items = [];
        this.activeIndex = -1;
        this.show();
        this.search.setAttribute('aria-busy', 'true');
        this.message('Searching…');
        try {
            const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: controller.signal });
            if (!response.ok) throw new Error('Lookup failed');
            const data = await response.json();
            if (generation !== this.generation || this.results.hidden) return;
            this.items = Array.isArray(data.results) ? data.results : [];
            this.render();
        } catch (error) {
            if (error.name === 'AbortError' || generation !== this.generation) return;
            this.message('Could not load results. Try again.', true);
        } finally {
            if (generation === this.generation) this.search.removeAttribute('aria-busy');
        }
    }
    render() {
        if (!this.items.length) { this.message('No matching records found.'); return; }
        this.results.innerHTML = this.items.map((item, index) => {
            const disabled = Boolean(item.disabled);
            return `<button type="button" tabindex="-1" role="option" id="${this.id}-${index}" aria-selected="false" class="remote-select-option" data-remote-option data-index="${index}" ${disabled ? 'disabled aria-disabled="true"' : ''}>
                <span class="remote-select-option-title">${escapeHtml(item.text)}</span>${item.subtitle ? `<small>${escapeHtml(item.subtitle)}</small>` : ''}</button>`;
        }).join('');
        this.status.textContent = `${this.items.length} results available.`;
        this.position();
    }
    highlight(index) {
        this.activeIndex = index;
        this.results.querySelectorAll('[data-remote-option]').forEach((option, i) => {
            option.classList.toggle('active', i === index);
            option.setAttribute('aria-selected', String(i === index));
        });
        const option = this.results.querySelector(`[data-index="${index}"]`);
        if (option) {
            this.search.setAttribute('aria-activedescendant', option.id);
            option.scrollIntoView({ block: 'nearest' });
        }
    }
    select(item) {
        if (!item || item.disabled) return;
        this.hidden.value = item.id;
        this.search.value = item.text || '';
        this.clearError();
        if (this.selected) this.selected.textContent = item.subtitle || '';
        this.close();
        this.updateClear();
        this.root.dispatchEvent(new CustomEvent('remote-select:selected', { bubbles: true, detail: item }));
        this.hidden.dispatchEvent(new Event('change', { bubbles: true }));
    }
    emitCleared(reason) {
        this.root.dispatchEvent(new CustomEvent('remote-select:cleared', { bubbles: true, detail: { reason } }));
        this.hidden.dispatchEvent(new Event('change', { bubbles: true }));
    }
    clear(reason = 'programmatic') {
        this.hidden.value = '';
        this.search.value = '';
        this.clearError();
        if (this.selected) this.selected.textContent = '';
        this.close();
        this.updateClear();
        this.emitCleared(reason);
    }
    close() {
        this.cancel();
        this.results.hidden = true;
        this.items = [];
        this.activeIndex = -1;
        this.search.setAttribute('aria-expanded', 'false');
        this.search.removeAttribute('aria-activedescendant');
        this.search.removeAttribute('aria-busy');
        if (openRemote === this) openRemote = null;
    }
    onKeydown(event) {
        if (event.key === 'Escape' && !this.results.hidden) { event.preventDefault(); event.stopPropagation(); this.close(); return; }
        if (event.key === 'Tab') { this.close(); return; }
        if (['ArrowDown', 'ArrowUp'].includes(event.key)) {
            event.preventDefault();
            if (this.results.hidden) { this.load(this.search.value); return; }
            const step = event.key === 'ArrowDown' ? 1 : -1;
            let i = this.activeIndex < 0 && step === -1 ? this.items.length - 1 : this.activeIndex + step;
            for (; i >= 0 && i < this.items.length; i += step) {
                if (!this.items[i].disabled) { this.highlight(i); break; }
            }
        } else if (event.key === 'Enter' && !this.results.hidden) {
            event.preventDefault();
            if (this.activeIndex >= 0) this.select(this.items[this.activeIndex]);
        }
    }
}
function initRemoteSelects(scope = document) {
    scope.querySelectorAll('[data-remote-select]').forEach(root => {
        if (!root._remoteSelect) root._remoteSelect = new RemoteSelect(root);
    });
}
window.initRemoteSelects = initRemoteSelects;

document.addEventListener('pointerdown', event => {
    if (openRemote && !openRemote.root.contains(event.target)) openRemote.close();
});
document.addEventListener('focusin', event => {
    if (openRemote && !openRemote.root.contains(event.target)) openRemote.close();
});
window.addEventListener('resize', () => openRemote?.position());
window.addEventListener('scroll', event => {
    if (openRemote && !openRemote.results.contains(event.target)) openRemote.position();
}, true);
window.visualViewport?.addEventListener('resize', () => openRemote?.position());
window.visualViewport?.addEventListener('scroll', () => openRemote?.position());

// Bootstrap owns modal focus trapping, keyboard dismissal and backdrop state.
function createModal(id, content) {
    const element = document.createElement('div');
    element.id = id;
    element.className = 'modal fade';
    element.tabIndex = -1;
    element.setAttribute('aria-hidden', 'true');
    element.setAttribute('aria-labelledby', `${id}-title`);
    element.innerHTML = `<div class="modal-dialog modal-dialog-centered"><div class="modal-content">${content}</div></div>`;
    element.querySelector('.modal-title').id = `${id}-title`;
    document.body.append(element);
    return element;
}
function showModal(element, trigger, focusSelector) {
    openRemote?.close();
    const instance = bootstrap.Modal.getOrCreateInstance(element);
    element.addEventListener('shown.bs.modal', () => element.querySelector(focusSelector)?.focus(), { once: true });
    element.addEventListener('hidden.bs.modal', () => {
        if (trigger?.isConnected && !trigger.disabled) trigger.focus({ preventScroll: true });
    }, { once: true });
    instance.show(trigger);
    return instance;
}
let quickModal;
function openQuickCreate(remote) {
    const endpoint = remote.root.dataset.quickCreate;
    if (!endpoint) return;
    if (!quickModal) quickModal = createModal('quickCreateModal', `
        <div class="modal-header"><h5 class="modal-title">Quick Add</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <form data-async-form><div class="modal-body">
            <div class="alert alert-danger d-none quick-errors" role="alert"></div>
            <div class="mb-3"><label class="form-label" for="quickName">Name *</label><input id="quickName" name="name" class="form-control" maxlength="150" required></div>
            <div class="mb-3"><label class="form-label" for="quickBusiness">Business Name</label><input id="quickBusiness" name="business_name" class="form-control" maxlength="180"></div>
            <div class="mb-3"><label class="form-label" for="quickMobile">Mobile *</label><input id="quickMobile" name="mobile" class="form-control" maxlength="30" required></div>
            <div><label class="form-label" for="quickAddress">Address</label><textarea id="quickAddress" name="address" class="form-control" rows="2" maxlength="1000"></textarea></div>
            <div class="form-text mt-2">Opening balance is zero. Use the full customer/supplier screen when an opening balance is required.</div>
        </div><div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Save &amp; Select</button></div></form>`);
    const form = quickModal.querySelector('form');
    const errorBox = quickModal.querySelector('.quick-errors');
    const button = form.querySelector('[type="submit"]');
    const trigger = remote.root.querySelector('.remote-quick-create');
    form.reset();
    errorBox.classList.add('d-none');
    errorBox.textContent = '';
    quickModal.querySelector('.modal-title').textContent = remote.root.dataset.name?.includes('supplier') ? 'Quick Add Supplier' : 'Quick Add Customer';
    const instance = showModal(quickModal, trigger, '#quickName');
    let pending = false;
    const preventClose = event => { if (pending) event.preventDefault(); };
    quickModal.addEventListener('hide.bs.modal', preventClose);
    quickModal.addEventListener('hidden.bs.modal', () => quickModal.removeEventListener('hide.bs.modal', preventClose), { once: true });
    form.onsubmit = async event => {
        event.preventDefault();
        if (pending) return;
        pending = true;
        button.disabled = true;
        button.textContent = 'Saving…';
        errorBox.classList.add('d-none');
        try {
            const response = await fetch(endpoint, { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken() }, body: JSON.stringify(Object.fromEntries(new FormData(form).entries())) });
            const data = await response.json();
            if (!response.ok) {
                errorBox.innerHTML = (data.errors ? Object.values(data.errors).flat() : [data.message || 'Could not save record.']).map(escapeHtml).join('<br>');
                errorBox.classList.remove('d-none');
                return;
            }
            remote.select(data.item);
            pending = false;
            instance.hide();
        } catch {
            errorBox.textContent = 'Could not save the record. Check your connection and try again.';
            errorBox.classList.remove('d-none');
        } finally {
            pending = false;
            button.disabled = false;
            button.textContent = 'Save & Select';
        }
    };
}

let confirmModal;
const confirmed = new WeakSet();
function requestConfirmation(form, submitter) {
    if (!confirmModal) {
        confirmModal = createModal('confirmActionModal', `
            <div class="modal-header"><h5 class="modal-title">Confirm Action</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body"><p id="confirmActionMessage" class="confirm-message mb-0"></p></div>
            <div class="modal-footer"><button type="button" class="btn btn-light border" data-bs-dismiss="modal">Go back</button><button type="button" class="btn confirm-button">Continue</button></div>`);
        confirmModal.setAttribute('aria-describedby', 'confirmActionMessage');
    }
    if (confirmModal.classList.contains('show')) return;
    confirmModal.querySelector('.modal-title').textContent = form.dataset.confirmTitle || 'Confirm Action';
    confirmModal.querySelector('.confirm-message').textContent = form.dataset.confirm;
    const button = confirmModal.querySelector('.confirm-button');
    const destructive = form.dataset.confirmDanger === undefined
        ? /void|cancel|delete|reset|return|reversal/i.test(form.dataset.confirmTitle || '')
        : form.dataset.confirmDanger === 'true';
    button.className = `btn ${destructive ? 'btn-danger' : 'btn-primary'} confirm-button`;
    button.textContent = form.dataset.confirmAction || form.dataset.confirmTitle?.replace(/^Confirm\s+/i, '') || 'Continue';
    let approved = false;
    const menuToggle = submitter?.closest('.dropdown-menu')?.parentElement.querySelector('[data-bs-toggle="dropdown"]');
    const instance = showModal(confirmModal, menuToggle || submitter || document.activeElement, '.modal-footer [data-bs-dismiss="modal"]');
    button.onclick = () => { approved = true; instance.hide(); };
    confirmModal.addEventListener('hidden.bs.modal', () => {
        if (!approved || !form.isConnected) return;
        confirmed.add(form);
        try { submitter ? form.requestSubmit(submitter) : form.requestSubmit(); }
        finally { confirmed.delete(form); }
    }, { once: true });
}

// Reusable invoice selection. The master checkbox covers the current page only.
function syncBulk(form) {
    const items = [...form.querySelectorAll('[data-bulk-item]')];
    const count = items.filter(item => item.checked).length;
    const all = form.querySelector('[data-bulk-all]');
    if (all) { all.disabled = !items.length; all.checked = !!items.length && count === items.length; all.indeterminate = count > 0 && count < items.length; }
    const button = form.querySelector('[data-print-selected]');
    const limit = Number(form.dataset.printLimit || 100);
    if (button) button.disabled = !count || count > limit;
    const label = form.querySelector('[data-selected-count]');
    if (label) label.textContent = count;
    const filtered = form.querySelector('[data-print-filtered]');
    if (filtered) filtered.disabled = Number(form.dataset.printTotal) === 0 || Number(form.dataset.printTotal) > limit;
}
function initBulk() {
    document.querySelectorAll('[data-bulk-print]').forEach(form => {
        form.addEventListener('change', event => {
            if (event.target.matches('[data-bulk-all]')) form.querySelectorAll('[data-bulk-item]').forEach(item => item.checked = event.target.checked);
            if (event.target.matches('[data-bulk-all], [data-bulk-item]')) syncBulk(form);
        });
        syncBulk(form);
    });
}

// Preserve the native submitter name/value. Disable controls only AFTER native submission
// serializes them, and restore them on back/forward cache navigation.
const submitting = new Map();
function resetSubmission(form) {
    const state = submitting.get(form);
    if (!state) return;
    state.buttons.forEach(({ button, disabled, html, value }) => {
        button.disabled = disabled;
        if (button.tagName === 'BUTTON') button.innerHTML = html;
        else button.value = value;
    });
    form.removeAttribute('aria-busy');
    submitting.delete(form);
    if (form.matches('[data-bulk-print]')) syncBulk(form);
}
function submitLabel(form, button) {
    if (button?.dataset.submitLabel) return button.dataset.submitLabel;
    if (form.dataset.submitLabel) return form.dataset.submitLabel;
    const text = (button?.textContent || button?.value || '').trim();
    if (form.method.toLowerCase() === 'get') return /search/i.test(text) ? 'Searching…' : 'Applying filters…';
    if (/print/i.test(text)) return 'Preparing documents…';
    if (/void/i.test(text)) return 'Voiding…';
    if (/cancel/i.test(text)) return 'Cancelling…';
    if (/reset/i.test(text)) return 'Resetting…';
    if (/sign in|log in|login/i.test(text)) return 'Signing in…';
    if (/update|save changes/i.test(text)) return 'Updating…';
    if (/delete/i.test(text)) return 'Deleting…';
    if (/save/i.test(text)) return 'Saving…';
    return 'Processing…';
}
document.addEventListener('submit', event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || event.defaultPrevented || form.hasAttribute('data-async-form')) return;
    const submitter = event.submitter;
    const invalid = [...form.querySelectorAll('[data-remote-select]')].map(root => root._remoteSelect).find(remote => remote && remote.hidden.required && !remote.hidden.disabled && !remote.hidden.value && remote.search.getClientRects().length);
    if (invalid) { event.preventDefault(); invalid.markInvalid(); return; }
    if (form.matches('[data-bulk-print]')) {
        const count = form.querySelectorAll('[data-bulk-item]:checked').length;
        const total = Number(form.dataset.printTotal);
        const limit = Number(form.dataset.printLimit || 100);
        if (!submitter || (submitter.value === 'selected' && (!count || count > limit)) || (submitter.value === 'filtered' && (!total || total > limit))) { event.preventDefault(); return; }
    }
    if (form.dataset.confirm && !confirmed.has(form)) { event.preventDefault(); requestConfirmation(form, submitter); return; }
    if (submitting.has(form)) { event.preventDefault(); return; }
    if (!form.checkValidity()) return;
    // Non-self targets should remain usable after opening a new tab/window.
    if ((submitter?.getAttribute('formtarget') || form.target || '_self') !== '_self') return;
    const buttons = [...form.elements].filter(button => ['BUTTON', 'INPUT'].includes(button.tagName) && button.type === 'submit').map(button => ({ button, disabled: button.disabled, html: button.innerHTML, value: button.value }));
    submitting.set(form, { buttons });
    form.setAttribute('aria-busy', 'true');
    setTimeout(() => {
        if (event.defaultPrevented) { resetSubmission(form); return; }
        if (!submitting.has(form)) return;
        const label = submitLabel(form, submitter);
        buttons.forEach(({ button }) => { button.disabled = true; });
        if (submitter?.tagName === 'BUTTON') submitter.innerHTML = `<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>${escapeHtml(label)}`;
        else if (submitter?.tagName === 'INPUT') submitter.value = label;
    }, 0);
});
window.addEventListener('pageshow', () => [...submitting.keys()].forEach(resetSubmission));

function initFilters() {
    document.querySelectorAll('.filter-toolbar').forEach((form, i) => {
        if (form.children.length < 4 || form.closest('.filter-panel')) return;
        form.id ||= `ht-filters-${i}`;

        const toggle = document.createElement('button');
        toggle.type = 'button';
        toggle.className = 'filter-toggle';
        toggle.setAttribute('aria-controls', form.id);
        toggle.innerHTML = `<i class="bi bi-funnel filter-toggle-icon" aria-hidden="true"></i>
            <span class="filter-toggle-label">Filters</span>
            <i class="bi bi-chevron-down filter-toggle-chevron" aria-hidden="true"></i>`;

        const activeCount = Number(form.parentElement.querySelector('[data-filter-count]')?.dataset.filterCount ?? 0);
        if (activeCount) {
            const count = document.createElement('span');
            count.className = 'filter-toggle-count';
            count.textContent = `${activeCount} active`;
            toggle.querySelector('.filter-toggle-label').after(count);
        }

        const panel = document.createElement('div');
        panel.className = 'filter-panel';
        form.before(toggle, panel);
        panel.append(form);
        const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        let collapsed = false;
        let animation = null;

        const set = (next, animate = true) => {
            const from = panel.hidden ? 0 : panel.getBoundingClientRect().height;
            if (animation) { animation.cancel(); animation = null; }
            collapsed = next;
            toggle.setAttribute('aria-expanded', String(!collapsed));
            if (collapsed && panel.contains(document.activeElement)) toggle.focus();
            if (collapsed && openRemote && form.contains(openRemote.root)) openRemote.close();
            panel.inert = collapsed;
            panel.hidden = false;
            const to = collapsed ? 0 : panel.getBoundingClientRect().height;
            panel.classList.remove('is-animating');
            if (!animate || reducedMotion.matches || typeof panel.animate !== 'function' || Math.abs(from - to) < 1) {
                panel.hidden = collapsed;
                return;
            }
            panel.classList.add('is-animating');
            const current = panel.animate([{ height: `${from}px` }, { height: `${to}px` }], {
                duration: 240, easing: 'cubic-bezier(.2,.7,.3,1)', fill: 'both',
            });
            animation = current;
            current.onfinish = () => {
                if (animation !== current) return;
                panel.hidden = collapsed;
                current.cancel();
                animation = null;
                panel.classList.remove('is-animating');
            };
        };
        // Start closed on every viewport, including when filters are applied.
        set(true, false);
        toggle.addEventListener('click', () => set(!collapsed));
    });
}
function initSidebar() {
    const sidebar = document.getElementById('appSidebar');
    if (!sidebar) return;

    const main = document.querySelector('.main-wrap');
    const openButton = document.querySelector('[data-sidebar-open]');
    const desktopButton = document.querySelector('[data-sidebar-toggle]');
    const closeButton = sidebar.querySelector('[data-sidebar-close]');
    const groups = [...sidebar.querySelectorAll('.sidebar-group')];
    const desktop = window.matchMedia('(min-width: 992px)');
    const preferenceKey = 'hayat.sidebar.compact';
    let preferredCompact = false;
    let compact = false;
    let drawerOpen = false;
    let lastGroup = groups.find(group => group.open) || null;
    try { preferredCompact = localStorage.getItem(preferenceKey) === 'true'; } catch { /* Storage may be blocked. */ }

    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const animations = new Map();
    const isExpanded = group => group.dataset.expanded === 'true';

    // Keep native disclosures as the no-JS fallback. Remove the native accordion
    // name after initialization so a closing panel can finish its animation.
    groups.forEach(group => {
        group.removeAttribute('name');
        group.dataset.expanded = String(group.open);
        group.querySelector('summary')?.setAttribute('aria-expanded', String(group.open));
    });

    const animateGroup = (group, expanded, immediate = false) => {
        const panel = group.querySelector('.sidebar-group-panel');
        const summary = group.querySelector('summary');
        if (!panel) { group.open = expanded; return; }
        if (isExpanded(group) === expanded && !immediate) return;
        const start = group.open ? panel.getBoundingClientRect().height : 0;
        const running = animations.get(group);
        if (running) { running.cancel(); animations.delete(group); }
        group.dataset.expanded = String(expanded);
        summary?.setAttribute('aria-expanded', String(expanded));
        if (!expanded && panel.contains(document.activeElement)) summary?.focus({ preventScroll: true });
        panel.inert = !expanded;
        if (expanded) group.open = true;
        const end = expanded ? panel.scrollHeight : 0;
        if (immediate || reducedMotion.matches || !panel.animate || Math.abs(start - end) < 1) {
            group.open = expanded;
            return;
        }
        const animation = panel.animate([
            { height: `${start}px`, opacity: expanded && start === 0 ? 0 : 1 },
            { height: `${end}px`, opacity: expanded ? 1 : 0 }
        ], { duration: 280, easing: 'cubic-bezier(.2,.75,.25,1)', fill: 'both' });
        animations.set(group, animation);
        animation.onfinish = () => {
            if (animations.get(group) !== animation) return;
            group.open = expanded;
            animations.delete(group);
            animation.cancel();
        };
    };
    const openGroup = (group, immediate = false) => {
        groups.forEach(item => animateGroup(item, item === group, immediate));
        lastGroup = group;
    };
    const setCompact = (value, targetGroup = lastGroup, immediate = false) => {
        const next = desktop.matches && value;
        if (next && !compact) {
            lastGroup = groups.find(isExpanded) || lastGroup;
            groups.forEach(group => animateGroup(group, false, immediate));
        }
        const wasCompact = compact;
        compact = next;
        document.body.classList.toggle('sidebar-collapsed', compact);
        if (!next && wasCompact && targetGroup) openGroup(targetGroup, immediate);
        const label = compact ? 'Expand sidebar' : 'Collapse sidebar';
        desktopButton?.setAttribute('aria-expanded', String(!compact));
        desktopButton?.setAttribute('aria-label', label);
        desktopButton?.setAttribute('title', label);
        const icon = desktopButton?.querySelector('i');
        if (icon) icon.className = compact ? 'bi bi-layout-sidebar' : 'bi bi-layout-sidebar-inset';
    };
    const savePreference = value => {
        preferredCompact = value;
        try { localStorage.setItem(preferenceKey, String(value)); } catch { /* Continue without persistence. */ }
    };
    const setDrawer = (open, restoreFocus = false) => {
        const wasOpen = drawerOpen;
        drawerOpen = open && !desktop.matches;
        document.body.classList.toggle('sidebar-open', drawerOpen);
        openButton?.setAttribute('aria-expanded', String(drawerOpen));
        sidebar.inert = !desktop.matches && !drawerOpen;
        if (main) main.inert = drawerOpen;
        if (drawerOpen) {
            sidebar.setAttribute('role', 'dialog');
            sidebar.setAttribute('aria-modal', 'true');
            closeButton?.focus();
        } else {
            sidebar.removeAttribute('role');
            sidebar.removeAttribute('aria-modal');
            if (restoreFocus && wasOpen && !desktop.matches) openButton?.focus();
        }
    };
    const syncViewport = () => {
        const focusWasInSidebar = sidebar.contains(document.activeElement);
        setDrawer(false);
        setCompact(preferredCompact, lastGroup, true);
        if (!desktop.matches && focusWasInSidebar) openButton?.focus();
        else if (desktop.matches && (document.activeElement === closeButton || document.activeElement === openButton)) desktopButton?.focus();
    };

    desktopButton?.addEventListener('click', () => {
        if (!desktop.matches) return;
        savePreference(!compact);
        setCompact(preferredCompact);
    });
    groups.forEach(group => {
        const summary = group.querySelector('summary');
        summary?.addEventListener('click', event => {
            // In icon-only mode a group icon opens the full navigation at that group.
            // Explicit accordion handling also covers browsers without details[name] support.
            event.preventDefault();
            if (compact) {
                savePreference(false);
                setCompact(false, group);
            } else {
                openGroup(isExpanded(group) ? null : group);
            }
        });
    });
    openButton?.addEventListener('click', () => setDrawer(true));
    document.querySelectorAll('[data-sidebar-close]').forEach(button => {
        button.addEventListener('click', () => setDrawer(false, true));
    });
    sidebar.querySelectorAll('a[href]').forEach(link => {
        link.addEventListener('click', event => {
            if (!desktop.matches && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) setDrawer(false, true);
        });
    });
    document.addEventListener('keydown', event => {
        if (!drawerOpen) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            setDrawer(false, true);
        } else if (event.key === 'Tab') {
            const focusable = [...sidebar.querySelectorAll('a[href], button:not([disabled]), summary')]
                .filter(element => element.getClientRects().length && !element.closest('[inert]'));
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && (document.activeElement === first || !sidebar.contains(document.activeElement))) {
                event.preventDefault(); last?.focus();
            } else if (!event.shiftKey && (document.activeElement === last || !sidebar.contains(document.activeElement))) {
                event.preventDefault(); first?.focus();
            }
        }
    });
    desktop.addEventListener('change', syncViewport);
    syncViewport();
    // Do not animate the stored desktop preference on the initial page render.
    requestAnimationFrame(() => requestAnimationFrame(() => document.body.classList.add('sidebar-ready')));
    const nav = sidebar.querySelector('.sidebar-nav');
    if (!nav) return;
    const scrollKey = 'hayat.sidebar.scroll';
    try {
        nav.scrollTop = Number(sessionStorage.getItem(scrollKey)) || 0;
    } catch { /* Storage may be disabled. */ }
    window.addEventListener('pagehide', () => {
        try {
            sessionStorage.setItem(scrollKey, String(nav.scrollTop));
        } catch { /* Storage may be disabled. */ }
    });
    const active = nav.querySelector('.sidebar-link.active');
    if (active && active.getClientRects().length) {
        const bounds = nav.getBoundingClientRect();
        const link = active.getBoundingClientRect();
        if (link.bottom > bounds.bottom) nav.scrollTop += link.bottom - bounds.bottom + 8;
        else if (link.top < bounds.top) nav.scrollTop -= bounds.top - link.top + 8;
    }
}
function initTableDropdowns() {
    // Popper fixed strategy escapes overflow ancestors without reparenting menus/forms.
    document.querySelectorAll('.table-responsive [data-bs-toggle="dropdown"]').forEach(toggle => {
        if (toggle.tagName === 'BUTTON' && !toggle.hasAttribute('type')) toggle.type = 'button';
        bootstrap.Dropdown.getOrCreateInstance(toggle, { boundary: 'viewport', display: 'dynamic', popperConfig: { strategy: 'fixed' } });
    });
}

function initReasonDialogs() {
    document.querySelectorAll('[data-reason-dialog]').forEach(dialog => {
        const form = dialog.querySelector('[data-record-action]');
        if (form) {
            dialog.addEventListener('show.bs.modal', event => {
                const trigger = event.relatedTarget;
                if (!trigger?.dataset.action) {
                    event.preventDefault();
                    return;
                }

                form.action = trigger.dataset.action;
                form.reset();
                dialog.querySelector('[data-record-reference]').textContent = ` · ${trigger.dataset.number}`;
            });
        }

        dialog.addEventListener('shown.bs.modal', () => dialog.querySelector('.modal-footer [data-bs-dismiss]').focus());
    });
}

function initScrollableTables() {
    document.querySelectorAll('.page-content .table-responsive > table').forEach(table => {
        const region = table.parentElement;
        const container = region.closest('[data-scroll-table]');
        const columns = Array.from(table.tHead?.rows[0]?.cells ?? [], cell => cell.textContent.trim())
            .filter(Boolean).slice(0, 3);
        const label = region.getAttribute('aria-label') || table.caption?.textContent.trim()
            || (columns.length ? `Table with ${columns.join(', ')} columns` : 'Scrollable table');
        let hint = container?.querySelector('[data-scroll-hint]');
        if (!hint) {
            hint = document.createElement('div');
            hint.className = 'px-3 py-2 small text-secondary no-print';
            hint.hidden = true;
            hint.innerHTML = '<i class="bi bi-arrow-left-right me-1" aria-hidden="true"></i> Scroll for more columns';
            region.before(hint);
        }
        region.classList.add('table-scroll-region');
        region.setAttribute('role', 'region');
        region.setAttribute('aria-label', label);

        const update = () => {
            const overflowing = region.scrollWidth > region.clientWidth + 2;
            region.tabIndex = overflowing ? 0 : -1;
            hint.hidden = !overflowing;
        };

        if (typeof ResizeObserver === 'function') {
            const observer = new ResizeObserver(update);
            observer.observe(region);
            observer.observe(table);
        }
        update();
    });
}

// Existing role-permission grouping remains supported.
$(document).on('click', '[data-check-all]', function () {
    const target = this.dataset.checkAll;
    document.querySelectorAll('[data-check-group]').forEach(el => { if (el.dataset.checkGroup === target) el.checked = this.checked; });
});
function init() { initRemoteSelects(); initBulk(); initFilters(); initSidebar(); initTableDropdowns(); initReasonDialogs(); initScrollableTables(); }
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, { once: true });
else init();
