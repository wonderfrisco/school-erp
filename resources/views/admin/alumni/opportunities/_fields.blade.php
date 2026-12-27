{{-- Shared by the admin form and the alumni portal. $o = opportunity, $input = input classes, $label = label classes --}}
<div class="grid sm:grid-cols-2 gap-4">
    <div>
        <label class="{{ $label }}">Type</label>
        <select name="type" class="{{ $input }}">
            @foreach(\App\Models\AlumniOpportunity::TYPES as $key => $text)<option value="{{ $key }}" @selected(old('type', $o->type) === $key)>{{ $text }}</option>@endforeach
        </select>
    </div>
    <div>
        <label class="{{ $label }}">Who is it for?</label>
        <select name="audience" class="{{ $input }}">
            @foreach(\App\Models\AlumniOpportunity::AUDIENCES as $key => $text)<option value="{{ $key }}" @selected(old('audience', $o->audience) === $key)>{{ $text }}</option>@endforeach
        </select>
    </div>
</div>
<div>
    <label class="{{ $label }}">Title</label>
    <input type="text" name="title" value="{{ old('title', $o->title) }}" required maxlength="150" class="{{ $input }}" placeholder="e.g. Graduate trainee – accounts">
    @error('title')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
</div>
<div class="grid sm:grid-cols-2 gap-4">
    <div>
        <label class="{{ $label }}">Organisation</label>
        <input type="text" name="organisation" value="{{ old('organisation', $o->organisation) }}" required maxlength="150" class="{{ $input }}">
        @error('organisation')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="{{ $label }}">Location</label>
        <input type="text" name="location" value="{{ old('location', $o->location) }}" maxlength="120" class="{{ $input }}" placeholder="e.g. Accra, or Remote">
    </div>
</div>
<div>
    <label class="{{ $label }}">Description</label>
    <textarea name="description" rows="5" required maxlength="5000" class="{{ $input }} h-auto py-2">{{ old('description', $o->description) }}</textarea>
    @error('description')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
</div>
<div>
    <label class="{{ $label }}">How to apply</label>
    <textarea name="how_to_apply" rows="3" maxlength="2000" class="{{ $input }} h-auto py-2">{{ old('how_to_apply', $o->how_to_apply) }}</textarea>
</div>
<div class="grid sm:grid-cols-2 gap-4">
    <div>
        <label class="{{ $label }}">Application link <span class="font-normal text-gray-400">(optional)</span></label>
        <input type="url" name="apply_url" value="{{ old('apply_url', $o->apply_url) }}" maxlength="255" class="{{ $input }}" placeholder="https://…">
        @error('apply_url')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="{{ $label }}">Deadline <span class="font-normal text-gray-400">(optional)</span></label>
        <input type="date" name="deadline" value="{{ old('deadline', $o->deadline?->format('Y-m-d')) }}" class="{{ $input }}">
        @error('deadline')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
    </div>
</div>
