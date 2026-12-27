<div class="row g-3">
    <div class="col-md-6">
        <label for="field-name" class="form-label fw-semibold">Full Name <span class="text-danger">*</span></label>
        <input id="field-name" type="text" name="name" class="form-control" value="{{ old('name', $managedUser->name ?? '') }}"
            required>
    </div>
    <div class="col-md-6">
        <label for="field-username" class="form-label fw-semibold">Username <span class="text-danger">*</span></label>
        <input id="field-username" type="text" name="username" class="form-control"
            value="{{ old('username', $managedUser->username ?? '') }}" required>
        <div class="form-text">Letters, numbers, dashes and underscores only.</div>
    </div>
    <div class="col-md-6">
        <label for="field-email" class="form-label fw-semibold">Email</label>
        <input id="field-email" type="email" name="email" class="form-control" value="{{ old('email', $managedUser->email ?? '') }}">
    </div>
    <div class="col-md-6">
        <label for="field-phone" class="form-label fw-semibold">Phone</label>
        <input id="field-phone" type="text" name="phone" class="form-control" value="{{ old('phone', $managedUser->phone ?? '') }}">
    </div>
    <div class="col-md-6">
        <label for="field-password" class="form-label fw-semibold">Password @if (!isset($managedUser))
                <span class="text-danger">*</span>
            @endif
        </label>
        <input id="field-password" type="password" name="password" class="form-control" {{ isset($managedUser) ? '' : 'required' }}>
        @if (isset($managedUser))
            <div class="form-text">Leave blank to keep the current password.</div>
        @endif
    </div>
    <div class="col-md-6">
        <label for="field-password-confirmation" class="form-label fw-semibold">Confirm Password</label>
        <input id="field-password-confirmation" type="password" name="password_confirmation" class="form-control"
            {{ isset($managedUser) ? '' : 'required' }}>
    </div>
    <fieldset class="col-12">
        <legend class="form-label fw-semibold">Role(s) <span class="text-danger">*</span></legend>
        <div class="row g-2">
            @php
                $selectedRoles = collect(
                    old('roles', isset($managedUser) ? $managedUser->roles->pluck('id')->all() : []),
                )
                    ->map(fn($v) => (int) $v)
                    ->all();
            @endphp
            @foreach ($roles as $role)
                <div class="col-md-4">
                    <label class="border rounded p-3 d-flex gap-2 align-items-start w-100 bg-light-subtle">
                        <input class="form-check-input mt-1" type="checkbox" name="roles[]" value="{{ $role->id }}"
                            @checked(in_array($role->id, $selectedRoles, true))>
                        <span><span class="fw-semibold d-block">{{ $role->name }}</span><small
                                class="text-secondary">{{ $role->description }}</small></span>
                    </label>
                </div>
            @endforeach
        </div>
    </fieldset>
    <div class="col-12 d-flex flex-wrap gap-3 gap-sm-4 pt-2">
        <div class="form-check form-switch">
            <input type="hidden" name="is_active" value="0">
            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active"
                @checked(old('is_active', $managedUser->is_active ?? true))>
            <label class="form-check-label" for="is_active">Account active</label>
        </div>
        <div class="form-check form-switch">
            <input type="hidden" name="must_change_password" value="0">
            <input class="form-check-input" type="checkbox" name="must_change_password" value="1"
                id="must_change_password" @checked(old('must_change_password', $managedUser->must_change_password ?? true))>
            <label class="form-check-label" for="must_change_password">Require password change</label>
        </div>
    </div>
</div>
