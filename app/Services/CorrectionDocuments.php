<?php

namespace App\Services;

use App\Models\Folder;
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

    public array $removable = [];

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
            default => Folder::activeFor($module)
                ->when($module === 'environment', fn ($query) => $query->whereIn('name', $record->folder_names))
                ->orderBy('sort_order')->orderBy('id')->pluck('name', 'id')->all(),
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
            $unreviewed = $module === 'nabet'
                ? $document->scrutiny_status === 'pending' && blank($document->scrutiny_remarks)
                : $document->status === 'uploaded' && ! $document->reviewed_at && ! $document->reviewed_by && blank($document->review_note);
            if ($unreviewed && auth()->id() && (int) $document->uploaded_by === (int) auth()->id()
                && $this->isCorrectionPath($document->file_path)) {
                $this->removable[] = 'doc_'.$document->id;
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
            $metadata = [$column => $path];
            if ($column === 'ec_certificate_file') {
                $metadata['ec_certificate_name'] = $record->getRawOriginal('ec_certificate_name');
            }
            $this->slots[$column] = ['label' => Str::headline($column), 'folder' => 'Attachments', 'name' => basename($path ?? ''),
                'row' => $metadata, 'column' => $column];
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

    private function isCorrectionPath(?string $path): bool
    {
        return str_starts_with((string) $path, 'uploads/corrections/'.$this->module.'/'.$this->record->id.'/');
    }

    // Direct attachments and agenda PDFs have no uploaded_by column. Match the
    // exact stored path against the uploader's encrypted correction history.
    public function authorizeAttachments(): void
    {
        $paths = [];
        foreach ($this->slots as $key => $slot) {
            if (! isset($slot['id']) && $this->isCorrectionPath($path = $slot['row'][$slot['column']])) {
                $paths[$key] = $path;
            }
        }
        if (! $paths || ! auth()->id()) {
            return;
        }
        $history = DB::table('application_edit_history as h')
            ->join('application_edit_grants as g', 'g.id', '=', 'h.grant_id')
            ->where('g.module', $this->module)->where('g.application_id', $this->record->id)
            ->where('g.user_id', auth()->id())->where('h.actor_id', auth()->id())
            ->where('h.action', 'Submitted')->whereNotNull('h.changes')
            ->orderByDesc('h.id')->select('h.changes')->cursor();
        foreach ($history as $entry) {
            $changes = decrypt($entry->changes);
            foreach ($paths as $key => $path) {
                if (($changes['file_'.$key]['upload_path'] ?? null) === $path) {
                    $this->removable[] = $key;
                    unset($paths[$key]);
                }
            }
            if (! $paths) {
                break;
            }
        }
    }

    private function undoDocument(array $slot, ?array $previous): void
    {
        $row = $slot['row'];
        $document = DB::table($this->table)->where($this->foreignKey, $this->record->id)->where('id', $slot['id']);
        if ($previous) {
            abort_unless((int) $previous['id'] === (int) $row['id']
                && (int) $previous[$this->foreignKey] === (int) $this->record->id, 409, 'The original belongs to another document.');
            $columns = ['file_path', 'file_name', 'file_size', 'file_type', 'mime_type', 'status', 'uploaded_at', 'uploaded_by',
                'reviewed_by', 'reviewed_at', 'review_note', 'scrutiny_status', 'scrutiny_remarks'];
            $document->update(array_intersect_key($previous, $row, array_flip($columns)) + ['updated_at' => now()]);

            return;
        }

        $model = $this->records->find($slot['id']);
        $fixed = ! empty($row['document_field_id']) || ! empty($row['is_mandatory'])
            || (isset($row['is_custom']) && ! $row['is_custom'])
            || ($this->module === 'ppt' && ! $model->isCustomSlot());
        if ($fixed && $this->module !== 'nabet') {
            // Keep the checklist entry. Each module has different metadata columns.
            $reset = ['file_path' => null, 'file_name' => null, 'file_type' => null, 'file_size' => 0,
                'uploaded_by' => null, 'uploaded_at' => null, 'status' => 'pending', 'updated_at' => now()];
            $document->update(array_intersect_key($reset, $row));
        } elseif (array_key_exists('deleted_at', $row) && method_exists($model, 'getDeletedAtColumn')) {
            $document->update(['deleted_at' => now(), 'updated_at' => now()]);
        } else {
            // EC Certificate, DGPS and Drone have no soft-delete scope. The
            // complete row and file are archived in the same transaction.
            $document->delete();
        }
    }

    /** Undo only the signed-in editor's unreviewed upload. Keep files until application purge. */
    public function removeUpload(string $key, object $grant): array
    {
        abort_unless(in_array($key, $this->removable, true)
            && ($this->module !== 'lease' || ! isset($this->slots[$key]['id']) || in_array($key, $this->checklist, true)),
            403, 'Only your own unreviewed uploads can be removed.');
        $slot = $this->slots[$key];
        $row = $slot['row'];
        $column = $slot['column'];
        $owner = ['module' => $this->module, 'application_id' => $this->record->id];
        $original = DB::table('application_document_originals')->where($owner)->where('slot', $key)
            ->latest('id')->lockForUpdate()->first();
        $previous = $original ? decrypt($original->metadata) : null;
        if ($original) {
            abort_unless(($previous[$column] ?? null) === $original->file_path, 409, 'The original file no longer matches this document.');
            DB::table('application_document_originals')->where('id', $original->id)->update(['slot' => 'restored_'.$key]);
        }
        DB::table('application_document_originals')->insert($owner + [
            'grant_id' => $grant->id, 'slot' => 'removed_'.$key, 'file_path' => $row[$column],
            'metadata' => encrypt($row), 'created_at' => now(),
        ]);
        $updates = ['updated_at' => now()];
        if (isset($slot['id'])) {
            $this->undoDocument($slot, $previous);
        } elseif (isset($slot['agenda'])) {
            DB::table('ppt_agendas')->where('ppt_application_id', $this->record->id)->where('id', $slot['agenda'])
                ->update([$column => $previous[$column] ?? null, 'updated_at' => now()]);
        } else {
            $updates[$column] = $previous[$column] ?? null;
            if ($column === 'ec_certificate_file') {
                $updates['ec_certificate_name'] = $previous['ec_certificate_name'] ?? ($original ? basename($original->file_path) : null);
            }
        }
        DB::table($this->record->getTable())->where('id', $this->record->id)->update($updates);
        $restored = $previous['file_name'] ?? ($original ? basename($original->file_path) : null);

        return ['file_'.$key => ['label' => 'Removed upload / '.$slot['label'], 'before' => $slot['name'], 'after' => $restored]];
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
            if ($slot && ! isset($slot['id'])) {
                $changes['file_'.$key]['upload_path'] = $path;
            }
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
