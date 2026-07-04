@extends('layouts.app')
@section('page_title', 'LMS Settings')
@section('breadcrumb')<a href="{{ route('admin.lms.index') }}" style="color:var(--primary)">LMS</a><span class="mx-2">/</span><span>Settings</span>@endsection

@section('content')
<div style="max-width:600px">
<div class="card" style="padding:0;overflow:hidden">
    <div style="padding:16px 24px;background:linear-gradient(90deg, var(--primary), #1d4ed8)">
        <h2 style="font-size:14px;font-weight:700;color:#fff">LMS Settings</h2>
        <p style="font-size:10px;color:rgba(255,255,255,.7)">Configure the learning platform</p>
    </div>
    <form method="POST" action="{{ route('admin.lms.settings.update') }}" style="padding:24px;display:flex;flex-direction:column;gap:20px">
        @csrf

        <div style="display:flex;align-items:center;justify-content:space-between;padding:12px 16px;border:1px solid #e5e7eb;border-radius:10px">
            <div><p style="font-size:13px;font-weight:600;color:#111827">Enable LMS</p><p style="font-size:10px;color:#9ca3af">Students can access courses from their portal</p></div>
            <select name="lms_enabled" style="font-size:12px;padding:4px 8px;border:1px solid #d1d5db;border-radius:6px">
                <option value="true" {{ ($settings['lms_enabled'] ?? '') === 'true' ? 'selected' : '' }}>Enabled</option>
                <option value="false" {{ ($settings['lms_enabled'] ?? '') === 'false' ? 'selected' : '' }}>Disabled</option>
            </select>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Max File Size (MB)</label>
                <input type="number" name="lms_max_file_size_mb" value="{{ $settings['lms_max_file_size_mb'] }}" min="1" max="200" class="form-input" style="width:100%;margin-top:4px">
            </div>
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Default Quiz Attempts</label>
                <input type="number" name="lms_default_quiz_attempts" value="{{ $settings['lms_default_quiz_attempts'] }}" min="1" max="10" class="form-input" style="width:100%;margin-top:4px">
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px">
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Late Penalty (%/day)</label>
                <input type="number" name="lms_late_submission_penalty" value="{{ $settings['lms_late_submission_penalty'] }}" min="0" step="0.5" class="form-input" style="width:100%;margin-top:4px">
            </div>
            <div>
                <label style="font-size:10px;font-weight:600;color:#6b7280;text-transform:uppercase">Jitsi Domain</label>
                <input type="text" name="lms_jitsi_domain" value="{{ $settings['lms_jitsi_domain'] }}" class="form-input" style="width:100%;margin-top:4px" placeholder="meet.jit.si">
            </div>
        </div>

        <div style="display:flex;flex-direction:column;gap:10px">
            <label style="display:flex;align-items:center;justify-content:space-between;padding:10px 14px;border:1px solid #e5e7eb;border-radius:8px;cursor:pointer">
                <span style="font-size:12px;font-weight:500;color:#374151">Allow student discussions</span>
                <select name="lms_allow_student_discussions" style="font-size:11px;padding:2px 6px;border:1px solid #d1d5db;border-radius:4px">
                    <option value="true" {{ ($settings['lms_allow_student_discussions'] ?? '') === 'true' ? 'selected' : '' }}>Yes</option>
                    <option value="false" {{ ($settings['lms_allow_student_discussions'] ?? '') === 'false' ? 'selected' : '' }}>No</option>
                </select>
            </label>
            <label style="display:flex;align-items:center;justify-content:space-between;padding:10px 14px;border:1px solid #e5e7eb;border-radius:8px;cursor:pointer">
                <span style="font-size:12px;font-weight:500;color:#374151">Auto-enroll class students</span>
                <select name="lms_auto_enroll_class" style="font-size:11px;padding:2px 6px;border:1px solid #d1d5db;border-radius:4px">
                    <option value="true" {{ ($settings['lms_auto_enroll_class'] ?? '') === 'true' ? 'selected' : '' }}>Yes</option>
                    <option value="false" {{ ($settings['lms_auto_enroll_class'] ?? '') === 'false' ? 'selected' : '' }}>No</option>
                </select>
            </label>
            <label style="display:flex;align-items:center;justify-content:space-between;padding:10px 14px;border:1px solid #e5e7eb;border-radius:8px;cursor:pointer">
                <span style="font-size:12px;font-weight:500;color:#374151">Show answers after quiz</span>
                <select name="lms_show_answers_after_quiz" style="font-size:11px;padding:2px 6px;border:1px solid #d1d5db;border-radius:4px">
                    <option value="true" {{ ($settings['lms_show_answers_after_quiz'] ?? '') === 'true' ? 'selected' : '' }}>Yes</option>
                    <option value="false" {{ ($settings['lms_show_answers_after_quiz'] ?? '') === 'false' ? 'selected' : '' }}>No</option>
                </select>
            </label>
        </div>

        <button type="submit" class="btn-primary" style="justify-content:center">Save Settings</button>
    </form>
</div>
</div>
@endsection
