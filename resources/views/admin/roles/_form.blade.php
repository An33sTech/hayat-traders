<div class="pb-4 mb-4 border-bottom">
    <div class="d-flex align-items-center gap-2 mb-3">
        <i class="bi bi-shield-lock text-primary fs-5"></i>
        <h5 class="fw-bold mb-0">Role Details</h5>
    </div>

    @if(isset($managedRole) && $managedRole->is_system)
        <div class="alert alert-warning-subtle border-warning d-flex align-items-center gap-2 py-2 px-3 mb-3 small text-dark">
            <i class="bi bi-lock-fill text-warning fs-5"></i>
            <div>
                <strong>Protected System Role:</strong> Core role identifier is locked.
            </div>
        </div>
    @endif

    <div class="row g-3">
        <div class="col-md-4">
            <label for="roleNameInput" class="form-label fw-semibold small">Role Name <span class="text-danger">*</span></label>
            <input type="text" name="name" id="roleNameInput" class="form-control" value="{{ old('name', $managedRole->name ?? '') }}" placeholder="e.g. Senior Cashier" required>
        </div>
        <div class="col-md-4">
            <label for="roleSlugInput" class="form-label fw-semibold small">System Code <span class="text-danger">*</span></label>
            <input type="text" name="slug" id="roleSlugInput" class="form-control font-monospace" value="{{ old('slug', $managedRole->slug ?? '') }}" placeholder="e.g. senior-cashier" @readonly(isset($managedRole) && $managedRole->is_system) required>
            <div class="form-text">Auto-generated from Role Name.</div>
        </div>
        <div class="col-md-4">
            <label for="field-description" class="form-label fw-semibold small">Description</label>
            <input id="field-description" type="text" name="description" class="form-control" value="{{ old('description', $managedRole->description ?? '') }}" placeholder="Short summary of responsibilities">
        </div>
    </div>
</div>

@php
    $selected = collect(old('permissions', isset($managedRole) ? $managedRole->permissions->pluck('id')->all() : []))->map(fn($v)=>(int)$v)->all();

    $icons = [
        'Dashboard' => 'bi-grid-1x2',
        'Users' => 'bi-people',
        'Roles & Permissions' => 'bi-shield-lock',
        'Audit' => 'bi-clock-history',
        'Companies' => 'bi-buildings',
        'Products' => 'bi-battery-charging',
        'Customers' => 'bi-person-check',
        'Suppliers' => 'bi-truck',
        'Scrappers' => 'bi-recycle',
        'Stock' => 'bi-box-seam',
        'Claims' => 'bi-shield-check',
        'Sales' => 'bi-receipt',
        'Purchases' => 'bi-bag-check',
        'Payments' => 'bi-wallet2',
        'Account Adjustments' => 'bi-sliders',
        'Scrap' => 'bi-recycle',
        'Price Lists' => 'bi-table',
        'Incentives' => 'bi-percent',
        'Reports' => 'bi-bar-chart-line',
        'Settings' => 'bi-gear',
    ];
@endphp

{{-- Permissions Header & Interactive Control Toolbar --}}
<div class="role-permissions-toolbar p-3 mb-4">
    <div class="row g-3 align-items-center">
        <div class="col-12 col-lg-4">
            <div class="d-flex align-items-center gap-2">
                <span class="fw-bold text-dark fs-6"><i class="bi bi-key me-1 text-primary"></i> Module Permissions</span>
                <span class="badge bg-white text-dark border px-2 py-1 shadow-sm" id="roleTotalSelectedBadge">
                    <span id="selectedCountText">0</span> / <span id="totalCountText">0</span> Granted
                </span>
            </div>
            <div class="small text-muted">Grant or restrict specific module operations.</div>
        </div>
        <div class="col-12 col-sm-6 col-lg-4">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                <input type="search" id="permissionFilterInput" class="form-control border-start-0" aria-label="Filter permissions" placeholder="Filter permissions (e.g. view, cancel, scrap)..." autocomplete="off">
            </div>
        </div>
        <div class="col-12 col-sm-6 col-lg-4 d-flex flex-wrap justify-content-sm-end gap-2">
            <button type="button" class="btn btn-sm btn-outline-primary" id="btnSelectAllPerms" title="Grant all system permissions">
                <i class="bi bi-check-all me-1"></i>Select All
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary" id="btnSelectViewOnly" title="Select only view/read permissions">
                <i class="bi bi-eye me-1"></i>View Only
            </button>
            <button type="button" class="btn btn-sm btn-outline-danger" id="btnDeselectAllPerms" title="Clear all permission selections">
                <i class="bi bi-x-circle me-1"></i>Clear
            </button>
        </div>
    </div>
</div>

<div id="permissionFilterEmpty" class="alert alert-light border text-center py-4 d-none">
    <i class="bi bi-search fs-3 text-muted d-block mb-2"></i>
    <div class="fw-semibold text-dark">No permissions match your search</div>
    <div class="small text-muted">Try a different keyword like "view", "create", or "delete".</div>
</div>

{{-- Permission Cards Grid --}}
<div class="row g-3" id="permissionsGrid">
    @foreach($permissionGroups as $group => $permissions)
        @php
            $groupKey = \Illuminate\Support\Str::slug($group);
            $icon = $icons[$group] ?? 'bi-folder2';
        @endphp
        <div class="col-xl-4 col-md-6 permission-card-col" data-group-name="{{ strtolower($group) }}">
            <div class="permission-card h-100">
                <div class="permission-card-header d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center gap-2 text-truncate">
                        <span class="permission-group-icon">
                            <i class="bi {{ $icon }}"></i>
                        </span>
                        <span class="fw-bold text-dark text-truncate" style="font-size: 0.92rem;">{{ $group }}</span>
                        <span class="badge rounded-pill group-counter-badge bg-secondary-subtle text-secondary border-0" data-group-counter="{{ $groupKey }}">
                            0 / {{ count($permissions) }}
                        </span>
                    </div>
                    <div class="form-check m-0 p-0 d-flex align-items-center gap-1 ms-2">
                        <input type="checkbox" class="form-check-input group-select-all" id="check_all_{{ $groupKey }}" data-check-all="{{ $groupKey }}">
                        <label class="form-check-label small text-muted user-select-none" for="check_all_{{ $groupKey }}">All</label>
                    </div>
                </div>
                <div class="permission-card-body">
                    @foreach($permissions as $permission)
                        <label class="permission-item" for="perm_{{ $permission->id }}" data-perm-name="{{ strtolower($permission->name) }}" data-perm-slug="{{ strtolower($permission->slug) }}">
                            <input class="form-check-input flex-shrink-0" type="checkbox" name="permissions[]" value="{{ $permission->id }}" id="perm_{{ $permission->id }}" data-check-group="{{ $groupKey }}" data-perm-slug="{{ $permission->slug }}" @checked(in_array($permission->id, $selected, true))>
                            <div class="flex-grow-1 min-w-0">
                                <div class="permission-item-title">{{ $permission->name }}</div>
                            </div>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>
    @endforeach
</div>

<script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
document.addEventListener('DOMContentLoaded', function () {
    // 1. Auto Slug Generator (for create forms)
    const nameInput = document.getElementById('roleNameInput');
    const slugInput = document.getElementById('roleSlugInput');
    if (nameInput && slugInput && !slugInput.readOnly) {
        let slugTouched = Boolean(slugInput.value.trim());
        slugInput.addEventListener('input', function () {
            slugTouched = Boolean(slugInput.value.trim());
        });
        nameInput.addEventListener('input', function () {
            if (!slugTouched) {
                slugInput.value = nameInput.value
                    .toLowerCase()
                    .trim()
                    .replace(/[^a-z0-9\s-]/g, '')
                    .replace(/\s+/g, '-')
                    .replace(/-+/g, '-');
            }
        });
    }

    // 2. Counters & States Manager
    function updateCountersAndStates() {
        const allCheckboxes = document.querySelectorAll('input[name="permissions[]"]');
        let totalSelected = 0;

        document.querySelectorAll('[data-check-all]').forEach(function (groupCheckAll) {
            const groupKey = groupCheckAll.dataset.checkAll;
            const groupInputs = Array.from(document.querySelectorAll(`input[data-check-group="${groupKey}"]`));
            const checkedCount = groupInputs.filter(cb => cb.checked).length;
            const totalInGroup = groupInputs.length;

            totalSelected += checkedCount;

            // Highlight permission item rows
            groupInputs.forEach(input => {
                const itemLabel = input.closest('.permission-item');
                if (itemLabel) {
                    itemLabel.classList.toggle('is-selected', input.checked);
                }
            });

            // Update group counter badge & card class
            const badge = document.querySelector(`[data-group-counter="${groupKey}"]`);
            const card = groupCheckAll.closest('.permission-card');

            if (badge) {
                badge.textContent = `${checkedCount} / ${totalInGroup}`;
                if (checkedCount === totalInGroup && totalInGroup > 0) {
                    badge.className = 'badge rounded-pill group-counter-badge bg-success text-white';
                } else if (checkedCount > 0) {
                    badge.className = 'badge rounded-pill group-counter-badge bg-primary-subtle text-primary border';
                } else {
                    badge.className = 'badge rounded-pill group-counter-badge bg-secondary-subtle text-secondary border-0';
                }
            }

            if (card) {
                card.classList.toggle('all-selected', checkedCount === totalInGroup && totalInGroup > 0);
                card.classList.toggle('has-selected', checkedCount > 0 && checkedCount < totalInGroup);
            }

            // Bi-directional check-all state with indeterminate
            if (checkedCount === totalInGroup && totalInGroup > 0) {
                groupCheckAll.checked = true;
                groupCheckAll.indeterminate = false;
            } else if (checkedCount > 0) {
                groupCheckAll.checked = false;
                groupCheckAll.indeterminate = true;
            } else {
                groupCheckAll.checked = false;
                groupCheckAll.indeterminate = false;
            }
        });

        const totalCountText = document.getElementById('totalCountText');
        const selectedCountText = document.getElementById('selectedCountText');
        if (totalCountText && selectedCountText) {
            totalCountText.textContent = allCheckboxes.length;
            selectedCountText.textContent = totalSelected;
        }
    }

    // 3. Event Handling for Checkboxes
    document.addEventListener('change', function (e) {
        if (e.target.matches('[data-check-all]')) {
            const groupKey = e.target.dataset.checkAll;
            const isChecked = e.target.checked;
            document.querySelectorAll(`input[data-check-group="${groupKey}"]`).forEach(function (cb) {
                // If filter is active, only toggle visible items, or toggle all
                const item = cb.closest('.permission-item');
                if (!item || !item.classList.contains('is-hidden')) {
                    cb.checked = isChecked;
                }
            });
            updateCountersAndStates();
        } else if (e.target.matches('input[name="permissions[]"]')) {
            updateCountersAndStates();
        }
    });

    // 4. Quick Toolbar Action Presets
    document.getElementById('btnSelectAllPerms')?.addEventListener('click', function () {
        document.querySelectorAll('input[name="permissions[]"]').forEach(function (cb) {
            const item = cb.closest('.permission-item');
            if (!item || !item.classList.contains('is-hidden')) {
                cb.checked = true;
            }
        });
        updateCountersAndStates();
    });

    document.getElementById('btnDeselectAllPerms')?.addEventListener('click', function () {
        document.querySelectorAll('input[name="permissions[]"]').forEach(function (cb) {
            const item = cb.closest('.permission-item');
            if (!item || !item.classList.contains('is-hidden')) {
                cb.checked = false;
            }
        });
        updateCountersAndStates();
    });

    document.getElementById('btnSelectViewOnly')?.addEventListener('click', function () {
        document.querySelectorAll('input[name="permissions[]"]').forEach(function (cb) {
            const slug = (cb.dataset.permSlug || '').toLowerCase();
            const isView = slug.endsWith('.view') || slug.includes('view');
            cb.checked = isView;
        });
        updateCountersAndStates();
    });

    // 5. Instant Live Filter
    const filterInput = document.getElementById('permissionFilterInput');
    if (filterInput) {
        filterInput.addEventListener('input', function () {
            const query = filterInput.value.toLowerCase().trim();
            let totalVisibleGroups = 0;

            document.querySelectorAll('.permission-card-col').forEach(function (col) {
                const items = col.querySelectorAll('.permission-item');
                let groupHasMatch = false;

                items.forEach(function (item) {
                    const name = item.dataset.permName || '';
                    const slug = item.dataset.permSlug || '';
                    const matches = !query || name.includes(query) || slug.includes(query);
                    item.classList.toggle('is-hidden', !matches);
                    if (matches) groupHasMatch = true;
                });

                col.classList.toggle('is-hidden', !groupHasMatch);
                if (groupHasMatch) totalVisibleGroups++;
            });

            const emptyState = document.getElementById('permissionFilterEmpty');
            if (emptyState) {
                emptyState.classList.toggle('d-none', totalVisibleGroups > 0);
            }
        });
    }

    // Initialize counters on page load
    updateCountersAndStates();
});
</script>
