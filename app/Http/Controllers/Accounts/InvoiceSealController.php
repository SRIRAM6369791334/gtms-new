<?php

namespace App\Http\Controllers\Accounts;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvoiceSealController extends Controller
{
    /**
     * Retrieve the public URL of the uploaded custom seal image if it exists.
     */
    public static function getCustomSealUrl(): ?string
    {
        $dir = public_path('uploads/invoice_seals');
        if (!file_exists($dir)) {
            return null;
        }

        $matches = glob($dir . '/custom_seal.*');
        if (!empty($matches)) {
            $filename = basename($matches[0]);
            return asset('uploads/invoice_seals/' . $filename) . '?v=' . filemtime($matches[0]);
        }

        return null;
    }

    /**
     * File that stores the caption (up to 3 lines) printed under the seal on every invoice
     * (e.g. "Authorized by GTMS"). Kept outside public/ so it is not web-readable.
     */
    public static function captionPath(): string
    {
        return storage_path('app/invoice_seal/caption.txt');
    }

    /**
     * Current caption printed under the seal slot, or null when none is set.
     */
    public static function getSealCaption(): ?string
    {
        $path = self::captionPath();
        if (!is_file($path)) {
            return null;
        }

        $caption = trim((string) file_get_contents($path));

        return $caption !== '' ? $caption : null;
    }

    /**
     * Keep the user's line breaks (Enter = new line), tidy spaces inside each line,
     * drop blank lines and keep at most 3 lines, joined with a newline.
     */
    public static function normalizeCaption(string $caption): string
    {
        $lines = preg_split('/\r\n|\r|\n/', $caption) ?: [];
        $lines = array_map(fn ($l) => trim(preg_replace('/[ \t]+/', ' ', $l)), $lines);
        $lines = array_values(array_filter($lines, fn ($l) => $l !== ''));

        return implode("\n", array_slice($lines, 0, 3));
    }

    /**
     * Save (or clear, when empty) the caption printed under the seal on all invoices.
     */
    public function saveCaption(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'caption' => 'nullable|string|max:120',
        ], [
            'caption.max' => 'Line below seal must be 120 characters or less.',
        ]);

        $caption = self::normalizeCaption((string) ($validated['caption'] ?? ''));
        $path = self::captionPath();

        if ($caption === '') {
            if (is_file($path)) {
                @unlink($path);
            }
        } else {
            if (!is_dir(dirname($path))) {
                mkdir(dirname($path), 0775, true);
            }
            file_put_contents($path, $caption);
        }

        return response()->json([
            'success' => true,
            'caption' => $caption !== '' ? $caption : null,
            'message' => $caption !== '' ? 'Line below seal saved.' : 'Line below seal cleared.',
        ]);
    }

    /**
     * Upload and persist a custom seal & signature image.
     */
    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'seal_image' => 'required|image|mimes:jpeg,png,jpg,webp,svg|max:5120',
        ]);

        $file = $request->file('seal_image');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $filename = 'custom_seal.' . $ext;

        $dir = public_path('uploads/invoice_seals');
        if (!file_exists($dir)) {
            mkdir($dir, 0777, true);
        }

        // Clean up any existing custom_seal files to avoid mismatched extensions
        foreach (glob($dir . '/custom_seal.*') as $old) {
            @unlink($old);
        }

        $file->move($dir, $filename);

        $url = asset('uploads/invoice_seals/' . $filename) . '?v=' . time();

        return response()->json([
            'success' => true,
            'url'     => $url,
            'message' => 'Custom seal and signature uploaded successfully.',
        ]);
    }

    /**
     * Remove the custom seal image, reverting all invoices to blank white space.
     */
    public function remove(): JsonResponse
    {
        $dir = public_path('uploads/invoice_seals');
        if (file_exists($dir)) {
            foreach (glob($dir . '/custom_seal.*') as $file) {
                @unlink($file);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Custom seal removed. Invoices will show blank white space for manual stamping and signing.',
        ]);
    }

    /**
     * Check the current seal status.
     */
    public function status(): JsonResponse
    {
        $url = self::getCustomSealUrl();
        return response()->json([
            'has_seal' => !empty($url),
            'url'      => $url,
            'caption'  => self::getSealCaption(),
        ]);
    }
}
