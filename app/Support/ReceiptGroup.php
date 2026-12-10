<?php

namespace App\Support;

use App\Models\DgpsSurvey;
use App\Models\DroneSurvey;
use App\Models\EcCertificate;
use App\Models\EcCompliance;
use App\Models\EnvironmentProject;
use App\Models\IssuedInvoice;
use App\Models\LeaseApplication;
use App\Models\MiningApplication;
use App\Models\PaymentReceipt;
use App\Models\PptApplication;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Groups receipts (and their PI / TI / Invoice) by the project's Common ID
 * (GTMS-YYYY-XXXX): one lease taken through Mining, Environment, PPT, EC,
 * DGPS and Drone is one group. A new application of the same customer gets
 * its own Common ID, so it is a separate group. EC Certificate and EC
 * Compliance carry no Common ID: they join through their Environment project.
 * A receipt with no Common ID groups only with receipts of its own application.
 */
class ReceiptGroup
{
    public const MODELS = [
        'lease'          => LeaseApplication::class,
        'mining'         => MiningApplication::class,
        'environment'    => EnvironmentProject::class,
        'ppt'            => PptApplication::class,
        'ec'             => EcCertificate::class,
        'ec_certificate' => EcCertificate::class,
        'ec_compliance'  => EcCompliance::class,
        'dgps'           => DgpsSurvey::class,
        'drone'          => DroneSurvey::class,
    ];

    public const LABELS = [
        'lease'          => 'Lease',
        'mining'         => 'Mining Plan',
        'environment'    => 'Environment Clearance',
        'ppt'            => 'PPT',
        'ec'             => 'EC Certificate',
        'ec_certificate' => 'EC Certificate',
        'ec_compliance'  => 'EC Compliance',
        'dgps'           => 'DGPS Survey',
        'drone'          => 'Drone Survey',
        'general'        => 'General',
    ];

    /** Pipeline order for the list. */
    private const ORDER = ['lease', 'mining', 'environment', 'ppt', 'ec', 'ec_certificate', 'ec_compliance', 'dgps', 'drone', 'general'];

    private const NUMBER_FIELD = [
        LeaseApplication::class   => 'application_no',
        MiningApplication::class  => 'application_no',
        EnvironmentProject::class => 'project_code',
        PptApplication::class     => 'application_no',
        EcCertificate::class      => 'ec_ref_no',
        EcCompliance::class       => 'compliance_no',
        DgpsSurvey::class         => 'survey_no',
        DroneSurvey::class        => 'survey_no',
    ];

    private static function typeOf(?string $type): string
    {
        return strtolower(trim((string) $type));
    }

    /** Type spellings stored in payment_receipts for one kind of application. */
    private static function aliases(string $type): array
    {
        return in_array($type, ['ec', 'ec_certificate'], true) ? ['ec', 'ec_certificate'] : [$type];
    }

    public static function application(PaymentReceipt $receipt): ?Model
    {
        $class = self::MODELS[self::typeOf($receipt->application_type)] ?? null;
        return ($class && $receipt->application_id) ? $class::find($receipt->application_id) : null;
    }

    public static function commonId(?Model $app): ?string
    {
        if (!$app) {
            return null;
        }
        if (filled($app->common_id ?? null)) {
            return $app->common_id;
        }

        $env = null;
        if ($app instanceof EcCompliance) {
            $env = $app->environment_project_id
                ? EnvironmentProject::find($app->environment_project_id)
                : ($app->ec_certificate_id ? EcCertificate::find($app->ec_certificate_id)?->environmentProject : null);
        } elseif ($app instanceof EcCertificate) {
            $env = $app->environment_project_id ? EnvironmentProject::find($app->environment_project_id) : null;
            if (!$env && $app->lease_application_id) {
                return LeaseApplication::whereKey($app->lease_application_id)->value('common_id') ?: null;
            }
        }

        return $env?->common_id ?: null;
    }

    /** Application ids of one Common ID, by receipt type. */
    private static function members(string $commonId): array
    {
        $ids = [];
        foreach (['lease', 'mining', 'environment', 'ppt', 'dgps', 'drone'] as $type) {
            $ids[$type] = self::MODELS[$type]::where('common_id', $commonId)->pluck('id')->all();
        }

        $envIds = $ids['environment'];
        $ids['ec'] = EcCertificate::where(function ($q) use ($envIds, $ids) {
            $q->whereIn('environment_project_id', $envIds ?: [0])
              ->orWhereIn('lease_application_id', $ids['lease'] ?: [0]);
        })->pluck('id')->all();
        $ids['ec_compliance'] = EcCompliance::where(function ($q) use ($envIds, $ids) {
            $q->whereIn('environment_project_id', $envIds ?: [0])
              ->orWhereIn('ec_certificate_id', $ids['ec'] ?: [0]);
        })->pluck('id')->all();

        return $ids;
    }

    /**
     * Every receipt in the same group as this one (this one included), in
     * pipeline order, then oldest first.
     */
    public static function receipts(PaymentReceipt $receipt): Collection
    {
        $type = self::typeOf($receipt->application_type);
        $commonId = self::commonId(self::application($receipt));

        $query = PaymentReceipt::where('customer_id', $receipt->customer_id);

        if ($commonId) {
            $members = self::members($commonId);
            $query->where(function ($q) use ($members) {
                foreach ($members as $memberType => $ids) {
                    if (!$ids) {
                        continue;
                    }
                    $q->orWhere(function ($sq) use ($memberType, $ids) {
                        $sq->whereIn('application_type', self::aliases($memberType))->whereIn('application_id', $ids);
                    });
                }
            });
        } elseif (isset(self::MODELS[$type]) && $receipt->application_id) {
            $query->whereIn('application_type', self::aliases($type))->where('application_id', $receipt->application_id);
        } else {
            $query->whereKey($receipt->id);
        }

        $list = $query->get();
        if (!$list->contains('id', $receipt->id)) {
            $list->push($receipt);
        }

        $rank = array_flip(self::ORDER);
        return $list->sortBy(fn ($r) => [$rank[self::typeOf($r->application_type)] ?? 99, $r->id])->values();
    }

    /** Rows for the group popup. */
    public static function rows(PaymentReceipt $receipt): array
    {
        $list = self::receipts($receipt);
        $invoices = IssuedInvoice::whereIn('receipt_id', $list->pluck('id'))->get()->groupBy('receipt_id');

        $rows = $list->map(function (PaymentReceipt $r) use ($invoices, $receipt) {
            $type = self::typeOf($r->application_type);
            $app = self::application($r);
            $numberField = $app ? (self::NUMBER_FIELD[get_class($app)] ?? null) : null;
            $nos = ($invoices[$r->id] ?? collect())->pluck('invoice_no', 'invoice_type');

            return [
                'id'          => $r->id,
                'receipt_no'  => $r->receipt_number,
                'date'        => $r->transaction_date ? \Illuminate\Support\Carbon::parse($r->transaction_date)->format('d-m-Y') : '',
                'amount'      => inr((float) $r->amount_paid),
                'module'      => self::LABELS[$type] ?? ucfirst($type),
                'app_no'      => $numberField ? (string) ($app->{$numberField} ?? '') : '',
                'proforma'    => $nos['proforma'] ?? null,
                'tax'         => $nos['tax'] ?? null,
                'taxbill'     => $nos['taxbill'] ?? null,
                'current'     => $r->id === $receipt->id,
            ];
        })->all();

        return [
            'common_id' => self::commonId(self::application($receipt)),
            'customer'  => $receipt->customer?->company_name ?: $receipt->customer?->customer_name,
            'rows'      => $rows,
        ];
    }

    /**
     * Group key of each receipt, worked out in a few queries for a whole list:
     * "cid:{customer}:{Common ID}", else "app:{type}:{id}", else "r:{receipt id}".
     *
     * @param  \Illuminate\Support\Collection<int, PaymentReceipt>  $receipts  id, customer_id, application_type, application_id
     * @return array<int, string>
     */
    public static function keys(Collection $receipts): array
    {
        $byType = [];
        foreach ($receipts as $r) {
            $t = self::typeOf($r->application_type);
            if (isset(self::MODELS[$t]) && $r->application_id) {
                $byType[$t === 'ec_certificate' ? 'ec' : $t][] = (int) $r->application_id;
            }
        }

        $cid = []; // "type:id" => Common ID
        $ecEnv = [];
        foreach ($byType as $t => $ids) {
            $ids = array_values(array_unique($ids));
            if (in_array($t, ['lease', 'mining', 'environment', 'ppt', 'dgps', 'drone'], true)) {
                foreach (self::MODELS[$t]::whereIn('id', $ids)->pluck('common_id', 'id') as $id => $c) {
                    if (filled($c)) $cid["$t:$id"] = $c;
                }
            } elseif ($t === 'ec') {
                foreach (EcCertificate::whereIn('id', $ids)->get(['id', 'environment_project_id', 'lease_application_id']) as $c) {
                    $ecEnv["ec:{$c->id}"] = [$c->environment_project_id, $c->lease_application_id];
                }
            } elseif ($t === 'ec_compliance') {
                $comps = EcCompliance::whereIn('id', $ids)->get(['id', 'environment_project_id', 'ec_certificate_id']);
                $certEnv = EcCertificate::whereIn('id', $comps->pluck('ec_certificate_id')->filter())->pluck('environment_project_id', 'id');
                foreach ($comps as $c) {
                    $ecEnv["ec_compliance:{$c->id}"] = [$c->environment_project_id ?: ($certEnv[$c->ec_certificate_id] ?? null), null];
                }
            }
        }
        if ($ecEnv) {
            $envCid = EnvironmentProject::whereIn('id', array_filter(array_column($ecEnv, 0)))->pluck('common_id', 'id');
            $leaseCid = LeaseApplication::whereIn('id', array_filter(array_column($ecEnv, 1)))->pluck('common_id', 'id');
            foreach ($ecEnv as $k => [$env, $lease]) {
                $c = ($env ? ($envCid[$env] ?? null) : null) ?: ($lease ? ($leaseCid[$lease] ?? null) : null);
                if (filled($c)) $cid[$k] = $c;
            }
        }

        $keys = [];
        foreach ($receipts as $r) {
            $t = self::typeOf($r->application_type);
            $t = $t === 'ec_certificate' ? 'ec' : $t;
            $k = "$t:" . (int) $r->application_id;
            $keys[$r->id] = isset($cid[$k]) ? "cid:{$r->customer_id}:{$cid[$k]}"
                : ((isset(self::MODELS[$t]) && $r->application_id) ? "app:$k" : "r:{$r->id}");
        }
        return $keys;
    }

    /** True when every receipt id belongs to the group of the first one. */
    public static function sameGroup(array $ids): bool
    {
        $first = PaymentReceipt::find($ids[0] ?? 0);
        if (!$first) {
            return false;
        }
        $groupIds = self::receipts($first)->pluck('id')->all();
        return empty(array_diff($ids, $groupIds));
    }
}
