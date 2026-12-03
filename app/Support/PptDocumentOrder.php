<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Order of a PPT application's documents.
 *
 * The statutory documents follow the master order. A document added with "Add Document"
 * is filed right under the statutory document its name starts with ("SEAC Agenda 1" goes under
 * "SEAC Agenda"); one that matches none goes to the end, but always above Environmental Clearance,
 * which stays the last row.
 */
class PptDocumentOrder
{
    private const LAST = 'environmental clearance';

    /** @param Collection $docs PptDocument models (folder relation loaded)  @param Collection $folders master folders */
    public static function sort(Collection $docs, Collection $folders): Collection
    {
        $order = $folders->pluck('sort_order', 'id');
        $names = $folders->mapWithKeys(fn ($f) => [mb_strtolower(trim($f->name)) => (int) $f->sort_order])->all();
        // longest master name first, so "SEIAA ADS & Reply" wins over a shorter prefix
        uksort($names, fn ($a, $b) => mb_strlen($b) <=> mb_strlen($a));
        $lastSlot = $names[self::LAST] ?? (max($names ?: [0]) + 1);
        $beforeLast = (float) $lastSlot - 0.5;

        return $docs->sortBy(function ($d) use ($order, $names, $lastSlot, $beforeLast) {
            $isStandard = $d->document_field_id || $d->document_name === optional($d->folder)->name;
            if ($isStandard) {
                return [(float) ($order[$d->folder_id] ?? 999), 0, $d->id];
            }
            $name = mb_strtolower(trim((string) $d->document_name));
            foreach ($names as $master => $slot) {
                if ($master !== '' && str_starts_with($name, $master)) {
                    // never below Environmental Clearance itself
                    $pos = $master === self::LAST ? $beforeLast : (float) $slot;
                    return [$pos, 1, $d->id];
                }
            }
            return [$beforeLast, 2, $d->id];
        })->values();
    }
}
