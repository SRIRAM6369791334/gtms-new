<?php

namespace App\Services;

use App\Models\Nabet\NabetApplication;
use App\Support\LeaseChecklist;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CorrectionDocuments
{
    private const ATTACHMENTS = [
        'lease' => ['go_file'], 'mining' => ['approval_file', 'kml_file_path'],
        'environment' => ['public_hearing_minutes_file'], 'ec_certificate' => ['certificate_file'],
        'ec_compliance' => ['ec_certificate_file'], 'dgps' => ['gtm_report_file', 'autocad_dwg_file'],
        'drone' => ['deliverable_files_path', 'gtms_report_file'],
    ];

    private const MIME = [
        'pdf' => ['application/pdf'], 'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'png' => ['image/png'],
        'webp' => ['image/webp'], 'zip' => ['application/zip', 'application/x-zip-compressed'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'],
        'pptx' => ['application/vnd.openxmlformats-officedocument.presentationml.presentation', 'application/zip'],
        'kmz' => ['application/vnd.google-earth.kmz', 'application/zip'],
        'kml' => ['application/vnd.google-earth.kml+xml', 'text/xml', 'application/xml'],
        'dwg' => ['image/vnd.dwg', 'image/x-dwg', 'application/acad', 'application/octet-stream'],
        'mp4' => ['video/mp4'], 'tif' => ['image/tiff'], 'tiff' => ['image/tiff'],
    ];

    public static function accept(): string
    {
        return '.'.implode(',.', array_keys(self::MIME));
    }

    public readonly Collection $records;

    public array $slots = [];

    public array $checklist = [];

    public array $folders = [];

    public array $leaseFolderIds = [];

    private array $created = [];

    private string $table;

    private string $foreignKey;

    public function __construct(private string $module, private Model $record)
    {
        $relation = $record->documents();
        $this->table = $relation->getRelated()->getTable();
        $this->foreignKey = $relation->getForeignKeyName();
        $this->folders = match ($module) {
            'ec_certificate' => ['documents' => 'Certificate documents'],
            'ec_compliance' => ['documents' => 'Documents', 'site_analysis' => 'Site analysis', 'report' => 'Report', 'parivesh_upload' => 'PARIVESH upload'],
            'nabet' => array_map(fn ($item) => $item['title'], NabetApplication::APPLICATION_DOC_CATEGORIES),
            default => DB::table('folders')->join('modules', 'modules.id', '=', 'folders.module_id')
                ->where('modules.code', $module)->where('folders.status', 1)->orderBy('folders.sort_order')->orderBy('folders.id')
                ->pluck('folders.name', 'folders.id')->all(),
        };
        if ($module === 'lease') {
            $this->leaseFolderIds = LeaseChecklist::folderIds($this->folders);
        }
        if ($module === 'nabet') {
            $relation->where('section', '!=', 'invoice_doc');
        }
        // Document versioning is optional and can differ between module tables.
        $schema = $relation->getRelated()->getConnection()->getSchemaBuilder();
        if ($schema->hasColumn($this->table, 'is_current')) {
            $relation->where('is_current', 1);
        }
        $this->records = $relation->orderBy('id')->lockForUpdate()->get();
        foreach ($this->records as $document) {
            $row = $document->getRawOriginal();
            $label = $row['document_name'] ?? $row['document_title'] ?? 'Document';
            $folder = $this->folders[$row['folder_id'] ?? $row['folder_category'] ?? $row['category_key'] ?? ''] ?? ($row['section'] ?? '');
            if ($module === 'lease') {
                $folder = LeaseChecklist::LABELS[LeaseChecklist::group($row['folder_id'] ?? null)] ?? $folder;
                $item = $row['document_field_id'] ?? ('custom_'.$document->id);
                $this->checklist[$item] = 'doc_'.$document->id;
            }
            $this->slots['doc_'.$document->id] = ['label' => $label, 'folder' => $folder, 'name' => $row['file_name'] ?? basename($row['file_path'] ?? ''),
                'row' => $row, 'column' => 'file_path', 'id' => $document->id];
        }
        if ($module === 'lease') {
            foreach (LeaseChecklist::FOLDERS as $folder => $items) {
                foreach ($items as $item) {
                    $this->checklist[$item['id']] ??= 'lease_item_'.$item['id'];
                }
            }
        }
        foreach (self::ATTACHMENTS[$module] ?? [] as $column) {
            $path = $record->getRawOriginal($column);
            $this->slots[$column] = ['label' => Str::headline($column), 'folder' => 'Attachments', 'name' => basename($path ?? ''),
                'row' => [$column => $path], 'column' => $column];
        }
    }

    public function agenda(object $agenda, int $number): void
    {
        foreach (['agenda_pdf', 'mom_pdf'] as $column) {
            $this->slots[$column.'_'.$agenda->id] = ['label' => Str::headline($column), 'folder' => 'Agenda '.$number,
                'name' => basename($agenda->$column ?? ''), 'row' => [$column => $agenda->$column ?? null], 'column' => $column, 'agenda' => $agenda->id];
        }
    }

    public function cleanup(): void
    {
        // Only files created by this failed request. No old or shared path is unlinked.
        foreach ($this->created as $file) {
            File::delete($file);
        }
    }

    public function apply(array $files, array $new, object $grant, array &$updates): array
    {
        if (! $files) {
            return [];
        }
        if (isset($files['new'])) {
            validator($new, ['title' => ['required', 'string', 'max:255', 'not_regex:/[<>]/u'], 'folder' => ['required', 'string']])->validate();
            if (! isset($this->folders[$new['folder']])) {
                throw ValidationException::withMessages(['folder' => 'This folder is unavailable for this application. Reopen the form and choose an active folder.']);
            }
        }
        validator(['uploads' => $files], ['uploads' => 'array|max:20', 'uploads.*' => 'required|file|max:32768'])->validate();
        $changes = [];
        $total = 0;
        foreach ($files as $key => $file) {
            $slot = $this->slots[$key] ?? null;
            $checklistItem = null;
            if ($this->module === 'lease' && str_starts_with($key, 'lease_item_') && in_array($key, $this->checklist, true)) {
                foreach (LeaseChecklist::FOLDERS as $group => $items) {
                    foreach ($items as $item) {
                        if ($key === 'lease_item_'.$item['id']) {
                            $folderId = $this->leaseFolderIds[$group] ?? null;
                            if (! $folderId) {
                                throw ValidationException::withMessages(['folder' => 'No active Lease folder for '.LeaseChecklist::LABELS[$group].'.']);
                            }
                            $checklistItem = ['document_field_id' => $item['id'], 'folder_id' => $folderId, 'document_name' => $item['name'], 'is_mandatory' => $item['mandatory']];
                            break 2;
                        }
                    }
                }
            }
            if (! $slot && ! $checklistItem && $key !== 'new') {
                throw ValidationException::withMessages(['uploads' => 'This document does not belong to the application.']);
            }
            $ext = strtolower($file->getClientOriginalExtension());
            $mime = $file->getMimeType();
            $total += $file->getSize();
            if ($total > 33554432) {
                throw ValidationException::withMessages(['uploads' => 'Submit up to 32 MB at a time.']);
            }
            if (! in_array($mime, self::MIME[$ext] ?? [], true)
                || ($key === 'kml_file_path' && ! in_array($ext, ['kml', 'kmz']))
                || ($key === 'autocad_dwg_file' && $ext !== 'dwg')
                || (isset($slot['agenda']) && $ext !== 'pdf')) {
                throw ValidationException::withMessages(['uploads' => 'File format does not match the selected document or its extension.']);
            }
            $name = Str::limit(Str::slug(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)) ?: 'document', 180, '').'.'.$ext;
            $path = 'uploads/corrections/'.$this->module.'/'.$this->record->id.'/'.Str::uuid().'.'.$ext;
            $size = $file->getSize();
            $this->created[] = public_path($path);
            $file->move(dirname(public_path($path)), basename($path));
            $old = $slot ? $slot['row'][$slot['column']] ?? null : null;
            if ($old) {
                DB::table('application_document_originals')->insert([
                    'module' => $this->module, 'application_id' => $this->record->id, 'grant_id' => $grant->id, 'slot' => $key,
                    'file_path' => $old, 'metadata' => encrypt($slot['row']), 'created_at' => now(),
                ]);
            }
            $changes['file_'.$key] = ['label' => 'Document / '.($slot['label'] ?? $checklistItem['document_name'] ?? $new['title']), 'before' => $slot['name'] ?? null, 'after' => $name];
            if (isset($slot['agenda'])) {
                DB::table('ppt_agendas')->where('ppt_application_id', $this->record->id)->where('id', $slot['agenda'])
                    ->update([$slot['column'] => $path, 'updated_at' => now()]);

                continue;
            }
            if ($slot && ! isset($slot['id'])) {
                $updates[$slot['column']] = $path;
                if ($key === 'ec_certificate_file') {
                    $updates['ec_certificate_name'] = $name;
                }

                continue;
            }
            $data = ['file_path' => $path, 'file_name' => $name, 'file_size' => $size, 'uploaded_by' => auth()->id(), 'updated_at' => now()];
            if ($this->module === 'nabet') {
                $data += ['mime_type' => $mime, 'scrutiny_status' => 'pending', 'scrutiny_remarks' => null];
            } else {
                // An older file's verification cannot certify its replacement.
                $data['status'] = 'uploaded';
                if (! in_array($this->module, ['dgps', 'drone'])) {
                    $data['file_type'] = $ext;
                }
                if (in_array($this->module, ['lease', 'mining', 'environment', 'ppt', 'ec_certificate'])) {
                    $data['uploaded_at'] = now();
                }
                if (in_array($this->module, ['lease', 'mining', 'environment', 'ppt', 'ec_compliance'])) {
                    $data['review_note'] = null;
                }
                if (in_array($this->module, ['lease', 'mining', 'environment', 'ppt'])) {
                    $data['reviewed_by'] = null;
                }
                if (in_array($this->module, ['lease', 'mining', 'environment'])) {
                    $data['reviewed_at'] = null;
                }
            }
            if ($slot) {
                DB::table($this->table)->where($this->foreignKey, $this->record->id)->where('id', $slot['id'])->update($data);
            } else {
                $data += [$this->foreignKey => $this->record->id, 'created_at' => now()];
                if ($checklistItem) {
                    $data += $checklistItem;
                } elseif ($this->module === 'nabet') {
                    $data += ['section' => 'application_doc', 'category_key' => $new['folder'], 'document_title' => $new['title']];
                } else {
                    $data += ['document_name' => $new['title'], 'is_mandatory' => false];
                    if (in_array($this->module, ['drone', 'dgps', 'ec_compliance', 'ec_certificate'])) {
                        $data['is_custom'] = true;
                    }
                    if ($this->module === 'ec_compliance') {
                        $data['folder_category'] = $new['folder'];
                    } elseif ($this->module !== 'ec_certificate') {
                        $data['folder_id'] = $new['folder'];
                    }
                }
                DB::table($this->table)->insert($data);
            }
        }

        return $changes;
    }
}
