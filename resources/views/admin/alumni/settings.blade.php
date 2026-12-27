@extends('layouts.app')
@section('page_title','Alumni Settings')
@section('breadcrumb')
    <a href="{{ route('admin.alumni.overview') }}" class="hover:text-primary-600">Alumni</a>
    <span class="mx-2">/</span><span>Settings</span>
@endsection

@section('content')
<div class="max-w-2xl space-y-5">
    <div>
        <h1 class="text-xl font-bold text-gray-900 dark:text-white tracking-tight">Alumni settings</h1>
        <p class="text-sm text-gray-500 dark:text-gray-400 mt-0.5">Association payment account, messaging and the alumni portal.</p>
    </div>

    <div class="card text-sm text-gray-600 dark:text-gray-300">
        <p class="font-semibold text-gray-900 dark:text-white">Alumni portal address</p>
        <p class="font-mono text-xs mt-1 break-all">{{ route('alumni.login', current_school()->slug) }}</p>
        <p class="text-xs text-gray-400 mt-1">Share this with old students. They log in with their index number and a code texted to their phone.</p>
    </div>

    @can('manage_alumni_finance')
    <form method="POST" action="{{ route('admin.alumni.association.settings') }}" class="card space-y-3">
        @csrf @method('PUT')
        <input type="hidden" name="payment_account" value="1">
        <h2 class="text-sm font-bold text-gray-900 dark:text-white">Association payment account</h2>
        <div>
            <label class="form-label">Association name</label>
            <input type="text" name="alumni_association_name" value="{{ old('alumni_association_name', $associationName) }}" maxlength="120" class="form-input" placeholder="e.g. Old Students Association">
        </div>
        <div>
            <label class="form-label">Paystack subaccount code</label>
            <input type="text" name="alumni_paystack_subaccount" value="{{ old('alumni_paystack_subaccount', $subaccount) }}" maxlength="40" class="form-input font-mono text-sm" placeholder="ACCT_xxxxxxxxxx">
            @error('alumni_paystack_subaccount')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
        </div>
        <p class="text-[11px] text-gray-500 leading-relaxed">
            Create a subaccount for the association's own bank or MoMo account in the school's Paystack dashboard
            (Settings → Subaccounts) and paste its code here. Online dues and donations go <strong>entirely</strong> to that account;
            the association pays the Paystack fee. Until a code is set, alumni can only pay executives directly.
        </p>
        <p class="text-xs font-semibold {{ $onlineEnabled ? 'text-emerald-600' : 'text-amber-600' }}">
            {{ $onlineEnabled ? 'Online dues payment is on.' : 'Online dues payment is off.' }}
        </p>
        <button class="btn-primary">Save payment account</button>
    </form>
    @endcan

    @can('manage_alumni')
    <form method="POST" action="{{ route('admin.alumni.association.settings') }}" class="card space-y-4">
        @csrf @method('PUT')
        <h2 class="text-sm font-bold text-gray-900 dark:text-white">Messaging</h2>
        <label class="flex items-start gap-2 text-sm text-gray-700 dark:text-gray-200">
            <input type="checkbox" name="alumni_welcome_sms" value="1" @checked($welcomeSms) class="mt-0.5 rounded border-gray-300">
            <span>Text new graduates and approved sign-ups a link to the alumni portal</span>
        </label>
        <div>
            <label class="form-label">Cost of one SMS ({{ school_currency() }})</label>
            <input type="number" name="alumni_sms_price" step="0.001" min="0" max="5" value="{{ old('alumni_sms_price', $smsPrice) }}" class="form-input w-40">
            @error('alumni_sms_price')<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
            <p class="text-[11px] text-gray-400 mt-1">Used only for the cost estimate before a campaign is sent. Check your SMS provider's rate.</p>
        </div>
        <button class="btn-primary">Save</button>
    </form>
    @endcan
</div>
@endsection
