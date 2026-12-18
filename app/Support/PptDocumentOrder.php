<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Order of a PPT application's documents.
 *
 * The statutory documents follow the master order. A document added with "Add Document"
 * is filed right under the statutory document its name starts with ("SEAC Agenda 1" goes under
 * "SEAC Agenda"); one that matches none goes to the end, but always above Terms of Reference,
 * which stays the last row.
 */
class PptDocumentOrder
{
    private const LAST = 'terms of reference';
    private const LAST_ALIASES = ['terms of reference', 'environmental clearance'];

    private static function normalize(string $value): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $value)));
    }

    /** Find the master folder whose name prefixes the custom document name (longest match wins). */
    public static function matchFolder(string $documentName, Collection $folders): ?object
    {
        $name = self::normalize($documentName);
        if ($name === '') {
            return null;
        }

        $sorted = $folders->sortByDesc(fn ($f) => mb_strlen(self::normalize((string) $f->name)));
        foreach ($sorted as $folder) {
            $master = self::normalize((string) $folder->name);
            if ($master !== '' && str_starts_with($name, $master)) {
                return $folder;
            }
        }
        // B2 renames the "Terms of Reference" slot to "Environmental Clearance"
        if (str_starts_with($name, 'environmental clearance')) {
            return $folders->first(fn ($f) => self::normalize((string) $f->name) === self::LAST);
        }

        return null;
    }

    /** @param Collection $docs PptDocument models (folder relation loaded)  @param Collection $folders master folders */
    public static function sort(Collection $docs, Collection $folders): Collection
    {
        $order = $folders->pluck('sort_order', 'id');
        $firstFolderId = $folders->first()?->id;
        $names = $folders->mapWithKeys(fn ($f) => [self::normalize((string) $f->name) => (int) $f->sort_order])->all();
        // longest master name first, so "SEIAA ADS & Reply" wins over a shorter prefix
        uksort($names, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
        $lastSlot = $names[self::LAST] ?? (max($names ?: [0]) + 1);
        $beforeLast = (float) $lastSlot - 0.5;

        return $docs->sortBy(function ($d) use ($order, $names, $firstFolderId, $beforeLast) {
            $isStandard = method_exists($d, 'isCustomSlot')
                ? !$d->isCustomSlot()
                : ($d->document_field_id || $d->document_name === optional($d->folder)->name);
            if ($isStandard) {
                return [(float) ($order[$d->folder_id] ?? 999), 0, $d->id];
            }
            $name = self::normalize((string) $d->document_name);
            if (str_starts_with($name, 'environmental clearance')) {
                return [$beforeLast, 1, $d->id];
            }
            foreach ($names as $master => $slot) {
                if ($master !== '' && str_starts_with($name, $master)) {
                    // never below Terms of Reference / Environmental Clearance itself
                    $pos = in_array($master, self::LAST_ALIASES, true) ? $beforeLast : (float) $slot;
                    return [$pos, 1, $d->id];
                }
            }
            // When added under a specific folder in the dossier (not the default first folder), keep it under that folder
            if ($d->folder_id && $d->folder_id !== $firstFolderId && isset($order[$d->folder_id])) {
                $slot = (int) $order[$d->folder_id];
                $pos = self::normalize((string) optional($d->folder)->name) === self::LAST ? $beforeLast : (float) $slot;
                return [$pos, 1, $d->id];
            }
            return [$beforeLast, 2, $d->id];
        })->values();
    }
}
