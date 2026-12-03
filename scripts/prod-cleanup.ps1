# GTMS pre-production cleanup. DEFAULT = dry run (only shows row counts).
# Usage:  .\scripts\prod-cleanup.ps1            (dry run)
#         .\scripts\prod-cleanup.ps1 -Execute   (backup, then TRUNCATE)
#         add -IncludeFiles to also empty uploaded files in storage/app
param([switch]$Execute, [switch]$IncludeFiles)
$ErrorActionPreference = 'Stop'
$root = Split-Path $PSScriptRoot -Parent
$env = @{}
Get-Content "$root\.env" | ForEach-Object { if ($_ -match '^(DB_\w+)=(.*)$') { $env[$Matches[1]] = $Matches[2].Trim('"') } }
$bin = 'C:\xampp\mysql\bin'
$db = $env.DB_DATABASE
$auth = @("-h$($env.DB_HOST)", "-P$($env.DB_PORT)", "-u$($env.DB_USERNAME)")
if ($env.DB_PASSWORD) { $auth += "-p$($env.DB_PASSWORD)" }

# Transactional / test data to wipe. Master data (users, roles, permissions, districts,
# minerals, modules, categories, document_fields, folders, migrations ...) is NOT touched.
$tables = @(
 'customers','customer_invoices','customer_invoice_items',
 'mining_applications','mining_application_minerals','mining_documents','mining_boundary_points','mining_production_schedules',
 'lease_applications','lease_application_minerals','lease_application_land_parcels','lease_survey_numbers','lease_documents',
 'ppt_applications','ppt_documents','ppt_agendas',
 'environment_projects','environment_documents','environmental_projects','environmental_documents','environmental_activities',
 'ec_certificates','ec_certificate_documents','ec_compliances','ec_compliance_documents',
 'drone_surveys','drone_documents','dgps_surveys','dgps_documents','dgps_points',
 'master_projects','project_flows',
 'application_payments','application_handlers','application_history','application_stage_records','pipeline_movements',
 'payment_receipts','quotations','quotation_items',
 'temp_proforma_invoices','temp_proforma_invoice_items','temp_tax_invoices','temp_tax_invoice_items',
 'mineral_dispatches','mineral_stock_entries','mineral_stockpiles',
 'chunked_uploads','chunked_upload_parts',
 'activity_logs','archived_activity_logs','nabet_activity_logs','notifications',
 'jobs','job_batches','failed_jobs','sessions','cache','cache_locks'
)
$q = ($tables | ForEach-Object { "SELECT '$_' t, COUNT(*) c FROM ``$_``" }) -join ' UNION ALL '
Write-Host "== Rows that will be removed from $db ==" -ForegroundColor Yellow
& "$bin\mysql.exe" @auth $db -e $q
if (-not $Execute) { Write-Host "`nDRY RUN - nothing changed. Re-run with -Execute." -ForegroundColor Cyan; return }

$bk = "$root\storage\backups"; New-Item -ItemType Directory -Force $bk | Out-Null
$file = "$bk\${db}_before_cleanup_$(Get-Date -Format yyyyMMdd_HHmmss).sql"
& "$bin\mysqldump.exe" @auth --single-transaction --routines $db --result-file=$file
if (-not (Test-Path $file) -or (Get-Item $file).Length -lt 1000) { throw "Backup failed - aborting." }
Write-Host "Backup saved: $file" -ForegroundColor Green

$sql = "SET FOREIGN_KEY_CHECKS=0;" + (($tables | ForEach-Object { "TRUNCATE TABLE ``$_``;" }) -join '') + "SET FOREIGN_KEY_CHECKS=1;"
& "$bin\mysql.exe" @auth $db -e $sql
Write-Host "Tables truncated." -ForegroundColor Green

if ($IncludeFiles) {
  foreach ($d in 'storage\app\private','storage\app\chunks','storage\app\public') {
    $p = "$root\$d"
    if (Test-Path $p) { Get-ChildItem $p -Recurse -File | Where-Object Name -ne '.gitignore' | Remove-Item -Force }
  }
  Write-Host "Uploaded files removed (invoice_seal kept)." -ForegroundColor Green
}
