import os
import sys
import subprocess
import shutil
import docx
from docx import Document
from docx.shared import Inches, Pt, RGBColor
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT
from docx.oxml import parse_xml
from docx.oxml.ns import nsdecls

BASE_DIR = r"c:\xampp\htdocs\GTMS\gtms"
FIG_DIR = os.path.join(BASE_DIR, "docs", "images", "final_figures")
BRAIN_DIR = r"C:\Users\srira\.gemini\antigravity\brain\841f6512-9c0b-4daa-b17c-0fffbff44c03"

# Professional Theme Palette
NAVY = RGBColor(15, 30, 77)       # #0F1E4D (Primary Header)
BLUE = RGBColor(2, 132, 199)      # #0284C7 (Sub-header / Accent)
ORANGE = RGBColor(230, 126, 34)   # #E67E22 (Highlight / Warn)
DARK_TEXT = RGBColor(30, 41, 59)  # #1E293B (Body Text)
MUTED = RGBColor(100, 116, 139)   # #64748B (Secondary / Muted)

def set_cell_background(cell, fill_hex):
    tcPr = cell._tc.get_or_add_tcPr()
    shd = parse_xml(f'<w:shd {nsdecls("w")} w:fill="{fill_hex}"/>')
    tcPr.append(shd)

def set_cell_margins(cell, top=120, bottom=120, left=180, right=160):
    tcPr = cell._tc.get_or_add_tcPr()
    tcMar = parse_xml(f'''
        <w:tcMar {nsdecls("w")}>
            <w:top w:w="{top}" w:type="dxa"/>
            <w:bottom w:w="{bottom}" w:type="dxa"/>
            <w:left w:w="{left}" w:type="dxa"/>
            <w:right w:w="{right}" w:type="dxa"/>
        </w:tcMar>
    ''')
    tcPr.append(tcMar)

def add_callout(doc, text, alert_type="NOTE"):
    border_color = "E67E22" if alert_type in ["WARNING", "CAUTION"] else "0284C7"
    bg_color = "FFFBEB" if alert_type in ["WARNING", "CAUTION"] else "F0F9FF"
    badge_rgb = ORANGE if alert_type in ["WARNING", "CAUTION"] else BLUE
    
    table = doc.add_table(rows=1, cols=1)
    table.alignment = WD_TABLE_ALIGNMENT.CENTER
    table.autofit = False
    
    cell = table.cell(0, 0)
    cell.width = Inches(6.8)
    set_cell_background(cell, bg_color)
    set_cell_margins(cell, top=100, bottom=100, left=180, right=140)
    
    tcPr = cell._tc.get_or_add_tcPr()
    borders = parse_xml(f'''
        <w:tcBorders {nsdecls("w")}>
            <w:top w:val="none"/>
            <w:left w:val="single" w:sz="30" w:space="0" w:color="{border_color}"/>
            <w:bottom w:val="none"/>
            <w:right w:val="none"/>
        </w:tcBorders>
    ''')
    tcPr.append(borders)
    
    p = cell.paragraphs[0]
    p.paragraph_format.space_before = Pt(2)
    p.paragraph_format.space_after = Pt(2)
    p.paragraph_format.line_spacing = 1.15
    
    run_badge = p.add_run(f"[{alert_type}] ")
    run_badge.font.bold = True
    run_badge.font.name = 'Arial'
    run_badge.font.size = Pt(9.5)
    run_badge.font.color.rgb = badge_rgb
    
    run_text = p.add_run(text)
    run_text.font.name = 'Arial'
    run_text.font.size = Pt(9.5)
    run_text.font.color.rgb = DARK_TEXT

    # Add spacing after callout
    sp = doc.add_paragraph()
    sp.paragraph_format.space_before = Pt(0)
    sp.paragraph_format.space_after = Pt(4)

# Complete Structure for the User Guide
CHAPTERS = [
    {
        "title": "1. Login and Dashboard Overview",
        "subsections": [
            {
                "subtitle": "Sign In to GTMS Portal",
                "image": "figure_1_1_login.png",
                "caption": "Figure 1.1 — GTMS Login Page UI Components (#1 – #9)",
                "how_to": [
                    "Open your web browser and go to the admin login page (e.g., http://127.0.0.1:8000/login).",
                    "Enter your registered Email Address or Employee ID (#4) into the credential input.",
                    "Enter your confidential account Password (#5).",
                    "(Optional) Click the Eye icon (#6) on the right side of the password field to temporarily reveal and verify your password.",
                    "(Optional) Check Remember me (#7) if you want to remain signed in on this trusted workstation.",
                    "Click the Sign In button (#9). If authentication succeeds, you will be redirected to the main Dashboard page."
                ],
                "notes": [
                    ("NOTE", "Only active accounts (status = 1) can sign in. Deactivated accounts will display an error instructing you to contact the administrator."),
                    ("TIP", "If you forget your password, click 'Forgot password?' (#8) or 'Contact Admin' (#9) to view instructions for contacting your system administrator.")
                ],
                "overview_title": "Login Page Overview",
                "overview_items": [
                    ("GTMS Brand & Hero Panel (#1)", "Displays the official GTMS emblem over an open-cast mining quarry backdrop."),
                    ("Portal Feature Highlights (#2)", "Highlights core capabilities: Guided Process and All-in-One Tracking for mining statutory operations."),
                    ("Portal Status Badge (#3)", "Confirms live connectivity to the production environment with a pulsing status dot."),
                    ("Email or Employee ID (#4)", "Accepts your registered corporate email (admin@gtms.com) or employee user code (LUK_001)."),
                    ("Password Field (#5)", "Secure masked credential input paired with a padlock security icon."),
                    ("Password Toggle (#6)", "Swaps between masked dots and readable plaintext for input accuracy."),
                    ("Remember Me (#7)", "Persists your authenticated session across browser restarts on trusted workstations."),
                    ("Forgot Password Link (#8)", "Opens a modal instructing you to contact your administrator for credential recovery."),
                    ("Sign In & Security Footer (#9)", "Submits credentials securely with automated double-submit protection.")
                ]
            },
            {
                "subtitle": "Executive Dashboard & Command Center",
                "image": "figure_2_1_dashboard.png",
                "caption": "Figure 1.2 — Executive Geospatial Command Center Cockpit (#1 – #8)",
                "how_to": [
                    "Review the top KPI cards (#3 – #6) for instant counts of active applications, pending scrutinies, and completed surveys.",
                    "Use the Sidebar Navigation Menu (#2) located on the left side to navigate to any department.",
                    "Use the Top Navigation Bar (#1) to switch regional branches, review alerts, or access your user profile.",
                    "Examine the Monthly Trend Analytics (#7) chart to review statutory submission velocity.",
                    "Access the Recent Applications table (#8) to quickly jump to recently updated regulatory dossiers."
                ],
                "notes": [
                    ("NOTE", "Dashboard statistics are updated in real-time as applications progress through statutory review stages.")
                ],
                "overview_title": "Dashboard Overview",
                "overview_items": [
                    ("Top Navigation Bar (#1)", "Hosts the regional branch selector, system notification center, and user avatar profile menu."),
                    ("Sidebar Navigation Bar (#2)", "Main navigation menu on the left side of the screen for routing across all 12 operational departments."),
                    ("Total Concessions KPI (#3)", "Displays quick counts of total active mining lease applications across all regional jurisdictions."),
                    ("Active Mining Plans KPI (#4)", "Tracks operational mining schemes undergoing technical scrutiny."),
                    ("EC Clearance Pending KPI (#5)", "Monitors environmental clearance files currently pending SEAC/SEIAA statutory evaluation."),
                    ("Field Surveys KPI (#6)", "Summarizes field survey progress for high-precision DGPS and Drone UAV missions."),
                    ("Monthly Trend Analytics (#7)", "Interactive visual chart showing monthly application submission and approval trends."),
                    ("Recent Regulatory Dossiers (#8)", "Live data table displaying the most recently filed concessions with direct action links.")
                ]
            }
        ]
    },
    {
        "title": "2. Department Management (Branches)",
        "subsections": [
            {
                "subtitle": "Departments Directory & Branch Creation",
                "image": "figure_3_1_branch_directory.png",
                "caption": "Figure 2.1 — Department Directory with Expanded Sidebar & Actions (#1 – #5)",
                "how_to": [
                    "Click on Authentication in the sidebar menu and select Departments (#1).",
                    "Click the + Add Department button (#2) in the top-right corner.",
                    "In the modal dialog, enter the official Department / Branch Name, Contact Person, Phone, and Address.",
                    "Select the operational Status (Active or Inactive) and click Save.",
                    "Use the Search Bar (#3) to filter departments in real-time, or use Row Action Buttons (#5) to edit or deactivate existing branches."
                ],
                "notes": [
                    ("NOTE", "Deactivating a department preserves historical data while restricting new staff assignments to that branch.")
                ],
                "overview_title": "Department Directory Overview",
                "overview_items": [
                    ("Sidebar Navigation (#1)", "Expands the Authentication group with Departments highlighted."),
                    ("Add Department Button (#2)", "Opens the modal dialog to register a new regional office or administrative division."),
                    ("Search & Filter Bar (#3)", "Enables instant live filtering of departments by name, contact person, or location."),
                    ("Department Listing Table (#4)", "Lists all registered offices with branch code, head officer, phone, address, and status."),
                    ("Row Action Buttons (#5)", "Provides quick controls to edit branch information or toggle operational status.")
                ]
            },
            {
                "subtitle": "Create Department Modal Dialog",
                "image": "figure_3_2_branch_create.png",
                "caption": "Figure 2.2 — Add Department Modal Dialog (#1 – #4)",
                "how_to": [
                    "In the modal header (#1), verify the Add Department dialog is open.",
                    "Enter the official branch or division title into Department Name (#2).",
                    "Configure the status toggle (#3) to ensure the department is immediately available.",
                    "Click Save Changes (#4) to commit the department record to the database."
                ],
                "notes": [
                    ("TIP", "Branch names should be unique to avoid ambiguity in regional reporting.")
                ],
                "overview_title": "Create Department Dialog Overview",
                "overview_items": [
                    ("Modal Header (#1)", "Displays dialog title and close button."),
                    ("Department Name Field (#2)", "Mandatory text input for official branch nomenclature."),
                    ("Status Toggle (#3)", "Switches branch status between Active and Inactive."),
                    ("Action Buttons (#4)", "Commit or cancel the creation request.")
                ]
            }
        ]
    },
    {
        "title": "3. Roles and Permissions Management",
        "subsections": [
            {
                "subtitle": "Roles Matrix & Granular Access Control",
                "image": "figure_3_3_roles_directory.png",
                "caption": "Figure 3.1 — Security Roles Directory & RBAC Permission Matrix (#1 – #5)",
                "how_to": [
                    "In the sidebar under Authentication, click Roles (#1).",
                    "Click the + Add Role button (#2) in the upper-right corner.",
                    "Enter the Role Name (e.g., AD Mines, Survey Engineer, Finance Officer) and Description.",
                    "Assign specific permissions across the 18 statutory GTMS modules using the checkbox grid.",
                    "Click Save Role to establish the new access profile."
                ],
                "notes": [
                    ("NOTE", "Super Administrator permissions are system-locked and cannot be modified or deleted."),
                    ("TIP", "Use descriptive role names that match your department's actual organizational structure.")
                ],
                "overview_title": "Roles Directory Overview",
                "overview_items": [
                    ("Roles Menu Anchor (#1)", "Highlights the active Roles management interface."),
                    ("Add Role Button (#2)", "Launches the role authoring form to define new organizational roles."),
                    ("Role Search & Filter (#3)", "Enables instant searching across defined system roles."),
                    ("RBAC Roles Table (#4)", "Lists all roles, assigned officer counts, and granted permission modules."),
                    ("Permission Controls (#5)", "Allows system administrators to review, edit, or adjust permission allocations.")
                ]
            }
        ]
    },
    {
        "title": "4. User and Personnel Management",
        "subsections": [
            {
                "subtitle": "User Directory & Staff Registration",
                "image": "figure_3_4_users_directory.png",
                "caption": "Figure 4.1 — Users & Personnel Management Registry (#1 – #6)",
                "how_to": [
                    "In the sidebar, navigate to Authentication > Users (#1).",
                    "Click the + Add User button (#2) to open the registration modal.",
                    "Enter full officer name, official email address, mobile number, and assigned Employee User Code (e.g. LUK_005).",
                    "Assign the user to a Department (Branch) and select their Security Role.",
                    "Set an initial password and click Create User.",
                    "To deactivate or update staff credentials, use the Action Buttons (#6) on the user row."
                ],
                "notes": [
                    ("NOTE", "Users with status set to Inactive will be automatically prevented from logging in at the authentication gateway.")
                ],
                "overview_title": "User Registry Overview",
                "overview_items": [
                    ("Sidebar Users Link (#1)", "Direct navigation to the enterprise user directory."),
                    ("Add User Button (#2)", "Triggers the personnel registration dialog."),
                    ("User Search & Filter (#3)", "Quickly filters users by name, user code, email, or department."),
                    ("User Registry Table (#4)", "Displays user avatars, official titles, employee codes, and email addresses."),
                    ("Role & Branch Column (#5)", "Shows each user's assigned organizational branch and permission role."),
                    ("Status & Edit Actions (#6)", "Controls account activation/deactivation and profile editing.")
                ]
            }
        ]
    },
    {
        "title": "5. Customer Management & Customer 360 Tracking",
        "subsections": [
            {
                "subtitle": "Customer Directory Management",
                "image": "figure_4_1_customers_directory.png",
                "caption": "Figure 5.1 — Customer Directory & MIMAS Concessionaire Registry (#1 – #6)",
                "how_to": [
                    "Click Customers in the sidebar menu to open the client registry.",
                    "Click the + Add Customer button (#2) to register a new quarry owner or mining corporation.",
                    "Enter Customer Name, Company Name, MIMAS Registration ID, Mobile Number, Email, and Address.",
                    "Click Save Customer to store the client record.",
                    "Use the Search Bar (#3) to filter customers by name or MIMAS registration number.",
                    "Click View 360 (#6) on any customer record to inspect their full multi-department project portfolio."
                ],
                "notes": [
                    ("TIP", "Ensure the MIMAS Registration ID is entered accurately as it is automatically referenced across statutory mining plans and lease deeds.")
                ],
                "overview_title": "Customer Directory Overview",
                "overview_items": [
                    ("Sidebar Customers Item (#1)", "Direct navigation to the centralized client database."),
                    ("Add Customer Button (#2)", "Opens the client intake form to register quarry operators."),
                    ("Search & Filter Bar (#3)", "Instantly filters customers by corporate name, contact, or state MIMAS code."),
                    ("Customer Table (#4)", "Displays client company name, contact person, mobile number, and active projects count."),
                    ("MIMAS Credential Badge (#5)", "Displays state mining department accreditation status."),
                    ("Customer Action Menu (#6)", "Provides quick links to View 360 Profile, Edit Details, or Generate Statements.")
                ]
            },
            {
                "subtitle": "Customer 360 Universal Project Tracker",
                "image": "figure_4_2_customer_tracking.png",
                "caption": "Figure 5.2 — Customer 360 Universal Project & Billing Tracker (#1 – #6)",
                "how_to": [
                    "Navigate to Customer Tracking in the sidebar menu.",
                    "Use the Client Switcher (#1) to select a customer account.",
                    "Review the Customer Master Summary (#2) showing total active concessions and financial balance.",
                    "Examine the Multi-Department Projects Tab (#4) to track active files across Lease, Mining, EC, PPT, DGPS, and Drone.",
                    "Review the Billing & Receipts Summary (#5) to inspect paid invoices, outstanding balances, and payment milestones.",
                    "Click Export 360 Report (#3) to generate a consolidated customer statement."
                ],
                "notes": [
                    ("NOTE", "Customer 360 automatically aggregates data from all statutory modules without requiring manual synchronization.")
                ],
                "overview_title": "Customer 360 Overview",
                "overview_items": [
                    ("Client Selector (#1)", "Dropdown to switch between registered quarry operators and corporate clients."),
                    ("Client Header Card (#2)", "Displays client contact details, state MIMAS license, and headquarters location."),
                    ("Export Report Button (#3)", "Generates a comprehensive PDF summary of all customer projects and billing history."),
                    ("Statutory Projects Grid (#4)", "Shows active projects across all departments with live status tags and milestone dates."),
                    ("Financial Summary Card (#5)", "Tracks total quoted amount, payments collected, and current outstanding dues."),
                    ("Quick Action Bar (#6)", "Enables initiating a new Lease, Mining Plan, or Survey directly for this client.")
                ]
            }
        ]
    },
    {
        "title": "6. Mining Lease Applications Engine",
        "subsections": [
            {
                "subtitle": "Lease Applications Register",
                "image": "figure_5_1_lease_directory.png",
                "caption": "Figure 6.1 — Mining Lease Applications Register (#1 – #5)",
                "how_to": [
                    "Click Lease Applications in the sidebar navigation menu.",
                    "Click the + New Application button (#2) to launch the 8-step intake wizard.",
                    "Use the District & Mineral Filters (#3) to narrow down applications by regional mining office.",
                    "Review application statuses (#5) such as Draft, Under Scrutiny, Approved, or Rejected.",
                    "Click on any Application Row (#4) or the View Dossier action to inspect complete project details."
                ],
                "notes": [
                    ("NOTE", "Approved lease applications can be promoted directly into the Mining Plan Department with a single click.")
                ],
                "overview_title": "Lease Register Overview",
                "overview_items": [
                    ("Sidebar Lease Navigation (#1)", "Direct access to the statutory lease applications workspace."),
                    ("New Application Button (#2)", "Launches the 8-step guided concession filing wizard."),
                    ("Filter & Search Controls (#3)", "Filters applications by district, taluk, village, mineral type, or date."),
                    ("Applications Data Table (#4)", "Displays Application No (LA-YYYY-NNNN), Applicant, Mineral, Extent (Ha), and Submission Date."),
                    ("Status Badges & Actions (#5)", "Visual tags indicating departmental scrutiny progress with one-click view access.")
                ]
            },
            {
                "subtitle": "Step 1: Applicant Identity & Concession Details",
                "image": "figure_5_2_lease_step1.png",
                "caption": "Figure 6.2 — Lease Concession Wizard Step 1: Applicant Identity (#1 – #5)",
                "how_to": [
                    "Select an existing customer from the Customer dropdown or enter new applicant details.",
                    "Enter the official Quarry / Concession Name and select the District, Taluk, and Village.",
                    "Input the Survey Numbers and Total Area Extent in Hectares.",
                    "Upload the initial Land Ownership Documents or Patta/Poramboke revenue extracts.",
                    "Click Save & Proceed to Step 2 (#5) to continue."
                ],
                "notes": [
                    ("TIP", "You can save the form as a Draft at any stage and return later without losing progress.")
                ],
                "overview_title": "Step 1 Wizard Overview",
                "overview_items": [
                    ("Wizard Navigation Ribbon (#1)", "Shows progress across all 8 steps with completed steps highlighted."),
                    ("Customer Selection (#2)", "Connects the application to a verified corporate client profile."),
                    ("Land Demarcation Inputs (#3)", "Captures village, survey numbers, and statutory area extent in hectares."),
                    ("Document Upload Zone (#4)", "Uploads revenue chitta, adangal, and patta ownership proof."),
                    ("Proceed Action Button (#5)", "Validates mandatory fields and advances to Step 2.")
                ]
            },
            {
                "subtitle": "Lease Application Dossier & Lifecycle Scrutiny",
                "image": "figure_5_10_lease_dossier.png",
                "caption": "Figure 6.3 — Lease Application Dossier & Administrative Scrutiny (#1 – #6)",
                "how_to": [
                    "Open any submitted lease application to view its unified dossier.",
                    "Review the Project Header (#1) showing Application Number, Client, Extent, and Revenue Jurisdiction.",
                    "Inspect the Document Checklist Tab (#3) to verify that all mandatory sketches and revenue records are attached.",
                    "Examine Scrutiny Remarks (#4) entered by reviewing officers.",
                    "Once all criteria are verified, click Approve Concession (#5) or Promote to Mining Plan (#6)."
                ],
                "notes": [
                    ("NOTE", "Promoting to Mining Plan automatically transfers applicant details, land extent, and survey numbers without manual re-entry.")
                ],
                "overview_title": "Lease Dossier Overview",
                "overview_items": [
                    ("Project Header Banner (#1)", "Displays permanent application reference, current status, and date stamps."),
                    ("Quick Info Strip (#2)", "Shows district, village, mineral type, extent, and assigned handling officer."),
                    ("Tabbed Workspace (#3)", "Switches between Application Details, Uploaded Documents, Scrutiny Notes, and Audit Trail."),
                    ("Scrutiny & Verification Log (#4)", "Chronological record of departmental remarks and clearance milestones."),
                    ("Approval Controls (#5)", "Enables authorized officers to record formal approval or request clarifications."),
                    ("Inter-Department Transfer (#6)", "One-click handover to initiate the Mining Plan Scheme.")
                ]
            }
        ]
    },
    {
        "title": "7. Mining Department Operations",
        "subsections": [
            {
                "subtitle": "Mining Plan Scheme Authoring & Folders Index",
                "image": "figure_6_1_mining_directory.png",
                "caption": "Figure 7.1 — Mining Plan Services Directory (#1 – #5)",
                "how_to": [
                    "Click Mining Department in the sidebar to open the mining schemes portal.",
                    "Click + New Mining Plan (#2) to launch the 9-step statutory mining scheme wizard.",
                    "Follow Steps 1–9 covering project baseline, quarry geology, mining method, machinery fleet, mine waste management, progressive mine closure plan, bank guarantees, and final submission.",
                    "Use the Project Folders tab to access the 6-Folder Workspace (`/projectfolder?id=1`).",
                    "Track technical review progress using the Process Flow Tracker (`/process?id=1`)."
                ],
                "notes": [
                    ("NOTE", "The Mining Department supports minor minerals under TNMIR 1959 as well as major minerals under MMDR Act 1957.")
                ],
                "overview_title": "Mining Services Directory Overview",
                "overview_items": [
                    ("Mining Department Nav (#1)", "Main sidebar menu for all mining schemes and quarry engineering files."),
                    ("New Mining Plan Button (#2)", "Launches the comprehensive 9-step statutory mining scheme authoring wizard."),
                    ("Scheme Filter & Search (#3)", "Filters schemes by applicant, mineral, district, or RQP engineer."),
                    ("Mining Schemes Registry (#4)", "Lists application codes, quarry locations, approved capacities, and validity periods."),
                    ("Dossier & Process Links (#5)", "Direct links to open 6-Folder Workspace or Process Flow Stepper.")
                ]
            },
            {
                "subtitle": "6-Folder Project Dossier Workspace",
                "image": "figure_6_11_projectfolder_index.png",
                "caption": "Figure 7.2 — 6-Folder Statutory Dossier Workspace (#1 – #6)",
                "how_to": [
                    "Navigate to Project Folders in the Mining Department menu.",
                    "Select a mining project to enter the 6-Folder Dossier Workspace.",
                    "Use the Folder Navigation Rail (#2) to switch between folders: Folder 1 (Statutory Orders), Folder 2 (Quarry Plans), Folder 3 (Geology Reports), Folder 4 (EIA Baseline), Folder 5 (Inspection Notes), and Folder 6 (Final Approvals).",
                    "Click Upload Document (#4) to add certified plans, CAD drawings, or inspection reports.",
                    "Review document verification badges (#5) to ensure all required statutory attachments are submitted."
                ],
                "notes": [
                    ("TIP", "Files uploaded into the 6-folder vault are securely stored and encrypted with automated audit logs.")
                ],
                "overview_title": "6-Folder Dossier Workspace Overview",
                "overview_items": [
                    ("Project Header Card (#1)", "Shows project title, RQP engineer, concession area, and current regulatory phase."),
                    ("Folder Navigation Rail (#2)", "Side navigation switching between the 6 statutory document folders."),
                    ("Folder Contents Table (#3)", "Lists all files within the selected folder with upload dates, file sizes, and officer stamps."),
                    ("Upload & File Actions (#4)", "Allows authorized personnel to upload new files, replace revisions, or download originals."),
                    ("Verification Checkmarks (#5)", "Displays green checkmarks for verified files and amber badges for files under scrutiny."),
                    ("Promotion Handover (#6)", "Enables one-click forwarding to the Environmental Clearance portal upon scheme approval.")
                ]
            },
            {
                "subtitle": "Mining Process Flow Stepper (Stages 6.1 – 6.4)",
                "image": "figure_6_15_mining_process_stepper.png",
                "caption": "Figure 7.3 — Mining Plan Lifecycle Stages 6.1 – 6.4 Stepper (#1 – #6)",
                "how_to": [
                    "Navigate to Process in the Mining Department menu and click on a project.",
                    "Follow the 4 lifecycle stages displayed on the progress bar (#2): Stage 6.1 (Field Inspection), Stage 6.2 (Joint Scrutiny), Stage 6.3 (Technical Presentation), and Stage 6.4 (Approved Mining Plan Letter).",
                    "Review stage requirements and upload meeting minutes or inspection notes into the current stage card (#4).",
                    "Click Validate Stage (#5) to record departmental approval and advance to the next statutory stage.",
                    "Once Stage 6.4 is approved, download the official Approved Mining Plan Certificate (#6)."
                ],
                "notes": [
                    ("NOTE", "Stages must be completed in sequential order. A stage cannot be finalized until all required documents for that stage are verified.")
                ],
                "overview_title": "Process Stepper Overview",
                "overview_items": [
                    ("Project Breadcrumb Bar (#1)", "Shows current project code, quarry owner, and assigned scrutiny officer."),
                    ("Stage Stepper Ribbon (#2)", "Visual progress tracker indicating completed, active, and upcoming approval stages."),
                    ("Current Stage Banner (#3)", "Displays title and statutory requirements for the currently active stage."),
                    ("Stage Documentation Vault (#4)", "Hosts inspection reports, committee queries, and joint inspection minutes."),
                    ("Stage Validation Button (#5)", "Commits official departmental sign-off and unlocks the subsequent stage."),
                    ("Final Grant Order Action (#6)", "Generates the formal state Mining Plan Approval Letter.")
                ]
            }
        ]
    },
    {
        "title": "8. Environmental Clearance (EC) Portal",
        "subsections": [
            {
                "subtitle": "Environmental Clearance Projects Registry",
                "image": "figure_7_1_environment_directory.png",
                "caption": "Figure 8.1 — Environmental Clearance Projects Directory (#1 – #5)",
                "how_to": [
                    "Click Environment Clearance in the sidebar menu to open the EC portal.",
                    "Click + New EC Project (#2) to launch the 5-step environmental clearance wizard.",
                    "Use Customer Mode to select an existing customer or enter new client details inline.",
                    "Filter applications by Category (Category B1 or Category B2) using the Filter Controls (#3).",
                    "Click on any EC Project Row (#4) to open the comprehensive EC Dossier.",
                    "Access EC Certificates and EC Compliance monitoring tabs from the top navigation."
                ],
                "notes": [
                    ("NOTE", "Category B1 projects require formal Environmental Impact Assessment (EIA) studies and Public Consultation, while Category B2 projects proceed directly to SEAC appraisal.")
                ],
                "overview_title": "EC Directory Overview",
                "overview_items": [
                    ("Sidebar EC Menu (#1)", "Direct route to state-level environmental clearance operations."),
                    ("New EC Project Button (#2)", "Launches the 5-step guided environmental filing wizard."),
                    ("Category & Status Filter (#3)", "Filters projects by Category B1/B2, SEAC meeting schedule, or clearance status."),
                    ("EC Projects Registry (#4)", "Lists Project Code (ENV-YYYY-NNNN), Client Name, Quarry Area, Category, and Current Milestone."),
                    ("Dossier Action Link (#5)", "Opens the full project workspace with 5 document folders and committee minutes.")
                ]
            },
            {
                "subtitle": "EC Certificates Issuance & Compliance Monitoring",
                "image": "figure_7_4_ec_certificate.png",
                "caption": "Figure 8.2 — Official EC Certificate Issuance & Compliance Monitoring (#1 – #5)",
                "how_to": [
                    "Navigate to EC Certificate (`/ec-certificate`) in the Environment Clearance menu.",
                    "Locate the approved project and click Generate Certificate (#2).",
                    "Verify the Certificate Number, Date of Issue, Validity Period (e.g. 5 or 30 years), and Specific Conditions.",
                    "Click Print / Download Certificate (#5) to obtain the official stamped document.",
                    "Navigate to EC Compliance (`/ec-compliance`) to register half-yearly compliance monitoring cycles (June and December submissions)."
                ],
                "notes": [
                    ("TIP", "Automated email and SMS alerts remind quarry operators 30 days prior to half-yearly compliance filing deadlines.")
                ],
                "overview_title": "EC Certificates & Compliance Overview",
                "overview_items": [
                    ("Certificates Tab Anchor (#1)", "Direct navigation to the issued environmental clearance certificates vault."),
                    ("Generate Certificate Action (#2)", "Produces the official state SEIAA Environmental Clearance Certificate."),
                    ("Validity & Conditions Tracker (#3)", "Tracks clearance validity countdown and mandatory statutory safeguards."),
                    ("Compliance Register (#4)", "Monitors half-yearly post-EC environmental monitoring reports and greenbelt audits."),
                    ("Download & Export Tools (#5)", "Provides one-click PDF export with cryptographic verification bar.")
                ]
            }
        ]
    },
    {
        "title": "9. PPT Department (SEAC Committee Defense)",
        "subsections": [
            {
                "subtitle": "SEAC Committee Presentation Management",
                "image": "figure_8_1_ppt_directory.png",
                "caption": "Figure 9.1 — PPT Department Online Domain Applications Registry (#1 – #6)",
                "how_to": [
                    "Click PPT Department in the sidebar menu to open the committee defense portal.",
                    "Click + New PPT Application (#2) to launch the 7-step presentation authoring wizard.",
                    "In Step 1: Use Customer Mode to select an existing client or enter new customer details.",
                    "Upload presentation slides, baseline air/water monitoring data, flora/fauna reports, and EMP mitigation plans.",
                    "In Step 4 Documents: If created standalone, use the Link EC Project dropdown to link directly to the client's EC file.",
                    "Upon receiving SEAC / SEIAA Agenda, if revisions are requested, click Move for Revision to return the file to Mining or EC.",
                    "Once approved, the status updates to Completed and the record is archived."
                ],
                "notes": [
                    ("NOTE", "Linking a standalone PPT to an EC project ensures closed-loop document exchange and allows committee remarks to be routed back to the Mining Plan.")
                ],
                "overview_title": "PPT Department Overview",
                "overview_items": [
                    ("Sidebar PPT Navigation (#1)", "Direct access to statutory presentation dossiers and SEAC agenda tracking."),
                    ("New PPT Application Button (#2)", "Launches the 7-step presentation authoring wizard."),
                    ("Search & Agenda Filter (#3)", "Filters presentations by SEAC meeting date, committee agenda, or approval status."),
                    ("Presentations Registry Grid (#4)", "Displays Application No (PPT-YYYY-NNNN), Client Name, Quarry Details, and Upload Progress."),
                    ("Hearing Outcome Badge (#5)", "Visual indicator showing Approved, Under Validation, or Revision Requested status."),
                    ("Launch Presentation Dossier (#6)", "Opens the slide deck viewer, SEAC query log, and EC sync panel.")
                ]
            }
        ]
    },
    {
        "title": "10. DGPS Land Survey Department",
        "subsections": [
            {
                "subtitle": "High-Precision DGPS Survey Missions",
                "image": "figure_9_1_dgps_directory.png",
                "caption": "Figure 10.1 — DGPS Survey Missions & Boundary Demarcation Registry (#1 – #6)",
                "how_to": [
                    "Click DGPS Survey in the sidebar menu to open the land demarcation workspace.",
                    "Click + New DGPS Survey (#2) to launch the 6-step survey wizard.",
                    "In Step 1: Choose Customer Mode (Select existing customer or Enter new customer details).",
                    "Link the survey to an existing Mining Lease or Environmental Clearance file.",
                    "Enter boundary coordinates using WGS84 datum and UTM Zone 44N projection.",
                    "Upload raw GNSS observation logs, georeferenced cadastral maps, and pillar photographs.",
                    "In the DGPS Dossier (`/dgps-survey/1`), inspect the boundary polygon, boundary area calculation, and export the official survey report."
                ],
                "notes": [
                    ("TIP", "Survey pillar coordinates are automatically validated to ensure closed-loop polygon topology without self-intersecting boundaries.")
                ],
                "overview_title": "DGPS Survey Directory Overview",
                "overview_items": [
                    ("Sidebar DGPS Anchor (#1)", "Direct navigation to the land demarcation and geodetic survey operations."),
                    ("New DGPS Survey Button (#2)", "Launches the 6-step land demarcation and pillar coordinate wizard."),
                    ("Filter by District & Surveyor (#3)", "Enables quick searching by district, licensed surveyor, or survey date."),
                    ("Surveys Registry Table (#4)", "Displays Survey Code (DGPS-YYYY-NNNN), Client Name, Quarry Extent, and Pillar Count."),
                    ("Pillar Verification Badge (#5)", "Indicates field boundary verification status."),
                    ("Open Survey Dossier (#6)", "Opens the interactive boundary map, pillar table, and CAD export tools.")
                ]
            }
        ]
    },
    {
        "title": "11. Drone Survey Department (UAV Photogrammetry)",
        "subsections": [
            {
                "subtitle": "Drone Photogrammetry & Volumetric Survey Missions",
                "image": "figure_10_1_drone_directory.png",
                "caption": "Figure 11.1 — Drone Survey Missions & Volumetric Quarry Analytics (#1 – #6)",
                "how_to": [
                    "Click Drone Survey in the sidebar menu to open the aerial photogrammetry portal.",
                    "Click + New Drone Survey (#2) to start the 6-step UAV flight wizard.",
                    "In Step 1: Select Customer Mode (Existing customer or New customer).",
                    "Enter flight mission parameters: DGCA Green Zone authorization, UAV pilot license number, flight altitude, and ground sampling distance (GSD).",
                    "Upload raw aerial images, Ground Control Points (GCPs), and flight telemetry logs.",
                    "In the Drone Dossier (`/drone-survey/1`), review generated 3D Digital Surface Models (DSM), Orthomosaic GeoTIFFs, and volumetric quarry excavation calculations."
                ],
                "notes": [
                    ("NOTE", "Volumetric calculations provide highly accurate pit depth, excavated volume, and stockpile tonnage estimates required for annual mining audits.")
                ],
                "overview_title": "Drone Survey Overview",
                "overview_items": [
                    ("Sidebar Drone Anchor (#1)", "Direct access to UAV missions and aerial photogrammetry data."),
                    ("New Drone Survey Button (#2)", "Launches the 6-step flight mission and photogrammetry wizard."),
                    ("Mission Search & Filter (#3)", "Filters missions by quarry location, pilot name, or survey date."),
                    ("Missions Registry Table (#4)", "Displays Drone Mission Code (DRN-YYYY-NNNN), Client, Quarry Extent, and Orthomosaic Status."),
                    ("Volumetric Analytics Badge (#5)", "Highlights processed 3D excavation volume and stockpile figures."),
                    ("Launch Drone Dossier (#6)", "Opens the 3D surface model viewer, orthomosaic map, and GeoTIFF export panel.")
                ]
            }
        ]
    },
    {
        "title": "12. Accounts & Financial Operations",
        "subsections": [
            {
                "subtitle": "Quotations Management & Proposal Creation",
                "image": "figure_11_1_accounts_quotations.png",
                "caption": "Figure 12.1 — Statutory Quotations Directory & Billing Management (#1 – #6)",
                "how_to": [
                    "Navigate to Accounts > Quotations in the sidebar menu.",
                    "Click + Create Quotation (#2) in the top-right corner.",
                    "Select the Customer, Quotation Date, and add billable statutory service items (Mining Plan, EC Clearance, DGPS, Drone).",
                    "Enter rates and quantities; the system automatically calculates GST (18%) and gross totals.",
                    "Click Generate Quotation to commit the proposal. You can download or print the official proposal PDF (#6)."
                ],
                "notes": [
                    ("NOTE", "Quotations can be created in Draft status and revised before sending to the client.")
                ],
                "overview_title": "Quotations Directory Overview",
                "overview_items": [
                    ("Sidebar Accounts Menu (#1)", "Expands financial operations: Quotations, Collect Payment, Receipts, Ledger, Reports."),
                    ("Create Quotation Button (#2)", "Launches the multi-service statutory proposal generator."),
                    ("Financial Search & Filter (#3)", "Filters proposals by client name, quotation reference number, or date range."),
                    ("Quotations Master Grid (#4)", "Lists Quotation Number, Client Name, Quarry Location, Subtotal, GST, and Total Amount."),
                    ("Proposal Status Tag (#5)", "Displays status indicators: Draft, Sent, Accepted, Converted to Invoice, or Rejected."),
                    ("Quotation Actions Menu (#6)", "Quick controls to view details, edit rates, print proposal, or download PDF.")
                ]
            },
            {
                "subtitle": "Payment Collection & Real-Time Paid % Calculation",
                "image": "figure_11_3_accounts_payment_collect.png",
                "caption": "Figure 12.2 — Payment Collection & Automated Paid Percentage Engine (#1 – #6)",
                "how_to": [
                    "Navigate to Accounts > Collect Payment in the sidebar menu.",
                    "Select the Customer and choose the linked Quotation or Invoice from the dropdown (#1).",
                    "Enter the Payment Amount received (#2).",
                    "Select Payment Mode (#3): Bank Transfer (NEFT/RTGS), UPI, Cheque, or Cash, and input the Transaction Reference Number.",
                    "Observe the Real-Time Paid % Indicator (#4), which automatically recalculates percentage paid and remaining balance.",
                    "Click Record Payment (#5). A formal payment receipt is instantly generated and archived."
                ],
                "notes": [
                    ("TIP", "The system prevents overpayment by alerting you if the entered amount exceeds the outstanding balance.")
                ],
                "overview_title": "Payment Collection Overview",
                "overview_items": [
                    ("Quotation / Invoice Selector (#1)", "Links the incoming payment to a specific customer proposal or invoice."),
                    ("Payment Amount Input (#2)", "Accepts the numerical payment value in Indian Rupees (INR)."),
                    ("Payment Mode Dropdown (#3)", "Categorizes payment instrument (NEFT, RTGS, IMPS, UPI, Cheque)."),
                    ("Paid Percentage Engine (#4)", "Dynamically calculates and visualizes cumulative paid percentage."),
                    ("Record Payment Action (#5)", "Commits the transaction to the double-entry customer ledger."),
                    ("Receipt Generation Indicator (#6)", "Confirms immediate availability of the official stamped receipt.")
                ]
            },
            {
                "subtitle": "Payment Receipts Vault",
                "image": "figure_11_4_accounts_receipts.png",
                "caption": "Figure 12.3 — Payment Receipts Vault & Transaction Records (#1 – #6)",
                "how_to": [
                    "Navigate to Accounts > Payment Receipts in the sidebar menu.",
                    "Use the Search Bar (#3) to locate receipts by Receipt Number (RCP-YYYY-NNNN), Client Name, or Date.",
                    "Click View Receipt (#6) on any row to open the formal digital receipt.",
                    "Click Print Receipt to generate a printer-friendly version, or Download PDF for email transmission to the client."
                ],
                "notes": [
                    ("NOTE", "Every receipt includes a unique transaction identifier and timestamp for complete audit verification.")
                ],
                "overview_title": "Receipts Vault Overview",
                "overview_items": [
                    ("Receipts Navigation (#1)", "Direct access to all generated statutory payment receipts."),
                    ("Export Receipts Action (#2)", "Enables exporting receipt registers into Excel or CSV format."),
                    ("Search & Date Filter (#3)", "Enables quick searching by customer, invoice reference, or date range."),
                    ("Receipts Master Table (#4)", "Displays Receipt No, Payment Date, Client Name, Amount Paid, Payment Mode, and Reference."),
                    ("Verification Status Tag (#5)", "Confirms successful banking reconciliation."),
                    ("Receipt Action Tools (#6)", "Print or download official stamped payment receipts.")
                ]
            },
            {
                "subtitle": "Customer Financial Ledger & Transaction Statements",
                "image": "figure_11_5_accounts_ledger.png",
                "caption": "Figure 12.4 — Customer Financial Ledger & Statement of Accounts (#1 – #6)",
                "how_to": [
                    "Navigate to Accounts > Customer Ledger in the sidebar menu.",
                    "Select the Customer Account from the dropdown switcher (#1).",
                    "Choose the desired Financial Year or custom Date Range (#2).",
                    "Review the KPI Financial Balance Banner (#4) showing Total Invoiced, Total Paid, and Net Outstanding Balance.",
                    "Inspect the Double-Entry Ledger Table (#5) showing chronological debits (invoices), credits (payments), and running balance.",
                    "Click Export Statement (#3) to generate an official PDF or Excel account statement."
                ],
                "notes": [
                    ("TIP", "Customer statements can be generated at any time for quarterly financial reconciliations or auditing purposes.")
                ],
                "overview_title": "Customer Ledger Overview",
                "overview_items": [
                    ("Customer Switcher (#1)", "Dropdown to select any registered quarry operator or client account."),
                    ("Date Range Selector (#2)", "Filters transactions by fiscal year, quarter, or custom date span."),
                    ("Export Statement Action (#3)", "Downloads certified account statement in PDF or spreadsheet format."),
                    ("Financial Balance Banner (#4)", "Highlights total invoiced revenue, total payments received, and net balance due."),
                    ("Double-Entry Ledger Grid (#5)", "Chronological transaction history with Date, Particulars, Debit, Credit, and Balance."),
                    ("Transaction Audit Link (#6)", "Direct link to open the original quotation, invoice, or receipt from any ledger line.")
                ]
            },
            {
                "subtitle": "Financial Revenue Reports & Aging Receivables",
                "image": "figure_11_6_accounts_reports.png",
                "caption": "Figure 12.5 — Financial Revenue Reports & Departmental Billing Analytics (#1 – #6)",
                "how_to": [
                    "Navigate to Accounts > Financial Reports in the sidebar menu.",
                    "Review the Quarterly Revenue Chart (#3) showing monthly revenue velocity across all operations.",
                    "Examine the Department Revenue Breakdown (#4) showing fee contributions from Mining Plans, EC Clearances, DGPS Surveys, and Drone Topography.",
                    "Inspect the Aging Receivables Table (#5) to track outstanding balances across 0-30 days, 31-60 days, and 60+ days brackets.",
                    "Click Export Reports (#2) to download consolidated financial summaries for management review."
                ],
                "notes": [
                    ("NOTE", "Aging receivable alerts help finance teams identify overdue payments and coordinate timely collections.")
                ],
                "overview_title": "Financial Reports Overview",
                "overview_items": [
                    ("Reports Filter Ribbon (#1)", "Switches between Revenue Trends, Outstanding Dues, and GST Tax Summaries."),
                    ("Export Consolidated Reports (#2)", "Downloads executive financial spreadsheets and analytics summaries."),
                    ("Revenue Velocity Chart (#3)", "Visual bar/line chart displaying monthly statutory consultancy income."),
                    ("Department Split Donut (#4)", "Breakdown of revenue earned per statutory service category."),
                    ("Aging Receivables Table (#5)", "Tracks outstanding client payments grouped by age categories."),
                    ("Audit Sign-off Panel (#6)", "Enables finance controllers to record quarterly audit sign-offs.")
                ]
            }
        ]
    },
    {
        "title": "13. Universal Master Pipeline & Project Timeline",
        "subsections": [
            {
                "subtitle": "Universal Master Projects Pipeline Cockpit",
                "image": "figure_12_1_master_pipeline.png",
                "caption": "Figure 13.1 — Master Projects Pipeline Central Cockpit (#1 – #6)",
                "how_to": [
                    "Click Master Pipeline in the sidebar menu to open the central project tracking cockpit.",
                    "Use the Department Filters (#3) to filter projects by Lease, Mining, EC, PPT, DGPS, or Drone status.",
                    "Review the Overall Completion Gauge (#5) for each project, indicating aggregate statutory progress.",
                    "Click View Timeline (#6) on any project row to open its full interactive lifecycle Gantt view (`/master-pipeline/timeline/1`).",
                    "Click + New Master Project (#2) to bundle multiple statutory services under a single master project code."
                ],
                "notes": [
                    ("NOTE", "The Master Pipeline calculates weighted progress across all 12 operational departments into a single unified health index.")
                ],
                "overview_title": "Master Pipeline Overview",
                "overview_items": [
                    ("Sidebar Pipeline Anchor (#1)", "Direct route to the enterprise cross-departmental command center."),
                    ("New Master Project Button (#2)", "Creates an umbrella project linking Lease, Mining, EC, and Survey contracts."),
                    ("Cross-Department Filters (#3)", "Filters projects by active stage, client entity, or mineral concession."),
                    ("Master Projects Grid (#4)", "Displays Project Code (MP-YYYY-NNNN), Client Name, Mineral, Current Phase, and Health."),
                    ("Weighted Completion Gauge (#5)", "Calculates overall statutory compliance progress percentage."),
                    ("Timeline Action (#6)", "Launches the interactive milestone tree and Gantt schedule.")
                ]
            },
            {
                "subtitle": "Interactive Project Lifecycle Timeline & Gantt Schedule",
                "image": "figure_12_2_master_pipeline_timeline.png",
                "caption": "Figure 13.2 — Master Project Lifecycle Timeline & Gantt View (#1 – #6)",
                "how_to": [
                    "From the Master Pipeline table, click View Timeline on any project.",
                    "Review the Project Title Bar (#1) displaying Master Project Code, Client Name, and Quarry Location.",
                    "Examine the Statutory Phase Ribbon (#3) tracking progression through Phase 1 (Lease), Phase 2 (Mining Plan), Phase 3 (EC & PPT), and Phase 4 (Field Surveys).",
                    "Browse the Interactive Timeline Tree (#4) to inspect chronological events, upload dates, and officer sign-offs.",
                    "Review the SLA & Delay Alerts Card (#5) to monitor upcoming statutory deadlines.",
                    "Click Export Timeline PDF (#2) to generate an official statutory milestone schedule."
                ],
                "notes": [
                    ("TIP", "The SLA alert card flags potential delays 15 days before statutory notification deadlines expire.")
                ],
                "overview_title": "Project Timeline Overview",
                "overview_items": [
                    ("Project Title Header (#1)", "Displays project reference, client corporate profile, and quarry extent."),
                    ("Export Timeline PDF (#2)", "Generates a high-resolution Gantt schedule document for statutory presentations."),
                    ("Statutory Phase Ribbon (#3)", "Visual indicator showing multi-phase progress across departments."),
                    ("Interactive Milestone Tree (#4)", "Chronological log with date stamps, responsible officers, and statutory deliverables."),
                    ("SLA & Delay Alerts Card (#5)", "Monitors legal compliance windows and flags potential deadline risks."),
                    ("Inter-Department Actions (#6)", "Quick controls to initiate handovers between engineering, environmental, and surveying teams.")
                ]
            }
        ]
    }
]

def build_docx(filename, chapters_to_include=None):
    print(f"Building Word document: {filename}...")
    doc = Document()
    
    # Configure 1-inch margins
    sections = doc.sections
    for section in sections:
        section.top_margin = Inches(0.8)
        section.bottom_margin = Inches(0.8)
        section.left_margin = Inches(0.8)
        section.right_margin = Inches(0.8)

    # Styles
    style_normal = doc.styles['Normal']
    style_normal.font.name = 'Arial'
    style_normal.font.size = Pt(10)
    style_normal.font.color.rgb = DARK_TEXT

    # Cover Page
    cover_title_p = doc.add_paragraph()
    cover_title_p.paragraph_format.space_before = Pt(36)
    cover_title_p.paragraph_format.space_after = Pt(4)
    run_super = cover_title_p.add_run("GTMS ENTERPRISE OPERATIONS SUITE\n")
    run_super.font.name = 'Arial'
    run_super.font.size = Pt(13)
    run_super.font.bold = True
    run_super.font.color.rgb = BLUE
    
    run_title = cover_title_p.add_run("GTMS Complete User Guide")
    run_title.font.name = 'Arial'
    run_title.font.size = Pt(28)
    run_title.font.bold = True
    run_title.font.color.rgb = NAVY
    
    sub_p = doc.add_paragraph()
    sub_p.paragraph_format.space_before = Pt(4)
    sub_p.paragraph_format.space_after = Pt(24)
    run_sub = sub_p.add_run("Official End-User Operational Manual & Visual Walkthrough Handbook\n")
    run_sub.font.name = 'Arial'
    run_sub.font.size = Pt(14)
    run_sub.font.bold = True
    run_sub.font.color.rgb = ORANGE
    
    run_sub_desc = sub_p.add_run("Complete Step-by-Step Guide with High-Resolution Visual Annotations Covering All Operational Modules.")
    run_sub_desc.font.name = 'Arial'
    run_sub_desc.font.size = Pt(10.5)
    run_sub_desc.font.italic = True
    run_sub_desc.font.color.rgb = DARK_TEXT

    # Meta Table on Cover
    meta_table = doc.add_table(rows=5, cols=2)
    meta_table.alignment = WD_TABLE_ALIGNMENT.CENTER
    meta_data = [
        ("Document Title", "GTMS Master Visual User Guide & Operational Handbook"),
        ("System Name", "Geospatial & Statutory Mining Tenement System (GTMS)"),
        ("Edition / Version", "2026 Enterprise Edition (Fully Codebase Synchronized)"),
        ("Target Roles", "Administrators, Concession Officers, Survey Engineers, Environmental Consultants, Accounts"),
        ("Format Standard", "Visual Annotated Figures with Step-by-Step Procedures")
    ]
    for idx, (k, v) in enumerate(meta_data):
        row = meta_table.rows[idx]
        row.cells[0].width = Inches(2.2)
        row.cells[1].width = Inches(4.6)
        
        pk = row.cells[0].paragraphs[0]
        pk.paragraph_format.space_after = Pt(2)
        rk = pk.add_run(k)
        rk.font.name = 'Arial'
        rk.font.bold = True
        rk.font.size = Pt(9.5)
        rk.font.color.rgb = NAVY
        
        pv = row.cells[1].paragraphs[0]
        pv.paragraph_format.space_after = Pt(2)
        rv = pv.add_run(v)
        rv.font.name = 'Arial'
        rv.font.size = Pt(9.5)
        rv.font.color.rgb = DARK_TEXT
        
        set_cell_background(row.cells[0], "F1F5F9")
        set_cell_background(row.cells[1], "FFFFFF")
        set_cell_margins(row.cells[0], top=80, bottom=80, left=120, right=120)
        set_cell_margins(row.cells[1], top=80, bottom=80, left=120, right=120)

    doc.add_page_break()

    # Iterate Chapters
    active_chapters = CHAPTERS if chapters_to_include is None else [c for c in CHAPTERS if c["title"] in chapters_to_include]
    
    for ch_idx, ch in enumerate(active_chapters):
        # Chapter Heading
        h1 = doc.add_paragraph()
        h1.paragraph_format.space_before = Pt(16)
        h1.paragraph_format.space_after = Pt(4)
        run_h1 = h1.add_run(ch["title"])
        run_h1.font.name = 'Arial'
        run_h1.font.size = Pt(18)
        run_h1.font.bold = True
        run_h1.font.color.rgb = NAVY

        # Subtle bottom border / separator line
        p_line = doc.add_paragraph()
        p_line.paragraph_format.space_before = Pt(0)
        p_line.paragraph_format.space_after = Pt(12)
        run_line = p_line.add_run("―" * 58)
        run_line.font.name = 'Arial'
        run_line.font.size = Pt(9)
        run_line.font.color.rgb = RGBColor(226, 232, 240)

        for sec in ch["subsections"]:
            # Subtitle
            h2 = doc.add_paragraph()
            h2.paragraph_format.space_before = Pt(10)
            h2.paragraph_format.space_after = Pt(6)
            run_h2 = h2.add_run(sec["subtitle"])
            run_h2.font.name = 'Arial'
            run_h2.font.size = Pt(13)
            run_h2.font.bold = True
            run_h2.font.color.rgb = BLUE

            # Embed Image
            img_path = os.path.join(FIG_DIR, sec["image"])
            if os.path.exists(img_path):
                p_img = doc.add_paragraph()
                p_img.paragraph_format.space_before = Pt(4)
                p_img.paragraph_format.space_after = Pt(2)
                p_img.alignment = WD_ALIGN_PARAGRAPH.CENTER
                p_img.add_run().add_picture(img_path, width=Inches(6.6))
                
                # Caption
                p_cap = doc.add_paragraph()
                p_cap.paragraph_format.space_before = Pt(2)
                p_cap.paragraph_format.space_after = Pt(10)
                p_cap.alignment = WD_ALIGN_PARAGRAPH.CENTER
                run_cap = p_cap.add_run(sec["caption"])
                run_cap.font.name = 'Arial'
                run_cap.font.size = Pt(9)
                run_cap.font.italic = True
                run_cap.font.color.rgb = MUTED

            # How To Section
            h_how = doc.add_paragraph()
            h_how.paragraph_format.space_before = Pt(8)
            h_how.paragraph_format.space_after = Pt(4)
            run_how = h_how.add_run("How to " + sec["subtitle"])
            run_how.font.name = 'Arial'
            run_how.font.size = Pt(11)
            run_how.font.bold = True
            run_how.font.color.rgb = NAVY

            for step_idx, step_text in enumerate(sec["how_to"]):
                p_step = doc.add_paragraph()
                p_step.paragraph_format.space_before = Pt(1)
                p_step.paragraph_format.space_after = Pt(2)
                p_step.paragraph_format.left_indent = Inches(0.25)
                run_num = p_step.add_run(f"{step_idx + 1}. ")
                run_num.font.bold = True
                run_num.font.color.rgb = BLUE
                run_st = p_step.add_run(step_text)
                run_st.font.color.rgb = DARK_TEXT

            # Notes / Tips
            for note_type, note_text in sec.get("notes", []):
                add_callout(doc, note_text, alert_type=note_type)

            # Overview / Key Elements
            h_over = doc.add_paragraph()
            h_over.paragraph_format.space_before = Pt(10)
            h_over.paragraph_format.space_after = Pt(4)
            run_over = h_over.add_run(sec["overview_title"])
            run_over.font.name = 'Arial'
            run_over.font.size = Pt(11)
            run_over.font.bold = True
            run_over.font.color.rgb = NAVY

            for item_name, item_desc in sec["overview_items"]:
                p_item = doc.add_paragraph()
                p_item.paragraph_format.space_before = Pt(1)
                p_item.paragraph_format.space_after = Pt(2)
                p_item.paragraph_format.left_indent = Inches(0.2)
                run_bullet = p_item.add_run("• ")
                run_bullet.font.bold = True
                run_bullet.font.color.rgb = BLUE
                run_name = p_item.add_run(f"{item_name}: ")
                run_name.font.bold = True
                run_name.font.color.rgb = DARK_TEXT
                run_desc = p_item.add_run(item_desc)
                run_desc.font.color.rgb = DARK_TEXT

            # Spacing between subsections
            sp_sec = doc.add_paragraph()
            sp_sec.paragraph_format.space_before = Pt(0)
            sp_sec.paragraph_format.space_after = Pt(10)

        # Page break between chapters
        if ch_idx < len(active_chapters) - 1:
            doc.add_page_break()

    out_file = os.path.join(BASE_DIR, filename)
    try:
        doc.save(out_file)
        print(f"Document successfully created: {out_file} ({os.path.getsize(out_file):,} bytes)")
    except PermissionError:
        alt_file = os.path.join(BASE_DIR, filename.replace(".docx", "_new.docx"))
        doc.save(alt_file)
        print(f"Original file is locked by Word. Saved to alternate path: {alt_file} ({os.path.getsize(alt_file):,} bytes)")
        backup_file = os.path.join(BASE_DIR, "GTMS_User_Guide_2026.docx")
        try:
            doc.save(backup_file)
            print(f"Also saved copy to: {backup_file}")
        except: pass

def build_html_and_pdf(html_filename, pdf_filename, chapters_to_include=None):
    print(f"Building HTML & PDF: {pdf_filename}...")
    active_chapters = CHAPTERS if chapters_to_include is None else [c for c in CHAPTERS if c["title"] in chapters_to_include]
    
    html_parts = []
    html_parts.append("""<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>GTMS Complete User Guide</title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
    @page {
        size: A4 portrait;
        margin: 18mm 16mm 18mm 16mm;
    }
    * { box-sizing: border-box; }
    body {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        color: #1e293b;
        background: #ffffff;
        margin: 0;
        padding: 0;
        line-height: 1.5;
        font-size: 13.5px;
    }
    .cover-page {
        page-break-after: always;
        padding-top: 40px;
    }
    .super-title {
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 13px;
        font-weight: 700;
        color: #0284c7;
        letter-spacing: 1px;
        text-transform: uppercase;
        margin-bottom: 8px;
    }
    .main-title {
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 32px;
        font-weight: 800;
        color: #0f1e4d;
        line-height: 1.2;
        margin-bottom: 12px;
    }
    .sub-title {
        font-size: 17px;
        font-weight: 700;
        color: #e67e22;
        margin-bottom: 8px;
    }
    .sub-desc {
        font-size: 14px;
        color: #64748b;
        margin-bottom: 30px;
        font-style: italic;
    }
    .meta-table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 20px;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        overflow: hidden;
    }
    .meta-table td {
        padding: 10px 14px;
        font-size: 13px;
        border-bottom: 1px solid #e2e8f0;
    }
    .meta-label {
        width: 30%;
        background: #f8fafc;
        font-weight: 700;
        color: #0f1e4d;
    }
    .meta-value {
        width: 70%;
        color: #1e293b;
    }
    .chapter {
        page-break-after: always;
        padding-top: 10px;
    }
    .chapter:last-child {
        page-break-after: avoid;
    }
    .chapter-title {
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 22px;
        font-weight: 800;
        color: #0f1e4d;
        margin-top: 0;
        margin-bottom: 6px;
        padding-bottom: 8px;
        border-bottom: 2px solid #e2e8f0;
    }
    .subtitle {
        font-family: 'Plus Jakarta Sans', sans-serif;
        font-size: 16px;
        font-weight: 700;
        color: #0284c7;
        margin-top: 16px;
        margin-bottom: 10px;
    }
    .img-wrap {
        width: 100%;
        margin: 12px 0 6px 0;
        text-align: center;
    }
    .img-wrap img {
        max-width: 100%;
        height: auto;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
    }
    .caption {
        font-size: 11.5px;
        color: #64748b;
        font-style: italic;
        margin-bottom: 14px;
        text-align: center;
    }
    .section-head {
        font-size: 14px;
        font-weight: 700;
        color: #0f1e4d;
        margin-top: 14px;
        margin-bottom: 6px;
    }
    ol.how-to {
        margin: 0 0 12px 0;
        padding-left: 20px;
    }
    ol.how-to li {
        margin-bottom: 5px;
        line-height: 1.45;
    }
    ul.overview-list {
        list-style-type: none;
        margin: 0 0 16px 0;
        padding-left: 4px;
    }
    ul.overview-list li {
        margin-bottom: 5px;
        line-height: 1.45;
        position: relative;
        padding-left: 18px;
    }
    ul.overview-list li::before {
        content: "•";
        position: absolute;
        left: 0;
        color: #0284c7;
        font-size: 16px;
        font-weight: bold;
    }
    .item-name {
        font-weight: 700;
        color: #0f1e4d;
    }
    .callout {
        padding: 8px 14px;
        margin: 8px 0 12px 0;
        border-radius: 6px;
        font-size: 12.5px;
        line-height: 1.45;
        border-left: 4px solid;
    }
    .callout-note {
        background: #f0f9ff;
        border-color: #0284c7;
        color: #0c4a6e;
    }
    .callout-tip {
        background: #f0fdf4;
        border-color: #16a34a;
        color: #14532d;
    }
    .callout-warning {
        background: #fffbeb;
        border-color: #e67e22;
        color: #78350f;
    }
    .callout-badge {
        font-weight: 700;
        margin-right: 4px;
    }
</style>
</head>
<body>
""")

    # Cover Page HTML
    html_parts.append("""
    <div class="cover-page">
        <div class="super-title">GTMS Enterprise Operations Suite</div>
        <div class="main-title">GTMS Complete User Guide</div>
        <div class="sub-title">Official End-User Operational Manual & Visual Walkthrough Handbook</div>
        <div class="sub-desc">Complete Step-by-Step Guide with High-Resolution Visual Annotations Covering All Operational Modules.</div>
        
        <table class="meta-table">
            <tr><td class="meta-label">Document Title</td><td class="meta-value">GTMS Master Visual User Guide & Operational Handbook</td></tr>
            <tr><td class="meta-label">System Name</td><td class="meta-value">Geospatial & Statutory Mining Tenement System (GTMS)</td></tr>
            <tr><td class="meta-label">Edition / Version</td><td class="meta-value">2026 Enterprise Edition (Fully Codebase Synchronized)</td></tr>
            <tr><td class="meta-label">Target Roles</td><td class="meta-value">Administrators, Concession Officers, Survey Engineers, Environmental Consultants, Accounts</td></tr>
            <tr><td class="meta-label">Format Standard</td><td class="meta-value">Visual Annotated Figures with Step-by-Step Procedures</td></tr>
        </table>
    </div>
""")

    # Chapters HTML
    for ch in active_chapters:
        html_parts.append('<div class="chapter">')
        html_parts.append(f'<div class="chapter-title">{ch["title"]}</div>')
        
        for sec in ch["subsections"]:
            html_parts.append(f'<div class="subtitle">{sec["subtitle"]}</div>')
            
            img_rel = os.path.join(FIG_DIR, sec["image"]).replace("\\", "/")
            html_parts.append(f'''
            <div class="img-wrap">
                <img src="file:///{img_rel}" alt="{sec["caption"]}">
            </div>
            <div class="caption">{sec["caption"]}</div>
            ''')
            
            html_parts.append(f'<div class="section-head">How to {sec["subtitle"]}</div>')
            html_parts.append('<ol class="how-to">')
            for step in sec["how_to"]:
                html_parts.append(f'<li>{step}</li>')
            html_parts.append('</ol>')
            
            for note_type, note_text in sec.get("notes", []):
                callout_class = "callout-warning" if note_type in ["WARNING", "CAUTION"] else ("callout-tip" if note_type == "TIP" else "callout-note")
                html_parts.append(f'''
                <div class="callout {callout_class}">
                    <span class="callout-badge">[{note_type}]</span> {note_text}
                </div>
                ''')
                
            html_parts.append(f'<div class="section-head">{sec["overview_title"]}</div>')
            html_parts.append('<ul class="overview-list">')
            for item_name, item_desc in sec["overview_items"]:
                html_parts.append(f'<li><span class="item-name">{item_name}:</span> {item_desc}</li>')
            html_parts.append('</ul>')
            
        html_parts.append('</div>')

    html_parts.append("</body></html>")
    
    html_out = os.path.join(BASE_DIR, html_filename)
    with open(html_out, "w", encoding="utf-8") as f:
        f.write("".join(html_parts))
    print(f"HTML generated: {html_out}")

    # Compile PDF via Chrome Headless
    chrome_path = r"C:\Program Files\Google\Chrome\Application\chrome.exe"
    if os.path.exists(chrome_path):
        temp_pdf = os.path.join(BASE_DIR, "scratch_print.pdf")
        if os.path.exists(temp_pdf):
            try: os.remove(temp_pdf)
            except: pass
            
        final_pdf = os.path.join(BASE_DIR, pdf_filename)
        user_data_dir = os.path.join(BRAIN_DIR, "chrome_profile")
        
        cmd = [
            chrome_path,
            "--headless=new",
            "--disable-gpu",
            "--no-pdf-header-footer",
            f"--user-data-dir={user_data_dir}",
            f"--print-to-pdf={temp_pdf}",
            f"file:///{html_out.replace('\\', '/')}"
        ]
        print(f"Running Chrome to generate {pdf_filename}...")
        res = subprocess.run(cmd, capture_output=True, text=True)
        if os.path.exists(temp_pdf):
            try:
                shutil.copy2(temp_pdf, final_pdf)
                print(f"PDF successfully created: {final_pdf} ({os.path.getsize(final_pdf):,} bytes)")
            except PermissionError:
                alt_pdf = os.path.join(BASE_DIR, pdf_filename.replace(".pdf", "_new.pdf"))
                shutil.copy2(temp_pdf, alt_pdf)
                print(f"Original PDF is locked. Saved to alternate path: {alt_pdf} ({os.path.getsize(alt_pdf):,} bytes)")
                backup_pdf = os.path.join(BASE_DIR, "GTMS_User_Guide_2026.pdf")
                try:
                    shutil.copy2(temp_pdf, backup_pdf)
                    print(f"Also saved copy to: {backup_pdf}")
                except: pass
            try: os.remove(temp_pdf)
            except: pass
        else:
            print(f"Chrome PDF generation error: {res.stderr}")
    else:
        print("Chrome binary not found at standard path.")

def build_markdown_artifact(md_filename, chapters_to_include=None):
    print(f"Building Markdown artifact: {md_filename}...")
    active_chapters = CHAPTERS if chapters_to_include is None else [c for c in CHAPTERS if c["title"] in chapters_to_include]
    
    lines = []
    lines.append("# 📘 GTMS Complete User Guide\n")
    lines.append("> **Official End-User Operational Manual & Visual Walkthrough Handbook**  \n")
    lines.append("> **Edition:** 2026 Enterprise Edition (Fully Codebase Synchronized)  \n")
    lines.append("> **Target Roles:** Administrators, Concession Officers, Survey Engineers, Environmental Consultants, Accounts  \n\n")
    lines.append("---\n\n")

    for ch in active_chapters:
        lines.append(f"## {ch['title']}\n\n")
        for sec in ch["subsections"]:
            lines.append(f"### {sec['subtitle']}\n\n")
            lines.append(f"![{sec['caption']}](file:///{os.path.join(FIG_DIR, sec['image']).replace('\\', '/')})\n")
            lines.append(f"*{sec['caption']}*\n\n")
            
            lines.append(f"#### How to {sec['subtitle']}\n")
            for idx, step in enumerate(sec["how_to"]):
                lines.append(f"{idx + 1}. {step}\n")
            lines.append("\n")
            
            for note_type, note_text in sec.get("notes", []):
                lines.append(f"> [!{note_type}]\n> {note_text}\n\n")
                
            lines.append(f"#### {sec['overview_title']}\n")
            for item_name, item_desc in sec["overview_items"]:
                lines.append(f"* **{item_name}:** {item_desc}\n")
            lines.append("\n---\n\n")

    out_file = os.path.join(BRAIN_DIR, md_filename)
    with open(out_file, "w", encoding="utf-8") as f:
        f.write("".join(lines))
    print(f"Markdown artifact created: {out_file} ({os.path.getsize(out_file):,} bytes)")

if __name__ == "__main__":
    # 1. Build Master Documents (All Chapters)
    build_docx("gtms_user_guide.docx")
    build_html_and_pdf("gtms_user_guide.html", "gtms_user_guide.pdf")
    build_markdown_artifact("gtms_user_guide.md")

    # 2. Build Login-Specific Documents
    login_chapters = ["1. Login and Dashboard Overview"]
    build_docx("gtms_login_page_user_guide.docx", login_chapters)
    build_html_and_pdf("gtms_login_user_guide.html", "gtms_login_page_user_guide.pdf", login_chapters)
    build_markdown_artifact("gtms_login_page_user_guide.md", login_chapters)

    print("\nALL DOCUMENTS GENERATED SUCCESSFULLY FROM SCRATCH!")
