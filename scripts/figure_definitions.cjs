const figureDefinitions = [
    {
        id: 'figure_1_1_login',
        rawImage: '01_login.png',
        topTitle: 'GTMS Mining Statutory Portal - Complete User Guide',
        guideTitle: 'UI Element Reference',
        caption: 'Figure 1.1 — GTMS Login Page UI Components (#1 – #9)',
        callouts: [
            { num: 1, label: 'GTMS Logo & Brand', desc: 'Portal logo & quarry backdrop', color: '#E67E22', box: { x: 41, y: 141, w: 89, h: 87 } },
            { num: 2, label: 'Portal Highlights', desc: 'Guided Process & Tracking', color: '#E67E22', box: { x: 41, y: 342, w: 294, h: 65 } },
            { num: 3, label: 'Portal Status Badge', desc: 'GTMS Mining Statutory Portal', color: '#0284C7', box: { x: 726, y: 127, w: 140, h: 20 } },
            { num: 4, label: 'Email or Employee ID', desc: 'Enter registered email or ID', color: '#0284C7', box: { x: 726, y: 220, w: 155, h: 28 } },
            { num: 5, label: 'Password Field', desc: 'Enter your account password', color: '#0284C7', box: { x: 726, y: 272, w: 120, h: 28 }, badgeX: 726, badgeY: 286 },
            { num: 6, label: 'Show / Hide Password', desc: 'Eye icon to reveal password', color: '#E67E22', box: { x: 850, y: 272, w: 31, h: 28 } },
            { num: 7, label: 'Remember Me', desc: 'Stay signed in on this device', color: '#0284C7', box: { x: 726, y: 312, w: 75, h: 16 }, badgeX: 726, badgeY: 320 },
            { num: 8, label: 'Forgot Password?', desc: 'View admin reset instructions', color: '#E67E22', box: { x: 808, y: 314, w: 73, h: 14 } },
            { num: 9, label: 'Sign In & Help Footer', desc: 'Submit button & Contact Admin', color: '#0284C7', box: { x: 726, y: 344, w: 155, h: 89 } }
        ]
    },
    {
        id: 'figure_2_1_dashboard',
        rawImage: '02_dashboard.png',
        topTitle: 'GTMS Executive Geospatial Command Center',
        guideTitle: 'Dashboard KPI Elements',
        caption: 'Figure 2.1 — Executive Geospatial Command Center Cockpit (#1 – #8)',
        callouts: [
            { num: 1, label: 'Top Navigation & Profile', desc: 'Branch switcher, notifications, user avatar', color: '#0284C7', box: { x: 155, y: 12, w: 745, h: 44 } },
            { num: 2, label: 'Sidebar Navigation Menu', desc: 'Complete 12-module routing hierarchy', color: '#0284C7', box: { x: 15, y: 65, w: 130, h: 475 } },
            { num: 3, label: 'Active Applications KPI', desc: 'Concession files currently in active pipeline', color: '#E67E22', box: { x: 162, y: 172, w: 177, h: 90 } },
            { num: 4, label: 'Pending Validation KPI', desc: 'Concession files requiring departmental review', color: '#E67E22', box: { x: 348, y: 172, w: 177, h: 90 } },
            { num: 5, label: 'Approved & Verified KPI', desc: 'Statutorily cleared and all-time safe dossiers', color: '#E67E22', box: { x: 535, y: 172, w: 177, h: 90 } },
            { num: 6, label: 'Archived Files KPI', desc: 'Decommissioned records and historical archive', color: '#E67E22', box: { x: 720, y: 172, w: 177, h: 90 } },
            { num: 7, label: 'Recent Applications Table', desc: 'Live data table with quick action links', color: '#0284C7', box: { x: 162, y: 375, w: 420, h: 165 } },
            { num: 8, label: 'Operations Breakdown Chart', desc: 'Interactive visual breakdown of statutory projects', color: '#0284C7', box: { x: 595, y: 375, w: 305, h: 165 } }
        ]
    },
    {
        id: 'figure_3_1_branch_directory',
        rawImage: '03_branch_directory.png',
        topTitle: 'GTMS Core Administration Suite',
        guideTitle: 'Department Registry Guide',
        caption: 'Figure 3.1 — Department Directory with Expanded Sidebar & Actions (#1 – #5)',
        callouts: [
            { num: 1, label: 'Sidebar Administration Item', desc: 'Departments active route highlighted', color: '#0284C7', box: { x: 20, y: 113, w: 122, h: 32 } },
            { num: 2, label: 'Add Department Button', desc: 'Triggers new branch creation modal', color: '#E67E22', box: { x: 799, y: 72, w: 92, h: 28 } },
            { num: 3, label: 'Search & Data Filter', desc: 'Real-time department filtering', color: '#0284C7', box: { x: 163, y: 243, w: 263, h: 36 } },
            { num: 4, label: 'Department Listing Table', desc: 'ID, Department Name, Status, Date', color: '#0284C7', box: { x: 163, y: 285, w: 735, h: 205 }, badgeY: 295 },
            { num: 5, label: 'Row Action Buttons', desc: 'Edit department details or deactivate', color: '#E67E22', box: { x: 836, y: 337, w: 60, h: 46 } }
        ]
    },
    {
        id: 'figure_3_2_branch_create',
        rawImage: '04_branch_create_modal.png',
        topTitle: 'GTMS Core Administration Suite',
        guideTitle: 'Create Department Guide',
        caption: 'Figure 3.2 — Create Department Modal (#1 – #4)',
        callouts: [
            { num: 1, label: 'Modal Header & Title', desc: 'Add Department dialog banner', color: '#0284C7', box: { x: 215, y: 125, w: 490, h: 40 } },
            { num: 2, label: 'Department Name Input', desc: 'Enter official branch / division title', color: '#E67E22', box: { x: 218, y: 172, w: 238, h: 42 } },
            { num: 3, label: 'Contact Person & Phone', desc: 'Assigned officer & direct phone number', color: '#0284C7', box: { x: 464, y: 172, w: 240, h: 42 } },
            { num: 4, label: 'Submit / Save Button', desc: 'Persist new department in database', color: '#E67E22', box: { x: 604, y: 410, w: 96, h: 26 } }
        ]
    },
    {
        id: 'figure_3_3_roles_directory',
        rawImage: '05_roles_directory.png',
        topTitle: 'GTMS RBAC Security Core',
        guideTitle: 'Role Matrix Reference',
        caption: 'Figure 3.3 — Role Directory with Expanded Sidebar & Actions (#1 – #5)',
        callouts: [
            { num: 1, label: 'Sidebar Roles Menu Item', desc: 'Security & Access control section', color: '#0284C7', box: { x: 20, y: 139, w: 122, h: 30 } },
            { num: 2, label: 'Add New Role Button', desc: 'Launch Spatie RBAC permission builder', color: '#E67E22', box: { x: 815, y: 63, w: 88, h: 26 } },
            { num: 3, label: 'Search Roles Input', desc: 'Instant search across defined roles', color: '#0284C7', box: { x: 163, y: 243, w: 263, h: 36 } },
            { num: 4, label: 'Roles Matrix Table', desc: 'Role Name, Guard Name, Users Assigned', color: '#0284C7', box: { x: 163, y: 285, w: 735, h: 205 }, badgeY: 295 },
            { num: 5, label: 'Manage Permissions Action', desc: 'Configure 18 module permission toggles', color: '#E67E22', box: { x: 840, y: 337, w: 55, h: 46 } }
        ]
    },
    {
        id: 'figure_3_4_users_directory',
        rawImage: '07_users_directory.png',
        topTitle: 'GTMS RBAC Security Core',
        guideTitle: 'User Directory Reference',
        caption: 'Figure 3.4 — User Directory with Expanded Sidebar & Actions (#1 – #5)',
        callouts: [
            { num: 1, label: 'Sidebar Users Menu Item', desc: 'Personnel and Staff management route', color: '#0284C7', box: { x: 20, y: 165, w: 122, h: 30 } },
            { num: 2, label: 'Add User Button', desc: 'Open user registration modal dialog', color: '#E67E22', box: { x: 832, y: 63, w: 72, h: 26 } },
            { num: 3, label: 'Search User Registry', desc: 'Filter by Name, Email, Department, Role', color: '#0284C7', box: { x: 163, y: 243, w: 263, h: 36 } },
            { num: 4, label: 'Users Data Grid', desc: 'Avatar, Name, Email, Department, Role, Status', color: '#0284C7', box: { x: 163, y: 285, w: 735, h: 205 }, badgeY: 295 },
            { num: 5, label: 'User Actions Dropdown', desc: 'Edit profile, change role, or suspend account', color: '#E67E22', box: { x: 840, y: 337, w: 55, h: 46 } }
        ]
    },
    {
        id: 'figure_4_1_customers_directory',
        rawImage: '09_customers_directory.png',
        topTitle: 'GTMS Customer 360 Relationship Suite',
        guideTitle: 'Customers Directory Guide',
        caption: 'Figure 4.1 — Customers Directory & Client Registry (#1 – #6)',
        callouts: [
            { num: 1, label: 'Customer Intake Header', desc: 'Title, breadcrumb & quick metrics', color: '#0284C7', box: { x: 163, y: 45, w: 300, h: 35 } },
            { num: 2, label: 'Add New Customer Button', desc: 'Launch customer onboarding modal', color: '#E67E22', box: { x: 818, y: 64, w: 86, h: 26 } },
            { num: 3, label: 'Live Data Search & Export', desc: 'Search customer name, GSTIN, phone', color: '#0284C7', box: { x: 163, y: 243, w: 263, h: 36 } },
            { num: 4, label: 'Customer Roster Grid', desc: 'Company Name, Contact, Email, GSTIN, City', color: '#0284C7', box: { x: 163, y: 285, w: 735, h: 205 }, badgeY: 295 },
            { num: 5, label: 'MIMAS Integration Status', desc: 'Tamil Nadu mineral portal credential state', color: '#E67E22', box: { x: 575, y: 337, w: 75, h: 46 } },
            { num: 6, label: 'Customer 360 View Action', desc: 'Open complete statutory timeline & files', color: '#0284C7', box: { x: 836, y: 337, w: 60, h: 46 } }
        ]
    },
    {
        id: 'figure_4_2_customer_tracking',
        rawImage: '10_customer_tracking.png',
        topTitle: 'GTMS Customer 360 Relationship Suite',
        guideTitle: 'Customer 360 Tracking Guide',
        caption: 'Figure 4.2 — Customer 360 Unified Tracking & Dossier Portal (#1 – #6)',
        callouts: [
            { num: 1, label: 'Portal Header & Version', desc: 'Enterprise statutory customer cockpit banner', color: '#0284C7', box: { x: 165, y: 55, w: 735, h: 60 } },
            { num: 2, label: 'Statutory Summary KPI Cards', desc: 'Total Customers, Lease Apps, Mining, EC count', color: '#E67E22', box: { x: 165, y: 130, w: 735, h: 65 } },
            { num: 3, label: 'Central Tracking Engine', desc: 'Main unified dossier search and filter card', color: '#0284C7', box: { x: 165, y: 205, w: 735, h: 275 } },
            { num: 4, label: 'Unified Search & Track Dossier', desc: 'Search by Customer ID, Aadhaar, Phone or Name', color: '#E67E22', box: { x: 255, y: 280, w: 555, h: 40 } },
            { num: 5, label: 'Multi-Parameter Statutory Filters', desc: 'Filter by District, Application Type, Date range', color: '#0284C7', box: { x: 260, y: 330, w: 550, h: 100 } },
            { num: 6, label: 'Quick Search Identifier Tags', desc: 'Direct lookup shortcuts by quarry, company or ID', color: '#E67E22', box: { x: 260, y: 440, w: 550, h: 28 } }
        ]
    },
    {
        id: 'figure_5_1_lease_directory',
        rawImage: '11_lease_application_directory.png',
        topTitle: 'GTMS Mining Lease Concessions Suite',
        guideTitle: 'Lease Applications Guide',
        caption: 'Figure 5.1 — Mining Lease Concession Applications Directory (#1 – #6)',
        callouts: [
            { num: 1, label: 'Sidebar Lease Active Tab', desc: 'Mining lease concessions module route', color: '#0284C7', box: { x: 20, y: 153, w: 122, h: 30 } },
            { num: 2, label: 'Start New Application', desc: 'Launch 8-step statutory lease wizard', color: '#E67E22', box: { x: 790, y: 74, w: 100, h: 28 } },
            { num: 3, label: 'Filter & Search Bar', desc: 'Filter by stage, mineral, taluk, or lessee', color: '#0284C7', box: { x: 163, y: 243, w: 263, h: 36 } },
            { num: 4, label: 'Applications Master Grid', desc: 'Application #, Applicant, Mineral, Extent, Stage', color: '#0284C7', box: { x: 163, y: 285, w: 735, h: 205 }, badgeY: 295 },
            { num: 5, label: 'Statutory Stage Badge', desc: 'Stage 1 through Stage 8 tracking indicator', color: '#E67E22', box: { x: 700, y: 337, w: 85, h: 46 } },
            { num: 6, label: 'Action Menu', desc: 'Open Dossier, Edit Step data, or Export PDF', color: '#0284C7', box: { x: 836, y: 337, w: 60, h: 46 } }
        ]
    },
    {
        id: 'figure_5_2_lease_step1',
        rawImage: '12_lease_step1.png',
        topTitle: 'GTMS Mining Lease Concessions Suite',
        guideTitle: 'New Lease Wizard Guide',
        caption: 'Figure 5.2 — New Lease Application 8-Step Statutory Wizard (#1 – #5)',
        callouts: [
            { num: 1, label: 'Wizard Progress Bar', desc: 'Indicates active step & regulatory compliance path', color: '#0284C7', box: { x: 265, y: 56, w: 535, h: 48 } },
            { num: 2, label: 'Customer Unique ID Lookup', desc: 'Auto-fill client details from master registry', color: '#E67E22', box: { x: 285, y: 205, w: 495, h: 80 } },
            { num: 3, label: 'Applicant Profile & Quarry', desc: 'Client name, firm name & quarry designation', color: '#0284C7', box: { x: 285, y: 350, w: 495, h: 45 } },
            { num: 4, label: 'District Jurisdiction', desc: 'Official administrative mining jurisdiction', color: '#E67E22', box: { x: 285, y: 405, w: 250, h: 45 } },
            { num: 5, label: 'Mineral Concession Types', desc: 'Multi-select minor or major mineral categories', color: '#0284C7', box: { x: 285, y: 470, w: 495, h: 45 } }
        ]
    },
    {
        id: 'figure_5_10_lease_dossier',
        rawImage: '20_lease_viewapplication.png',
        topTitle: 'GTMS Mining Lease Concessions Suite',
        guideTitle: 'Lease Dossier Command Center',
        caption: 'Figure 5.10 — Consolidated Lease Application Dossier (#1 – #6)',
        callouts: [
            { num: 1, label: 'Promoted Domain Banner', desc: 'Universal Common ID & Stage 6.4 progression banner', color: '#0284C7', box: { x: 180, y: 65, w: 710, h: 45 } },
            { num: 2, label: 'Open Mining Plan Action', desc: 'Direct handoff button to Mining Plan department', color: '#E67E22', box: { x: 780, y: 75, w: 95, h: 25 } },
            { num: 3, label: 'Lease Dossier Master Card', desc: 'Application number LA-2026-0001 & verified credentials', color: '#0284C7', box: { x: 180, y: 118, w: 710, h: 135 } },
            { num: 4, label: 'Action Tool Ribbon', desc: 'Export PDF, Print, Copy Summary, Refresh, and New', color: '#E67E22', box: { x: 195, y: 215, w: 355, h: 26 } },
            { num: 5, label: 'Document Vault Counters', desc: '16 statutory categories with verification state', color: '#0284C7', box: { x: 180, y: 270, w: 710, h: 80 } },
            { num: 6, label: 'Chapter 1 Applicant Profile', desc: 'Verified identity, GSTIN, PAN, and contact details', color: '#0284C7', box: { x: 180, y: 370, w: 710, h: 175 } }
        ]
    },
    {
        id: 'figure_6_1_mining_directory',
        rawImage: '21_mining_plan_directory.png',
        topTitle: 'GTMS Mining Operations Department',
        guideTitle: 'Mining Plans Guide',
        caption: 'Figure 6.1 — Mining Plans & Progressive Mine Closure Directory (#1 – #6)',
        callouts: [
            { num: 1, label: 'Sidebar Mining Menu', desc: 'Mining Department statutory route', color: '#0284C7', box: { x: 20, y: 188, w: 122, h: 30 } },
            { num: 2, label: 'New Mining Plan Button', desc: 'Initiate 9-step statutory mining scheme', color: '#E67E22', box: { x: 790, y: 75, w: 100, h: 26 } },
            { num: 3, label: 'Search & Status Filters', desc: 'Filter by Stage 6.1-6.4, RQP, Mineral', color: '#0284C7', box: { x: 163, y: 243, w: 263, h: 36 } },
            { num: 4, label: 'Mining Master Grid', desc: 'Plan ID, Lessee, Quarry Area, RQP, Stage', color: '#0284C7', box: { x: 163, y: 285, w: 735, h: 205 }, badgeY: 295 },
            { num: 5, label: 'Progress Gauge Badge', desc: 'Stages 6.1 -> 6.2 -> 6.3 -> 6.4 status', color: '#E67E22', box: { x: 690, y: 337, w: 85, h: 46 } },
            { num: 6, label: 'Technical Dossier Action', desc: 'Open full engineering dossier & CAD maps', color: '#0284C7', box: { x: 836, y: 337, w: 60, h: 46 } }
        ]
    },
    {
        id: 'figure_6_11_projectfolder_index',
        rawImage: '23_projectfolder_index.png',
        topTitle: 'GTMS Mining Operations Department',
        guideTitle: 'Project Dossiers Guide',
        caption: 'Figure 6.11 — Project Folders & Document Index (#1 – #6)',
        callouts: [
            { num: 1, label: 'Statutory Dossier Nav Item', desc: 'Project Folders active sub-route', color: '#0284C7', box: { x: 20, y: 188, w: 122, h: 30 } },
            { num: 2, label: 'Create Dossier Folder', desc: 'Bind new client mining folder in repository', color: '#E67E22', box: { x: 795, y: 72, w: 95, h: 26 } },
            { num: 3, label: 'Search Dossier Vault', desc: 'Find client files by applicant name or file ID', color: '#0284C7', box: { x: 163, y: 243, w: 263, h: 36 } },
            { num: 4, label: 'Project Folders Master Grid', desc: 'Client Name, Folder Tree, File Count, Updated', color: '#0284C7', box: { x: 163, y: 285, w: 735, h: 205 }, badgeY: 295 },
            { num: 5, label: '6-Folder Statutory Progress', desc: 'Checklist completion percentage gauge', color: '#E67E22', box: { x: 675, y: 337, w: 95, h: 46 } },
            { num: 6, label: 'Manage Vault Files Action', desc: 'Upload, verify, or download certified plans', color: '#0284C7', box: { x: 836, y: 337, w: 60, h: 46 } }
        ]
    },
    {
        id: 'figure_6_13_document_checklist',
        rawImage: '25_document_checklist.png',
        topTitle: 'GTMS Mining Operations Department',
        guideTitle: 'Checklist Verification Guide',
        caption: 'Figure 6.13 — Document Checklist Verification & Folder Dossier (#1 – #5)',
        callouts: [
            { num: 1, label: 'Statutory Dossier Nav Item', desc: 'Project Folders sub-menu active indicator', color: '#0284C7', box: { x: 20, y: 188, w: 122, h: 30 } },
            { num: 2, label: 'Create Dossier Folder', desc: 'Register a new statutory application dossier', color: '#E67E22', box: { x: 795, y: 72, w: 95, h: 26 } },
            { num: 3, label: 'Search Dossier Vault', desc: 'Instant filtering across mining application folders', color: '#0284C7', box: { x: 163, y: 243, w: 263, h: 36 } },
            { num: 4, label: 'Project Folders Master Grid', desc: 'Application number, licensee, location & progress', color: '#0284C7', box: { x: 163, y: 285, w: 735, h: 205 }, badgeY: 295 },
            { num: 5, label: '6-Folder Statutory Progress', desc: 'Track 100% completed vs pending folder states', color: '#E67E22', box: { x: 675, y: 337, w: 95, h: 46 } }
        ]
    },
    {
        id: 'figure_6_15_mining_process_stepper',
        rawImage: '27_mining_process_stepper.png',
        topTitle: 'GTMS Mining Operations Department',
        guideTitle: 'Process Flow Stepper Guide',
        caption: 'Figure 6.15 — Mining Process Flow & Lifecycle Tracker (#1 – #6)',
        callouts: [
            { num: 1, label: 'Process Flow Title Bar', desc: 'Application identifier MP-2026-0001 & Client', color: '#0284C7', box: { x: 180, y: 60, w: 710, h: 115 } },
            { num: 2, label: 'Quick Module Switcher', desc: 'Direct jump to Environment clearance & folders', color: '#E67E22', box: { x: 195, y: 135, w: 220, h: 28 } },
            { num: 3, label: 'Parent Lease Concession Parameters', desc: 'Prior statutory metadata, extent, and location', color: '#0284C7', box: { x: 180, y: 190, w: 710, h: 240 } },
            { num: 4, label: 'View Original Lease Dossier Button', desc: 'Direct link back to originating lease application', color: '#E67E22', box: { x: 760, y: 200, w: 125, h: 26 } },
            { num: 5, label: 'Attached Statutory Files Vault', desc: 'KMZ boundary maps, challans, affidavits & video', color: '#0284C7', box: { x: 195, y: 350, w: 680, h: 70 } },
            { num: 6, label: 'Application Information Dossier', desc: 'Applicant entity details and contact profile', color: '#E67E22', box: { x: 180, y: 445, w: 710, h: 100 } }
        ]
    },
    {
        id: 'figure_7_1_environment_directory',
        rawImage: '28_environment_directory.png',
        topTitle: 'GTMS Environmental Clearance Portal',
        guideTitle: 'EC Registry Guide',
        caption: 'Figure 7.1 — Environmental Clearance (EC) Master Registry (#1 – #6)',
        callouts: [
            { num: 1, label: 'Sidebar Environment Item', desc: 'SEIAA & DEIAA compliance section', color: '#0284C7', box: { x: 20, y: 222, w: 122, h: 30 } },
            { num: 2, label: 'New EC Application Button', desc: 'Launch 5-step SEIAA clearance wizard', color: '#E67E22', box: { x: 790, y: 74, w: 100, h: 26 } },
            { num: 3, label: 'Environmental Category Filter', desc: 'Filter Category B1, B2, or A projects', color: '#0284C7', box: { x: 163, y: 243, w: 263, h: 36 } },
            { num: 4, label: 'EC Concessions Master Grid', desc: 'Proposal ID, Project Title, Area, SEAC Date', color: '#0284C7', box: { x: 163, y: 285, w: 735, h: 205 }, badgeY: 295 },
            { num: 5, label: 'Parivesh Portal Sync Status', desc: 'Ministry of Environment tracking code', color: '#E67E22', box: { x: 685, y: 337, w: 95, h: 46 } },
            { num: 6, label: 'Environmental Dossier Action', desc: 'Open baseline EIA & EMP mitigation files', color: '#0284C7', box: { x: 836, y: 337, w: 60, h: 46 } }
        ]
    },
    {
        id: 'figure_7_4_ec_certificate',
        rawImage: '31_ec_certificate.png',
        topTitle: 'GTMS Environmental Clearance Portal',
        guideTitle: 'EC Certificates Vault',
        caption: 'Figure 7.4 — Environmental Clearance Granted Certificates Vault (#1 – #6)',
        callouts: [
            { num: 1, label: 'EC Certificates Register Header', desc: 'SEIAA granted certificates registry banner', color: '#0284C7', box: { x: 163, y: 45, w: 300, h: 35 } },
            { num: 2, label: 'Issue EC Certificate Button', desc: 'Register newly granted statutory order', color: '#E67E22', box: { x: 775, y: 74, w: 115, h: 26 } },
            { num: 3, label: 'Search & Status Filters', desc: 'Filter by grant date, proposal ID, or applicant', color: '#0284C7', box: { x: 163, y: 243, w: 263, h: 36 } },
            { num: 4, label: 'EC Certificates Directory Grid', desc: 'EC Reference No, Proponent, Location, Issue Date', color: '#0284C7', box: { x: 163, y: 285, w: 735, h: 205 }, badgeY: 295 },
            { num: 5, label: 'Active Validity Period', desc: 'Tracks statutory 7-year validity period', color: '#E67E22', box: { x: 670, y: 337, w: 95, h: 46 } },
            { num: 6, label: 'Download PDF / View Actions', desc: 'Download digitally signed clearance certificate', color: '#0284C7', box: { x: 836, y: 337, w: 60, h: 46 } }
        ]
    },
    {
        id: 'figure_7_5_ec_compliance',
        rawImage: '32_ec_compliance.png',
        topTitle: 'GTMS Environmental Clearance Portal',
        guideTitle: 'Half-Yearly Compliance Guide',
        caption: 'Figure 7.5 — Post-EC Half-Yearly Compliance Monitoring Dashboard (#1 – #5)',
        callouts: [
            { num: 1, label: 'Half Yearly Compliance Header', desc: 'Statutory monitoring & NABL testing banner', color: '#0284C7', box: { x: 163, y: 45, w: 300, h: 35 } },
            { num: 2, label: 'New Compliance Filing Button', desc: 'Initiate seasonal environmental filing', color: '#E67E22', box: { x: 765, y: 74, w: 125, h: 26 } },
            { num: 3, label: 'Compliance Search & Filters', desc: 'Filter by compliance cycle, district or status', color: '#0284C7', box: { x: 163, y: 243, w: 263, h: 36 } },
            { num: 4, label: 'Filings Master Register', desc: 'Compliance No, Entity, Period, Due Date, State', color: '#0284C7', box: { x: 163, y: 285, w: 735, h: 205 }, badgeY: 295 },
            { num: 5, label: 'Parivesh Upload & Stage', desc: 'Track Ministry acknowledgement & payment', color: '#E67E22', box: { x: 685, y: 337, w: 95, h: 46 } }
        ]
    },
    {
        id: 'figure_8_1_ppt_directory',
        rawImage: '33_ppt_directory.png',
        topTitle: 'GTMS PPT Presentation Department',
        guideTitle: 'Statutory Presentations Guide',
        caption: 'Figure 8.1 — SEAC Presentation Authoring & Agenda Directory (#1 – #6)',
        callouts: [
            { num: 1, label: 'Sidebar PPT Menu', desc: 'SEAC Committee deck authoring route', color: '#0284C7', box: { x: 20, y: 256, w: 122, h: 30 } },
            { num: 2, label: 'Create New Presentation', desc: 'Initiate 7-step PPT authoring wizard', color: '#E67E22', box: { x: 775, y: 74, w: 115, h: 26 } },
            { num: 3, label: 'Search & Meeting Agenda', desc: 'Filter by meeting date, committee, status', color: '#0284C7', box: { x: 163, y: 243, w: 263, h: 36 } },
            { num: 4, label: 'Presentations Registry Grid', desc: 'PPT ID, Project Name, SEAC Date, Status', color: '#0284C7', box: { x: 163, y: 285, w: 735, h: 205 }, badgeY: 295 },
            { num: 5, label: 'Hearing Outcome Badge', desc: 'Approved / Queried / Deferred status', color: '#E67E22', box: { x: 685, y: 337, w: 95, h: 46 } },
            { num: 6, label: 'Open Deck Authoring Wizard', desc: 'Launch interactive PowerPoint builder', color: '#0284C7', box: { x: 836, y: 337, w: 60, h: 46 } }
        ]
    },
    {
        id: 'figure_9_1_dgps_directory',
        rawImage: '36_dgps_directory.png',
        topTitle: 'GTMS DGPS Land Survey Demarcation',
        guideTitle: 'DGPS Boundary Survey Guide',
        caption: 'Figure 9.1 — High-Precision DGPS Survey Field Missions Directory (#1 – #6)',
        callouts: [
            { num: 1, label: 'Sidebar DGPS Navigation', desc: 'Differential GPS ground survey route', color: '#0284C7', box: { x: 20, y: 290, w: 122, h: 30 } },
            { num: 2, label: 'New DGPS Survey Button', desc: 'Schedule new boundary pillar demarcation', color: '#E67E22', box: { x: 785, y: 74, w: 105, h: 26 } },
            { num: 3, label: 'GNSS Rover Fleet Status', desc: 'Total missions and active GNSS receivers', color: '#0284C7', box: { x: 163, y: 45, w: 300, h: 35 } },
            { num: 4, label: 'Survey Master Registry Grid', desc: 'Survey ID, S.F. Numbers, Taluk, Surveyor, Extent', color: '#0284C7', box: { x: 163, y: 285, w: 735, h: 205 }, badgeY: 295 },
            { num: 5, label: 'Coordinate Verification Badge', desc: 'UTM Zone 44N WGS84 audit verification', color: '#E67E22', box: { x: 685, y: 337, w: 95, h: 46 } },
            { num: 6, label: 'Export KML / CAD Action', desc: 'Generate survey drawings in DXF and KML', color: '#0284C7', box: { x: 836, y: 337, w: 60, h: 46 } }
        ]
    },
    {
        id: 'figure_10_1_drone_directory',
        rawImage: '39_drone_directory.png',
        topTitle: 'GTMS Drone UAV Survey Suite',
        guideTitle: 'Drone Survey Mission Guide',
        caption: 'Figure 10.1 — Drone Photogrammetry & Volumetric Survey Operations (#1 – #6)',
        callouts: [
            { num: 1, label: 'Sidebar Drone UAV Menu', desc: 'UAV photogrammetry survey department', color: '#0284C7', box: { x: 20, y: 325, w: 122, h: 30 } },
            { num: 2, label: 'New Drone Mission Button', desc: 'Initiate new aerial topographic flight plan', color: '#E67E22', box: { x: 785, y: 74, w: 105, h: 26 } },
            { num: 3, label: 'DGCA Green Zone Compliance', desc: 'Pilot license & Digital Sky clearance check', color: '#0284C7', box: { x: 163, y: 45, w: 300, h: 35 } },
            { num: 4, label: 'Flight Mission Roster Grid', desc: 'Mission ID, Mine Name, GCP Count, Flight Time', color: '#0284C7', box: { x: 163, y: 285, w: 735, h: 205 }, badgeY: 295 },
            { num: 5, label: 'Volumetric Calculation Badge', desc: 'Quarry excavation volume in metric tonnes', color: '#E67E22', box: { x: 685, y: 337, w: 95, h: 46 } },
            { num: 6, label: 'Download 3D DSM / Ortho', desc: 'Access high-res GeoTIFF & 3D point clouds', color: '#0284C7', box: { x: 836, y: 337, w: 60, h: 46 } }
        ]
    },
    {
        id: 'figure_11_1_accounts_quotations',
        rawImage: '42_accounts_quotations.png',
        topTitle: 'GTMS Accounts & Statutory Billing',
        guideTitle: 'Commercial Quotations Guide',
        caption: 'Figure 11.1 — Commercial Quotations Master Register (#1 – #6)',
        callouts: [
            { num: 1, label: 'Sidebar Accounts Menu', desc: 'Financial accounts & taxation management', color: '#0284C7', box: { x: 20, y: 359, w: 122, h: 30 } },
            { num: 2, label: 'Create Quotation Button', desc: 'Generate multi-tier statutory fee estimate', color: '#E67E22', box: { x: 760, y: 63, w: 130, h: 26 } },
            { num: 3, label: 'Financial Search & Filter', desc: 'Filter by client, quotation no, date range', color: '#0284C7', box: { x: 163, y: 243, w: 263, h: 36 } },
            { num: 4, label: 'Quotations Master Grid', desc: 'Quote #, Customer, Subtotal, GST 18%, Total', color: '#0284C7', box: { x: 163, y: 285, w: 735, h: 205 }, badgeY: 295 },
            { num: 5, label: 'Payment Status Tag', desc: 'Draft / Sent / Accepted / Invoiced status', color: '#E67E22', box: { x: 685, y: 337, w: 95, h: 46 } },
            { num: 6, label: 'Quotation Actions Menu', desc: 'Convert to Invoice, Print, or Email Client', color: '#0284C7', box: { x: 836, y: 337, w: 60, h: 46 } }
        ]
    },
    {
        id: 'figure_11_2_accounts_quotation_create',
        rawImage: '43_accounts_quotation_create.png',
        topTitle: 'GTMS Accounts & Statutory Billing',
        guideTitle: 'Create Quotation Guide',
        caption: 'Figure 11.2 — Multi-Tier Commercial Quotation Builder (#1 – #6)',
        callouts: [
            { num: 1, label: 'Generate Proposal Header', desc: 'Quotation engine version and quick-fill action', color: '#0284C7', box: { x: 165, y: 55, w: 735, h: 45 } },
            { num: 2, label: 'Consignee & Site Step Pill', desc: 'Step 1: Client profile and land particulars', color: '#E67E22', box: { x: 165, y: 115, w: 240, h: 45 } },
            { num: 3, label: 'Select Registered Client', desc: 'Auto-populate company, GSTIN, phone & quarry', color: '#0284C7', box: { x: 180, y: 235, w: 340, h: 45 } },
            { num: 4, label: 'Linked Quarry Concession', desc: 'Manually enter quarry site name or reference', color: '#E67E22', box: { x: 535, y: 235, w: 340, h: 45 } },
            { num: 5, label: 'Name & Address of Consignee', desc: 'Firm name, contact person, phone & billing address', color: '#0284C7', box: { x: 180, y: 320, w: 340, h: 120 } },
            { num: 6, label: 'Quarry Statutory Location', desc: 'Target mineral, extent, survey numbers, and taluk', color: '#E67E22', box: { x: 535, y: 320, w: 340, h: 120 } }
        ]
    },
    {
        id: 'figure_11_3_accounts_payment_collect',
        rawImage: '44_accounts_payment_collect.png',
        topTitle: 'GTMS Accounts & Statutory Billing',
        guideTitle: 'Payment Collection Modal Guide',
        caption: 'Figure 11.3 — Statutory Payment Collection Modal (#1 – #6)',
        callouts: [
            { num: 1, label: 'Payment Intake Header', desc: 'Client payment recording banner and directory links', color: '#0284C7', box: { x: 190, y: 55, w: 680, h: 35 } },
            { num: 2, label: 'Customer / Quarry Client Input', desc: 'Search customer name, company, or mobile number', color: '#E67E22', box: { x: 215, y: 105, w: 310, h: 45 } },
            { num: 3, label: 'Amount Received & Presets', desc: 'Enter amount with 100%, 50%, and token shortcuts', color: '#0284C7', box: { x: 535, y: 105, w: 300, h: 45 } },
            { num: 4, label: 'Payment Method Selector', desc: 'Choose NEFT, UPI, Cheque, or Cash remittance', color: '#E67E22', box: { x: 215, y: 195, w: 350, h: 40 } },
            { num: 5, label: 'Remittance Bank Account Cards', desc: 'Select default account printed on formal receipt', color: '#0284C7', box: { x: 215, y: 260, w: 620, h: 140 } },
            { num: 6, label: 'Unpaid Statutory Invoices Table', desc: 'Allocate collection against open service fees', color: '#E67E22', box: { x: 215, y: 415, w: 620, h: 120 } }
        ]
    },
    {
        id: 'figure_11_4_accounts_receipts',
        rawImage: '45_accounts_receipts.png',
        topTitle: 'GTMS Accounts & Statutory Billing',
        guideTitle: 'Payment Receipts Guide',
        caption: 'Figure 11.4 — Payment Receipts Master Register & Bank Reconciliations (#1 – #6)',
        callouts: [
            { num: 1, label: 'Receipts Register Tab', desc: 'Official payment acknowledgement records', color: '#0284C7', box: { x: 163, y: 45, w: 300, h: 35 } },
            { num: 2, label: 'Collect New Payment', desc: 'Shortcut to payment collection modal', color: '#E67E22', box: { x: 760, y: 56, w: 130, h: 26 } },
            { num: 3, label: 'Receipt Search & Filters', desc: 'Filter by receipt number, client, payment mode', color: '#0284C7', box: { x: 163, y: 243, w: 263, h: 36 } },
            { num: 4, label: 'Receipts Audit Table', desc: 'Receipt #, Client, Amount, Mode, UTR, Date', color: '#0284C7', box: { x: 163, y: 285, w: 735, h: 205 }, badgeY: 295 },
            { num: 5, label: 'Clearance Status Badge', desc: 'Reconciled / Cleared bank status', color: '#E67E22', box: { x: 685, y: 337, w: 95, h: 46 } },
            { num: 6, label: 'Print / Download Receipt', desc: 'Official stamped tax receipt in PDF format', color: '#0284C7', box: { x: 836, y: 337, w: 60, h: 46 } }
        ]
    },
    {
        id: 'figure_11_5_accounts_ledger',
        rawImage: '46_accounts_ledger.png',
        topTitle: 'GTMS Accounts & Statutory Billing',
        guideTitle: 'Customer Ledger Statement Guide',
        caption: 'Figure 11.5 — Customer Account Ledger & Statement (#1 – #6)',
        callouts: [
            { num: 1, label: 'Ledger Client Switcher', desc: 'Select customer account for statement view', color: '#0284C7', box: { x: 163, y: 45, w: 300, h: 35 } },
            { num: 2, label: 'Date Range Selector', desc: 'Filter financial year or custom date range', color: '#0284C7', box: { x: 163, y: 243, w: 263, h: 36 } },
            { num: 3, label: 'Export Ledger Statement', desc: 'Download Excel or PDF customer statement', color: '#E67E22', box: { x: 760, y: 61, w: 130, h: 26 } },
            { num: 4, label: 'Financial Balance KPI Banner', desc: 'Total Billed, Total Received, Net Due', color: '#E67E22', box: { x: 163, y: 108, w: 735, h: 80 } },
            { num: 5, label: 'Double-Entry Ledger Table', desc: 'Date, Particulars, Debit (Inv), Credit (Pay), Balance', color: '#0284C7', box: { x: 163, y: 285, w: 735, h: 205 }, badgeY: 295 },
            { num: 6, label: 'Transaction Audit Link', desc: 'Deep link to specific invoice or receipt', color: '#0284C7', box: { x: 836, y: 337, w: 60, h: 46 } }
        ]
    },
    {
        id: 'figure_11_6_accounts_reports',
        rawImage: '47_accounts_reports.png',
        topTitle: 'GTMS Accounts & Statutory Billing',
        guideTitle: 'Financial Reports Guide',
        caption: 'Figure 11.6 — Financial Revenue Reports & Ledger Export (#1 – #6)',
        callouts: [
            { num: 1, label: 'Reports & Reconciliation Header', desc: 'Centralized financial dashboard & export action', color: '#0284C7', box: { x: 165, y: 50, w: 735, h: 45 } },
            { num: 2, label: 'Financial Balance KPI Cards', desc: 'Total Collected, MTD, Receivables, Quotations', color: '#E67E22', box: { x: 165, y: 108, w: 735, h: 75 } },
            { num: 3, label: 'Revenue Realization Gauge', desc: 'Realized collections versus outstanding pipeline', color: '#0284C7', box: { x: 165, y: 195, w: 735, h: 30 } },
            { num: 4, label: 'Collection Analytics Banner', desc: 'Interactive timeline filters and export triggers', color: '#E67E22', box: { x: 165, y: 240, w: 735, h: 40 } },
            { num: 5, label: 'Collections Trend Chart', desc: 'Weekly/Monthly collections bar & line chart', color: '#0284C7', box: { x: 180, y: 295, w: 460, h: 220 } },
            { num: 6, label: 'Period Financial Summary', desc: 'Average ticket, top district, top revenue module', color: '#E67E22', box: { x: 660, y: 295, w: 220, h: 220 } }
        ]
    },
    {
        id: 'figure_12_1_master_pipeline',
        rawImage: '48_master_pipeline.png',
        topTitle: 'GTMS Universal Master Projects Cockpit',
        guideTitle: 'Master Pipeline Guide',
        caption: 'Figure 12.1 — Master Projects Pipeline Central Cockpit (#1 – #6)',
        callouts: [
            { num: 1, label: 'Master Pipeline Nav Item', desc: 'Enterprise cross-department cockpit route', color: '#0284C7', box: { x: 20, y: 395, w: 122, h: 30 } },
            { num: 2, label: 'New Master Project Button', desc: 'Create end-to-end statutory project umbrella', color: '#E67E22', box: { x: 760, y: 81, w: 130, h: 26 } },
            { num: 3, label: 'Cross-Department Filters', desc: 'Filter by Lease, Mining, EC, Survey status', color: '#0284C7', box: { x: 163, y: 243, w: 263, h: 36 } },
            { num: 4, label: 'Master Projects Board Grid', desc: 'Project Code, Client, Mineral, Stage, Health', color: '#0284C7', box: { x: 163, y: 285, w: 735, h: 205 }, badgeY: 295 },
            { num: 5, label: 'Overall Completion Gauge', desc: 'Calculated weighted progress across 12 modules', color: '#E67E22', box: { x: 685, y: 337, w: 95, h: 46 } },
            { num: 6, label: 'Unified Timeline Action', desc: 'Open interactive Gantt chart & milestone view', color: '#0284C7', box: { x: 836, y: 337, w: 60, h: 46 } }
        ]
    },
    {
        id: 'figure_12_2_master_pipeline_timeline',
        rawImage: '49_master_pipeline_timeline.png',
        topTitle: 'GTMS Universal Master Projects Cockpit',
        guideTitle: 'Interactive Timeline Guide',
        caption: 'Figure 12.2 — Master Projects 360° Timeline & Milestone View (#1 – #6)',
        callouts: [
            { num: 1, label: 'Timeline Master Header', desc: 'Master project code GTMS-2026-0001 & Client details', color: '#0284C7', box: { x: 165, y: 55, w: 735, h: 100 } },
            { num: 2, label: 'Invoicing & Action Shortcuts', desc: 'Customer 360 view and Invoice generator shortcuts', color: '#E67E22', box: { x: 720, y: 65, w: 165, h: 28 } },
            { num: 3, label: 'Concession Location Summary', desc: 'District, quarry extent, mineral, and survey number', color: '#0284C7', box: { x: 180, y: 145, w: 705, h: 55 } },
            { num: 4, label: 'Lifecycle Duration & Audit Cards', desc: 'Active stage, duration counter & movement audit', color: '#E67E22', box: { x: 165, y: 225, w: 735, h: 60 } },
            { num: 5, label: '8-Stage Statutory Clearance Pipeline', desc: 'Progression banner across 8 government departments', color: '#0284C7', box: { x: 165, y: 305, w: 735, h: 215 } },
            { num: 6, label: 'Stage Progression Cards', desc: 'Completed status badges for Lease, Mine, EC & Drone', color: '#E67E22', box: { x: 180, y: 360, w: 705, h: 145 } }
        ]
    }
];

module.exports = figureDefinitions;
