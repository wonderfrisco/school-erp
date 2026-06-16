@extends('layouts.app')
@section('page_title', 'Log Letter')

@section('breadcrumb')
    <a href="{{ route('admin.letters.index') }}" class="hover:text-primary-600">Letters</a>
    <span class="mx-2">/</span><span>Log Letter</span>
@endsection

@section('content')
<div class="max-w-3xl space-y-6">
    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">Log New Letter</h1>

    <form method="POST" action="{{ route('admin.letters.store') }}" enctype="multipart/form-data" class="space-y-6">
        @csrf

        <div class="card space-y-4">
            <h2 class="text-base font-semibold">Letter Details</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">Letter Type <span class="text-red-500">*</span></label>
                    <select name="letter_type" required class="form-input w-full">
                        <option value="incoming">Incoming</option>
                        <option value="outgoing">Outgoing</option>
                        <option value="internal">Internal</option>
                    </select>
                </div>
                <div>
                    <label class="form-label">Date Received <span class="text-red-500">*</span></label>
                    <input type="date" name="received_date" required value="{{ today()->toDateString() }}" class="form-input w-full">
                </div>
                <div class="md:col-span-2">
                    <label class="form-label">Subject <span class="text-red-500">*</span></label>
                    <input type="text" name="subject" required value="{{ old('subject') }}" class="form-input w-full" placeholder="Brief subject of the letter">
                </div>
                <div>
                    <label class="form-label">Priority</label>
                    <select name="priority" class="form-input w-full">
                        @foreach(['low','normal','high','urgent'] as $p)
                        <option value="{{ $p }}" {{ old('priority','normal')===$p?'selected':'' }}>{{ ucfirst($p) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Notification Method</label>
                    <select name="notification_method" class="form-input w-full">
                        @foreach(['none'=>'None','sms'=>'SMS','email'=>'Email','both'=>'SMS + Email'] as $v=>$l)
                        <option value="{{ $v }}" {{ old('notification_method','none')===$v?'selected':'' }}>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="form-label">Description / Notes</label>
                    <textarea name="description" rows="3" class="form-input w-full" placeholder="Summary or additional notes…">{{ old('description') }}</textarea>
                </div>
            </div>
        </div>

        <div class="card space-y-4">
            <h2 class="text-base font-semibold">Sender Information</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label">Sender Name <span class="text-red-500">*</span></label>
                    <input type="text" name="sender_name" required value="{{ old('sender_name') }}" class="form-input w-full">
                </div>
                <div>
                    <label class="form-label">Sender Type <span class="text-red-500">*</span></label>
                    <select name="sender_type" required class="form-input w-full">
                        @foreach(['parent'=>'Parent/Guardian','student'=>'Student','staff'=>'Staff','external_body'=>'External Body','government'=>'Government','other'=>'Other'] as $v=>$l)
                        <option value="{{ $v }}" {{ old('sender_type')===$v?'selected':'' }}>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">Phone</label>
                    <input type="tel" name="sender_phone" value="{{ old('sender_phone') }}" class="form-input w-full" placeholder="0244...">
                </div>
                <div>
                    <label class="form-label">Email</label>
                    <input type="email" name="sender_email" value="{{ old('sender_email') }}" class="form-input w-full">
                </div>
                <div class="md:col-span-2">
                    <label class="form-label">Assigned To</label>
                    <select name="assigned_to" class="form-input w-full">
                        <option value="">Unassigned</option>
                        @foreach(\App\Models\User::where('school_id',auth()->user()->school_id)->where('is_active',true)->orderBy('name')->get() as $u)
                        <option value="{{ $u->id }}" {{ old('assigned_to')==$u->id?'selected':'' }}>{{ $u->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        <div class="card space-y-4">
            <h2 class="text-base font-semibold">Attachments (max 5 files)</h2>
            <input type="file" name="attachments[]" multiple accept=".pdf,.jpg,.jpeg,.png" class="form-input w-full">
            <p class="text-xs text-gray-400">PDF or images up to 5MB each. Up to 5 attachments.</p>
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route('admin.letters.index') }}" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary">Log Letter</button>
        </div>
    </form>
</div>
@endsection
