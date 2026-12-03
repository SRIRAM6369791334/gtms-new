{{-- EC Compliance checklist: the shared partial with the compliance endpoints. --}}
@include('partials.doc-checklist', [
  'ownerId'     => $compId,
  'ownerField'  => 'compliance_id',
  'group'       => $category,
  'groupField'  => 'folder_category',
  'docs'        => $docs,
  'editable'    => $editable ?? true,
  'onlyUploaded' => $onlyUploaded ?? false,
  'chunkModule' => 'ec_compliance',
  'urls'        => [
    'upload' => route('ec-compliance.upload'),
    'remove' => route('ec-compliance.remove'),
    'req'    => route('ec-compliance.documents.requirement'),
    'custom' => route('ec-compliance.documents.custom'),
  ],
])
