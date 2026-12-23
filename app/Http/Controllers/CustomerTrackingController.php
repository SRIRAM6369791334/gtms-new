<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\District;
use App\Models\EcCertificate;
use App\Models\EnvironmentProject;
use App\Models\IssuedInvoice;
use App\Models\LeaseApplication;
use App\Models\MiningApplication;
use App\Models\PptApplication;
use App\Models\DgpsSurvey;
use App\Models\DroneSurvey;
use App\Models\EcCompliance;
use App\Services\InvoiceNumbering;
use App\Support\ReceiptGroup;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class CustomerTrackingController extends Controller
{
    /**
     * Display the Customer 360 Tracking Portal
     */
    public function index(Request $request)
    {
        $query = trim($request->input('q', ''));
        $districtId = $request->input('district_id');
        $appType = $request->input('app_type');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $hasSearch = $query !== '';
        $isFiltered = $hasSearch || !empty($districtId) || !empty($appType) || !empty($dateFrom) || !empty($dateTo);
        $customer = null;

        // If a direct keyword lookup was submitted without conflicting multi-select filters, test for direct customer match
        if ($hasSearch && empty($districtId) && empty($appType) && empty($dateFrom) && empty($dateTo)) {
            $customer = $this->findCustomerByUniversalQuery($query);
        }

        // Global KPI Stats for the Tracking Dashboard
        $stats = [
            'total_customers'  => Customer::count(),
            'total_leases'     => LeaseApplication::count(),
            'total_mining'     => MiningApplication::count(),
            'total_env'        => EnvironmentProject::count(),
            'total_ec_certs'   => EcCertificate::count(),
        ];

        // All districts for dropdown
        $districts = District::orderBy('name')->get();

        // Application types for dropdown
        $appTypes = [
            'lease'          => 'Lease Application',
            'mining'         => 'Mining Plan',
            'environment'    => 'Environment Clearance (B1 / B2)',
            'ec_certificate' => 'EC Certificate',
            'ppt'            => 'PPT Department',
            'dgps'           => 'DGPS Land Survey',
            'drone'          => 'Drone Volumetric Survey',
            'ec_compliance'  => 'EC Half-Yearly Compliance',
        ];

        // Query customers list with filters
        $customersQuery = Customer::with(['district', 'mineral'])
            ->withCount([
                'leaseApplications',
                'miningApplications',
                'environmentProjects',
                'ecCertificates',
                'pptApplications',
                'dgpsSurveys',
                'droneSurveys',
                'ecCompliances',
            ]);

        // 1. Text Query Filter (Customer Unique ID, Name, Aadhaar, PAN, All Phone Numbers, Quarry Name, App No)
        if ($hasSearch) {
            $cleanDigits = preg_replace('/[^0-9]/', '', $query);
            $cleanAlphanumeric = preg_replace('/[^a-zA-Z0-9]/', '', $query);

            $customersQuery->where(function ($subQ) use ($query, $cleanDigits, $cleanAlphanumeric) {
                $subQ->where('customer_name', 'like', "%{$query}%")
                    ->orWhere('company_name', 'like', "%{$query}%")
                    ->orWhere('mimas_no', 'like', "%{$query}%")
                    ->orWhere('aadhaar_no', 'like', "%{$query}%")
                    ->orWhere('pan', 'like', "%{$query}%")
                    ->orWhere('mobile_num', 'like', "%{$query}%")
                    ->orWhere('secondary_mobile_num', 'like', "%{$query}%");

                if (!empty($cleanDigits) && strlen($cleanDigits) >= 4) {
                    $subQ->orWhereRaw("REPLACE(REPLACE(COALESCE(aadhaar_no, ''), '-', ''), ' ', '') LIKE ?", ["%{$cleanDigits}%"]);
                    if (strlen($cleanDigits) === 12) {
                        $dashed = substr($cleanDigits, 0, 4) . '-' . substr($cleanDigits, 4, 4) . '-' . substr($cleanDigits, 8, 4);
                        $spaced = substr($cleanDigits, 0, 4) . ' ' . substr($cleanDigits, 4, 4) . ' ' . substr($cleanDigits, 8, 4);
                        $subQ->orWhere('aadhaar_no', $dashed)->orWhere('aadhaar_no', $spaced);
                    }
                }

                if (!empty($cleanDigits) && strlen($cleanDigits) >= 5) {
                    $subQ->orWhereRaw("REPLACE(REPLACE(REPLACE(COALESCE(mobile_num, ''), '-', ''), ' ', ''), '+91', '') LIKE ?", ["%{$cleanDigits}%"])
                        ->orWhereRaw("REPLACE(REPLACE(REPLACE(COALESCE(secondary_mobile_num, ''), '-', ''), ' ', ''), '+91', '') LIKE ?", ["%{$cleanDigits}%"]);
                    if (strlen($cleanDigits) >= 10) {
                        $last10 = substr($cleanDigits, -10);
                        $subQ->orWhere('mobile_num', 'like', "%{$last10}%")
                            ->orWhere('secondary_mobile_num', 'like', "%{$last10}%");
                    }
                }

                if (!empty($cleanAlphanumeric) && strlen($cleanAlphanumeric) >= 3) {
                    $subQ->orWhereRaw("REPLACE(REPLACE(COALESCE(mimas_no, ''), '-', ''), ' ', '') LIKE ?", ["%{$cleanAlphanumeric}%"]);
                }

                $subQ->orWhereHas('leaseApplications', function ($lq) use ($query) {
                    $lq->where('application_no', 'like', "%{$query}%")
                        ->orWhere('common_id', 'like', "%{$query}%")
                        ->orWhere('village', 'like', "%{$query}%")
                        ->orWhere('taluk', 'like', "%{$query}%")
                        ->orWhere('other_mineral_name', 'like', "%{$query}%");
                })
                ->orWhereHas('miningApplications', function ($mq) use ($query) {
                    $mq->where('application_no', 'like', "%{$query}%")
                        ->orWhere('common_id', 'like', "%{$query}%")
                        ->orWhere('village', 'like', "%{$query}%")
                        ->orWhere('taluk', 'like', "%{$query}%")
                        ->orWhere('other_mineral_name', 'like', "%{$query}%");
                })
                ->orWhereHas('environmentProjects', function ($eq) use ($query) {
                    $eq->where('project_code', 'like', "%{$query}%")
                        ->orWhere('project_name', 'like', "%{$query}%")
                        ->orWhere('location', 'like', "%{$query}%");
                })
                ->orWhereHas('ecCertificates', function ($cq) use ($query) {
                    $cq->where('ec_ref_no', 'like', "%{$query}%")
                        ->orWhere('parivesh_app_no', 'like', "%{$query}%")
                        ->orWhere('applicant_name', 'like', "%{$query}%");
                })
                ->orWhereHas('pptApplications', function ($pq) use ($query) {
                    $pq->where('application_no', 'like', "%{$query}%")
                        ->orWhere('project_name', 'like', "%{$query}%");
                })
                ->orWhereHas('dgpsSurveys', function ($dq) use ($query) {
                    $dq->where('survey_no', 'like', "%{$query}%")
                        ->orWhere('location', 'like', "%{$query}%");
                })
                ->orWhereHas('droneSurveys', function ($drq) use ($query) {
                    $drq->where('survey_no', 'like', "%{$query}%")
                        ->orWhere('location', 'like', "%{$query}%");
                })
                ->orWhereHas('ecCompliances', function ($ecq) use ($query) {
                    $ecq->where('compliance_no', 'like', "%{$query}%")
                        ->orWhere('project_name', 'like', "%{$query}%");
                });
            });
        }

        // 2. District Filter
        if (!empty($districtId)) {
            $customersQuery->where(function ($dq) use ($districtId) {
                $dq->where('district_id', $districtId)
                    ->orWhereHas('leaseApplications', fn($l) => $l->where('district_id', $districtId))
                    ->orWhereHas('miningApplications', fn($m) => $m->where('district_id', $districtId))
                    ->orWhereHas('environmentProjects', fn($e) => $e->where('district_id', $districtId));
            });
        }

        // 3. Application Type Filter
        if (!empty($appType)) {
            switch ($appType) {
                case 'lease':
                    $customersQuery->whereHas('leaseApplications');
                    break;
                case 'mining':
                    $customersQuery->whereHas('miningApplications');
                    break;
                case 'environment':
                    $customersQuery->whereHas('environmentProjects');
                    break;
                case 'ec_certificate':
                    $customersQuery->whereHas('ecCertificates');
                    break;
                case 'ppt':
                    $customersQuery->whereHas('pptApplications');
                    break;
                case 'dgps':
                    $customersQuery->whereHas('dgpsSurveys');
                    break;
                case 'drone':
                    $customersQuery->whereHas('droneSurveys');
                    break;
                case 'ec_compliance':
                    $customersQuery->whereHas('ecCompliances');
                    break;
            }
        }

        // 4. Date-wise Filter (application created time)
        if (!empty($dateFrom) || !empty($dateTo)) {
            $fromDate = !empty($dateFrom) ? Carbon::parse($dateFrom)->startOfDay() : null;
            $toDate = !empty($dateTo) ? Carbon::parse($dateTo)->endOfDay() : null;

            $applyDateRange = function ($builder) use ($fromDate, $toDate) {
                if ($fromDate && $toDate) {
                    $builder->whereBetween('created_at', [$fromDate, $toDate]);
                } elseif ($fromDate) {
                    $builder->where('created_at', '>=', $fromDate);
                } elseif ($toDate) {
                    $builder->where('created_at', '<=', $toDate);
                }
            };

            if (!empty($appType)) {
                switch ($appType) {
                    case 'lease':
                        $customersQuery->whereHas('leaseApplications', $applyDateRange);
                        break;
                    case 'mining':
                        $customersQuery->whereHas('miningApplications', $applyDateRange);
                        break;
                    case 'environment':
                        $customersQuery->whereHas('environmentProjects', $applyDateRange);
                        break;
                    case 'ec_certificate':
                        $customersQuery->whereHas('ecCertificates', $applyDateRange);
                        break;
                    case 'ppt':
                        $customersQuery->whereHas('pptApplications', $applyDateRange);
                        break;
                    case 'dgps':
                        $customersQuery->whereHas('dgpsSurveys', $applyDateRange);
                        break;
                    case 'drone':
                        $customersQuery->whereHas('droneSurveys', $applyDateRange);
                        break;
                    case 'ec_compliance':
                        $customersQuery->whereHas('ecCompliances', $applyDateRange);
                        break;
                }
            } else {
                $customersQuery->where(function ($sub) use ($applyDateRange) {
                    $applyDateRange($sub);
                    $sub->orWhereHas('leaseApplications', $applyDateRange)
                        ->orWhereHas('miningApplications', $applyDateRange)
                        ->orWhereHas('environmentProjects', $applyDateRange)
                        ->orWhereHas('ecCertificates', $applyDateRange)
                        ->orWhereHas('pptApplications', $applyDateRange)
                        ->orWhereHas('dgpsSurveys', $applyDateRange)
                        ->orWhereHas('droneSurveys', $applyDateRange)
                        ->orWhereHas('ecCompliances', $applyDateRange);
                });
            }
        }

        // Fetch matching customer list (paginate if filtered, or latest 6 if initial landing)
        $limit = $isFiltered ? 12 : 6;
        $customersList = $customersQuery->latest()->paginate($limit)->withQueryString();
        $recentCustomers = $customersList;

        // If only 1 customer found in a filtered search, or user searched a specific ID, build dossier
        if (!$customer && $isFiltered && $customersList->total() === 1 && $hasSearch) {
            $customer = $customersList->items()[0];
        }

        $dossierData = null;
        $customerAppsCatalog = collect();
        if ($customer) {
            $dossierData = $this->buildCustomerDossier($customer);
            $customerAppsCatalog = $this->getCustomerApplicationsCatalog($customer);
        }

        return view('pages.customer_tracking.index', compact(
            'customer',
            'query',
            'districtId',
            'appType',
            'dateFrom',
            'dateTo',
            'districts',
            'appTypes',
            'stats',
            'customersList',
            'recentCustomers',
            'isFiltered',
            'dossierData',
            'customerAppsCatalog'
        ));
    }

    /**
     * Show tracking dossier for a specific customer
     */
    public function show($customer)
    {
        if (!$customer instanceof Customer) {
            $cleanDigits = preg_replace('/[^0-9]/', '', (string)$customer);
            $customer = Customer::where('slug', $customer)
                ->orWhere('id', $customer)
                ->orWhere('mimas_no', $customer)
                ->when(strlen($cleanDigits) >= 8, function ($q) use ($cleanDigits, $customer) {
                    $q->orWhere('aadhaar_no', $customer)
                      ->orWhereRaw("REPLACE(REPLACE(COALESCE(aadhaar_no, ''), '-', ''), ' ', '') = ?", [$cleanDigits]);
                })
                ->firstOrFail();
        }
        $stats = [
            'total_customers'  => Customer::count(),
            'total_leases'     => LeaseApplication::count(),
            'total_mining'     => MiningApplication::count(),
            'total_env'        => EnvironmentProject::count(),
            'total_ec_certs'   => EcCertificate::count(),
        ];

        $districts = District::orderBy('name')->get();
        $appTypes = [
            'lease'          => 'Lease Application',
            'mining'         => 'Mining Plan',
            'environment'    => 'Environment Clearance (B1 / B2)',
            'ec_certificate' => 'EC Certificate',
            'ppt'            => 'PPT Department',
            'dgps'           => 'DGPS Land Survey',
            'drone'          => 'Drone Volumetric Survey',
            'ec_compliance'  => 'EC Half-Yearly Compliance',
        ];

        $isFiltered = false;
        $districtId = null;
        $appType = null;
        $dateFrom = null;
        $dateTo = null;

        $customersList = Customer::with(['district', 'mineral'])
            ->withCount(['leaseApplications', 'miningApplications', 'environmentProjects', 'ecCertificates', 'pptApplications', 'dgpsSurveys', 'droneSurveys', 'ecCompliances'])
            ->latest()
            ->paginate(6);
        $recentCustomers = $customersList;

        $dossierData = $this->buildCustomerDossier($customer);
        $customerAppsCatalog = $this->getCustomerApplicationsCatalog($customer);
        $query = $customer->mimas_no ?: $customer->customer_name;

        return view('pages.customer_tracking.index', compact(
            'customer',
            'query',
            'districtId',
            'appType',
            'dateFrom',
            'dateTo',
            'districts',
            'appTypes',
            'stats',
            'customersList',
            'recentCustomers',
            'isFiltered',
            'dossierData',
            'customerAppsCatalog'
        ));
    }

    /**
     * AJAX Live Autocomplete Search Endpoint
     */
    public function search(Request $request)
    {
        $q = trim($request->input('q', ''));
        if (strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $cleanDigits = preg_replace('/[^0-9]/', '', $q);
        $cleanAlphanumeric = preg_replace('/[^a-zA-Z0-9]/', '', $q);

        $customers = Customer::with(['district', 'mineral'])
            ->where(function ($query) use ($q, $cleanDigits, $cleanAlphanumeric) {
                $query->where('customer_name', 'like', "%{$q}%")
                    ->orWhere('company_name', 'like', "%{$q}%")
                    ->orWhere('mimas_no', 'like', "%{$q}%")
                    ->orWhere('aadhaar_no', 'like', "%{$q}%")
                    ->orWhere('mobile_num', 'like', "%{$q}%")
                    ->orWhere('secondary_mobile_num', 'like', "%{$q}%")
                    ->orWhere('pan', 'like', "%{$q}%");

                // Normalized Aadhaar search (e.g. 323268689898, 3232-6868-9898, 3232 6868 9898, or partial 32326868)
                if (!empty($cleanDigits) && strlen($cleanDigits) >= 4) {
                    $query->orWhereRaw("REPLACE(REPLACE(COALESCE(aadhaar_no, ''), '-', ''), ' ', '') LIKE ?", ["%{$cleanDigits}%"]);

                    if (strlen($cleanDigits) === 12) {
                        $dashed = substr($cleanDigits, 0, 4) . '-' . substr($cleanDigits, 4, 4) . '-' . substr($cleanDigits, 8, 4);
                        $spaced = substr($cleanDigits, 0, 4) . ' ' . substr($cleanDigits, 4, 4) . ' ' . substr($cleanDigits, 8, 4);
                        $query->orWhere('aadhaar_no', $dashed)
                              ->orWhere('aadhaar_no', $spaced)
                              ->orWhere('aadhaar_no', $cleanDigits);
                    }
                }

                // Normalized Mobile search across primary and secondary (+91, spaces, dashes)
                if (!empty($cleanDigits) && strlen($cleanDigits) >= 5) {
                    $query->orWhereRaw("REPLACE(REPLACE(REPLACE(COALESCE(mobile_num, ''), '-', ''), ' ', ''), '+91', '') LIKE ?", ["%{$cleanDigits}%"])
                          ->orWhereRaw("REPLACE(REPLACE(REPLACE(COALESCE(secondary_mobile_num, ''), '-', ''), ' ', ''), '+91', '') LIKE ?", ["%{$cleanDigits}%"]);

                    if (strlen($cleanDigits) >= 10) {
                        $last10 = substr($cleanDigits, -10);
                        $query->orWhere('mobile_num', 'like', "%{$last10}%")
                              ->orWhere('secondary_mobile_num', 'like', "%{$last10}%");
                    }
                }

                // Normalized Unique ID (mimas_no) / PAN
                if (!empty($cleanAlphanumeric) && strlen($cleanAlphanumeric) >= 3) {
                    $query->orWhereRaw("REPLACE(REPLACE(COALESCE(mimas_no, ''), '-', ''), ' ', '') LIKE ?", ["%{$cleanAlphanumeric}%"])
                          ->orWhereRaw("REPLACE(REPLACE(COALESCE(pan, ''), '-', ''), ' ', '') LIKE ?", ["%{$cleanAlphanumeric}%"]);
                }

                // Related Applications and Project Name matching
                $query->orWhereHas('leaseApplications', function ($lq) use ($q) {
                    $lq->where('application_no', 'like', "%{$q}%")
                        ->orWhere('common_id', 'like', "%{$q}%")
                        ->orWhere('village', 'like', "%{$q}%")
                        ->orWhere('taluk', 'like', "%{$q}%")
                        ->orWhere('other_mineral_name', 'like', "%{$q}%");
                })
                ->orWhereHas('miningApplications', function ($mq) use ($q) {
                    $mq->where('application_no', 'like', "%{$q}%")
                        ->orWhere('common_id', 'like', "%{$q}%")
                        ->orWhere('village', 'like', "%{$q}%")
                        ->orWhere('taluk', 'like', "%{$q}%")
                        ->orWhere('other_mineral_name', 'like', "%{$q}%");
                })
                ->orWhereHas('environmentProjects', function ($eq) use ($q) {
                    $eq->where('project_code', 'like', "%{$q}%")
                        ->orWhere('project_name', 'like', "%{$q}%")
                        ->orWhere('location', 'like', "%{$q}%");
                })
                ->orWhereHas('ecCertificates', function ($cq) use ($q) {
                    $cq->where('ec_ref_no', 'like', "%{$q}%")
                        ->orWhere('parivesh_app_no', 'like', "%{$q}%")
                        ->orWhere('applicant_name', 'like', "%{$q}%");
                })
                ->orWhereHas('pptApplications', function ($pq) use ($q) {
                    $pq->where('application_no', 'like', "%{$q}%")
                        ->orWhere('project_name', 'like', "%{$q}%");
                })
                ->orWhereHas('dgpsSurveys', function ($dq) use ($q) {
                    $dq->where('survey_no', 'like', "%{$q}%")
                        ->orWhere('location', 'like', "%{$q}%");
                })
                ->orWhereHas('droneSurveys', function ($drq) use ($q) {
                    $drq->where('survey_no', 'like', "%{$q}%")
                        ->orWhere('location', 'like', "%{$q}%");
                })
                ->orWhereHas('ecCompliances', function ($ecq) use ($q) {
                    $ecq->where('compliance_no', 'like', "%{$q}%")
                        ->orWhere('project_name', 'like', "%{$q}%");
                });
            })
            ->take(8)
            ->get();

        $results = $customers->map(function ($c) {
            // Determine active stage
            $stage = 'Profile Registered';
            if ($c->ecCompliances()->exists()) {
                $stage = 'EC Compliance Active';
            } elseif ($c->ecCertificates()->exists()) {
                $stage = 'EC Certificate Issued';
            } elseif ($c->pptApplications()->exists()) {
                $stage = 'PPT Department';
            } elseif ($c->environmentProjects()->exists()) {
                $stage = 'Environment Clearance';
            } elseif ($c->miningApplications()->exists()) {
                $stage = 'Mining Plan';
            } elseif ($c->leaseApplications()->exists()) {
                $stage = 'Lease Application';
            } elseif ($c->dgpsSurveys()->exists()) {
                $stage = 'DGPS Survey';
            } elseif ($c->droneSurveys()->exists()) {
                $stage = 'Drone Survey';
            }

            $maskedAadhaar = null;
            if ($c->aadhaar_no) {
                $cleanAadhaar = preg_replace('/[^0-9]/', '', $c->aadhaar_no);
                if (strlen($cleanAadhaar) >= 8) {
                    $maskedAadhaar = substr($cleanAadhaar, 0, 4) . ' **** ' . substr($cleanAadhaar, -4);
                } else {
                    $maskedAadhaar = $c->aadhaar_no;
                }
            }

            $companyContactsCount = 1;
            if (!empty($c->company_name)) {
                $companyContactsCount = Customer::where('company_name', $c->company_name)->count();
            }

            return [
                'id'                     => $c->id,
                'name'                   => $c->customer_name,
                'company'                => $c->company_name ?: 'Individual Applicant',
                'company_contacts_count' => $companyContactsCount,
                'unique_id'              => $c->mimas_no ?: ('CUST-' . str_pad($c->id, 4, '0', STR_PAD_LEFT)),
                'mimas_no'               => $c->mimas_no,
                'mobile'                 => $c->mobile_num,
                'secondary_mobile'       => $c->secondary_mobile_num,
                'aadhaar'                => $maskedAadhaar,
                'district'               => $c->district?->name ?: 'N/A',
                'active_stage'           => $stage,
                'url'                    => route('customer-tracking.show', $c->slug ?? $c->id),
            ];
        });

        return response()->json(['results' => $results]);
    }

    /**
     * Resolve Customer record by universal keyword
     */
    private function findCustomerByUniversalQuery(string $q): ?Customer
    {
        $q = trim($q);
        $cleanDigits = preg_replace('/[^0-9]/', '', $q);
        $cleanAlphanumeric = preg_replace('/[^a-zA-Z0-9]/', '', $q);

        // 1. Direct ID match (only for short IDs <= 6 digits, to avoid 10-digit mobile or 12-digit Aadhaar being queried as ID)
        if (is_numeric($q) && strlen($q) <= 6) {
            $c = Customer::find($q);
            if ($c) return $c;
        }

        // 2. Aadhaar match: handles raw, plain digits (e.g. 323268689898), dashed (3232-6868-9898), or spaced
        if (!empty($cleanDigits) && strlen($cleanDigits) >= 8) {
            $cAadhaar = Customer::where(function ($aq) use ($q, $cleanDigits) {
                $aq->where('aadhaar_no', $q)
                   ->orWhere('aadhaar_no', $cleanDigits)
                   ->orWhereRaw("REPLACE(REPLACE(COALESCE(aadhaar_no, ''), '-', ''), ' ', '') = ?", [$cleanDigits]);

                if (strlen($cleanDigits) === 12) {
                    $dashed = substr($cleanDigits, 0, 4) . '-' . substr($cleanDigits, 4, 4) . '-' . substr($cleanDigits, 8, 4);
                    $spaced = substr($cleanDigits, 0, 4) . ' ' . substr($cleanDigits, 4, 4) . ' ' . substr($cleanDigits, 8, 4);
                    $aq->orWhere('aadhaar_no', $dashed)
                       ->orWhere('aadhaar_no', $spaced);
                }
            })->first();

            if ($cAadhaar) return $cAadhaar;
        }

        // 3. Mobile match: handles 10 digits, +91, leading 0, or formatted numbers across BOTH primary and secondary
        if (!empty($cleanDigits) && strlen($cleanDigits) >= 10) {
            $last10 = substr($cleanDigits, -10);
            $cMobile = Customer::where(function ($mq) use ($q, $cleanDigits, $last10) {
                $mq->where('mobile_num', $q)
                   ->orWhere('mobile_num', $cleanDigits)
                   ->orWhere('mobile_num', $last10)
                   ->orWhere('secondary_mobile_num', $q)
                   ->orWhere('secondary_mobile_num', $cleanDigits)
                   ->orWhere('secondary_mobile_num', $last10)
                   ->orWhereRaw("RIGHT(REPLACE(REPLACE(REPLACE(COALESCE(mobile_num, ''), '-', ''), ' ', ''), '+91', ''), 10) = ?", [$last10])
                   ->orWhereRaw("RIGHT(REPLACE(REPLACE(REPLACE(COALESCE(secondary_mobile_num, ''), '-', ''), ' ', ''), '+91', ''), 10) = ?", [$last10]);
            })->first();

            if ($cMobile) return $cMobile;
        }

        // 4. Customer Unique ID (mimas_no), PAN, or exact raw match
        $c = Customer::where('mimas_no', $q)
            ->orWhere('pan', $q)
            ->first();
        if ($c) return $c;

        if (!empty($cleanAlphanumeric)) {
            $cUnique = Customer::whereRaw("REPLACE(REPLACE(COALESCE(mimas_no, ''), '-', ''), ' ', '') = ?", [$cleanAlphanumeric])
                ->orWhereRaw("REPLACE(REPLACE(COALESCE(pan, ''), '-', ''), ' ', '') = ?", [$cleanAlphanumeric])
                ->first();
            if ($cUnique) return $cUnique;
        }

        // 5. Match via Application No / Common ID / Project Code across all modules
        $lease = LeaseApplication::where('application_no', $q)->orWhere('common_id', $q)->first();
        if ($lease && $lease->customer) return $lease->customer;

        $mining = MiningApplication::where('application_no', $q)->orWhere('common_id', $q)->first();
        if ($mining && $mining->customer) return $mining->customer;

        $env = EnvironmentProject::where('project_code', $q)->first();
        if ($env && $env->customer) return $env->customer;

        $cert = EcCertificate::where('ec_ref_no', $q)->orWhere('parivesh_app_no', $q)->first();
        if ($cert && $cert->customer) return $cert->customer;

        $ppt = PptApplication::where('application_no', $q)->first();
        if ($ppt && $ppt->customer) return $ppt->customer;

        $dgps = DgpsSurvey::where('survey_no', $q)->first();
        if ($dgps && $dgps->customer) return $dgps->customer;

        $drone = DroneSurvey::where('survey_no', $q)->first();
        if ($drone && $drone->customer) return $drone->customer;

        $comp = EcCompliance::where('compliance_no', $q)->first();
        if ($comp && $comp->customer) return $comp->customer;

        // 6. Match via Project Name / Location in applications
        $envProj = EnvironmentProject::where('project_name', 'like', "%{$q}%")->orWhere('location', 'like', "%{$q}%")->first();
        if ($envProj && $envProj->customer) return $envProj->customer;

        $pptApp = PptApplication::where('project_name', 'like', "%{$q}%")->first();
        if ($pptApp && $pptApp->customer) return $pptApp->customer;

        // 7. Fuzzy search fallback by customer_name, company_name, mimas_no, mobile numbers, or aadhaar
        return Customer::where('customer_name', 'like', "%{$q}%")
            ->orWhere('company_name', 'like', "%{$q}%")
            ->orWhere('mimas_no', 'like', "%{$q}%")
            ->orWhere('mobile_num', 'like', "%{$q}%")
            ->orWhere('secondary_mobile_num', 'like', "%{$q}%")
            ->orWhere('aadhaar_no', 'like', "%{$q}%")
            ->first();
    }

    /**
     * Build comprehensive 360-degree Dossier Data for Customer
     */
    private function buildCustomerDossier(Customer $customer): array
    {
        $customer->load([
            'district',
            'mineral',
            'leaseApplications.district',
            'leaseApplications.mineral',
            'leaseApplications.documents.folder',
            'leaseApplications.surveyNumbers',
            'miningApplications.district',
            'miningApplications.mineral',
            'miningApplications.documents.folder',
            'miningApplications.natureOfWork',
            'miningApplications.planType',
            'environmentProjects.district',
            'environmentProjects.documents.folder',
            'environmentProjects.pptApplications',
            'ecCertificates.environmentProject',
            'pptApplications.district',
            'pptApplications.mineral',
            'pptApplications.documents',
            'dgpsSurveys.documents',
            'droneSurveys.documents',
            'ecCompliances.district',
            'ecCompliances.mineral',
            'ecCompliances.documents',
        ]);

        $companyPartners = !empty($customer->company_name)
            ? Customer::where('company_name', $customer->company_name)->get()
            : collect([$customer]);

        $isCompanyUnified = !empty($customer->company_name) && $companyPartners->count() > 1;

        if ($isCompanyUnified) {
            $partnerIds = $companyPartners->pluck('id')->all();

            $allCustomerLeases = \App\Models\LeaseApplication::with([
                'customer', 'district', 'mineral', 'documents.folder', 'surveyNumbers'
            ])->whereIn('customer_id', $partnerIds)->get();

            $allCustomerMining = \App\Models\MiningApplication::with([
                'customer', 'district', 'mineral', 'documents.folder', 'natureOfWork', 'planType'
            ])->whereIn('customer_id', $partnerIds)->get();

            $allCustomerEnv = \App\Models\EnvironmentProject::with([
                'customer', 'district', 'documents.folder', 'pptApplications', 'ecCertificates'
            ])->whereIn('customer_id', $partnerIds)->get();

            $allCustomerPpt = \App\Models\PptApplication::with([
                'customer', 'district', 'mineral', 'documents'
            ])->whereIn('customer_id', $partnerIds)->get();

            $allCustomerCert = \App\Models\EcCertificate::with([
                'customer', 'environmentProject'
            ])->whereIn('customer_id', $partnerIds)->get();

            $allCustomerComp = \App\Models\EcCompliance::with([
                'customer', 'district', 'mineral', 'documents'
            ])->whereIn('customer_id', $partnerIds)->get();

            $allCustomerDgps = \App\Models\DgpsSurvey::with([
                'customer', 'documents'
            ])->whereIn('customer_id', $partnerIds)->get();

            $allCustomerDrone = \App\Models\DroneSurvey::with([
                'customer', 'documents'
            ])->whereIn('customer_id', $partnerIds)->get();
        } else {
            $allCustomerLeases = $customer->leaseApplications;
            $allCustomerMining = $customer->miningApplications;
            $allCustomerEnv = $customer->environmentProjects;
            $allCustomerPpt = $customer->pptApplications;
            $allCustomerCert = $customer->ecCertificates;
            $allCustomerComp = $customer->ecCompliances;
            $allCustomerDgps = $customer->dgpsSurveys;
            $allCustomerDrone = $customer->droneSurveys;
        }

        // Wizard drafts (Save Draft) are not filed yet: they do not count as a reached stage or a service.
        // An Environment intake draft (ENV-DRAFT-*) moved from a Mining Plan stays in its chain as "Draft".
        $allCustomerPpt   = $allCustomerPpt->reject(fn ($p) => $p->status === 'draft')->values();
        $allCustomerCert  = $allCustomerCert->reject(fn ($c) => $c->status === 'draft')->values();
        $allCustomerComp  = $allCustomerComp->reject(fn ($c) => $c->status === 'draft')->values();
        $allCustomerDgps  = $allCustomerDgps->reject(fn ($s) => $s->survey_status === 'draft')->values();
        $allCustomerDrone = $allCustomerDrone->reject(fn ($s) => $s->survey_status === 'draft')->values();
        $allCustomerEnv   = $allCustomerEnv->reject(fn ($e) => $e->is_intake_draft && !$e->mining_application_id && !$e->lease_application_id)->values();

        // Build Multi-Application Chains (supports 10+ applications, multiple quarries, or direct single entries)
        $allChains = [];
        $consumedMiningIds = [];
        $consumedEnvIds = [];
        $consumedPptIds = [];
        $consumedCertIds = [];
        $consumedCompIds = [];
        $consumedDgpsIds = [];
        $consumedDroneIds = [];

        // 1. Process all Leases as Primary Full-Cycle Application Chains (1. Lease -> 8. Drone)
        foreach ($allCustomerLeases as $l) {
            $mining = $allCustomerMining->where('lease_application_id', $l->id)->first()
                      ?? ($l->common_id ? $allCustomerMining->where('common_id', $l->common_id)->first() : null);

            $env = $allCustomerEnv->where('lease_application_id', $l->id)->first()
                   ?? ($mining ? $allCustomerEnv->where('mining_application_id', $mining->id)->first() : null);

            $ppt = $env ? $allCustomerPpt->where('environment_project_id', $env->id)->first() : null;
            $cert = $allCustomerCert->where('lease_application_id', $l->id)->first()
                    ?? ($env ? $allCustomerCert->where('environment_project_id', $env->id)->first() : null);
            $comp = $env ? $allCustomerComp->where('environment_project_id', $env->id)->first()
                    : ($cert ? $allCustomerComp->where('ec_certificate_id', $cert->id)->first() : null);
            $dgps = $allCustomerDgps->where('lease_application_id', $l->id)->first()
                    ?? ($mining ? $allCustomerDgps->where('mining_application_id', $mining->id)->first() : null);
            $drone = $allCustomerDrone->where('lease_application_id', $l->id)->first()
                    ?? ($mining ? $allCustomerDrone->where('mining_application_id', $mining->id)->first() : null);

            if ($mining) $consumedMiningIds[] = $mining->id;
            if ($env) $consumedEnvIds[] = $env->id;
            if ($ppt) $consumedPptIds[] = $ppt->id;
            if ($cert) $consumedCertIds[] = $cert->id;
            if ($comp) $consumedCompIds[] = $comp->id;
            if ($dgps) $consumedDgpsIds[] = $dgps->id;
            if ($drone) $consumedDroneIds[] = $drone->id;

            // Determine highest reached stage for this lease concession
            $currentStageNum = 1;
            $currentStageLabel = 'Stage 1: Lease';
            if ($drone) {
                $currentStageNum = 8;
                $currentStageLabel = 'Stage 8: Drone 3D';
            } elseif ($dgps) {
                $currentStageNum = 7;
                $currentStageLabel = 'Stage 7: DGPS Survey';
            } elseif ($comp) {
                $currentStageNum = 6;
                $currentStageLabel = 'Stage 6: EC Compliance';
            } elseif ($cert) {
                $currentStageNum = 5;
                $currentStageLabel = 'Stage 5: EC Granted';
            } elseif ($ppt) {
                $currentStageNum = 4;
                $currentStageLabel = 'Stage 4: SEAC Appraisal';
            } elseif ($env) {
                $currentStageNum = 3;
                $currentStageLabel = 'Stage 3: EC Clearance';
            } elseif ($mining) {
                $currentStageNum = 2;
                $currentStageLabel = 'Stage 2: Mining Plan';
            }

            $masterProj = null;
            if ($l->master_project_id) {
                $masterProj = \App\Models\MasterProject::find($l->master_project_id);
            }
            if (!$masterProj && $l->common_id) {
                $masterProj = \App\Models\MasterProject::where('master_application_id', $l->common_id)->first();
            }
            if (!$masterProj) {
                $masterProj = \App\Models\MasterProject::where('lease_application_id', $l->id)->first();
            }

            $allChains[] = [
                'id'                  => 'lease-' . $l->id,
                'type'                => 'lease_chain',
                'service_code'        => 'lease_chain',
                'service_name'        => 'Full Cycle Concession',
                'title'               => ($l->common_id ? '[' . $l->common_id . '] ' : '') . $l->application_no . ' — ' . ($l->village ?: ($l->district?->name ?? '—')),
                'sub_title'           => ($l->taluk ? $l->taluk . ', ' : '') . ($l->district?->name ?? '') . ($l->area_extent_ha ? ' • ' . (is_numeric($l->area_extent_ha) ? number_format((float)$l->area_extent_ha, 2) : $l->area_extent_ha) . ' Ha' : ''),
                'village'             => $l->village ?: '—',
                'taluk'               => $l->taluk ?: '',
                'district_name'       => $l->district?->name ?: 'District not set',
                'district_id'         => $l->district_id,
                'area_extent_ha'      => $this->parseAreaExtentToFloat($l->area_extent_ha) ?? 0,
                'area_display'        => $l->area_extent_ha ?: null,
                'mineral_name'        => $l->mineral?->name ?: ($l->other_mineral_name ?: 'Not specified'),
                'survey_nos'          => $l->surveyNumbers ? $l->surveyNumbers->pluck('survey_no')->filter()->implode(', ') : '',
                'status'              => $l->status ?: 'draft',
                'current_stage_num'   => $currentStageNum,
                'current_stage_label' => $currentStageLabel,
                'progress_pct'        => round(($currentStageNum / 8) * 100),
                'is_direct'           => false,
                'entry_stage'         => 1,
                'action_url'          => route('viewapplication') . '?id=' . $l->id,
                'applicant_name'      => $l->customer?->customer_name ?: $customer->customer_name,
                'applicant_mimas'     => $l->customer?->mimas_no ?: $customer->mimas_no,
                'applicant_customer_id' => $l->customer_id,
                'master_project_id'   => $masterProj?->id,
                'master_project_code' => $masterProj?->master_application_id ?: $l->common_id,
                'master_project_url'  => $masterProj ? route('master-pipeline.timeline', $masterProj->id) : null,
                'master_active_stage' => $masterProj ? $masterProj->stage_label : $currentStageLabel,
                'master_status'       => $masterProj ? $masterProj->status : $l->status,
                'lease'               => $l,
                'mining'              => $mining,
                'env'                 => $env,
                'ppt'                 => $ppt,
                'cert'                => $cert,
                'compliance'          => $comp,
                'dgps'                => $dgps,
                'drone'               => $drone,
            ];
        }

        // 2. Standalone Mining Plans
        foreach ($allCustomerMining as $m) {
            if (in_array($m->id, $consumedMiningIds)) continue;
            $env = $allCustomerEnv->where('mining_application_id', $m->id)->first();
            $ppt = $env ? $allCustomerPpt->where('environment_project_id', $env->id)->first() : null;
            $cert = $env ? $allCustomerCert->where('environment_project_id', $env->id)->first() : null;
            $comp = $env ? $allCustomerComp->where('environment_project_id', $env->id)->first() : null;
            $dgps = $allCustomerDgps->where('mining_application_id', $m->id)->first();
            $drone = $allCustomerDrone->where('mining_application_id', $m->id)->first();

            if ($env) $consumedEnvIds[] = $env->id;
            if ($ppt) $consumedPptIds[] = $ppt->id;
            if ($cert) $consumedCertIds[] = $cert->id;
            if ($comp) $consumedCompIds[] = $comp->id;
            if ($dgps) $consumedDgpsIds[] = $dgps->id;
            if ($drone) $consumedDroneIds[] = $drone->id;

            $allChains[] = [
                'id'             => 'mining-' . $m->id,
                'type'           => 'direct_mining',
                'service_code'   => 'mining',
                'service_name'   => 'Direct Mining Plan',
                'icon'           => 'bi-hammer',
                'badge_class'    => 'bg-warning-subtle text-warning-emphasis',
                'ref_no'         => $m->application_no,
                'title'          => ($m->common_id ? '[' . $m->common_id . '] ' : '') . $m->application_no . ' — Direct Mining Plan',
                'sub_title'      => ($m->taluk ? $m->taluk . ', ' : '') . ($m->district?->name ?? '—'),
                'location'       => ($m->village ? $m->village . ', ' : '') . ($m->district?->name ?? '—'),
                'district_name'  => $m->district?->name ?? 'District not set',
                'district_id'    => $m->district_id,
                'area_extent_ha' => $this->parseAreaExtentToFloat($m->area_extent_ha) ?? 0,
                'area_display'   => $m->area_extent_ha ?: null,
                'mineral_name'   => $m->mineral?->name ?? '',
                'status'         => $m->status ?: 'draft',
                'date'           => $m->created_at?->format('d M Y'),
                'action_url'     => url('/process?id=' . $m->id),
                'is_direct'      => true,
                'entry_stage'    => 2,
                'applicant_name' => $m->customer?->customer_name ?: $customer->customer_name,
                'applicant_mimas' => $m->customer?->mimas_no ?: $customer->mimas_no,
                'applicant_customer_id' => $m->customer_id,
                'lease'          => null,
                'mining'         => $m,
                'env'            => $env,
                'ppt'            => $ppt,
                'cert'           => $cert,
                'compliance'     => $comp,
                'dgps'           => $dgps,
                'drone'          => $drone,
            ];
        }

        // 3. Standalone Environment Projects
        foreach ($allCustomerEnv as $e) {
            if (in_array($e->id, $consumedEnvIds)) continue;
            $ppt = $allCustomerPpt->where('environment_project_id', $e->id)->first();
            $cert = $allCustomerCert->where('environment_project_id', $e->id)->first();
            $comp = $allCustomerComp->where('environment_project_id', $e->id)->first();

            if ($ppt) $consumedPptIds[] = $ppt->id;
            if ($cert) $consumedCertIds[] = $cert->id;
            if ($comp) $consumedCompIds[] = $comp->id;

            $allChains[] = [
                'id'             => 'env-' . $e->id,
                'type'           => 'direct_env',
                'service_code'   => 'environment',
                'service_name'   => 'Environment Clearance (' . ($e->category_badge ?: 'B2') . ')',
                'icon'           => 'bi-tree',
                'badge_class'    => 'bg-success-subtle text-success-emphasis',
                'ref_no'         => $e->project_code,
                'title'          => $e->project_code . ' — Direct Environment Clearance (' . $e->category_badge . ')',
                'sub_title'      => $e->project_name,
                'location'       => $e->location ?: ($e->district?->name ?? '—'),
                'district_name'  => $e->district?->name ?? 'District not set',
                'district_id'    => $e->district_id,
                'area_extent_ha' => 0,
                'mineral_name'   => null,
                'status'         => $e->status ?: 'draft',
                'date'           => $e->created_at?->format('d M Y'),
                'action_url'     => route('eviron.show', $e->id),
                'is_direct'      => true,
                'entry_stage'    => 3,
                'applicant_name' => $e->customer?->customer_name ?: $customer->customer_name,
                'applicant_mimas' => $e->customer?->mimas_no ?: $customer->mimas_no,
                'applicant_customer_id' => $e->customer_id,
                'lease'          => null,
                'mining'         => null,
                'env'            => $e,
                'ppt'            => $ppt,
                'cert'           => $cert,
                'compliance'     => $comp,
                'dgps'           => null,
                'drone'          => null,
            ];
        }

        // 4. Standalone PPT Applications
        foreach ($allCustomerPpt as $p) {
            if (in_array($p->id, $consumedPptIds)) continue;
            $allChains[] = [
                'id'             => 'ppt-' . $p->id,
                'type'           => 'direct_ppt',
                'service_code'   => 'ppt',
                'service_name'   => 'SEAC Presentation',
                'icon'           => 'bi-easel',
                'badge_class'    => 'bg-primary-subtle text-primary-emphasis',
                'ref_no'         => $p->application_no,
                'title'          => $p->application_no . ' — Direct SEAC Presentation (' . ucwords(str_replace('_', ' ', $p->presentation_stage ?: 'General')) . ')',
                'sub_title'      => $p->project_name,
                'location'       => $p->district?->name ?? 'State Level',
                'district_name'  => $p->district?->name ?? 'District not set',
                'district_id'    => $p->district_id,
                'area_extent_ha' => 0,
                'mineral_name'   => $p->mineral?->name,
                'status'         => $p->status ?: 'draft',
                'date'           => $p->created_at?->format('d M Y'),
                'action_url'     => route('ppt-department.show', $p->id),
                'is_direct'      => true,
                'entry_stage'    => 4,
                'applicant_name' => $p->customer?->customer_name ?: $customer->customer_name,
                'applicant_mimas' => $p->customer?->mimas_no ?: $customer->mimas_no,
                'applicant_customer_id' => $p->customer_id,
                'lease'          => null,
                'mining'         => null,
                'env'            => null,
                'ppt'            => $p,
                'cert'           => null,
                'compliance'     => null,
                'dgps'           => null,
                'drone'          => null,
            ];
        }

        // 5. Standalone EC Certificates
        foreach ($allCustomerCert as $c) {
            if (in_array($c->id, $consumedCertIds)) continue;
            $comp = $allCustomerComp->where('ec_certificate_id', $c->id)->first();
            if ($comp) $consumedCompIds[] = $comp->id;

            $allChains[] = [
                'id'             => 'cert-' . $c->id,
                'type'           => 'direct_cert',
                'service_code'   => 'ec_certificate',
                'service_name'   => 'EC Certificate Order',
                'icon'           => 'bi-award',
                'badge_class'    => 'bg-info-subtle text-info-emphasis',
                'ref_no'         => $c->ec_ref_no,
                'title'          => $c->ec_ref_no . ' — Direct EC Certificate',
                'sub_title'      => 'Issued: ' . ($c->issue_date ? $c->issue_date->format('d M Y') : 'Active'),
                'location'       => $c->location ?: '—',
                'district_name'  => 'District not set',
                'district_id'    => null,
                'area_extent_ha' => (float) ($c->extent_ha ?? 0),
                'mineral_name'   => null,
                'status'         => $c->status ?: 'active',
                'date'           => $c->issue_date?->format('d M Y') ?: $c->created_at?->format('d M Y'),
                'action_url'     => route('ec-certificate.show', $c->id),
                'is_direct'      => true,
                'entry_stage'    => 5,
                'applicant_name' => $c->customer?->customer_name ?: $customer->customer_name,
                'applicant_mimas' => $c->customer?->mimas_no ?: $customer->mimas_no,
                'applicant_customer_id' => $c->customer_id,
                'lease'          => null,
                'mining'         => null,
                'env'            => null,
                'ppt'            => null,
                'cert'           => $c,
                'compliance'     => $comp,
                'dgps'           => null,
                'drone'          => null,
            ];
        }

        // 6. Standalone EC Compliances
        foreach ($allCustomerComp as $comp) {
            if (in_array($comp->id, $consumedCompIds)) continue;
            $allChains[] = [
                'id'             => 'compliance-' . $comp->id,
                'type'           => 'direct_compliance',
                'service_code'   => 'ec_compliance',
                'service_name'   => 'Half-Yearly EC Compliance',
                'icon'           => 'bi-clipboard-check',
                'badge_class'    => 'bg-info-subtle text-info-emphasis',
                'ref_no'         => $comp->compliance_no,
                'title'          => $comp->compliance_no . ' — Direct Half-Yearly Compliance (' . ($comp->compliance_period ?: 'Period') . ')',
                'sub_title'      => $comp->project_name ?: 'Statutory Half-Yearly Compliance Filing',
                'location'       => ($comp->village ? $comp->village . ', ' : '') . ($comp->district?->name ?? '—'),
                'district_name'  => $comp->district?->name ?? 'District not set',
                'district_id'    => $comp->district_id,
                'area_extent_ha' => 0,
                'mineral_name'   => $comp->mineral?->name,
                'status'         => $comp->status ?: 'draft',
                'date'           => $comp->created_at?->format('d M Y'),
                'action_url'     => route('ec-compliance.show', $comp->id),
                'is_direct'      => true,
                'entry_stage'    => 6,
                'applicant_name' => $comp->customer?->customer_name ?: $customer->customer_name,
                'applicant_mimas' => $comp->customer?->mimas_no ?: $customer->mimas_no,
                'applicant_customer_id' => $comp->customer_id,
                'lease'          => null,
                'mining'         => null,
                'env'            => null,
                'ppt'            => null,
                'cert'           => null,
                'compliance'     => $comp,
                'dgps'           => null,
                'drone'          => null,
            ];
        }

        // 7. Standalone DGPS Surveys
        foreach ($allCustomerDgps as $dgps) {
            if (in_array($dgps->id, $consumedDgpsIds)) continue;
            $allChains[] = [
                'id'             => 'dgps-' . $dgps->id,
                'type'           => 'direct_dgps',
                'service_code'   => 'dgps',
                'service_name'   => 'DGPS Land Survey',
                'icon'           => 'bi-geo-alt-fill',
                'badge_class'    => 'bg-indigo-subtle text-indigo',
                'ref_no'         => $dgps->survey_no,
                'title'          => $dgps->survey_no . ' — Direct DGPS Land Survey',
                'sub_title'      => $dgps->location ?: 'Boundary Pillar Survey',
                'location'       => $dgps->location ?: 'Boundary Pillar Demarcation',
                'district_name'  => 'District not set',
                'district_id'    => null,
                'area_extent_ha' => $this->parseAreaExtentToFloat($dgps->lease_area_ha ?? $dgps->lease_area) ?? 0,
                'area_display'   => $dgps->surveyed_area_ha ?: ($dgps->lease_area_ha ?: null),
                'mineral_name'   => null,
                'status'         => $dgps->survey_status ?: 'scheduled',
                'date'           => $dgps->survey_date?->format('d M Y') ?: $dgps->created_at?->format('d M Y'),
                'action_url'     => route('dgps-survey.show', $dgps->id),
                'is_direct'      => true,
                'entry_stage'    => 7,
                'applicant_name' => $dgps->customer?->customer_name ?: $customer->customer_name,
                'applicant_mimas' => $dgps->customer?->mimas_no ?: $customer->mimas_no,
                'applicant_customer_id' => $dgps->customer_id,
                'lease'          => null,
                'mining'         => null,
                'env'            => null,
                'ppt'            => null,
                'cert'           => null,
                'compliance'     => null,
                'dgps'           => $dgps,
                'drone'          => null,
            ];
        }

        // 8. Standalone Drone Surveys
        foreach ($allCustomerDrone as $drone) {
            if (in_array($drone->id, $consumedDroneIds)) continue;
            $allChains[] = [
                'id'             => 'drone-' . $drone->id,
                'type'           => 'direct_drone',
                'service_code'   => 'drone',
                'service_name'   => 'Drone Volumetric Survey',
                'icon'           => 'bi-camera-video-fill',
                'badge_class'    => 'bg-warning-subtle text-warning-emphasis',
                'ref_no'         => $drone->survey_no,
                'title'          => $drone->survey_no . ' — Direct Drone Volumetric Survey',
                'sub_title'      => $drone->location ?: 'Aerial Photogrammetry Survey',
                'location'       => $drone->location ?: 'Quarry Pit Volumetric Scan',
                'district_name'  => 'District not set',
                'district_id'    => null,
                'area_extent_ha' => $this->parseAreaExtentToFloat($drone->lease_area) ?? 0,
                'area_display'   => $drone->lease_area ?: null,
                'mineral_name'   => null,
                'status'         => $drone->survey_status ?: 'completed',
                'date'           => $drone->flight_date?->format('d M Y') ?: $drone->created_at?->format('d M Y'),
                'action_url'     => route('drone-survey.show', $drone->id),
                'is_direct'      => true,
                'entry_stage'    => 8,
                'applicant_name' => $drone->customer?->customer_name ?: $customer->customer_name,
                'applicant_mimas' => $drone->customer?->mimas_no ?: $customer->mimas_no,
                'applicant_customer_id' => $drone->customer_id,
                'lease'          => null,
                'mining'         => null,
                'env'            => null,
                'ppt'            => null,
                'cert'           => null,
                'compliance'     => null,
                'dgps'           => null,
                'drone'          => $drone,
            ];
        }

        // Split into Type 1 (Full Lifecycle Chains) vs Type 2 (Standalone Single Services)
        $fullCycleChains = array_values(array_filter($allChains, fn($c) => !$c['is_direct'] || $c['type'] === 'lease_chain'));
        $standaloneServices = array_values(array_filter($allChains, fn($c) => !empty($c['is_direct'])));

        // Extract District Groups across Full Cycle Chains (e.g. Salem, Dharmapuri, Namakkal)
        $districtGroups = [];
        foreach ($fullCycleChains as $fc) {
            $dName = $fc['district_name'] ?: 'District not set';
            $dId = $fc['district_id'] ?: 0;
            if (!isset($districtGroups[$dName])) {
                $districtGroups[$dName] = [
                    'district_id'   => $dId,
                    'district_name' => $dName,
                    'count'         => 0,
                    'total_area'    => 0.0,
                    'chains'        => [],
                ];
            }
            $districtGroups[$dName]['count']++;
            $districtGroups[$dName]['total_area'] += (float) ($fc['area_extent_ha'] ?? 0);
            $districtGroups[$dName]['chains'][] = $fc;
        }
        ksort($districtGroups);

        // Resolve Active Selected Chain based on user switch request
        $requestedChainId = request('chain') ?? (request('lease_id') ? 'lease-' . request('lease_id') : null);
        $requestedTab = request('tab'); // 'full_cycle' or 'standalone'

        $selectedChain = null;
        if ($requestedChainId) {
            foreach ($allChains as $ch) {
                if ($ch['id'] === $requestedChainId) {
                    $selectedChain = $ch;
                    break;
                }
            }
        }

        if (!$selectedChain) {
            if ($requestedTab === 'standalone' && !empty($standaloneServices)) {
                $selectedChain = $standaloneServices[0];
            } elseif (!empty($fullCycleChains)) {
                $selectedChain = $fullCycleChains[0];
            } elseif (!empty($standaloneServices)) {
                $selectedChain = $standaloneServices[0];
            } elseif (!empty($allChains)) {
                $selectedChain = $allChains[0];
            }
        }

        $selectedChainId = $selectedChain['id'] ?? null;

        // Determine Active Tab ('portfolio', 'lifecycle', 'standalone', 'vault')
        if (count($fullCycleChains) === 0) {
            // For clients with 0 full-cycle chains, only standalone or vault can be active
            if (in_array($requestedTab, ['standalone', 'vault'])) {
                $activeTab = $requestedTab;
            } else {
                $activeTab = count($standaloneServices) > 0 ? 'standalone' : 'vault';
            }
        } elseif (in_array($requestedTab, ['portfolio', 'lifecycle', 'standalone', 'vault'])) {
            $activeTab = $requestedTab;
        } elseif ($requestedTab === 'full_cycle') {
            $activeTab = (count($fullCycleChains) > 1 && !$requestedChainId) ? 'portfolio' : 'lifecycle';
        } elseif ($requestedChainId) {
            $activeTab = 'lifecycle';
        } elseif (count($fullCycleChains) > 1) {
            $activeTab = 'portfolio';
        } elseif (count($fullCycleChains) === 1) {
            $activeTab = 'lifecycle';
        } elseif (count($standaloneServices) > 0) {
            $activeTab = 'standalone';
        } else {
            $activeTab = 'portfolio';
        }

        $activeCategory = in_array($activeTab, ['portfolio', 'lifecycle']) ? 'full_cycle' : ($activeTab === 'standalone' ? 'standalone' : 'full_cycle');

        $leaseApp = $selectedChain['lease'] ?? null;
        $miningApp = $selectedChain['mining'] ?? null;
        $envProj = $selectedChain['env'] ?? null;
        $pptApp = $selectedChain['ppt'] ?? null;
        $ecCert = $selectedChain['cert'] ?? null;
        $ecCompliance = $selectedChain['compliance'] ?? null;
        $dgpsSurvey = $selectedChain['dgps'] ?? null;
        $droneSurvey = $selectedChain['drone'] ?? null;
        $isDirectEntry = $selectedChain['is_direct'] ?? false;
        $entryStage = $selectedChain['entry_stage'] ?? 1;

        // Canonical 8-Stage Lifecycle Stepper
        $stepper = [
            1 => [
                'name'        => 'Lease Application',
                'short_name'  => 'Lease',
                'status'      => $leaseApp ? ($leaseApp->status === 'approved' ? 'completed' : 'in_progress') : ($isDirectEntry && $entryStage > 1 ? 'bypassed' : 'pending'),
                'app_no'      => $leaseApp?->application_no ?: ($isDirectEntry && $entryStage > 1 ? 'Direct Walk-in' : 'Not started'),
                'date'        => $leaseApp?->created_at ? $leaseApp->created_at->format('d M Y') : null,
                'badge_color' => $leaseApp ? ($leaseApp->status === 'approved' ? 'success' : 'warning') : ($isDirectEntry && $entryStage > 1 ? 'info' : 'secondary'),
                'icon'        => 'bi-file-earmark-text',
                'url'         => $leaseApp ? (route('viewapplication') . '?id=' . $leaseApp->id) : route('step1'),
            ],
            2 => [
                'name'        => 'Mining Plan',
                'short_name'  => 'Mining',
                'status'      => $miningApp ? ($miningApp->status === 'approved' ? 'completed' : 'in_progress') : ($isDirectEntry && $entryStage > 2 ? 'bypassed' : 'pending'),
                'app_no'      => $miningApp?->application_no ?: ($isDirectEntry && $entryStage > 2 ? 'Direct Walk-in' : 'Not started'),
                'date'        => $miningApp?->created_at ? $miningApp->created_at->format('d M Y') : null,
                'badge_color' => $miningApp ? ($miningApp->status === 'approved' ? 'success' : 'warning') : ($isDirectEntry && $entryStage > 2 ? 'info' : 'secondary'),
                'icon'        => 'bi-hammer',
                'url'         => $miningApp ? url('/process?id=' . $miningApp->id) : route('newapplication'),
            ],
            3 => [
                'name'        => 'Environment Clearance',
                'short_name'  => 'EC (B1/B2)',
                'status'      => $envProj ? ($envProj->status === 'approved' ? 'completed' : 'in_progress') : ($isDirectEntry && $entryStage > 3 ? 'bypassed' : 'pending'),
                'app_no'      => $envProj?->project_code ?: ($isDirectEntry && $entryStage > 3 ? 'Direct Walk-in' : 'Not started'),
                'date'        => $envProj?->created_at ? $envProj->created_at->format('d M Y') : null,
                'badge_color' => $envProj ? ($envProj->status === 'approved' ? 'success' : 'warning') : ($isDirectEntry && $entryStage > 3 ? 'info' : 'secondary'),
                'icon'        => 'bi-tree',
                'url'         => $envProj ? route('eviron.show', $envProj->id) : route('eviron.index'),
                'sub_category'=> $envProj?->category_badge,
            ],
            4 => [
                'name'        => 'PPT Presentation',
                'short_name'  => 'PPT / SEAC',
                'status'      => $pptApp ? (in_array(strtolower($pptApp->status), ['approved', 'completed']) ? 'completed' : 'in_progress') : ($envProj ? 'ready' : ($isDirectEntry && $entryStage > 4 ? 'bypassed' : 'pending')),
                'app_no'      => $pptApp?->application_no ?: ($envProj ? 'Awaiting ToR' : ($isDirectEntry && $entryStage > 4 ? 'Direct Walk-in' : 'Pending EC')),
                'date'        => $pptApp?->created_at ? $pptApp->created_at->format('d M Y') : null,
                'badge_color' => $pptApp ? (in_array(strtolower($pptApp->status), ['approved', 'completed']) ? 'success' : 'info') : ($envProj ? 'warning' : 'secondary'),
                'icon'        => 'bi-easel',
                'url'         => $pptApp ? route('ppt-department.show', $pptApp->id) : route('ppt-department.step', 1),
                'is_loop'     => ($envProj && $envProj->category === 'B1'),
                'loop_details'=> ($envProj && $envProj->category === 'B1') ? ($envProj->b1_stage === 'completed' ? 'ToR & Final EIA Approved' : 'ToR ↔ EIA 2-Round Loop') : null,
            ],
            5 => [
                'name'        => 'EC Certificate',
                'short_name'  => 'EC Order',
                'status'      => $ecCert ? 'completed' : ($envProj && $envProj->status === 'approved' ? 'ready' : ($isDirectEntry && $entryStage > 5 ? 'bypassed' : 'pending')),
                'app_no'      => $ecCert?->ec_ref_no ?: 'Not issued',
                'date'        => $ecCert?->issue_date ? $ecCert->issue_date->format('d M Y') : null,
                'badge_color' => $ecCert ? 'success' : ($envProj && $envProj->status === 'approved' ? 'warning' : 'secondary'),
                'icon'        => 'bi-award',
                'url'         => $ecCert ? route('ec-certificate.show', $ecCert->id) : route('ec-certificate.step', 1),
            ],
            6 => [
                'name'        => 'EC Compliance',
                'short_name'  => 'Half-Yearly',
                'status'      => $ecCompliance ? (in_array(strtolower($ecCompliance->status), ['completed', 'uploaded_to_parivesh']) ? 'completed' : 'in_progress') : ($ecCert ? 'ready' : 'pending'),
                'app_no'      => $ecCompliance?->compliance_no ?: 'Not filed',
                'date'        => $ecCompliance?->created_at ? $ecCompliance->created_at->format('d M Y') : null,
                'badge_color' => $ecCompliance ? (in_array(strtolower($ecCompliance->status), ['completed', 'uploaded_to_parivesh']) ? 'success' : 'info') : ($ecCert ? 'warning' : 'secondary'),
                'icon'        => 'bi-clipboard-check',
                'url'         => $ecCompliance ? route('ec-compliance.show', $ecCompliance->id) : route('ec-compliance.step', 1),
            ],
            7 => [
                'name'        => 'DGPS Land Survey',
                'short_name'  => 'DGPS Survey',
                // handed over to Drone also counts as done
                'status'      => $dgpsSurvey ? ((in_array(strtolower($dgpsSurvey->survey_status), ['completed', 'verified']) || $droneSurvey) ? 'completed' : 'in_progress') : 'pending',
                'app_no'      => $dgpsSurvey?->survey_no ?: 'Not scheduled',
                'date'        => $dgpsSurvey?->survey_date ? $dgpsSurvey->survey_date->format('d M Y') : null,
                'badge_color' => $dgpsSurvey ? ((in_array(strtolower($dgpsSurvey->survey_status), ['completed', 'verified']) || $droneSurvey) ? 'success' : 'info') : 'secondary',
                'icon'        => 'bi-geo-alt-fill',
                'url'         => $dgpsSurvey ? route('dgps-survey.show', $dgpsSurvey->id) : route('dgps-survey.step', 1),
            ],
            8 => [
                'name'        => 'Drone Survey',
                'short_name'  => 'Drone 3D',
                'status'      => $droneSurvey ? (in_array(strtolower($droneSurvey->survey_status), ['completed', 'verified', 'deliverables_ready', 'report_signed']) ? 'completed' : 'in_progress') : 'pending',
                'app_no'      => $droneSurvey?->survey_no ?: 'Not scheduled',
                'date'        => $droneSurvey?->flight_date ? $droneSurvey->flight_date->format('d M Y') : null,
                'badge_color' => $droneSurvey ? (in_array(strtolower($droneSurvey->survey_status), ['completed', 'verified', 'deliverables_ready', 'report_signed']) ? 'success' : 'info') : 'secondary',
                'icon'        => 'bi-camera-video-fill',
                'url'         => $droneSurvey ? route('drone-survey.show', $droneSurvey->id) : route('drone-survey.step', 1),
            ],
        ];

        // Calculate Overall Progress (0% to 100%)
        $completedSteps = collect($stepper)->filter(fn($s) => $s['status'] === 'completed')->count();
        $inProgressSteps = collect($stepper)->filter(fn($s) => in_array($s['status'], ['in_progress', 'ready']))->count();
        $progressPercent = min(100, round(($completedSteps * 12.5) + ($inProgressSteps * 6.25)));

        // Consolidated Document Vault across all 8 modules
        $allDocuments = collect();
        $pendingRequirements = collect();

        // 1. Lease Documents
        if ($leaseApp) {
            foreach ($leaseApp->documents as $doc) {
                if ($doc->file_path) {
                    $allDocuments->push($this->formatVaultDocument(
                        'Lease Application',
                        'lease',
                        $doc->folder?->name ?: 'Regulatory Docs',
                        $doc->document_name,
                        $doc->file_name,
                        $doc->file_path,
                        $doc->file_size,
                        $doc->status,
                        $doc->uploaded_at
                    ));
                } else {
                    $pendingRequirements->push([
                        'module'      => 'Lease Application',
                        'module_code' => 'lease',
                        'folder'      => $doc->folder?->name ?: 'Checklist Item',
                        'name'        => $doc->document_name,
                        'status'      => 'pending',
                    ]);
                }
            }
        }

        // 2. Mining Documents
        if ($miningApp) {
            foreach ($miningApp->documents as $doc) {
                if ($doc->file_path) {
                    $allDocuments->push($this->formatVaultDocument(
                        'Mining Plan',
                        'mining',
                        $doc->folder?->name ?: 'Plan Documents',
                        $doc->document_name,
                        $doc->file_name,
                        $doc->file_path,
                        $doc->file_size,
                        $doc->status,
                        $doc->uploaded_at
                    ));
                } else {
                    $pendingRequirements->push([
                        'module'      => 'Mining Plan',
                        'module_code' => 'mining',
                        'folder'      => $doc->folder?->name ?: 'Plan Documents',
                        'name'        => $doc->document_name,
                        'status'      => 'pending',
                    ]);
                }
            }
        }

        // 3. Environment Documents
        if ($envProj) {
            foreach ($envProj->documents as $doc) {
                if ($doc->file_path) {
                    $allDocuments->push($this->formatVaultDocument(
                        'Environment Clearance',
                        'environment',
                        $doc->folder?->name ?: 'EC Folder',
                        $doc->document_name,
                        $doc->file_name,
                        $doc->file_path,
                        $doc->file_size,
                        $doc->status,
                        $doc->uploaded_at
                    ));
                } else {
                    $pendingRequirements->push([
                        'module'      => 'Environment Clearance',
                        'module_code' => 'environment',
                        'folder'      => $doc->folder?->name ?: 'EC Folder',
                        'name'        => $doc->document_name,
                        'status'      => 'pending',
                    ]);
                }
            }
        }

        // 4. PPT Documents
        if ($pptApp) {
            foreach ($pptApp->documents as $doc) {
                if ($doc->file_path) {
                    $allDocuments->push($this->formatVaultDocument(
                        'PPT Department',
                        'ppt',
                        'Presentation Files',
                        $doc->document_name ?: 'SEAC Presentation File',
                        $doc->file_name ?: basename($doc->file_path),
                        $doc->file_path,
                        $doc->file_size,
                        $doc->status ?: 'uploaded',
                        $doc->created_at
                    ));
                } else {
                    $pendingRequirements->push([
                        'module'      => 'PPT Department',
                        'module_code' => 'ppt',
                        'folder'      => 'Presentation Files',
                        'name'        => $doc->document_name ?: 'SEAC Presentation File',
                        'status'      => 'pending',
                    ]);
                }
            }
        }

        // 5. EC Certificate File
        if ($ecCert && $ecCert->certificate_file) {
            $allDocuments->push($this->formatVaultDocument(
                'EC Certificate',
                'ec',
                'Official EC Certificate',
                'Official Environmental Clearance Certificate',
                basename($ecCert->certificate_file),
                $ecCert->certificate_file,
                null,
                'active',
                $ecCert->issue_date
            ));
        }

        // 6. EC Compliance Documents
        if ($ecCompliance) {
            foreach ($ecCompliance->documents as $doc) {
                if ($doc->file_path) {
                    $allDocuments->push($this->formatVaultDocument(
                        'EC Compliance',
                        'compliance',
                        ucwords(str_replace('_', ' ', $doc->folder_category ?: 'Compliance Docs')),
                        $doc->document_name,
                        $doc->file_name,
                        $doc->file_path,
                        $doc->file_size,
                        $doc->status ?: 'uploaded',
                        $doc->created_at
                    ));
                }
            }
        }

        // 7. DGPS Documents
        if ($dgpsSurvey) {
            foreach ($dgpsSurvey->documents as $doc) {
                if ($doc->file_path) {
                    $allDocuments->push($this->formatVaultDocument(
                        'DGPS Land Survey',
                        'dgps',
                        'Survey Deliverables',
                        $doc->document_name ?: 'DGPS Boundary Pillar Document',
                        $doc->file_name ?: basename($doc->file_path),
                        $doc->file_path,
                        $doc->file_size,
                        $doc->status ?: 'uploaded',
                        $doc->created_at
                    ));
                }
            }
        }

        // 8. Drone Documents
        if ($droneSurvey) {
            foreach ($droneSurvey->documents as $doc) {
                if ($doc->file_path) {
                    $allDocuments->push($this->formatVaultDocument(
                        'Drone Survey',
                        'drone',
                        'Volumetric Deliverables',
                        $doc->document_name ?: 'Drone Photogrammetry File',
                        $doc->file_name ?: basename($doc->file_path),
                        $doc->file_path,
                        $doc->file_size,
                        $doc->status ?: 'uploaded',
                        $doc->created_at
                    ));
                }
            }
        }

        $vaultTotalBytes = (int) $allDocuments->sum('file_bytes');
        if ($vaultTotalBytes >= 1073741824) {
            $vaultTotalFormatted = number_format($vaultTotalBytes / 1073741824, 2) . ' GB';
        } elseif ($vaultTotalBytes >= 1048576) {
            $vaultTotalFormatted = number_format($vaultTotalBytes / 1048576, 1) . ' MB';
        } elseif ($vaultTotalBytes > 0) {
            $vaultTotalFormatted = number_format($vaultTotalBytes / 1024, 1) . ' KB';
        } else {
            $vaultTotalFormatted = '0 KB';
        }

        $vaultStats = [
            'total_files'         => $allDocuments->count(),
            'total_bytes'         => $vaultTotalBytes,
            'formatted_size'      => $vaultTotalFormatted,
            'modules_active'      => $allDocuments->pluck('module_code')->unique()->count(),
            'pending_count'       => $pendingRequirements->count(),
            'image_count'         => $allDocuments->where('file_type_group', 'image')->count(),
            'pdf_count'           => $allDocuments->where('file_type_group', 'pdf')->count(),
            'video_count'         => $allDocuments->where('file_type_group', 'video')->count(),
            'zip_count'           => $allDocuments->where('file_type_group', 'zip')->count(),
            'spatial_count'       => $allDocuments->where('file_type_group', 'spatial')->count(),
            'doc_count'           => $allDocuments->where('file_type_group', 'doc')->count(),
        ];

        // EC Validity Remaining calculation
        $ecValidity = null;
        if ($ecCert && $ecCert->expiry_date) {
            $now = Carbon::now();
            $expiry = Carbon::parse($ecCert->expiry_date);
            if ($now->greaterThan($expiry)) {
                $ecValidity = ['text' => 'Expired on ' . $expiry->format('d M Y'), 'badge' => 'danger', 'is_expired' => true];
            } else {
                $years = $now->diffInYears($expiry);
                $months = $now->copy()->addYears($years)->diffInMonths($expiry);
                $ecValidity = [
                    'text'       => "Valid until {$expiry->format('d M Y')} ({$years}y {$months}m remaining)",
                    'badge'      => 'success',
                    'is_expired' => false,
                ];
            }
        }

        return [
            'stepper'            => $stepper,
            'progressPercent'    => $progressPercent,
            'leaseApp'           => $leaseApp,
            'miningApp'          => $miningApp,
            'envProj'            => $envProj,
            'pptApp'             => $pptApp,
            'ecCert'             => $ecCert,
            'ecCompliance'       => $ecCompliance,
            'dgpsSurvey'         => $dgpsSurvey,
            'droneSurvey'        => $droneSurvey,
            'ecValidity'         => $ecValidity,
            'allDocuments'       => $allDocuments,
            'accountsInvoices'   => request()->user()?->can('receipt.view') ? $this->accountsInvoices($customer) : collect(),
            'vaultStats'         => $vaultStats,
            'pendingRequirements'=> $pendingRequirements,
            'applicationChains'  => $allChains,
            'fullCycleChains'    => $fullCycleChains,
            'standaloneServices' => $standaloneServices,
            'districtGroups'     => $districtGroups,
            'activeCategory'     => $activeCategory,
            'activeTab'          => $activeTab,
            'selectedChainId'    => $selectedChainId,
            'selectedChain'      => $selectedChain,
            'isDirectEntry'      => $isDirectEntry,
            'entryStage'         => $entryStage,
            'is_company_unified' => $isCompanyUnified,
            'company_partners'   => $companyPartners,
            'company_name'       => $customer->company_name,
        ];
    }

    private function accountsInvoices(Customer $customer): Collection
    {
        $receipts = $customer->paymentReceipts()
            ->whereNotNull('application_id')
            ->latest('transaction_date')
            ->latest('id')
            ->get(['id', 'receipt_number', 'transaction_date', 'application_type', 'application_id'])
            ->filter(fn ($receipt) => $receipt->application_id > 0
                && isset(ReceiptGroup::MODELS[strtolower(trim((string) $receipt->application_type))]));
        if ($receipts->isEmpty()) {
            return collect();
        }

        $issued = IssuedInvoice::where('source', 'receipt')
            ->whereIn('receipt_id', $receipts->modelKeys())
            ->whereIn('invoice_type', InvoiceNumbering::TYPES)
            ->get(['receipt_id', 'invoice_type', 'invoice_no'])
            ->groupBy('receipt_id');

        return $receipts->filter(fn ($receipt) => $issued->has($receipt->id))
            ->groupBy(function ($receipt) {
                $type = strtolower(trim($receipt->application_type));
                return ($type === 'ec' ? 'ec_certificate' : $type) . ':' . $receipt->application_id;
            })
            ->map(function ($applicationReceipts) use ($issued) {
                $first = $applicationReceipts->first();
                $type = strtolower(trim($first->application_type));

                return [
                    'application' => $first->application_reference,
                    'label' => ReceiptGroup::LABELS[$type],
                    'receipts' => $applicationReceipts->map(fn ($receipt) => [
                        'reference' => $receipt->receipt_number,
                        'date' => $receipt->transaction_date,
                        'documents' => $issued->get($receipt->id)->mapWithKeys(fn ($invoice) => [$invoice->invoice_type => [
                            'number' => $invoice->invoice_no,
                            'url' => route('accounts.receipts.print', [
                                'receipt' => $receipt->id, 'type' => $invoice->invoice_type,
                            ]),
                        ]]),
                    ]),
                ];
            })->values();
    }

    /**
     * Render the official consolidated Proforma Invoice
     */
    public function proformaInvoice($customer, Request $request = null)
    {
        $request = $request ?: request();
        $customerModel = $this->resolveCustomer($customer);
        if ($accountsInvoice = $this->accountsCombinedInvoiceRedirect($customerModel, 'proforma', $request)) {
            return $accountsInvoice;
        }

        $invoiceData = $this->buildInvoiceData($customerModel, 'proforma', $request);
        if (empty($invoiceData['items'])) {
            return $this->noBillableItems($customerModel, $invoiceData);
        }
        return view('pages.customer_tracking.proforma_invoice', $invoiceData);
    }

    private function accountsCombinedInvoiceRedirect(Customer $customer, string $type, Request $request): ?RedirectResponse
    {
        if ($request->input('invoice_doc_type') !== $type || !$request->user()?->can('receipt.view')) {
            return null;
        }

        $selection = $request->input('apps');
        if (!is_array($selection) || count($selection) < 2 || array_filter($selection, 'is_string') !== $selection) {
            return null;
        }

        $selected = collect($selection)->map(fn ($key) => trim($key))->filter()->unique();
        $prefixes = [
            'lease' => 'lease', 'mining' => 'mining', 'environment' => 'env',
            'ec' => 'cert', 'ec_certificate' => 'cert', 'ec_compliance' => 'comp',
            'ppt' => 'ppt', 'dgps' => 'dgps', 'drone' => 'drone',
        ];
        $receipts = $customer->paymentReceipts()->get(['id', 'application_type', 'application_id'])->keyBy('id');
        $applicationKey = static function ($receipt) use ($prefixes): ?string {
            $prefix = $prefixes[strtolower(trim((string) $receipt?->application_type))] ?? null;
            return $prefix && $receipt->application_id ? $prefix . '_' . $receipt->application_id : null;
        };
        $includesAllReceiptApplications = $receipts->map($applicationKey)->filter()->diff($selected)->isEmpty();
        $combined = IssuedInvoice::where('customer_id', $customer->id)->where('source', 'combined');
        $printRecords = (clone $combined)->where('invoice_type', 'proforma');
        // Accounts uses the Proforma record to open every format in the saved set.
        if ($type === 'tax') {
            $printRecords->whereIn('signature', $combined->where('invoice_type', 'tax')->select('signature'));
        }

        $matches = $printRecords->get()
            ->map(function (IssuedInvoice $invoice) use ($receipts, $applicationKey, $selected, $includesAllReceiptApplications) {
                $ids = collect($invoice->snapshot['receipt_ids'] ?? [])->unique();
                $applications = $ids->map(fn ($id) => $applicationKey($receipts->get($id)))->unique();
                if ($ids->count() < 2 || $applications->contains(null) || $applications->diff($selected)->isNotEmpty()) {
                    return null;
                }
                if (!$includesAllReceiptApplications && $applications->count() !== $selected->count()) {
                    return null;
                }

                return ['invoice' => $invoice, 'ids' => $ids->all(), 'covered' => $applications->count()];
            })->filter()->sortByDesc('covered')->values();

        $match = $matches->first();
        if (!$match || $match['covered'] === ($matches->get(1)['covered'] ?? null) || !ReceiptGroup::sameGroup($match['ids'])) {
            return null;
        }

        $response = redirect()->route('accounts.receipts.combined-invoice', [
            'invoice' => $match['invoice']->id,
            'type' => $type,
        ]);
        if ($match['covered'] < $selected->count()) {
            $response->with('tracking_invoice_coverage', "This saved invoice covers {$match['covered']} of {$selected->count()} selected applications.");
        }

        return $response;
    }

    /** "Issue Invoice": save the number for this selection and amounts, then show the invoice. */
    public function issueInvoice($customer, string $type, Request $request)
    {
        abort_unless(in_array($type, ['proforma', 'tax'], true), 404);
        $customerModel = $this->resolveCustomer($customer);
        $data = $this->buildInvoiceData($customerModel, $type, $request);
        if (empty($data['items']) || empty($data['issueSignature'])) {
            return $this->noBillableItems($customerModel, $data);
        }
        app(\App\Services\InvoiceNumbering::class)->forTracking(
            $customerModel, $type, $data['issueSignature'], array_column($data['items'], 'key')
        );
        $params = ['customer' => $customerModel->slug ?: $customerModel->id];
        if ($request->filled('apps')) {
            $params['apps'] = $request->input('apps');
        }
        return redirect()->route($type === 'tax' ? 'customer-tracking.tax-invoice' : 'customer-tracking.proforma-invoice', $params)
            ->with('success', 'Invoice issued.');
    }

    /** Nothing to invoice: say why, and go back to the customer's tracking page. */
    private function noBillableItems(Customer $customer, array $invoiceData)
    {
        $blocked = collect($invoiceData['blockedItems'] ?? []);
        $msg = $blocked->isNotEmpty()
            ? 'No fee is recorded for ' . $blocked->pluck('app_no')->take(5)->implode(', ') . ' and the customer has no quotation for that service. Enter the fee in the application or create a quotation first.'
            : 'This customer has no application to invoice yet.';
        return redirect()->route('customer-tracking.show', $customer->slug ?: $customer->id)->with('error', $msg);
    }

    /**
     * Render the official Tax Invoice
     */
    public function taxInvoice($customer, Request $request = null)
    {
        $request = $request ?: request();
        $customerModel = $this->resolveCustomer($customer);
        if ($accountsInvoice = $this->accountsCombinedInvoiceRedirect($customerModel, 'tax', $request)) {
            return $accountsInvoice;
        }

        $invoiceData = $this->buildInvoiceData($customerModel, 'tax', $request);
        if (empty($invoiceData['items'])) {
            return $this->noBillableItems($customerModel, $invoiceData);
        }
        return view('pages.customer_tracking.tax_invoice', $invoiceData);
    }

    /**
     * Resolve Customer model from slug, ID, or Aadhaar
     */
    protected function resolveCustomer($customer): Customer
    {
        if ($customer instanceof Customer) {
            return $customer;
        }

        $cleanDigits = preg_replace('/[^0-9]/', '', (string)$customer);
        return Customer::where('slug', $customer)
            ->orWhere('id', $customer)
            ->orWhere('mimas_no', $customer)
            ->when(strlen($cleanDigits) >= 8, function ($q) use ($cleanDigits, $customer) {
                $q->orWhere('aadhaar_no', $customer)
                  ->orWhereRaw("REPLACE(REPLACE(COALESCE(aadhaar_no, ''), '-', ''), ' ', '') = ?", [$cleanDigits]);
            })
            ->firstOrFail();
    }

    /**
     * Build an exhaustive catalog of all customer applications across all 8 modules
     */
    public function getCustomerApplicationsCatalog(Customer $customer): \Illuminate\Support\Collection
    {
        $companyPartners = !empty($customer->company_name)
            ? Customer::where('company_name', $customer->company_name)->get()
            : collect([$customer]);

        $isCompanyUnified = !empty($customer->company_name) && $companyPartners->count() > 1;

        if ($isCompanyUnified) {
            $partnerIds = $companyPartners->pluck('id')->all();
            $miningApps = \App\Models\MiningApplication::with(['customer', 'district', 'mineral'])->whereIn('customer_id', $partnerIds)->get();
            $leaseApps = \App\Models\LeaseApplication::with(['customer', 'district', 'mineral'])->whereIn('customer_id', $partnerIds)->get();
            $envProjects = \App\Models\EnvironmentProject::with(['customer', 'district'])->whereIn('customer_id', $partnerIds)->get();
            $ecCerts = \App\Models\EcCertificate::with(['customer'])->whereIn('customer_id', $partnerIds)->get();
            $pptApps = \App\Models\PptApplication::with(['customer', 'district', 'mineral'])->whereIn('customer_id', $partnerIds)->get();
            $dgpsSurveys = \App\Models\DgpsSurvey::with(['customer'])->whereIn('customer_id', $partnerIds)->get();
            $droneSurveys = \App\Models\DroneSurvey::with(['customer'])->whereIn('customer_id', $partnerIds)->get();
            $ecCompliances = \App\Models\EcCompliance::with(['customer', 'district', 'mineral'])->whereIn('customer_id', $partnerIds)->get();
        } else {
            $customer->loadMissing([
                'district',
                'mineral',
                'leaseApplications.district',
                'leaseApplications.mineral',
                'miningApplications.district',
                'miningApplications.mineral',
                'environmentProjects.district',
                'ecCertificates',
                'ecCompliances.district',
                'ecCompliances.mineral',
                'pptApplications.district',
                'pptApplications.mineral',
                'dgpsSurveys',
                'droneSurveys',
            ]);
            $miningApps = $customer->miningApplications;
            $leaseApps = $customer->leaseApplications;
            $envProjects = $customer->environmentProjects;
            $ecCerts = $customer->ecCertificates;
            $pptApps = $customer->pptApplications;
            $dgpsSurveys = $customer->dgpsSurveys;
            $droneSurveys = $customer->droneSurveys;
            $ecCompliances = $customer->ecCompliances;
        }

        // Wizard drafts (not filed yet) are not billable services
        $envProjects   = $envProjects->reject(fn ($e) => $e->is_intake_draft)->values();
        $ecCerts       = $ecCerts->reject(fn ($c) => $c->status === 'draft')->values();
        $pptApps       = $pptApps->reject(fn ($p) => $p->status === 'draft')->values();
        $dgpsSurveys   = $dgpsSurveys->reject(fn ($s) => $s->survey_status === 'draft')->values();
        $droneSurveys  = $droneSurveys->reject(fn ($s) => $s->survey_status === 'draft')->values();
        $ecCompliances = $ecCompliances->reject(fn ($c) => $c->status === 'draft')->values();

        $catalog = collect();

        // 1. Mining Plan Applications
        foreach ($miningApps as $m) {
            $dist = $m->district?->name ?: ($m->customer?->district?->name ?: ($customer->district?->name ?: ''));
            $mineral = $m->mineral?->name ?: ($m->customer?->mineral?->name ?: ($customer->mineral?->name ?: ''));
            $loc = rtrim(trim(($m->survey_numbers_text ? 'S.F.Nos. ' . $m->survey_numbers_text . ', ' : '') .
                        ($m->village ? $m->village . ' Village, ' : '') .
                        ($m->taluk ? $m->taluk . ' Taluk, ' : '') .
                        ($dist !== '' ? "{$dist} Dist." : '')), ', ');
            $val = (float)$m->product_value;
            // Free (fee waived): invoiced at 0 with the waiver noted
            $isFree = ($m->payment_status ?? '') === 'free';
            $amt = \App\Support\InvoicePricing::resolve($m, $customer, 'mining', $val);

            $catalog->push([
                'key'            => 'mining_' . $m->id,
                'id'             => $m->id,
                'module'         => 'mining',
                'module_label'   => 'Mining Plan',
                'badge_class'    => 'bg-primary text-white',
                'badge_color'    => '#2563eb',
                'app_no'         => $m->application_no ?: ('MP-' . str_pad($m->id, 4, '0', STR_PAD_LEFT)),
                'common_id'      => $m->common_id,
                'mineral'        => $mineral,
                'district'       => $dist,
                'location'       => $loc,
                'extent'         => $m->area_extent_ha ? ($m->area_extent_ha . ' Ha') : null,
                'status'         => $m->status ?: 'Active',
                'amount'         => $amt,
                'has_real_val'   => $amt > 0 || $isFree,
                'paid_amount'    => $isFree ? 0.0 : (float)$m->paid_amount,
                'is_free'        => $isFree,
                'waived_amount'  => $isFree ? (float)$m->waived_amount : null,
                'waiver_reason'  => $isFree ? $m->waiver_reason : null,
                'sac'            => '998343',
                'tax_title'      => "Preparation of Mining Plan and Progressive Mine Closure Plan (PMCP) under Rule 41 of Tamil Nadu Minor Mineral Concession Rules, 1959",
                'proforma_title' => "Preparation of Mining Plan",
                'applicant_name' => $m->customer?->customer_name ?: $customer->customer_name,
                'applicant_mimas'=> $m->customer?->mimas_no ?: $customer->mimas_no,
                'bullets'        => [
                    "DGPS Survey and demarcation of boundary pillars with precise georeferencing",
                    "Mine Plan drafting, geological reserve estimation & year-wise production scheduling",
                    "Progressive Mine Closure Plan (PMCP) & environmental safeguard designs",
                    "Statutory submission to the Department of Geology and Mining for approval",
                ],
            ]);
        }

        // 2. Mining Lease Applications
        foreach ($leaseApps as $l) {
            $dist = $l->district?->name ?: ($l->customer?->district?->name ?: ($customer->district?->name ?: ''));
            $mineral = $l->mineral?->name ?: ($l->customer?->mineral?->name ?: ($customer->mineral?->name ?: ''));
            $loc = rtrim(trim(($l->village ? $l->village . ' Village, ' : '') .
                        ($l->taluk ? $l->taluk . ' Taluk, ' : '') .
                        ($dist !== '' ? "{$dist} Dist." : '')), ', ');
            $val = (float)$l->product_value;
            // Free (fee waived) applications are invoiced at 0 with the waiver noted
            $leaseFree = ($l->payment_status ?? '') === 'free';
            $amt = \App\Support\InvoicePricing::resolve($l, $customer, 'lease', $val);

            $catalog->push([
                'key'            => 'lease_' . $l->id,
                'id'             => $l->id,
                'module'         => 'lease',
                'module_label'   => 'Lease Application',
                'badge_class'    => 'bg-success text-white',
                'badge_color'    => '#059669',
                'app_no'         => $l->application_no ?: ('LA-' . str_pad($l->id, 4, '0', STR_PAD_LEFT)),
                'common_id'      => $l->common_id,
                'mineral'        => $mineral,
                'district'       => $dist,
                'location'       => $loc,
                'extent'         => $l->area_extent_ha ? ($l->area_extent_ha . ' Ha') : null,
                'status'         => $l->status ?: 'Active',
                'amount'         => $amt,
                'has_real_val'   => $amt > 0 || $leaseFree,
                'paid_amount'    => (float)$l->paid_amount,
                'is_free'        => $leaseFree,
                'waived_amount'  => $leaseFree ? (float)$l->waived_amount : null,
                'waiver_reason'  => $leaseFree ? $l->waiver_reason : null,
                'sac'            => '998341',
                'tax_title'      => "Preparation of Mining Lease Application, Revenue Scrutiny & Statutory MMS Filing",
                'proforma_title' => "Mining Lease Application & Revenue Documentation",
                'applicant_name' => $l->customer?->customer_name ?: $customer->customer_name,
                'applicant_mimas'=> $l->customer?->mimas_no ?: $customer->mimas_no,
                'bullets'        => [
                    "Collation and scrutiny of Patta, Chitta, Adangal, and FMB sketches",
                    "Combined village survey sketch verification & district revenue clearance",
                    "Affidavit preparation and statutory online portal (MMS) filing",
                    "Follow-up with District Collectorate and Department of Geology & Mining",
                ],
            ]);
        }

        // 3. Environmental Clearance Projects
        foreach ($envProjects as $e) {
            $dist = $e->district?->name ?: ($e->customer?->district?->name ?: ($customer->district?->name ?: ''));
            $mineral = $e->customer?->mineral?->name ?: ($customer->mineral?->name ?: '');
            $loc = $e->location ?: ($dist !== '' ? $dist . ' Dist.' : '');
            $val = (float)$e->product_value;
            // Free (fee waived): invoiced at 0 with the waiver noted
            $isFree = ($e->payment_status ?? '') === 'free';
            $amt = \App\Support\InvoicePricing::resolve($e, $customer, 'environment', $val);

            $catalog->push([
                'key'            => 'env_' . $e->id,
                'id'             => $e->id,
                'module'         => 'environment',
                'module_label'   => 'Environment Clearance (EC)',
                'badge_class'    => 'bg-info text-white',
                'badge_color'    => '#0284c7',
                'app_no'         => $e->project_code ?: ('EC-' . str_pad($e->id, 4, '0', STR_PAD_LEFT)),
                'common_id'      => null,
                'mineral'        => $mineral,
                'district'       => $dist,
                'location'       => $loc,
                'extent'         => null,
                'status'         => $e->status ?: 'In Progress',
                'amount'         => $amt,
                'has_real_val'   => $amt > 0 || $isFree,
                'paid_amount'    => $isFree ? 0.0 : (float)$e->paid_amount,
                'is_free'        => $isFree,
                'waived_amount'  => $isFree ? (float)$e->waived_amount : null,
                'waiver_reason'  => $isFree ? $e->waiver_reason : null,
                'sac'            => '998349',
                'tax_title'      => "Environmental Clearance (EC) Project Formulation, Form-1, Form-2 & Baseline EMP",
                'proforma_title' => "Preparation of Form-1, Form-2, PFR & EMP for Environmental Clearance",
                'applicant_name' => $e->customer?->customer_name ?: $customer->customer_name,
                'applicant_mimas'=> $e->customer?->mimas_no ?: $customer->mimas_no,
                'bullets'        => [
                    "Preparation of statutory Form-1, Form-2, and Pre-Feasibility Report (PFR)",
                    "Baseline Environmental Management Plan (EMP) & mitigation safeguards",
                    "Online portal submission on PARIVESH (MoEFCC / SEIAA-TN)",
                    "Preparation of technical dossiers for SEAC Committee appraisal",
                ],
            ]);
        }

        // 4. EC Certificates
        foreach ($ecCerts as $ec) {
            $dist = $ec->customer?->district?->name ?: ($customer->district?->name ?: '');
            $mineral = $ec->customer?->mineral?->name ?: ($customer->mineral?->name ?: '');
            $loc = $dist ? ($dist . ' Dist.') : '';
            $val = (float)$ec->product_value;
            // Free (fee waived): invoiced at 0 with the waiver noted
            $isFree = ($ec->payment_status ?? '') === 'free';
            $amt = \App\Support\InvoicePricing::resolve($ec, $customer, 'ec', $val);

            $catalog->push([
                'key'            => 'cert_' . $ec->id,
                'id'             => $ec->id,
                'module'         => 'ec_certificate',
                'module_label'   => 'EC Certificate',
                'badge_class'    => 'bg-warning text-dark',
                'badge_color'    => '#d97706',
                'app_no'         => $ec->ec_ref_no ?: ('CERT-' . str_pad($ec->id, 4, '0', STR_PAD_LEFT)),
                'common_id'      => null,
                'mineral'        => $mineral,
                'district'       => $dist,
                'location'       => $loc,
                'extent'         => null,
                'status'         => $ec->status ?: 'Issued',
                'amount'         => $amt,
                'has_real_val'   => $amt > 0 || $isFree,
                'paid_amount'    => $isFree ? 0.0 : (float)$ec->paid_amount,
                'is_free'        => $isFree,
                'waived_amount'  => $isFree ? (float)$ec->waived_amount : null,
                'waiver_reason'  => $isFree ? $ec->waiver_reason : null,
                'sac'            => '998349',
                'tax_title'      => "SEIAA Environmental Clearance Certificate Order Verification, Compliance Docket & Archive",
                'proforma_title' => "SEIAA EC Certificate Order Verification & Statutory Filing",
                'applicant_name' => $ec->customer?->customer_name ?: $customer->customer_name,
                'applicant_mimas'=> $ec->customer?->mimas_no ?: $customer->mimas_no,
                'bullets'        => [
                    "SEIAA-TN Environmental Clearance order issuance scrutiny and terms verification",
                    "Preparation of baseline compliance docket and statutory register maintenance",
                    "Notification compliance to District Collectorate and DEAC authorities",
                ],
            ]);
        }

        // 5. PPT Presentations
        foreach ($pptApps as $p) {
            $dist = $p->district?->name ?: ($p->customer?->district?->name ?: ($customer->district?->name ?: ''));
            $mineral = $p->mineral?->name ?: ($p->customer?->mineral?->name ?: ($customer->mineral?->name ?: ''));
            $loc = $dist !== '' ? $dist . ' Dist.' : '';
            $val = (float)$p->product_value;
            // Free (fee waived): invoiced at 0 with the waiver noted
            $isFree = ($p->payment_status ?? '') === 'free';
            $amt = \App\Support\InvoicePricing::resolve($p, $customer, 'ppt', $val);

            $catalog->push([
                'key'            => 'ppt_' . $p->id,
                'id'             => $p->id,
                'module'         => 'ppt',
                'module_label'   => 'PPT Presentation',
                'badge_class'    => 'bg-secondary text-white',
                'badge_color'    => '#475569',
                'app_no'         => $p->application_no ?: ('PPT-' . str_pad($p->id, 4, '0', STR_PAD_LEFT)),
                'common_id'      => null,
                'mineral'        => $mineral,
                'district'       => $dist,
                'location'       => $loc,
                'extent'         => null,
                'status'         => $p->status ?: 'Completed',
                'amount'         => $amt,
                'has_real_val'   => $amt > 0 || $isFree,
                'paid_amount'    => $isFree ? 0.0 : (float)$p->paid_amount,
                'is_free'        => $isFree,
                'waived_amount'  => $isFree ? (float)$p->waived_amount : null,
                'waiver_reason'  => $isFree ? $p->waiver_reason : null,
                'sac'            => '998311',
                'tax_title'      => "PPT Statutory Presentation Formulation & SEAC/SEIAA Technical Appraisal Defense",
                'proforma_title' => "PPT Department Presentation & SEIAA Appraisal Defense",
                'applicant_name' => $p->customer?->customer_name ?: $customer->customer_name,
                'applicant_mimas'=> $p->customer?->mimas_no ?: $customer->mimas_no,
                'bullets'        => [
                    "Comprehensive technical appraisal slide deck formulation for SEAC committee",
                    "CER undertaking documentation and environmental mitigation slides",
                    "SEAC query reply preparation and technical committee defense assistance",
                ],
            ]);
        }

        // 6. DGPS Land Surveys
        foreach ($dgpsSurveys as $d) {
            $dist = $d->customer?->district?->name ?: ($customer->district?->name ?: '');
            $mineral = $d->customer?->mineral?->name ?: ($customer->mineral?->name ?: '');
            $loc = $d->location ?: ($dist !== '' ? $dist . ' Dist.' : '');
            $val = (float)$d->product_value;
            // Free (fee waived): invoiced at 0 with the waiver noted
            $isFree = ($d->payment_status ?? '') === 'free';
            $amt = \App\Support\InvoicePricing::resolve($d, $customer, 'dgps', $val);

            $catalog->push([
                'key'            => 'dgps_' . $d->id,
                'id'             => $d->id,
                'module'         => 'dgps',
                'module_label'   => 'DGPS Land Survey',
                'badge_class'    => 'bg-dark text-white',
                'badge_color'    => '#0f172a',
                'app_no'         => $d->survey_no ?: ('DGPS-' . str_pad($d->id, 4, '0', STR_PAD_LEFT)),
                'common_id'      => null,
                'mineral'        => $mineral,
                'district'       => $dist,
                'location'       => $loc,
                'extent'         => null,
                'status'         => $d->status ?: 'Completed',
                'amount'         => $amt,
                'has_real_val'   => $amt > 0 || $isFree,
                'paid_amount'    => $isFree ? 0.0 : (float)$d->paid_amount,
                'is_free'        => $isFree,
                'waived_amount'  => $isFree ? (float)$d->waived_amount : null,
                'waiver_reason'  => $isFree ? $d->waiver_reason : null,
                'sac'            => '998341',
                'tax_title'      => "DGPS Boundary Survey, Baseline Control Fixation & Pillar Coordinates Demarcation Plan",
                'proforma_title' => "DGPS Land Survey & Boundary Demarcation",
                'applicant_name' => $d->customer?->customer_name ?: $customer->customer_name,
                'applicant_mimas'=> $d->customer?->mimas_no ?: $customer->mimas_no,
                'bullets'        => [
                    "Differential GPS baseline observation & high-precision pillar coordinate table",
                    "Geo-referenced KML file preparation and overlay with Survey of India Topo-sheet",
                    "Comprehensive boundary demarcation map with certified survey sketch",
                ],
            ]);
        }

        // 7. Drone Volumetric Surveys
        foreach ($droneSurveys as $dr) {
            $dist = $dr->customer?->district?->name ?: ($customer->district?->name ?: '');
            $mineral = $dr->customer?->mineral?->name ?: ($customer->mineral?->name ?: '');
            $loc = $dr->location ?: ($dist !== '' ? $dist . ' Dist.' : '');
            $val = (float)$dr->product_value;
            // Free (fee waived): invoiced at 0 with the waiver noted
            $isFree = ($dr->payment_status ?? '') === 'free';
            $amt = \App\Support\InvoicePricing::resolve($dr, $customer, 'drone', $val);

            $catalog->push([
                'key'            => 'drone_' . $dr->id,
                'id'             => $dr->id,
                'module'         => 'drone',
                'module_label'   => 'Drone Volumetric Survey',
                'badge_class'    => 'bg-primary text-white',
                'badge_color'    => '#1d4ed8',
                'app_no'         => $dr->survey_no ?: ('DRONE-' . str_pad($dr->id, 4, '0', STR_PAD_LEFT)),
                'common_id'      => null,
                'mineral'        => $mineral,
                'district'       => $dist,
                'location'       => $loc,
                'extent'         => null,
                'status'         => $dr->status ?: 'Completed',
                'amount'         => $amt,
                'has_real_val'   => $amt > 0 || $isFree,
                'paid_amount'    => $isFree ? 0.0 : (float)$dr->paid_amount,
                'is_free'        => $isFree,
                'waived_amount'  => $isFree ? (float)$dr->waived_amount : null,
                'waiver_reason'  => $isFree ? $dr->waiver_reason : null,
                'sac'            => '998342',
                'tax_title'      => "Drone Aerial Photogrammetry Survey, High-Resolution Orthomosaic & 3D Volumetric Computation Report",
                'proforma_title' => "Drone Aerial Volumetric Survey & 3D Modeling",
                'applicant_name' => $dr->customer?->customer_name ?: $customer->customer_name,
                'applicant_mimas'=> $dr->customer?->mimas_no ?: $customer->mimas_no,
                'bullets'        => [
                    "DGCA-compliant UAV aerial photogrammetry survey of quarry concession area",
                    "High-resolution orthomosaic map, Digital Elevation Model (DEM / DTM) generation",
                    "Precise cut and fill volumetric excavation analysis report for statutory compliance",
                ],
            ]);
        }

        // 8. EC Compliance Monitoring
        foreach ($ecCompliances as $comp) {
            $dist = $comp->district?->name ?: ($comp->customer?->district?->name ?: ($customer->district?->name ?: ''));
            $mineral = $comp->mineral?->name ?: ($comp->customer?->mineral?->name ?: ($customer->mineral?->name ?: ''));
            $loc = $comp->project_name ?: ($dist !== '' ? $dist . ' Dist.' : '');
            $val = (float)$comp->product_value;
            // Free (fee waived): invoiced at 0 with the waiver noted
            $isFree = ($comp->payment_status ?? '') === 'free';
            $amt = \App\Support\InvoicePricing::resolve($comp, $customer, 'ec_compliance', $val);

            $catalog->push([
                'key'            => 'comp_' . $comp->id,
                'id'             => $comp->id,
                'module'         => 'ec_compliance',
                'module_label'   => 'EC Half-Yearly Compliance',
                'badge_class'    => 'bg-teal text-white',
                'badge_color'    => '#0d9488',
                'app_no'         => $comp->compliance_no ?: ('COMP-' . str_pad($comp->id, 4, '0', STR_PAD_LEFT)),
                'common_id'      => null,
                'mineral'        => $mineral,
                'district'       => $dist,
                'location'       => $loc,
                'extent'         => null,
                'status'         => $comp->status ?: 'Active',
                'amount'         => $amt,
                'has_real_val'   => $amt > 0 || $isFree,
                'paid_amount'    => $isFree ? 0.0 : (float)$comp->paid_amount,
                'is_free'        => $isFree,
                'waived_amount'  => $isFree ? (float)$comp->waived_amount : null,
                'waiver_reason'  => $isFree ? $comp->waiver_reason : null,
                'sac'            => '998349',
                'tax_title'      => "Environmental Clearance Half-Yearly Compliance Monitoring, NABL Lab Environmental Testing & MoEFCC Parivesh Portal Filing",
                'proforma_title' => "EC Half-Yearly Compliance Monitoring & Testing",
                'applicant_name' => $comp->customer?->customer_name ?: $customer->customer_name,
                'applicant_mimas'=> $comp->customer?->mimas_no ?: $customer->mimas_no,
                'bullets'        => [
                    "Conducting baseline AAQ, Water quality, Noise, and Vibration tests via NABL laboratory",
                    "Compilation of six-monthly environmental clearance condition monitoring report",
                    "Online submission on PARIVESH portal and physical submission to IRO MoEFCC / SEIAA-TN",
                ],
            ]);
        }

        return $catalog;
    }

    /**
     * Assemble dynamic invoice data aggregated across all applications with multi-select support
     */
    protected function buildInvoiceData(Customer $customer, string $type, ?Request $request = null): array
    {
        $catalog = $this->getCustomerApplicationsCatalog($customer);

        // Resolve selected application keys from request (comma-separated or array)
        $selectedKeys = [];
        if ($request) {
            if ($request->has('apps')) {
                $raw = $request->input('apps');
                $selectedKeys = is_array($raw) ? $raw : explode(',', (string)$raw);
            } elseif ($request->has('selected_apps')) {
                $raw = $request->input('selected_apps');
                $selectedKeys = is_array($raw) ? $raw : explode(',', (string)$raw);
            }
        }
        $selectedKeys = array_values(array_filter(array_map('trim', $selectedKeys)));

        // If no filter specified (initial visit):
        // Default to all items that have real recorded value > 0;
        // If none have recorded value > 0, default to all items so nothing is blank!
        if (empty($selectedKeys)) {
            $realValKeys = $catalog->where('has_real_val', true)->pluck('key')->all();
            $selectedKeys = !empty($realValKeys) ? $realValKeys : $catalog->pluck('key')->all();
        }

        // Filter catalog by selected keys
        $selectedCatalog = $catalog->filter(function ($item) use ($selectedKeys) {
            return in_array($item['key'], $selectedKeys);
        });

        // Ensure we have at least 1 item if catalog is not empty
        if ($selectedCatalog->isEmpty()) {
            if ($catalog->isNotEmpty()) {
                $selectedCatalog = collect([$catalog->first()]);
                $selectedKeys = [$catalog->first()['key']];
            }
            // No applications: nothing to invoice (the pages redirect back with a message). No invented item.
        }

        // No fee recorded and no quotation for the service: that item is not invoiced (no built-in prices)
        $blockedItems = $selectedCatalog->filter(fn ($i) => (float) ($i['amount'] ?? 0) <= 0 && empty($i['is_free']))->values();
        $selectedCatalog = $selectedCatalog->reject(fn ($i) => (float) ($i['amount'] ?? 0) <= 0 && empty($i['is_free']))->values();

        // Contextual profile header info
        $firstApp = $selectedCatalog->first();
        $mineralName = $firstApp['mineral'] ?? ($customer->mineral?->name ?: '');
        $districtName = $firstApp['district'] ?? ($customer->district?->name ?: '');
        $locationDetails = !empty($firstApp['location']) ? $firstApp['location'] : ($districtName !== '' ? "{$districtName} District, Tamil Nadu" : 'Tamil Nadu');

        // Assemble line items
        $items = [];
        $sl = 1;

        foreach ($selectedCatalog as $app) {
            $refText = 'in respect of ' . (!empty($app['mineral']) ? $app['mineral'] . ' ' : '') . 'quarry' . (!empty($app['location']) ? " {$app['location']}" : '') . (!empty($app['extent']) ? " (Extent: {$app['extent']})" : '');

            if ($type === 'tax') {
                $fullDesc = "{$app['tax_title']} {$refText}";
                $items[] = [
                    'sl'           => $sl++,
                    'key'          => $app['key'],
                    'app_no'       => $app['app_no'],
                    'module'       => $app['module'],
                    'module_label' => $app['module_label'],
                    'service_name' => $app['tax_title'],
                    'name'         => $fullDesc,
                    'ref'          => $refText,
                    'location'     => $app['location'],
                    'sac'          => $app['sac'],
                    'amount'       => (float)$app['amount'],
                    'bullets'      => $app['bullets'],
                    'is_free'      => !empty($app['is_free']),
                    'waiver_note'  => !empty($app['is_free'])
                        ? 'Free of charge — application fee waived' . (!empty($app['waived_amount']) && is_numeric($app['waived_amount']) ? ' (₹ ' . inr((float) $app['waived_amount']) . ' waived)' : '') . '. Reason: ' . ($app['waiver_reason'] ?: 'Not recorded')
                        : null,
                ];
            } else {
                $items[] = [
                    'sl'           => $sl++,
                    'key'          => $app['key'],
                    'app_no'       => $app['app_no'],
                    'module'       => $app['module'],
                    'module_label' => $app['module_label'],
                    'service_name' => $app['proforma_title'],
                    'title'        => $app['proforma_title'],
                    'ref'          => $refText,
                    'location'     => $app['location'],
                    'sac'          => $app['sac'],
                    'amount'       => (float)$app['amount'],
                    'bullets'      => $app['bullets'],
                    'is_free'      => !empty($app['is_free']),
                    'waiver_note'  => !empty($app['is_free'])
                        ? 'Free of charge — application fee waived' . (!empty($app['waived_amount']) && is_numeric($app['waived_amount']) ? ' (₹ ' . inr((float) $app['waived_amount']) . ' waived)' : '') . '. Reason: ' . ($app['waiver_reason'] ?: 'Not recorded')
                        : null,
                ];
            }
        }

        $subtotal = collect($items)->sum('amount');
        // SGST + CGST at each application's own rates (default 9% + 9%, changed on Record Payment)
        $keyTypes = ['mining' => 'mining', 'lease' => 'lease', 'env' => 'environment', 'cert' => 'ec', 'ppt' => 'ppt', 'dgps' => 'dgps', 'drone' => 'drone', 'comp' => 'ec_compliance'];
        $sgst = 0.0; $cgst = 0.0; $usedRates = [];
        foreach ($items as $it) {
            $rates = \App\Support\ApplicationGst::defaults();
            if (preg_match('/^([a-z]+)_(\d+)$/', (string) ($it['key'] ?? ''), $km) && isset($keyTypes[$km[1]])) {
                $rates = \App\Support\ApplicationGst::rates($keyTypes[$km[1]], (int) $km[2]);
            }
            $usedRates[$rates['sgst'] . '/' . $rates['cgst']] = $rates;
            $part = \App\Support\ApplicationGst::split((float) $it['amount'], $rates);
            $sgst += $part['sgst'];
            $cgst += $part['cgst'];
        }
        $sgst = round($sgst, 2);
        $cgst = round($cgst, 2);
        $oneRate = count($usedRates) === 1 ? reset($usedRates) : null;
        $grandTotal = $subtotal + $cgst + $sgst;

        // Saved invoice number: same customer + same applications + same amounts = the same invoice
        $issuedNo = '';
        $issuedDate = date('d-M-Y');
        $signature = null;
        if (!empty($items)) {
            $signature = md5(json_encode([
                $type,
                collect($items)->map(fn ($i) => [$i['key'] ?? '', round((float) ($i['amount'] ?? 0), 2)])->sortBy(0)->values()->all(),
                round((float) $grandTotal, 2),
            ]));
            $issued = app(\App\Services\InvoiceNumbering::class)->findTracking($customer, $type, $signature);
            if ($issued) {
                $issuedNo = $issued->invoice_no;
                $issuedDate = $issued->invoice_date->format('d-M-Y');
            }
        }
        $isIssued = $issuedNo !== '';
        if (!$isIssued) {
            $issuedNo = 'DRAFT';
        }
        $amountInWords = $this->numberToWords($grandTotal);

        $isConsolidated = count($items) > 1;
        $particulars = $isConsolidated
            ? "Consolidated Statutory Mining Consultancy & Technical Services (" . count($items) . " Services Package)"
            : ($items[0]['service_name'] ?? 'Statutory Mining Consultancy Services');

        $miningApp = $customer->miningApplications->first();
        $leaseApp = $customer->leaseApplications->first();
        $envProj = $customer->environmentProjects->first();
        $ecCert = $customer->ecCertificates->first();
        $pptApp = $customer->pptApplications->first();
        $dgps = $customer->dgpsSurveys->first();
        $drone = $customer->droneSurveys->first();

        return [
            'customer'         => $customer,
            'miningApp'        => $miningApp,
            'leaseApp'         => $leaseApp,
            'envProj'          => $envProj,
            'ecCert'           => $ecCert,
            'pptApp'           => $pptApp,
            'dgps'             => $dgps,
            'drone'            => $drone,
            'mineralName'      => $mineralName,
            'districtName'     => $districtName,
            'locationDetails'  => $locationDetails,
            'particulars'      => $particulars,
            'contactPerson'    => $customer->customer_name ?: 'Authorized Representative',
            'contactNo'        => $customer->mobile_num ?: '+91 94439 37841',
            'workOrderVia'     => 'Direct Engagement / Formal Work Order',
            'items'            => $items,
            'subtotal'         => $subtotal,
            'cgst'             => $cgst,
            'sgst'             => $sgst,
            'sgstRate'         => $oneRate['sgst'] ?? null,
            'cgstRate'         => $oneRate['cgst'] ?? null,
            'grandTotal'       => $grandTotal,
            'amountInWords'    => $amountInWords,
            'invoiceType'      => $type,
            'blockedItems'     => $blockedItems,
            'isConsolidated'   => $isConsolidated,
            'isIssued'         => $isIssued,
            'issueSignature'   => $signature,
            'invoiceNo'        => $issuedNo,
            'tiInvoiceNo'      => $type === 'tax' ? $issuedNo : '',
            'piInvoiceNo'      => $type === 'proforma' ? $issuedNo : '',
            'invoiceDate'      => $issuedDate,
            'workOrderNo'      => 'WO-GTMS-' . ($firstApp['common_id'] ?? ($miningApp?->common_id ?: date('Y') . '-' . str_pad($customer->id, 4, '0', STR_PAD_LEFT))),
                        'allCustomerApps'  => $catalog,
            'selectedAppKeys'  => $selectedKeys,
            'sealImageUrl'     => \App\Http\Controllers\Accounts\InvoiceSealController::getCustomSealUrl(),
        ];
    }

    /**
     * Convert currency number into formal Indian wording (Rupees & Paise)
     */
    protected function numberToWords(float $number): string
    {
        $no = (int)floor($number);
        $decimal = (int)round(($number - $no) * 100);
        $words = [
            0 => '', 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four', 5 => 'Five',
            6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine', 10 => 'Ten',
            11 => 'Eleven', 12 => 'Twelve', 13 => 'Thirteen', 14 => 'Fourteen', 15 => 'Fifteen',
            16 => 'Sixteen', 17 => 'Seventeen', 18 => 'Eighteen', 19 => 'Nineteen', 20 => 'Twenty',
            30 => 'Thirty', 40 => 'Forty', 50 => 'Fifty', 60 => 'Sixty', 70 => 'Seventy',
            80 => 'Eighty', 90 => 'Ninety'
        ];

        if ($no === 0) {
            return 'Zero Rupees Only';
        }

        $crores = (int)floor($no / 10000000);
        $no %= 10000000;
        $lakhs = (int)floor($no / 100000);
        $no %= 100000;
        $thousands = (int)floor($no / 1000);
        $no %= 1000;
        $hundreds = (int)floor($no / 100);
        $remainder = $no % 100;

        $parts = [];

        if ($crores > 0) {
            $parts[] = $this->convertTwoDigits($crores, $words) . ' Crore';
        }
        if ($lakhs > 0) {
            $parts[] = $this->convertTwoDigits($lakhs, $words) . ' Lakh';
        }
        if ($thousands > 0) {
            $parts[] = $this->convertTwoDigits($thousands, $words) . ' Thousand';
        }
        if ($hundreds > 0) {
            $parts[] = $words[$hundreds] . ' Hundred';
        }
        if ($remainder > 0) {
            $parts[] = $this->convertTwoDigits($remainder, $words);
        }

        $res = implode(' ', array_filter($parts)) . ' Rupees';
        if ($decimal > 0) {
            $res .= ' and ' . $this->convertTwoDigits($decimal, $words) . ' Paise';
        }
        return trim($res) . ' Only';
    }

    private function convertTwoDigits(int $n, array $words): string
    {
        if ($n < 20) {
            return $words[$n];
        }
        $tens = (int)(floor($n / 10) * 10);
        $units = $n % 10;
        return trim(($words[$tens] ?? '') . ' ' . ($words[$units] ?? ''));
    }

    /**
     * Safely parse an area extent string (which may be numeric or dotted like Hectares.Ares.SqMeters) into a float
     */
    protected function parseAreaExtentToFloat(?string $extent): ?float
    {
        if (empty($extent)) {
            return null;
        }
        $val = trim($extent);
        if (is_numeric($val)) {
            return (float) $val;
        }
        $parts = explode('.', $val);
        if (count($parts) === 3 && is_numeric($parts[0])) {
            return round((float)$parts[0] + ((float)($parts[1] ?? 0) / 100) + ((float)($parts[2] ?? 0) / 10000), 4);
        }
        if (count($parts) >= 2 && is_numeric($parts[0])) {
            return round((float)$parts[0] + ((float)($parts[1] ?? 0) / 100), 4);
        }
        $cleaned = preg_replace('/[^0-9.]/', '', $val);
        return is_numeric($cleaned) ? (float) $cleaned : null;
    }

    /**
     * Normalize and enrich a document record for the Consolidated Document Vault
     */
    protected function formatVaultDocument(
        string $module,
        string $moduleCode,
        string $folder,
        string $name,
        ?string $fileName,
        string $filePath,
        $fileSize = null,
        ?string $status = null,
        $date = null
    ): array {
        $cleanFileName = $fileName ?: basename($filePath);
        $ext = strtolower(pathinfo($cleanFileName, PATHINFO_EXTENSION));

        $bytes = is_numeric($fileSize) ? (int)$fileSize : 0;
        if ($bytes <= 0 && file_exists(public_path($filePath))) {
            $bytes = @filesize(public_path($filePath)) ?: 0;
        }

        $typeGroup = 'other';
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'])) {
            $typeGroup = 'image';
        } elseif ($ext === 'pdf') {
            $typeGroup = 'pdf';
        } elseif (in_array($ext, ['mp4', 'mov', 'avi', 'mkv', 'webm'])) {
            $typeGroup = 'video';
        } elseif (in_array($ext, ['zip', 'rar', '7z', 'tar', 'gz'])) {
            $typeGroup = 'zip';
        } elseif (in_array($ext, ['kmz', 'kml', 'shp', 'geojson', 'dwg', 'dxf'])) {
            $typeGroup = 'spatial';
        } elseif (in_array($ext, ['doc', 'docx', 'txt', 'rtf', 'xlsx', 'xls', 'csv', 'ppt', 'pptx'])) {
            $typeGroup = 'doc';
        }

        $sizeFormatted = '—';
        if ($bytes > 0) {
            if ($bytes >= 1048576) {
                $sizeFormatted = number_format($bytes / 1048576, 1) . ' MB';
            } else {
                $sizeFormatted = number_format($bytes / 1024, 1) . ' KB';
            }
        }

        $formattedDate = 'Saved';
        if ($date instanceof \Carbon\Carbon) {
            $formattedDate = $date->format('d M Y');
        } elseif (!empty($date)) {
            try {
                $formattedDate = \Carbon\Carbon::parse($date)->format('d M Y');
            } catch (\Exception $e) {
                $formattedDate = (string)$date;
            }
        }

        return [
            'module'          => $module,
            'module_code'     => $moduleCode,
            'folder'          => $folder ?: 'General Vault',
            'name'            => $name,
            'file_name'       => $cleanFileName,
            'file_path'       => $filePath,
            'file_url'        => asset($filePath),
            'extension'       => $ext ?: 'file',
            'file_type_group' => $typeGroup,
            'file_bytes'      => $bytes,
            'file_size'       => $sizeFormatted,
            'status'          => $status ?: 'uploaded',
            'date'            => $formattedDate,
            'is_image'        => $typeGroup === 'image',
            'is_pdf'          => $typeGroup === 'pdf',
            'is_video'        => $typeGroup === 'video',
        ];
    }
}


