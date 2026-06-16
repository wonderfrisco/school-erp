@extends('layouts.app')
@section('page_title', 'Integrations')

@section('breadcrumb')
<a href="{{ route('admin.settings.index') }}" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">Settings</a>
<span class="mx-2 text-gray-300">/</span>
<span class="text-gray-700 dark:text-gray-300">Integrations</span>
@endsection

@section('content')
@php
    $smsProvider = $school->sms_gateway ?? 'arkesel';
@endphp

<div x-data="settingsPage()" class="space-y-0">

    {{-- ── Toast ── --}}
    <div x-show="toast.show" x-cloak
         x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
         x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 translate-y-2"
         class="fixed bottom-6 right-6 z-50 flex items-center gap-3 px-4 py-3 rounded-xl shadow-xl text-sm font-semibold max-w-sm"
         :class="toast.type === 'success' ? 'bg-emerald-600 text-white' : 'bg-red-600 text-white'">
        <svg x-show="toast.type==='success'" class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
        <svg x-show="toast.type==='error'" x-cloak class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span x-text="toast.message" class="flex-1"></span>
        <button @click="toast.show=false" class="ml-1 opacity-70 hover:opacity-100 flex-shrink-0">
            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>

    {{-- Blade flash → initialise toast on load if server returned a message --}}
    @if(session('success'))
    <div x-init="showToast('{{ session('success') }}', 'success')" style="display:none"></div>
    @endif
    @if($errors->any())
    <div x-init="showToast('{{ implode(' ', $errors->all()) }}', 'error')" style="display:none"></div>
    @endif

    {{-- ── Page header ── --}}
    <div class="flex items-start justify-between mb-6">
        <div>
            <h1 class="text-2xl font-bold text-gray-900 dark:text-white tracking-tight">Integrations</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Configure external services and third-party integrations.</p>
        </div>
        <a href="{{ route('admin.settings.index') }}"
           class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold rounded-xl
                  bg-gray-50 dark:bg-white/5 text-gray-700 dark:text-gray-300
                  border border-gray-200 dark:border-white/10 hover:bg-gray-100 dark:hover:bg-white/10 transition-colors">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            All Settings
        </a>
    </div>

    {{-- ════════════════════════════════════════════════════════
         SMS GATEWAY
    ════════════════════════════════════════════════════════ --}}
    <form method="POST" action="{{ route('admin.settings.sms') }}" x-data="{ show: false }" class="space-y-6"
          @submit.prevent="submitForm($event)">
    @csrf

        {{-- Section heading --}}
        <div class="flex items-center gap-3 mb-1">
            <div class="w-9 h-9 rounded-xl bg-indigo-50 dark:bg-indigo-500/15 flex items-center justify-center flex-shrink-0">
                <svg class="w-5 h-5 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                </svg>
            </div>
            <div>
                <h2 class="text-base font-bold text-gray-900 dark:text-white">SMS Gateway</h2>
                <p class="text-xs text-gray-500 dark:text-gray-400">Send notifications to parents and staff via SMS.</p>
            </div>
        </div>

        {{-- Provider selection --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">SMS Provider</h3>
                <p class="text-xs text-gray-400 mt-0.5">Choose the gateway used to send notifications to parents and staff.</p>
            </div>
            <div class="p-6" x-data="{ provider: '{{ $smsProvider }}' }">
                <div class="grid grid-cols-3 gap-4 max-w-md">
                    @foreach(['arkesel'=>'Arkesel','hubtel'=>'Hubtel','mnotify'=>'mNotify'] as $val=>$lbl)
                    <button type="button" @click="provider='{{ $val }}'"
                            class="relative rounded-xl border-2 p-4 text-center transition-all duration-150 focus:outline-none"
                            :class="provider === '{{ $val }}'
                                ? 'border-emerald-500 bg-emerald-50 dark:bg-emerald-500/10'
                                : 'border-gray-200 dark:border-white/8 hover:border-gray-300 dark:hover:border-white/15'">
                        <input type="radio" name="sms_provider" value="{{ $val }}"
                               x-bind:checked="provider === '{{ $val }}'"
                               class="sr-only">
                        <p class="text-sm font-bold text-gray-900 dark:text-white">{{ $lbl }}</p>
                        <p class="text-[10px] text-gray-400 mt-1 uppercase tracking-wide">Ghana</p>
                        <div class="absolute top-2.5 right-2.5 w-3.5 h-3.5 rounded-full border-2 flex items-center justify-center transition-colors"
                             :class="provider === '{{ $val }}'
                                 ? 'border-emerald-500 bg-emerald-500'
                                 : 'border-gray-300 dark:border-white/20'">
                            <svg x-show="provider === '{{ $val }}'" x-cloak class="w-2 h-2 text-white" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                        </div>
                    </button>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Credentials --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">API Credentials</h3>
                <p class="text-xs text-gray-400 mt-0.5">Keys from your provider's dashboard. Keep these private.</p>
            </div>
            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <label class="form-label">API Key</label>
                    <div class="relative">
                        <input :type="show?'text':'password'" name="sms_api_key"
                            value="{{ $school->sms_api_key ?? '' }}"
                            class="form-input pr-10 font-mono text-sm" placeholder="Paste your API key…">
                        <button type="button" @click="show=!show"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600 dark:hover:text-gray-300">
                            <svg x-show="!show" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <svg x-show="show" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                        </button>
                    </div>
                </div>
                <div>
                    <label class="form-label">Sender ID <span class="text-gray-400 font-normal normal-case">(max 11 chars)</span></label>
                    <input type="text" name="sms_sender_id" value="{{ $school->sms_sender_id ?? '' }}"
                        class="form-input" placeholder="e.g. GHSHS" maxlength="11">
                    <p class="text-[11px] text-gray-400 mt-1.5">Shown as sender name on recipients' phones.</p>
                </div>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="btn-primary px-6">Save SMS Settings</button>
        </div>
    </form>

    {{-- ════════════════════════════════════════════════════════
         MORE INTEGRATIONS COMING SOON
    ════════════════════════════════════════════════════════ --}}
    <div class="mt-8">
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden opacity-60">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6 flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">More Integrations</h3>
                    <p class="text-xs text-gray-400 mt-0.5">Additional integrations are being added.</p>
                </div>
                <span class="inline-flex items-center gap-1 text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full bg-amber-100 text-amber-700 dark:bg-amber-500/15 dark:text-amber-400">
                    Coming soon
                </span>
            </div>
            <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">

                {{-- Email --}}
                <div class="flex items-start gap-3 p-4 rounded-xl border border-dashed border-gray-200 dark:border-white/8 bg-gray-50/50 dark:bg-white/[0.02]">
                    <div class="w-9 h-9 rounded-xl bg-blue-50 dark:bg-blue-500/15 flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5 text-blue-500 dark:text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Email Gateway</p>
                        <p class="text-xs text-gray-400 mt-0.5">SMTP / SendGrid / Mailgun for email notifications.</p>
                    </div>
                </div>

                {{-- Payment --}}
                <div class="flex items-start gap-3 p-4 rounded-xl border border-dashed border-gray-200 dark:border-white/8 bg-gray-50/50 dark:bg-white/[0.02]">
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-500/15 flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5 text-emerald-500 dark:text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Payment Gateways</p>
                        <p class="text-xs text-gray-400 mt-0.5">Paystack / Flutterwave / Mobile Money for fee collection.</p>
                    </div>
                </div>

                {{-- Push notifications --}}
                <div class="flex items-start gap-3 p-4 rounded-xl border border-dashed border-gray-200 dark:border-white/8 bg-gray-50/50 dark:bg-white/[0.02]">
                    <div class="w-9 h-9 rounded-xl bg-purple-50 dark:bg-purple-500/15 flex items-center justify-center flex-shrink-0">
                        <svg class="w-5 h-5 text-purple-500 dark:text-purple-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-gray-700 dark:text-gray-300">Push Notifications</p>
                        <p class="text-xs text-gray-400 mt-0.5">Firebase / OneSignal for mobile app notifications.</p>
                    </div>
                </div>

            </div>
        </div>
    </div>

</div>

<script>
let _settingsPageInstance = null;
function settingsPage() {
    return {
        toast: { show: false, message: '', type: 'success', _timer: null },
        init() { _settingsPageInstance = this; },

        showToast(message, type = 'success') {
            if (this.toast._timer) clearTimeout(this.toast._timer);
            this.toast = { show: true, message, type, _timer: null };
            this.toast._timer = setTimeout(() => this.toast.show = false, 4500);
        },

        async submitForm(event, opts = {}) {
            const form = event.target;
            const btn  = form.querySelector('[type=submit]');
            const orig = btn?.textContent;
            if (btn) { btn.disabled = true; btn.textContent = 'Saving…'; }

            try {
                const res  = await fetch(form.getAttribute('action') || form.action, {
                    method:  (form.getAttribute('method') || 'POST').toUpperCase(),
                    body:    new FormData(form),
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                });

                const data = await res.json().catch(() => ({}));

                if (res.ok && data.success) {
                    this.showToast(data.message || 'Saved successfully.', 'success');
                    if (opts.onSuccess) opts.onSuccess(data);
                } else if (res.status === 422) {
                    const msgs = Object.values(data.errors || {}).flat();
                    this.showToast(msgs.join(' ') || data.message || 'Validation failed.', 'error');
                } else {
                    this.showToast(data.message || 'Something went wrong. Please try again.', 'error');
                }
            } catch (e) {
                this.showToast('Connection error. Please try again.', 'error');
            } finally {
                if (btn) { btn.disabled = false; if (orig) btn.textContent = orig; }
            }
        },
    };
}
</script>
@endsection
