@extends('layouts.app')
@section('page_title','Edit Letter')
@section('breadcrumb')
    <a href="{{ route('admin.letters.index') }}" class="hover:text-primary-600">Letters</a>
    <span class="mx-2">/</span>
    <a href="{{ route('admin.letters.show',$letter) }}" class="hover:text-primary-600">{{ $letter->reference_number }}</a>
    <span class="mx-2">/</span><span>Edit</span>
@endsection

@section('content')
<div class="max-w-3xl space-y-5">
    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Edit — {{ $letter->reference_number }}</h1>

    <form method="POST" action="{{ route('admin.letters.update',$letter) }}" class="space-y-5">
        @csrf @method('PUT')

        <div class="card space-y-4">
            <h2 class="text-base font-semibold">Letter Details</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="md:col-span-2">
                    <label class="form-label">Subject *</label>
                    <input type="text" name="subject" required value="{{ $letter->subject }}" class="form-input w-full">
                </div>
                <div>
                    <label class="form-label">Status</label>
                    <select name="status" class="form-input w-full">
                        @foreach(['received','under_review','responded','approved','rejected','archived'] as $s)
                        <option value="{{ $s }}" {{ $letter->status===$s?'selected':'' }}>{{ ucwords(str_replace('_',' ',$s)) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Priority</label>
                    <select name="priority" class="form-input w-full">
                        @foreach(['low','normal','high','urgent'] as $p)
                        <option value="{{ $p }}" {{ $letter->priority===$p?'selected':'' }}>{{ ucfirst($p) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Category</label>
                    <select name="letter_category" class="form-input w-full">
                        @foreach(\App\Models\Letter::categories() as $v=>$l)
                        <option value="{{ $v }}" {{ $letter->letter_category===$v?'selected':'' }}>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Notification Method</label>
                    <select name="notification_method" class="form-input w-full">
                        @foreach(['none'=>'None','sms'=>'SMS','email'=>'Email','both'=>'SMS + Email'] as $v=>$l)
                        <option value="{{ $v }}" {{ $letter->notification_method===$v?'selected':'' }}>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Assigned To</label>
                    <select name="assigned_to" class="form-input w-full">
                        <option value="">Unassigned</option>
                        @foreach($users as $u)
                        <option value="{{ $u->id }}" {{ $letter->assigned_to==$u->id?'selected':'' }}>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Related Student</label>
                    <select name="related_student_id" class="form-input w-full">
                        <option value="">None</option>
                        @foreach($students as $s)
                        <option value="{{ $s->id }}" {{ $letter->related_student_id==$s->id?'selected':'' }}>{{ $s->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Related Staff</label>
                    <select name="related_staff_id" class="form-input w-full">
                        <option value="">None</option>
                        @foreach($staff as $s)
                        <option value="{{ $s->id }}" {{ $letter->related_staff_id==$s->id?'selected':'' }}>{{ $s->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2 flex items-center gap-2">
                    <input type="hidden" name="confidential" value="0">
                    <input type="checkbox" name="confidential" value="1" {{ $letter->confidential?'checked':'' }} id="edit-confidential" class="rounded">
                    <label for="edit-confidential" class="text-sm text-gray-700 dark:text-gray-300">🔒 Confidential</label>
                </div>
                <div class="md:col-span-2">
                    <label class="form-label">Description</label>
                    <textarea name="description" rows="3" class="form-input w-full">{{ $letter->description }}</textarea>
                </div>
                <div class="md:col-span-2">
                    <label class="form-label">Response Note</label>
                    <textarea name="response_note" rows="3" class="form-input w-full">{{ $letter->response_note }}</textarea>
                </div>
                <div class="md:col-span-2">
                    <label class="form-label">Composed Reply (for PDF)</label>
                    <textarea name="body_html" rows="6" class="form-input w-full text-sm font-mono">{{ $letter->body_html }}</textarea>
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('admin.letters.show',$letter) }}" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary">Save Changes</button>
        </div>
    </form>
</div>
@endsection
