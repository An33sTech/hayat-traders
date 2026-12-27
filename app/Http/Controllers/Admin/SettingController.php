<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Services\AuditLogger;
use App\Services\BusinessSettings;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;

class SettingController extends Controller
{
    private const ALLOWED_IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    public function edit(BusinessSettings $businessSettings)
    {
        return view('admin.settings.edit', ['settings' => $businessSettings->all()]);
    }

    public function update(UpdateSettingsRequest $request, BusinessSettings $businessSettings, AuditLogger $auditLogger)
    {
        $old = $businessSettings->all();
        $validated = $request->validated();

        $logoKeys = ['logo_main', 'logo_sidebar', 'logo_invoice', 'logo_favicon'];
        $uploadDir = public_path('uploads/branding');

        foreach ($logoKeys as $key) {
            $removeKey = 'remove_'.$key;
            if ($request->boolean($removeKey)) {
                $currentRelative = $old[$key] ?? '';
                $this->safelyDeleteOldFile($currentRelative);
                $validated[$key] = '';
            } elseif ($request->hasFile($key)) {
                if (! File::isDirectory($uploadDir)) {
                    File::makeDirectory($uploadDir, 0755, true);
                }

                $file = $request->file($key);
                $realPath = $file->getRealPath();

                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $actualMime = $finfo ? finfo_file($finfo, $realPath) : mime_content_type($realPath);
                if ($finfo) {
                    finfo_close($finfo);
                }

                $imageInfo = @getimagesize($realPath);

                if (! $imageInfo || ! isset(self::ALLOWED_IMAGE_MIMES[$actualMime])) {
                    throw ValidationException::withMessages([
                        $key => 'Only safe raster image formats (PNG, JPG, WebP) are allowed.',
                    ]);
                }

                $ext = self::ALLOWED_IMAGE_MIMES[$actualMime];
                $filename = "{$key}_".now()->timestamp.'_'.bin2hex(random_bytes(8)).'.'.$ext;

                $file->move($uploadDir, $filename);

                $currentRelative = $old[$key] ?? '';
                $this->safelyDeleteOldFile($currentRelative);

                $validated[$key] = 'uploads/branding/'.$filename;
            }
        }

        $businessSettings->update($validated);
        $new = $businessSettings->all();

        $auditLogger->log(
            'settings.updated',
            null,
            'System business and document settings updated.',
            $old,
            $new,
        );

        return redirect()->route('admin.settings.edit')->with('success', 'System settings updated successfully.');
    }

    private function safelyDeleteOldFile(?string $relative): void
    {
        if (empty($relative) || ! str_starts_with($relative, 'uploads/branding/') || str_contains($relative, '..')) {
            return;
        }

        $fullPath = public_path($relative);
        if (File::exists($fullPath) && File::isFile($fullPath)) {
            File::delete($fullPath);
        }
    }
}
