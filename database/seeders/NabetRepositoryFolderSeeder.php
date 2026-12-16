<?php

namespace Database\Seeders;

use App\Models\Nabet\NabetRepositoryFolder;
use Illuminate\Database\Seeder;

class NabetRepositoryFolderSeeder extends Seeder
{
    /**
     * Seed the exact 50 Organizational Document Repository folders
     * transcribed from NABET_Infographic_Large_Font.pdf.
     */
    public function run(): void
    {
        $categories = [
            'A' => ['name' => 'A. Organization & Infrastructure', 'color' => '#1d4ed8'],
            'B' => ['name' => 'B. Employee & HR',                 'color' => '#15803d'],
            'C' => ['name' => 'C. Management & Project',          'color' => '#ea580c'],
            'D' => ['name' => 'D. Outsourcing & Lab',             'color' => '#6d28d9'],
            'E' => ['name' => 'E. QMS, Admin & Quality',          'color' => '#0f766e'],
        ];

        $folders = [
            // A. Organization & Infrastructure (5)
            [1,  'A', 'GTMS-F-01A',  'Organization Registration File'],
            [2,  'A', 'GTMS-F-01B',  'Company Contracts & Partnership Deed Agreement'],
            [3,  'A', 'GTMS-F-02B',  'Purchase of Equipment’s and Software'],
            [4,  'A', 'GTMS-F-02B',  'Instrument Service Register'],
            [5,  'A', 'GTMS-F-02C',  'Stationary Purchase'],

            // B. Employee & HR (11)
            [6,  'B', 'GTMS-F-03A',  'Staffs Resume File'],
            [7,  'B', 'GTMS-F-03B1', 'NABET EIA Resume (IH)'],
            [8,  'B', 'GTMS-F-03B2', 'NABET EIA Resume (Emp)'],
            [9,  'B', 'GTMS-F-03C',  'NABET-APA & MPPA Resume'],
            [10, 'B', 'GTMS-F-03D',  'NABET-AEA-Resume'],
            [11, 'B', 'GTMS-F-03E',  'NABET-GWCO Resume'],
            [12, 'B', 'GTMS-F-03F',  'Staffs Appointment Order'],
            [13, 'B', 'GTMS-F-03H',  'Staffs Relieving Order'],
            [14, 'B', 'GTMS-F-03I',  'Staff Leave File'],
            [15, 'B', 'GTMS-F-03J',  'Staff On Duty File'],
            [16, 'B', 'GTMS-F-03K',  'Staff Annual Appraisal'],

            // C. Management & Project (10)
            [17, 'C', 'GTMS-F-04',   'Management Review'],
            [18, 'C', 'GTMS-F-05',   'Staff Meeting'],
            [19, 'C', 'GTMS-F-06A',  'Work Order-EC'],
            [20, 'C', 'GTMS-F-06B',  'Work Order-Surveying & Drone'],
            [21, 'C', 'GTMS-F-06C',  'Work Order-Exploration'],
            [22, 'C', 'GTMS-F-07A1', 'Mining Plan & EC'],
            [23, 'C', 'GTMS-F-07B1', 'EIA Files'],
            [24, 'C', 'GTMS-F-07C1', 'Surveying & Drone'],
            [25, 'C', 'GTMS-F-07D1', 'Exploration'],
            [26, 'C', 'GTMS-F-09',   'Improvement in Reports'],

            // D. Outsourcing & Lab (7)
            [27, 'D', 'GTMS-F-10A',  'Outsource Firm Details (Accreditation, Scope, MoU)'],
            [28, 'D', 'GTMS-F-10A1', 'Outsource Work Details'],
            [29, 'D', 'GTMS-F-10A2', 'Lab Report - Excellence'],
            [30, 'D', 'GTMS-F-10A3', 'Lab Report - Ekdant'],
            [31, 'D', 'GTMS-F-10A4', 'Lab Report - Green Link'],
            [32, 'D', 'GTMS-F-10A5', 'Lab Report - ITC'],
            [33, 'D', 'GTMS-F-10B',  'Drilling Outsources'],

            // E. QMS, Admin & Quality (17)
            [34, 'E', 'GTMS-F-11',   'QMS Format'],
            [35, 'E', 'GTMS-F-12',   'Staff Comptenance Record'],
            [36, 'E', 'GTMS-F-13',   'Seminars, Conference and Workshop File'],
            [37, 'E', 'GTMS-F-14',   'Review of Client Requirement'],
            [38, 'E', 'GTMS-F-15',   'Communication File Email'],
            [39, 'E', 'GTMS-F-16',   'Income Register'],
            [40, 'E', 'GTMS-F-17',   'Outgoing Register'],
            [41, 'E', 'GTMS-F-18',   'Stock Register'],
            [42, 'E', 'GTMS-F-19',   'Internal Audits'],
            [43, 'E', 'GTMS-F-20',   'Non-Conformity Report'],
            [44, 'E', 'GTMS-F-21',   'Field Observation Sheet’s'],
            [45, 'E', 'GTMS-F-22',   'Master Documents'],
            [46, 'E', 'GTMS-F-23',   'Final Inspection Report'],
            [47, 'E', 'GTMS-F-24',   'Tender Quotation File'],
            [48, 'E', 'GTMS-F-25',   'Sample Collection Procedure'],
            [49, 'E', 'GTMS-F-26',   'Risk Register'],
            [50, 'E', 'GTMS-F-27',   'Feed Back Register'],
        ];

        foreach ($folders as [$serial, $catCode, $folderCode, $folderName]) {
            NabetRepositoryFolder::updateOrCreate(
                ['group_key' => NabetRepositoryFolder::GROUP_REPOSITORY, 'serial_no' => $serial],
                [
                    'category_code'  => $catCode,
                    'category_name'  => $categories[$catCode]['name'],
                    'category_color' => $categories[$catCode]['color'],
                    'folder_code'    => $folderCode,
                    'folder_name'    => $folderName,
                    'sort_order'     => $serial,
                    'is_active'      => true,
                ]
            );
        }
    }
}
