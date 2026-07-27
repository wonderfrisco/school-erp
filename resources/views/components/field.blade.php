@props(['label', 'name', 'required' => false, 'icon' => null, 'hint' => null])
{{--
    The wrapped <input>/<select> must carry id="{{ $name }}" so this label's
    for="" resolves — $name is always a plain field name here (no [], no .),
    so using it verbatim as the id is safe and keeps the two in lockstep.
--}}

<div>
    <label for="{{ $name }}" class="field-label">{{ $label }} @if($required)<span class="field-required">*</span>@endif</label>
    <div class="icon-input">
        @if($icon)
            <svg class="field-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icon }}"/>
            </svg>
        @endif
        {{ $slot }}
    </div>
    @if($hint)
        <p class="text-xs text-gray-400 mt-1">{{ $hint }}</p>
    @endif
    @error($name)
        <p class="mt-1 text-xs text-red-500 flex items-center gap-1">
            <svg class="w-3 h-3 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
            {{ $message }}
        </p>
    @enderror
</div>
