@php
    $enum  = \App\Enums\AdmissionStatus::from($status);
    $label = $enum->label();
    $classes = match ($enum->color()) {
        'gray'    => 'bg-gray-100 text-gray-600 dark:bg-white/5 dark:text-gray-400',
        'amber'   => 'bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400',
        'blue'    => 'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-400',
        'violet'  => 'bg-violet-100 text-violet-700 dark:bg-violet-500/15 dark:text-violet-400',
        'emerald' => 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400',
        'teal'    => 'bg-teal-100 text-teal-700 dark:bg-teal-500/15 dark:text-teal-400',
        'orange'  => 'bg-orange-100 text-orange-700 dark:bg-orange-500/15 dark:text-orange-400',
        'sky'     => 'bg-sky-100 text-sky-700 dark:bg-sky-500/15 dark:text-sky-400',
        default   => 'bg-gray-100 text-gray-600 dark:bg-white/5 dark:text-gray-400',
    };
@endphp
<span {{ $attributes->merge(['class' => "text-xs font-semibold px-2.5 py-0.5 rounded-full $classes"]) }}>{{ $label }}</span>
