<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Schema;
use Throwable;

class BusinessSettings
{
    private ?array $cached = null;

    public const DEFAULTS = [
        'business_name' => 'Hayat Traders',
        'business_subtitle' => 'Batteries Sales & Services',
        'app_label' => 'Warehouse ERP',
        'brand_initials' => 'HT',
        'business_address' => 'Gate # 1, Noman Center, Hawksbay Road, New Truck Stand, Maripur Road, Karachi.',
        'business_phone' => 'Ph: 021-32354866, Cell: 0333-2149904, 0301-3333934',
        'business_email' => 'hayattraders0007@gmail.com',
        'tax_number' => '',
        'invoice_footer' => 'نوٹ: بیٹری ٹوٹنے اور پھٹنے کی کوئی گارنٹی نہیں ہے۔ اوور چارجنگ کی کوئی گارنٹی نہیں ہے۔',
        'logo_main' => '',
        'logo_sidebar' => '',
        'logo_invoice' => '',
        'logo_favicon' => '',
    ];

    public function all(): array
    {
        if ($this->cached !== null) {
            return $this->cached;
        }

        $settings = self::DEFAULTS;

        try {
            if (! Schema::hasTable('settings')) {
                return $this->cached = $this->withComputedLogoUrls($settings);
            }

            foreach (Setting::query()->whereIn('key', array_keys(self::DEFAULTS))->pluck('value', 'key') as $key => $value) {
                $settings[$key] = $value ?? '';
            }
        } catch (Throwable) {
            return $this->cached = $this->withComputedLogoUrls($settings);
        }

        return $this->cached = $this->withComputedLogoUrls($settings);
    }

    private function withComputedLogoUrls(array $settings): array
    {
        $settings['logo_main_url'] = ! empty($settings['logo_main']) && file_exists(public_path($settings['logo_main']))
            ? asset($settings['logo_main'])
            : asset('assets/branding/logo-main.png');

        $settings['logo_sidebar_url'] = ! empty($settings['logo_sidebar']) && file_exists(public_path($settings['logo_sidebar']))
            ? asset($settings['logo_sidebar'])
            : asset('assets/branding/logo-sidebar.png');

        $settings['logo_invoice_url'] = ! empty($settings['logo_invoice']) && file_exists(public_path($settings['logo_invoice']))
            ? asset($settings['logo_invoice'])
            : asset('assets/branding/logo-invoice.png');

        $settings['logo_favicon_url'] = ! empty($settings['logo_favicon']) && file_exists(public_path($settings['logo_favicon']))
            ? asset($settings['logo_favicon'])
            : asset('assets/branding/favicon.png');

        return $settings;
    }

    public function update(array $values): void
    {
        $this->cached = null;
        foreach (self::DEFAULTS as $key => $default) {
            if (! array_key_exists($key, $values)) {
                continue;
            }

            Setting::updateOrCreate(
                ['key' => $key],
                ['group' => 'business', 'value' => trim((string) ($values[$key] ?? ''))]
            );
        }

        $this->cached = null;
    }
}
