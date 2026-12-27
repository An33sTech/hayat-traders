@extends('layouts.app')
@section('title', 'System Settings')
@section('page_heading', 'System Settings')
@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <h1 class="page-title">System Settings</h1>
        </div>
        <button type="submit" form="systemSettingsForm" class="btn btn-primary fw-semibold">
            <i class="bi bi-check2-circle me-1"></i> Save Settings
        </button>
    </div>

    <form id="systemSettingsForm" method="POST" action="{{ route('admin.settings.update') }}"
        enctype="multipart/form-data">
        @csrf
        @method('PUT')
        <div class="row g-4">
            {{-- LEFT COLUMN: BUSINESS INFORMATION --}}
            <div class="col-xl-7">
                <div class="card-clean p-3 p-md-4">
                    <div class="fw-bold fs-6 mb-3 border-bottom pb-2">Business Information</div>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label for="field-business-name" class="form-label fw-semibold">Business Name <span class="text-danger">*</span></label>
                            <input id="field-business-name" type="text" name="business_name" class="form-control"
                                value="{{ old('business_name', $settings['business_name']) }}" required
                                placeholder="e.g. Hayat Traders">
                            <div class="form-text">Primary business title used in page titles, invoices and printable
                                headers.</div>
                        </div>
                        <div class="col-md-4">
                            <label for="field-brand-initials" class="form-label fw-semibold">Brand Initials <span class="text-danger">*</span></label>
                            <input id="field-brand-initials" type="text" name="brand_initials" class="form-control" maxlength="5"
                                value="{{ old('brand_initials', $settings['brand_initials']) }}" required placeholder="HT">
                            <div class="form-text">Short 2-4 character code.</div>
                        </div>
                        <div class="col-12">
                            <label for="field-business-subtitle" class="form-label fw-semibold">Business Subtitle</label>
                            <input id="field-business-subtitle" type="text" name="business_subtitle" class="form-control"
                                value="{{ old('business_subtitle', $settings['business_subtitle']) }}"
                                placeholder="e.g. Battery Warehouse & Distribution">
                            <div class="form-text">Shown underneath the business name on sign-in screens and document
                                headers.</div>
                        </div>
                        <div class="col-12">
                            <label for="field-business-address" class="form-label fw-semibold">Physical Address</label>
                            <textarea id="field-business-address" name="business_address" class="form-control" rows="2" placeholder="Street address, city, country">{{ old('business_address', $settings['business_address']) }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label for="field-business-phone" class="form-label fw-semibold">Phone Number</label>
                            <input id="field-business-phone" type="text" name="business_phone" class="form-control"
                                value="{{ old('business_phone', $settings['business_phone']) }}"
                                placeholder="e.g. +92 300 1234567">
                        </div>
                        <div class="col-md-6">
                            <label for="field-business-email" class="form-label fw-semibold">Email Address</label>
                            <input id="field-business-email" type="email" name="business_email" class="form-control"
                                value="{{ old('business_email', $settings['business_email']) }}"
                                placeholder="e.g. info@hayattraders.com">
                        </div>
                        <div class="col-md-12">
                            <label for="field-tax-number" class="form-label fw-semibold">Tax / Registration Number (NTN / STRN)</label>
                            <input id="field-tax-number" type="text" name="tax_number" class="form-control"
                                value="{{ old('tax_number', $settings['tax_number']) }}" placeholder="e.g. NTN: 1234567-8">
                        </div>
                        <div class="col-12">
                            <label for="field-invoice-footer" class="form-label fw-semibold">Invoice Footer Note</label>
                            <textarea id="field-invoice-footer" name="invoice_footer" class="form-control" rows="2"
                                placeholder="Terms, warranty conditions or closing message">{{ old('invoice_footer', $settings['invoice_footer']) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            {{-- RIGHT COLUMN: ALL BUSINESS LOGOS --}}
            <div class="col-xl-5">
                <div class="card-clean p-3 p-md-4">
                    <div class="fw-bold fs-6 mb-3 border-bottom pb-2">Logos & Branding</div>

                    {{-- 1. MAIN / LOGIN LOGO --}}
                    <div class="border rounded p-3 mb-3 bg-light-subtle">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label for="input_logo_main" class="form-label fw-semibold mb-0">Main Logo (Sign In & Identity)</label>
                            @if (!empty($settings['logo_main']))
                                <span
                                    class="badge bg-success-subtle text-success border border-success-subtle">Custom</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary border">Default</span>
                            @endif
                        </div>
                        <div class="bg-white border rounded p-2 text-center mb-2"
                            style="min-height:90px; display:flex; align-items:center; justify-content:center;">
                            <img src="{{ $settings['logo_main_url'] }}" alt="Main Logo" id="preview_logo_main"
                                style="max-height:80px; max-width:100%; object-fit:contain;">
                        </div>
                        <input type="file" name="logo_main" id="input_logo_main"
                            class="form-control form-control-sm mb-1" accept="image/png,image/jpeg,image/webp">
                        <div class="small text-muted" style="font-size:0.75rem;">Used on the login screen and main
                            identity. (PNG, JPG, WebP up to 4MB)</div>
                        @if (!empty($settings['logo_main']))
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="remove_logo_main" value="1"
                                    id="remove_logo_main">
                                <label class="form-check-label small text-danger" for="remove_logo_main">Reset to default
                                    main logo</label>
                            </div>
                        @endif
                    </div>

                    {{-- 2. SIDEBAR LOGO --}}
                    <div class="border rounded p-3 mb-3 bg-light-subtle">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label for="input_logo_sidebar" class="form-label fw-semibold mb-0">Sidebar Logo (App Navigation)</label>
                            @if (!empty($settings['logo_sidebar']))
                                <span
                                    class="badge bg-success-subtle text-success border border-success-subtle">Custom</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary border">Default</span>
                            @endif
                        </div>
                        <div class="rounded p-2 text-center mb-2"
                            style="background-color:#0f172a; min-height:64px; display:flex; align-items:center; justify-content:center;">
                            <img src="{{ $settings['logo_sidebar_url'] }}" alt="Sidebar Logo" id="preview_logo_sidebar"
                                style="max-height:50px; max-width:100%; object-fit:contain;">
                        </div>
                        <input type="file" name="logo_sidebar" id="input_logo_sidebar"
                            class="form-control form-control-sm mb-1" accept="image/png,image/jpeg,image/webp">
                        <div class="small text-muted" style="font-size:0.75rem;">Displayed in the left app sidebar. (PNG,
                            JPG, WebP up to 4MB)</div>
                        @if (!empty($settings['logo_sidebar']))
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="remove_logo_sidebar"
                                    value="1" id="remove_logo_sidebar">
                                <label class="form-check-label small text-danger" for="remove_logo_sidebar">Reset to
                                    default sidebar logo</label>
                            </div>
                        @endif
                    </div>

                    {{-- 3. INVOICE & PRINTABLE REPORTS LOGO --}}
                    <div class="border rounded p-3 mb-3 bg-light-subtle">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label for="input_logo_invoice" class="form-label fw-semibold mb-0">Invoice & Reports Logo (Print Documents)</label>
                            @if (!empty($settings['logo_invoice']))
                                <span
                                    class="badge bg-success-subtle text-success border border-success-subtle">Custom</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary border">Default</span>
                            @endif
                        </div>
                        <div class="bg-white border rounded p-2 text-center mb-2"
                            style="min-height:70px; display:flex; align-items:center; justify-content:center;">
                            <img src="{{ $settings['logo_invoice_url'] }}" alt="Invoice Logo" id="preview_logo_invoice"
                                style="max-height:58px; max-width:100%; object-fit:contain;">
                        </div>
                        <input type="file" name="logo_invoice" id="input_logo_invoice"
                            class="form-control form-control-sm mb-1" accept="image/png,image/jpeg,image/webp">
                        <div class="small text-muted" style="font-size:0.75rem;">Used on customer sales invoices, price
                            lists, and all printable reports. (PNG, JPG, WebP up to 4MB)</div>
                        @if (!empty($settings['logo_invoice']))
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="remove_logo_invoice"
                                    value="1" id="remove_logo_invoice">
                                <label class="form-check-label small text-danger" for="remove_logo_invoice">Reset to
                                    default invoice logo</label>
                            </div>
                        @endif
                    </div>

                    {{-- 4. BROWSER FAVICON --}}
                    <div class="border rounded p-3 mb-3 bg-light-subtle">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label for="input_logo_favicon" class="form-label fw-semibold mb-0">Browser Favicon (Tab Icon)</label>
                            @if (!empty($settings['logo_favicon']))
                                <span
                                    class="badge bg-success-subtle text-success border border-success-subtle">Custom</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary border">Default</span>
                            @endif
                        </div>
                        <div class="bg-white border rounded p-2 text-center mb-2"
                            style="min-height:52px; display:flex; align-items:center; justify-content:center; gap:10px;">
                            <img src="{{ $settings['logo_favicon_url'] }}" alt="Favicon" id="preview_logo_favicon"
                                style="width:36px; height:36px; object-fit:contain;">
                            <span class="small text-secondary">Browser Tab Preview</span>
                        </div>
                        <input type="file" name="logo_favicon" id="input_logo_favicon"
                            class="form-control form-control-sm mb-1" accept="image/png,image/jpeg,image/webp">
                        <div class="small text-muted" style="font-size:0.75rem;">Square icon displayed on browser tab and
                            bookmarks. (PNG, JPG, WebP up to 2MB)</div>
                        @if (!empty($settings['logo_favicon']))
                            <div class="form-check mt-2">
                                <input class="form-check-input" type="checkbox" name="remove_logo_favicon"
                                    value="1" id="remove_logo_favicon">
                                <label class="form-check-label small text-danger" for="remove_logo_favicon">Reset to
                                    default favicon</label>
                            </div>
                        @endif
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i> Save System Settings & Logos
                    </button>
                </div>
            </div>
        </div>
    </form>

    <script nonce="{{ \Illuminate\Support\Facades\Vite::cspNonce() }}">
        document.addEventListener('DOMContentLoaded', function() {
            function setupPreview(inputId, imgId) {
                var input = document.getElementById(inputId);
                var img = document.getElementById(imgId);
                if (!input || !img) return;

                input.addEventListener('change', function() {
                    if (input.files && input.files[0]) {
                        var reader = new FileReader();
                        reader.onload = function(e) {
                            img.src = e.target.result;
                        };
                        reader.readAsDataURL(input.files[0]);
                    }
                });
            }

            setupPreview('input_logo_main', 'preview_logo_main');
            setupPreview('input_logo_sidebar', 'preview_logo_sidebar');
            setupPreview('input_logo_invoice', 'preview_logo_invoice');
            setupPreview('input_logo_favicon', 'preview_logo_favicon');
        });
    </script>
@endsection
