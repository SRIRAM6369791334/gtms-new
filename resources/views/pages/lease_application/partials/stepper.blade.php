@php
  $leaseLabels = [
    'Application',
    'Basic & MIMAS',
    'Category',
    'Folders',
    'Documents',
    'Handlers',
    'Payment',
    'Review',
  ];
  $leaseStepUrls = [
    1 => route('step1'),
    2 => route('step2'),
    3 => route('step3'),
    4 => route('step4'),
    5 => route('step5'),
    6 => route('step6'),
    7 => route('step7'),
    8 => route('step8'),
  ];
@endphp
@include('layouts.partials.wizard_step_progress', [
  'labels'           => $leaseLabels,
  'step'             => $currentStep,
  'stepUrls'         => $leaseStepUrls,
  'formId'           => $formId ?? null,
  'forwardTriggerId' => $forwardTriggerId ?? null,
])
