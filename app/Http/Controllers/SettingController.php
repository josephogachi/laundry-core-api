<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    /**
     * Public endpoint to get all settings as a simple key-value object.
     */
    public function index()
    {
        $settings = Setting::pluck('value', 'key');
        return response()->json($settings);
    }

    /**
     * Admin endpoint to save text settings and securely handle file/banner uploads.
     */
    public function update(Request $request)
    {
        // Explicitly list all file keys to exclude from text processing loops
        $fileKeys = [
            'logo_file', 
            'hero_media_file', 
            'promo_banner_file', 
            'company_profile_pdf', 
            'terms_conditions_pdf'
        ];

        // 1. Save all standard text, select, and textarea fields (ignoring file keys)
        foreach ($request->except($fileKeys) as $key => $value) {
            // Safety check: skip any field ending with '_file' or null/undefined values
            if (str_ends_with($key, '_file') || $value === 'undefined' || $value === 'null' || $value === null) {
                continue;
            }

            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value]
            );
        }

        // 2. Explicitly map and handle file/banner uploads to their proper database keys
        $fileMappings = [
            'logo_file'            => 'logo_url',
            'hero_media_file'      => 'hero_media_url',
            'promo_banner_file'    => 'promo_banner_image', // 👈 Added promo banner mapping
            'company_profile_pdf'  => 'company_profile_pdf',
            'terms_conditions_pdf' => 'terms_conditions_pdf',
        ];

        foreach ($fileMappings as $fileKey => $dbKey) {
            if ($request->hasFile($fileKey)) {
                $file = $request->file($fileKey);

                if (is_array($file)) {
                    $file = $file[0];
                }

                if ($file->isValid()) {
                    // Store in storage/app/public/settings
                    $path = $file->store('settings', 'public');
                    $url = asset('storage/' . $path);

                    // Save public asset URL into the database
                    Setting::updateOrCreate(
                        ['key' => $dbKey],
                        ['value' => $url]
                    );
                }
            }
        }

        return response()->json(['message' => 'Settings updated successfully']);
    }
}