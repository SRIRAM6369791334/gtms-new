<?php

namespace App\Support;

use App\Models\DgpsSurvey;
use App\Models\DroneSurvey;
use App\Models\EcCertificate;
use App\Models\EnvironmentProject;
use App\Models\LeaseApplication;
use App\Models\MasterProject;
use App\Models\MiningApplication;
use App\Models\PptApplication;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Read-only list of the documents uploaded in the EARLIER stages of an
 * application, shown on a module's page so staff do not have to open the
 * previous module to find a file.
 *
 *   Lease -> Mining -> EC -> PPT -> EC Certificate -> DGPS -> Drone
 *
 * Mining shows Lease; EC shows Lease + Mining; PPT shows Lease + Mining + EC; and so on.
 * Nothing is copied or written: the files stay where they were uploaded.
 *
 * Records are found through the record's own links first, then through the
 * master project (the GTMS common ID) when a link is missing.
 */
class PreviousStageDocuments
{
    /** Pipeline order. */
    private const ORDER = ['lease', 'mining', 'environment', 'ppt', 'ec_certificate', 'dgps', 'drone'];

    private const LABELS = [
        'lease'          => 'Lease Application',
        'mining'         => 'Mining Plan',
        'environment'    => 'Environment Clearance (EC)',
        'ppt'            => 'PPT (SEAC / SEIAA Presentation)',
        'ec_certificate' => 'EC Certificate',
        'dgps'           => 'DGPS Survey',
        'drone'          => 'Drone Survey',
    ];

    /**
     * One entry per earlier record, in pipeline order:
     * ['stage', 'label', 'ref', 'url', 'documents' => Collection of file objects]
     */
    public static function for(Model $record): array
    {
        $current = self::stageOf($record);
        if ($current === null) {
            return [];
        }
        $chain = self::chain($record);
        $before = array_slice(self::ORDER, 0, array_search($current, self::ORDER, true));

        $sections = [];
        foreach ($before as $stage) {
            foreach ($chain[$stage] as $item) {
                $sections[] = [
                    'stage'     => $stage,
                    'label'     => self::LABELS[$stage],
                    'ref'       => self::refOf($item),
                    'url'       => self::urlOf($item),
                    'documents' => self::filesOf($item),
                ];
            }
        }
        return $sections;
    }

    private static function stageOf(Model $m): ?string
    {
        return match (true) {
            $m instanceof LeaseApplication   => 'lease',
            $m instanceof MiningApplication  => 'mining',
            $m instanceof EnvironmentProject => 'environment',
            $m instanceof PptApplication     => 'ppt',
            $m instanceof EcCertificate      => 'ec_certificate',
            $m instanceof DgpsSurvey         => 'dgps',
            $m instanceof DroneSurvey        => 'drone',
            default                          => null,
        };
    }

    /**
     * Earlier records per stage (each a Collection). Walks upward from the
     * record, then fills any gap from the master project.
     */
    private static function chain(Model $record): array
    {
        $found = array_fill_keys(self::ORDER, null);
        $found['ppt'] = collect();

        $set = function (string $stage, $value) use (&$found) {
            if ($stage === 'ppt') {
                if ($value instanceof Collection && $value->isNotEmpty() && $found['ppt']->isEmpty()) {
                    $found['ppt'] = $value;
                }
                return;
            }
            if ($value && $found[$stage] === null) {
                $found[$stage] = $value;
            }
        };
        $set(self::stageOf($record), $record instanceof PptApplication ? collect([$record]) : $record);

        // Walk up: each record knows the ones before it
        for ($pass = 0; $pass < 6; $pass++) {
            if ($d = $found['drone']) {
                $set('dgps', $d->dgpsSurvey);
                $set('lease', $d->leaseApplication);
                $set('mining', $d->miningApplication);
            }
            if ($g = $found['dgps']) {
                $set('ec_certificate', $g->ecCertificate);
                $set('environment', $g->environmentProject);
                $set('mining', $g->miningApplication);
                $set('lease', $g->leaseApplication);
            }
            if ($c = $found['ec_certificate']) {
                $set('environment', $c->environmentProject);
                $set('lease', $c->leaseApplication);
            }
            if ($p = $found['ppt']->first()) {
                $set('environment', $p->environmentProject);
            }
            if ($e = $found['environment']) {
                $set('mining', $e->miningApplication);
                $set('lease', $e->leaseApplication);
                // B1 has a ToR and a Final EC presentation: every PPT of the project
                $set('ppt', $e->pptApplications()->orderBy('id')->get());
            }
            if ($m = $found['mining']) {
                $set('lease', $m->leaseApplication);
            }
        }

        // Master project (common ID) fills what the direct links missed
        $masterId = $record->getAttribute('master_project_id');
        if ($masterId && ($master = MasterProject::find($masterId))) {
            $set('lease', $master->leaseApplication);
            $set('mining', $master->miningApplication);
            $set('environment', $master->environmentProject);
            $set('dgps', $master->dgpsSurvey);
            if ($master->pptApplication) {
                $set('ppt', collect([$master->pptApplication]));
            }
            if ($m = $found['mining']) {
                $set('lease', $m->leaseApplication);
            }
        }

        // Normalise to collections (only records, never the current stage)
        foreach ($found as $stage => $value) {
            $found[$stage] = $value instanceof Collection ? $value->filter()->values() : ($value ? collect([$value]) : collect());
        }
        return $found;
    }

    /** Uploaded files of a record (rows without a file are skipped). */
    private static function filesOf(Model $item): Collection
    {
        $files = collect();

        if ($item instanceof EcCertificate && !empty($item->certificate_file)) {
            $files->push(self::file('Environmental Clearance Certificate', $item->certificate_file, null, $item->created_at, 'Certificate'));
        }

        if (method_exists($item, 'documents')) {
            foreach ($item->documents()->get() as $d) {
                $path = (string) ($d->file_path ?? '');
                if ($path === '') {
                    continue;
                }
                $folder = ($d->getAttribute('folder_id') && method_exists($d, 'folder')) ? $d->folder?->name : null;
                $files->push(self::file(
                    $d->document_name ?: ($d->file_name ?: basename($path)),
                    $path,
                    $d->file_name ?: basename($path),
                    $d->getAttribute('uploaded_at') ?: $d->created_at,
                    $folder,
                    $d->getAttribute('file_size')
                ));
            }
        }
        return $files->values();
    }

    private static function file(string $name, string $path, ?string $fileName, $uploadedAt, ?string $folder, $size = null): object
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
            $m instanceof MiningApplication  => route('process', ['id' => $m->id]),
            $m instanceof EnvironmentProject => route('eviron.show', $m->id),
            $m instanceof PptApplication     => route('ppt-department.show', $m->id),
            $m instanceof EcCertificate      => route('ec-certificate.show', $m->id),
            $m instanceof DgpsSurvey         => route('dgps-survey.show', $m->id),
            $m instanceof DroneSurvey        => route('drone-survey.show', $m->id),
            default                          => null,
        };
    }
}
