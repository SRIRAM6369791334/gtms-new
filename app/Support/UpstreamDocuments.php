<?php

namespace App\Support;

use App\Models\DgpsSurvey;
use App\Models\DroneSurvey;
use App\Models\EcCertificate;
use App\Models\EnvironmentProject;
use App\Models\LeaseApplication;
use App\Models\MiningApplication;
use App\Models\PptApplication;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Documents of the earlier pipeline stages, for read-only view / download on a
 * module's detail page:
 *
 *   Lease → Mining → Environment (EC) → PPT → EC Certificate → DGPS → Drone
 *
 * Mining shows Lease; EC shows Lease + Mining; ... Drone shows everything before it.
 * Links come from the record's own foreign keys first, then from the master
 * project (Common ID). Nothing is written.
 */
class UpstreamDocuments
{
    /** Pipeline order of the stages this class knows. */
    private const ORDER = ['lease', 'mining', 'environment', 'ppt', 'ec_certificate', 'dgps'];

    /**
     * @return array<int, array{stage:string,label:string,ref:string,url:?string,documents:Collection}>
     */
    public static function for(Model $record): array
    {
        $chain = self::resolveChain($record);
        $current = self::stageOf($record);
        $upTo = $current ? array_search($current, [...self::ORDER, 'drone'], true) : count(self::ORDER);

        $sections = [];
        foreach (self::ORDER as $i => $stage) {
            if ($i >= $upTo) {
                break;
            }
            foreach (self::recordsFor($chain, $stage) as $item) {
                $docs = self::documentsOf($item);
                $sections[] = [
                    'stage'     => $stage,
                    'label'     => self::label($stage),
                    'ref'       => self::refOf($item),
                    'url'       => self::urlOf($item),
                    'documents' => $docs,
                ];
            }
        }
        return $sections;
    }

    /** Master project id for the "open full timeline" link (null when none). */
    public static function masterProjectId(Model $record): ?int
    {
        $id = $record->getAttribute('master_project_id');
        if ($id) {
            return (int) $id;
        }
        foreach (self::resolveChain($record) as $item) {
            $items = $item instanceof Collection ? $item : collect([$item]);
            foreach ($items as $m) {
                if ($m && $m->getAttribute('master_project_id')) {
                    return (int) $m->getAttribute('master_project_id');
                }
            }
        }
        return null;
    }

    // ── chain resolution ─────────────────────────────────────

    private static function stageOf(Model $record): ?string
    {
        return match (true) {
            $record instanceof LeaseApplication   => 'lease',
            $record instanceof MiningApplication  => 'mining',
            $record instanceof EnvironmentProject => 'environment',
            $record instanceof PptApplication     => 'ppt',
            $record instanceof EcCertificate      => 'ec_certificate',
            $record instanceof DgpsSurvey         => 'dgps',
            $record instanceof DroneSurvey        => 'drone',
            default                               => null,
        };
    }

    /**
     * Linked records per stage: lease, mining, environment, ppt (collection), ec_certificate, dgps.
     */
    private static function resolveChain(Model $record): array
    {
        $c = ['lease' => null, 'mining' => null, 'environment' => null, 'ppt' => collect(), 'ec_certificate' => null, 'dgps' => null];

        if ($record instanceof DroneSurvey) {
            $c['dgps']   = $record->dgpsSurvey;
            $c['lease']  = $record->leaseApplication;
            $c['mining'] = $record->miningApplication;
        } elseif ($record instanceof DgpsSurvey) {
            $c['lease']          = $record->leaseApplication;
            $c['mining']         = $record->miningApplication;
            $c['environment']    = $record->environmentProject;
            $c['ec_certificate'] = $record->ecCertificate;
        } elseif ($record instanceof EcCertificate) {
            $c['environment'] = $record->environmentProject;
            $c['lease']       = $record->leaseApplication;
        } elseif ($record instanceof PptApplication) {
            $c['environment'] = $record->environmentProject;
        } elseif ($record instanceof EnvironmentProject) {
            $c['mining'] = $record->miningApplication;
            $c['lease']  = $record->leaseApplication;
        } elseif ($record instanceof MiningApplication) {
            $c['lease'] = $record->leaseApplication;
        }

        // Walk upward to fill gaps
        if ($c['dgps']) {
            $c['ec_certificate'] ??= $c['dgps']->ecCertificate;
            $c['environment']    ??= $c['dgps']->environmentProject;
            $c['mining']         ??= $c['dgps']->miningApplication;
            $c['lease']          ??= $c['dgps']->leaseApplication;
        }
        if ($c['ec_certificate']) {
            $c['environment'] ??= $c['ec_certificate']->environmentProject;
            $c['lease']       ??= $c['ec_certificate']->leaseApplication;
        }
        if ($c['environment']) {
            $c['mining'] ??= $c['environment']->miningApplication;
            $c['lease']  ??= $c['environment']->leaseApplication;
            // B1 has a ToR and a Final EC presentation: show every PPT of the project
            $c['ppt'] = $c['environment']->pptApplications()->orderBy('id')->get();
        }
        if ($c['mining']) {
            $c['lease'] ??= $c['mining']->leaseApplication;
        }

        // Fallback: the master project (Common ID) links
        $masterId = $record->getAttribute('master_project_id');
        if ($masterId && ($master = \App\Models\MasterProject::find($masterId))) {
            $c['lease']       ??= $master->leaseApplication;
            $c['mining']      ??= $master->miningApplication;
            $c['environment'] ??= $master->environmentProject;
            $c['dgps']        ??= $master->dgpsSurvey;
            if ($c['ppt']->isEmpty() && $master->pptApplication) {
                $c['ppt'] = collect([$master->pptApplication]);
            }
            if ($c['mining']) {
                $c['lease'] ??= $c['mining']->leaseApplication;
            }
        }

        return $c;
    }

    private static function recordsFor(array $chain, string $stage): Collection
    {
        $v = $chain[$stage] ?? null;
        if ($v instanceof Collection) {
            return $v->filter()->values();
        }
        return $v ? collect([$v]) : collect();
    }

    // ── per-record details ───────────────────────────────────

    /** Uploaded files only, as plain objects for the view. */
    private static function documentsOf(Model $item): Collection
    {
        $docs = collect();

        if ($item instanceof EcCertificate && !empty($item->certificate_file)) {
            $docs->push(self::doc('Environmental Clearance Certificate', $item->certificate_file, null, $item->created_at, 'Certificate'));
        }

        if (method_exists($item, 'documents')) {
            $rows = $item->documents()->with([])->get();
            foreach ($rows as $d) {
                $path = (string) ($d->file_path ?? '');
                if ($path === '') {
                    continue;
                }
                $folder = null;
                if (method_exists($d, 'folder') && $d->getAttribute('folder_id')) {
                    $folder = $d->folder?->name;
                }
                $docs->push(self::doc(
                    $d->document_name ?: ($d->file_name ?: basename($path)),
                    $path,
                    $d->file_name ?: basename($path),
                    $d->getAttribute('uploaded_at') ?: $d->created_at,
                    $folder,
                    $d->getAttribute('file_size')
                ));
            }
        }

        return $docs->values();
    }

    private static function doc(string $name, string $path, ?string $fileName, $uploadedAt, ?string $folder, $size = null): object
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');
        $full = public_path($path);
        $exists = is_file($full);
        return (object) [
            'name'        => $name,
            'file_name'   => $fileName ?: basename($path),
            'url'         => asset($path),
            'ext'         => strtolower(pathinfo($path, PATHINFO_EXTENSION)),
            'size'        => $exists ? @filesize($full) : ($size ? (int) $size : null),
            'exists'      => $exists,
            'folder'      => $folder,
            'uploaded_at' => $uploadedAt,
        ];
    }

    private static function label(string $stage): string
    {
        return match ($stage) {
            'lease'          => 'Lease Application',
            'mining'         => 'Mining Plan',
            'environment'    => 'Environment Clearance',
            'ppt'            => 'PPT (SEAC Presentation)',
            'ec_certificate' => 'EC Certificate',
            'dgps'           => 'DGPS Survey',
            default          => ucfirst($stage),
        };
    }

    private static function refOf(Model $m): string
    {
        return (string) ($m->getAttribute('application_no')
            ?? $m->getAttribute('project_code')
            ?? $m->getAttribute('ec_ref_no')
            ?? $m->getAttribute('survey_no')
            ?? ('#' . $m->getKey()));
    }

    private static function urlOf(Model $m): ?string
    {
        return match (true) {
            $m instanceof LeaseApplication   => route('viewapplication', ['id' => $m->id]),
            $m instanceof MiningApplication  => route('mining.documents', $m->id),
            $m instanceof EnvironmentProject => route('eviron.show', $m->id),
            $m instanceof PptApplication     => route('ppt-department.show', $m->id),
            $m instanceof EcCertificate      => route('ec-certificate.show', $m->id),
            $m instanceof DgpsSurvey         => route('dgps-survey.show', $m->id),
            default                          => null,
        };
    }
}
