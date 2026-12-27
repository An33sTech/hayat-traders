<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;

class UpdateSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermission('settings.manage') ?? false;
    }

    public function rules(): array
    {
        $validateRasterImage = function ($attribute, $value, $fail) {
            if (! $value instanceof UploadedFile || ! $value->isValid()) {
                return;
            }

            $realPath = $value->getRealPath();
            if (! $realPath || ! file_exists($realPath)) {
                $fail("The {$attribute} file is invalid.");

                return;
            }

            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $actualMime = $finfo ? finfo_file($finfo, $realPath) : mime_content_type($realPath);
            if ($finfo) {
                finfo_close($finfo);
            }

            $allowed = ['image/jpeg', 'image/png', 'image/webp'];
            if (! in_array($actualMime, $allowed, true)) {
                $fail("The {$attribute} must be a valid PNG, JPG, or WebP image.");

                return;
            }

            $imageInfo = @getimagesize($realPath);
            if (! $imageInfo) {
                $fail("The {$attribute} is not a valid image file.");
            }
        };

        return [
            'business_name' => ['required', 'string', 'max:150'],
            'business_subtitle' => ['nullable', 'string', 'max:150'],
            'app_label' => ['nullable', 'string', 'max:100'],
            'brand_initials' => ['required', 'string', 'max:5'],
            'business_address' => ['nullable', 'string', 'max:500'],
            'business_phone' => ['nullable', 'string', 'max:50'],
            'business_email' => ['nullable', 'email', 'max:150'],
            'tax_number' => ['nullable', 'string', 'max:100'],
            'invoice_footer' => ['nullable', 'string', 'max:500'],
            'logo_main' => ['nullable', 'file', 'max:4096', $validateRasterImage],
            'logo_sidebar' => ['nullable', 'file', 'max:4096', $validateRasterImage],
            'logo_invoice' => ['nullable', 'file', 'max:4096', $validateRasterImage],
            'logo_favicon' => ['nullable', 'file', 'max:2048', $validateRasterImage],
            'remove_logo_main' => ['nullable', 'boolean'],
            'remove_logo_sidebar' => ['nullable', 'boolean'],
            'remove_logo_invoice' => ['nullable', 'boolean'],
            'remove_logo_favicon' => ['nullable', 'boolean'],
        ];
    }
}
