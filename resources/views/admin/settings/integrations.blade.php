@extends('layouts.app')
@include('admin.settings._styles')
@section('page_title', 'Integrations')

@section('breadcrumb')
<a href="{{ route('admin.settings.index') }}" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">Settings</a>
<span class="mx-2 text-gray-300">/</span>
<span class="text-gray-700 dark:text-gray-300">Integrations</span>
@endsection

@section('content')
@include('admin.settings._nav')
<div x-data="settingsPage()" class="settings-wrap space-y-5">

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
    <form method="POST" action="{{ route('admin.settings.sms') }}"
          x-data="{
              smsProvider: '{{ $smsProvider }}',
              showSmsKey: { arkesel: false, hubtel_secret: false, mnotify: false }
          }"
          class="space-y-6"
          @submit.prevent="submitForm($event)">
    @csrf
    <input type="hidden" name="sms_provider" :value="smsProvider">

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

        {{-- ① Provider selector --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">SMS Provider</h3>
                <p class="text-xs text-gray-400 mt-0.5">Choose the gateway used to send notifications to parents and staff.</p>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

                    {{-- Arkesel --}}
                    <button type="button" @click="smsProvider='arkesel'"
                            class="relative flex items-start gap-3 p-4 rounded-xl border-2 text-left transition-all"
                            :class="smsProvider==='arkesel' ? 'border-violet-500 bg-violet-50 dark:bg-violet-500/10' : 'border-gray-200 dark:border-white/8 hover:border-gray-300 dark:hover:border-white/15'">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0" style="background:#f5f3ff">
                            <svg class="w-5 h-5 text-violet-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/>
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-bold text-gray-900 dark:text-white">Arkesel</p>
                            <p class="text-[11px] text-gray-400 mt-0.5">Bulk SMS, OTP, Voice</p>
                            <span class="mt-1.5 inline-block text-[10px] font-semibold uppercase tracking-wide px-1.5 py-0.5 rounded" style="background:#f5f3ff;color:#7c3aed">Ghana</span>
                        </div>
                        <div class="absolute top-3 right-3 w-4 h-4 rounded-full border-2 flex items-center justify-center transition-colors"
                             :class="smsProvider==='arkesel' ? 'border-violet-500 bg-violet-500' : 'border-gray-300 dark:border-white/20'">
                            <svg x-show="smsProvider==='arkesel'" x-cloak class="w-2.5 h-2.5 text-white" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                        </div>
                    </button>

                    {{-- Hubtel SMS --}}
                    <button type="button" @click="smsProvider='hubtel'"
                            class="relative flex items-start gap-3 p-4 rounded-xl border-2 text-left transition-all"
                            :class="smsProvider==='hubtel' ? 'border-blue-500 bg-blue-50 dark:bg-blue-500/10' : 'border-gray-200 dark:border-white/8 hover:border-gray-300 dark:hover:border-white/15'">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0" style="background:#eff6ff">
                            <svg class="w-5 h-5 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-bold text-gray-900 dark:text-white">Hubtel</p>
                            <p class="text-[11px] text-gray-400 mt-0.5">SMS, Voice, USSD</p>
                            <span class="mt-1.5 inline-block text-[10px] font-semibold uppercase tracking-wide px-1.5 py-0.5 rounded" style="background:#eff6ff;color:#1d4ed8">Ghana</span>
                        </div>
                        <div class="absolute top-3 right-3 w-4 h-4 rounded-full border-2 flex items-center justify-center transition-colors"
                             :class="smsProvider==='hubtel' ? 'border-blue-500 bg-blue-500' : 'border-gray-300 dark:border-white/20'">
                            <svg x-show="smsProvider==='hubtel'" x-cloak class="w-2.5 h-2.5 text-white" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                        </div>
                    </button>

                    {{-- mNotify --}}
                    <button type="button" @click="smsProvider='mnotify'"
                            class="relative flex items-start gap-3 p-4 rounded-xl border-2 text-left transition-all"
                            :class="smsProvider==='mnotify' ? 'border-teal-500 bg-teal-50 dark:bg-teal-500/10' : 'border-gray-200 dark:border-white/8 hover:border-gray-300 dark:hover:border-white/15'">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0" style="background:#f0fdfa">
                            <svg class="w-5 h-5 text-teal-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-bold text-gray-900 dark:text-white">mNotify</p>
                            <p class="text-[11px] text-gray-400 mt-0.5">Bulk SMS, Email, Voice</p>
                            <span class="mt-1.5 inline-block text-[10px] font-semibold uppercase tracking-wide px-1.5 py-0.5 rounded" style="background:#f0fdfa;color:#0f766e">Ghana</span>
                        </div>
                        <div class="absolute top-3 right-3 w-4 h-4 rounded-full border-2 flex items-center justify-center transition-colors"
                             :class="smsProvider==='mnotify' ? 'border-teal-500 bg-teal-500' : 'border-gray-300 dark:border-white/20'">
                            <svg x-show="smsProvider==='mnotify'" x-cloak class="w-2.5 h-2.5 text-white" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                        </div>
                    </button>

                </div>
            </div>
        </div>

        {{-- ② Arkesel credentials --}}
        <div x-show="smsProvider==='arkesel'" x-cloak
             class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6 flex items-center gap-2">
                <div class="w-2 h-2 rounded-full bg-violet-500 animate-pulse"></div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Arkesel API Credentials</h3>
                <a href="https://account.arkesel.com/auth/register" target="_blank"
                   class="ml-auto text-xs text-violet-600 hover:underline flex items-center gap-1">
                    Dashboard <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                </a>
            </div>
            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="form-label">API Key</label>
                    <div class="relative">
                        <input :type="showSmsKey.arkesel ? 'text' : 'password'" name="sms_arkesel_api_key"
                               value="{{ $smsArkeselKey }}"
                               class="form-input pr-10 font-mono text-sm" placeholder="Paste your Arkesel API key…">
                        <button type="button" @click="showSmsKey.arkesel=!showSmsKey.arkesel" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                            <svg x-show="!showSmsKey.arkesel" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <svg x-show="showSmsKey.arkesel" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                        </button>
                    </div>
                    <p class="text-[11px] text-gray-400 mt-1.5">Found in your Arkesel dashboard under API Keys.</p>
                </div>
                <div>
                    <label class="form-label">Sender ID <span class="text-gray-400 font-normal text-xs">(max 11 chars)</span></label>
                    <input type="text" name="sms_arkesel_sender_id" value="{{ $smsArkeselSender }}"
                           class="form-input" placeholder="e.g. SchoolERP" maxlength="11">
                    <p class="text-[11px] text-gray-400 mt-1.5">Shown as sender name on recipients' phones.</p>
                </div>
            </div>
        </div>

        {{-- ② Hubtel SMS credentials --}}
        <div x-show="smsProvider==='hubtel'" x-cloak
             class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6 flex items-center gap-2">
                <div class="w-2 h-2 rounded-full bg-blue-500 animate-pulse"></div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Hubtel SMS Credentials</h3>
                <a href="https://unity.hubtel.com/account/api-accounts" target="_blank"
                   class="ml-auto text-xs text-blue-600 hover:underline flex items-center gap-1">
                    Dashboard <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                </a>
            </div>
            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="form-label">Client ID <span class="text-gray-400 font-normal text-xs">(API ID / Username)</span></label>
                    <input type="text" name="sms_hubtel_client_id" value="{{ $smsHubtelClientId }}"
                           class="form-input font-mono text-sm" placeholder="e.g. BZxvnQ">
                </div>
                <div>
                    <label class="form-label">Client Secret <span class="text-gray-400 font-normal text-xs">(API Key / Password)</span></label>
                    <div class="relative">
                        <input :type="showSmsKey.hubtel_secret ? 'text' : 'password'" name="sms_hubtel_client_secret"
                               value="{{ $smsHubtelClientSecret }}"
                               class="form-input pr-10 font-mono text-sm" placeholder="Your Hubtel API key…">
                        <button type="button" @click="showSmsKey.hubtel_secret=!showSmsKey.hubtel_secret" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                            <svg x-show="!showSmsKey.hubtel_secret" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <svg x-show="showSmsKey.hubtel_secret" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                        </button>
                    </div>
                </div>
                <div>
                    <label class="form-label">Sender ID <span class="text-gray-400 font-normal text-xs">(max 11 chars)</span></label>
                    <input type="text" name="sms_hubtel_sender_id" value="{{ $smsHubtelSender }}"
                           class="form-input" placeholder="e.g. SchoolERP" maxlength="11">
                    <p class="text-[11px] text-gray-400 mt-1.5">Shown as sender name on recipients' phones.</p>
                </div>
            </div>
        </div>

        {{-- ② mNotify credentials --}}
        <div x-show="smsProvider==='mnotify'" x-cloak
             class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6 flex items-center gap-2">
                <div class="w-2 h-2 rounded-full bg-teal-500 animate-pulse"></div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">mNotify API Credentials</h3>
                <a href="https://mnotify.com" target="_blank"
                   class="ml-auto text-xs text-teal-600 hover:underline flex items-center gap-1">
                    Dashboard <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                </a>
            </div>
            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="form-label">API Key</label>
                    <div class="relative">
                        <input :type="showSmsKey.mnotify ? 'text' : 'password'" name="sms_mnotify_api_key"
                               value="{{ $smsMnotifyKey }}"
                               class="form-input pr-10 font-mono text-sm" placeholder="Paste your mNotify API key…">
                        <button type="button" @click="showSmsKey.mnotify=!showSmsKey.mnotify" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                            <svg x-show="!showSmsKey.mnotify" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <svg x-show="showSmsKey.mnotify" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                        </button>
                    </div>
                    <p class="text-[11px] text-gray-400 mt-1.5">Found in your mNotify dashboard under API Settings.</p>
                </div>
                <div>
                    <label class="form-label">Sender ID <span class="text-gray-400 font-normal text-xs">(max 11 chars)</span></label>
                    <input type="text" name="sms_mnotify_sender_id" value="{{ $smsMnotifySender }}"
                           class="form-input" placeholder="e.g. SchoolERP" maxlength="11">
                    <p class="text-[11px] text-gray-400 mt-1.5">Shown as sender name on recipients' phones.</p>
                </div>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="btn-primary px-6">Save SMS Settings</button>
        </div>
    </form>

    {{-- ════════════════════════════════════════════════════════
         PAYMENT GATEWAY
    ════════════════════════════════════════════════════════ --}}
    <form method="POST" action="{{ route('admin.settings.payment-gateway') }}"
          x-data="{
              gateway: '{{ $pgGateway }}',
              showSec: { paystack: false, flutterwave: false, hubtelSecret: false }
          }"
          class="space-y-6 mt-8"
          @submit.prevent="submitForm($event)">
        @csrf

        {{-- Section heading --}}
        <div class="flex items-center gap-3 mb-1">
            <div class="w-9 h-9 rounded-xl flex items-center justify-center flex-shrink-0" style="background:#e8fdf5">
                <svg class="w-5 h-5" style="color:#00b96b" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                </svg>
            </div>
            <div>
                <h2 class="text-base font-bold text-gray-900 dark:text-white">Payment Gateway</h2>
                <p class="text-xs text-gray-500 dark:text-gray-400">Choose the default gateway used to receive online payments.</p>
            </div>
        </div>

        {{-- ① Gateway selector --}}
        <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6">
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Default Payment Gateway</h3>
                <p class="text-xs text-gray-400 mt-0.5">Select the gateway that will process all online payments.</p>
            </div>
            <div class="p-6">
                <input type="hidden" name="default_payment_gateway" :value="gateway">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">

                    {{-- Paystack --}}
                    <button type="button" @click="gateway='paystack'"
                            class="relative flex items-start gap-3 p-4 rounded-xl border-2 text-left transition-all"
                            :class="gateway==='paystack' ? 'border-emerald-500 bg-emerald-50 dark:bg-emerald-500/10' : 'border-gray-200 dark:border-white/8 hover:border-gray-300 dark:hover:border-white/15'">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0" style="background:#e8fdf5">
                            <svg class="w-5 h-5" style="color:#00b96b" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-bold text-gray-900 dark:text-white">Paystack</p>
                            <p class="text-[11px] text-gray-400 mt-0.5">Cards, Mobile Money, Bank Transfer</p>
                            <span class="mt-1.5 inline-block text-[10px] font-semibold uppercase tracking-wide px-1.5 py-0.5 rounded" style="background:#e8fdf5;color:#059669">Ghana · Nigeria</span>
                        </div>
                        <div class="absolute top-3 right-3 w-4 h-4 rounded-full border-2 flex items-center justify-center transition-colors"
                             :class="gateway==='paystack' ? 'border-emerald-500 bg-emerald-500' : 'border-gray-300 dark:border-white/20'">
                            <svg x-show="gateway==='paystack'" x-cloak class="w-2.5 h-2.5 text-white" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                        </div>
                    </button>

                    {{-- Flutterwave --}}
                    <button type="button" @click="gateway='flutterwave'"
                            class="relative flex items-start gap-3 p-4 rounded-xl border-2 text-left transition-all"
                            :class="gateway==='flutterwave' ? 'border-orange-400 bg-orange-50 dark:bg-orange-500/10' : 'border-gray-200 dark:border-white/8 hover:border-gray-300 dark:hover:border-white/15'">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0" style="background:#fff7ed">
                            <svg class="w-5 h-5 text-orange-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-bold text-gray-900 dark:text-white">Flutterwave</p>
                            <p class="text-[11px] text-gray-400 mt-0.5">Cards, Mobile Money, USSD</p>
                            <span class="mt-1.5 inline-block text-[10px] font-semibold uppercase tracking-wide px-1.5 py-0.5 rounded" style="background:#fff7ed;color:#c2410c">Africa-wide</span>
                        </div>
                        <div class="absolute top-3 right-3 w-4 h-4 rounded-full border-2 flex items-center justify-center transition-colors"
                             :class="gateway==='flutterwave' ? 'border-orange-400 bg-orange-400' : 'border-gray-300 dark:border-white/20'">
                            <svg x-show="gateway==='flutterwave'" x-cloak class="w-2.5 h-2.5 text-white" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                        </div>
                    </button>

                    {{-- Hubtel --}}
                    <button type="button" @click="gateway='hubtel'"
                            class="relative flex items-start gap-3 p-4 rounded-xl border-2 text-left transition-all"
                            :class="gateway==='hubtel' ? 'border-blue-500 bg-blue-50 dark:bg-blue-500/10' : 'border-gray-200 dark:border-white/8 hover:border-gray-300 dark:hover:border-white/15'">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center flex-shrink-0" style="background:#eff6ff">
                            <svg class="w-5 h-5 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                            </svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-sm font-bold text-gray-900 dark:text-white">Hubtel</p>
                            <p class="text-[11px] text-gray-400 mt-0.5">Mobile Money, Cards</p>
                            <span class="mt-1.5 inline-block text-[10px] font-semibold uppercase tracking-wide px-1.5 py-0.5 rounded" style="background:#eff6ff;color:#1d4ed8">Ghana only</span>
                        </div>
                        <div class="absolute top-3 right-3 w-4 h-4 rounded-full border-2 flex items-center justify-center transition-colors"
                             :class="gateway==='hubtel' ? 'border-blue-500 bg-blue-500' : 'border-gray-300 dark:border-white/20'">
                            <svg x-show="gateway==='hubtel'" x-cloak class="w-2.5 h-2.5 text-white" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                        </div>
                    </button>

                </div>
            </div>
        </div>

        {{-- ② Paystack credentials --}}
        <div x-show="gateway==='paystack'" x-cloak
             class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6 flex items-center gap-2">
                <div class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Paystack API Credentials</h3>
                <a href="https://dashboard.paystack.com/#/settings/developers" target="_blank"
                   class="ml-auto text-xs text-emerald-600 hover:underline flex items-center gap-1">
                    Dashboard <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                </a>
            </div>
            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="form-label">Public Key</label>
                    <input type="text" name="paystack_public_key" value="{{ $pgPaystackPublic }}"
                           class="form-input font-mono text-sm" placeholder="pk_test_ or pk_live_…">
                </div>
                <div>
                    <label class="form-label">Secret Key</label>
                    <div class="relative">
                        <input :type="showSec.paystack ? 'text' : 'password'" name="paystack_secret_key"
                               value="{{ $pgPaystackSecret }}"
                               class="form-input pr-10 font-mono text-sm" placeholder="sk_test_ or sk_live_…">
                        <button type="button" @click="showSec.paystack=!showSec.paystack" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                            <svg x-show="!showSec.paystack" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <svg x-show="showSec.paystack" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                        </button>
                    </div>
                </div>
                <div class="md:col-span-2">
                    <label class="form-label">Webhook URL <span class="text-gray-400 font-normal text-xs">(paste into Paystack dashboard)</span></label>
                    <div class="relative">
                        <input type="text" readonly value="{{ url('/payment/webhook') }}"
                               class="form-input pr-10 font-mono text-sm bg-gray-50 dark:bg-gray-700/40 text-gray-500 cursor-default select-all">
                        <button type="button" onclick="navigator.clipboard.writeText(this.previousElementSibling.value);this.querySelector('.cp-check').classList.remove('hidden');this.querySelector('.cp-icon').classList.add('hidden');setTimeout(()=>{this.querySelector('.cp-check').classList.add('hidden');this.querySelector('.cp-icon').classList.remove('hidden')},1500)"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-emerald-600 transition-colors">
                            <svg class="cp-icon w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                            <svg class="cp-check w-4 h-4 text-emerald-500 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- ② Flutterwave credentials --}}
        <div x-show="gateway==='flutterwave'" x-cloak
             class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6 flex items-center gap-2">
                <div class="w-2 h-2 rounded-full bg-orange-400 animate-pulse"></div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Flutterwave API Credentials</h3>
                <a href="https://dashboard.flutterwave.com/dashboard/settings/apis" target="_blank"
                   class="ml-auto text-xs text-orange-600 hover:underline flex items-center gap-1">
                    Dashboard <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                </a>
            </div>
            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="form-label">Public Key</label>
                    <input type="text" name="flutterwave_public_key" value="{{ $pgFlutterwavePublic }}"
                           class="form-input font-mono text-sm" placeholder="FLWPUBK_TEST-…">
                </div>
                <div>
                    <label class="form-label">Secret Key</label>
                    <div class="relative">
                        <input :type="showSec.flutterwave ? 'text' : 'password'" name="flutterwave_secret_key"
                               value="{{ $pgFlutterwaveSecret }}"
                               class="form-input pr-10 font-mono text-sm" placeholder="FLWSECK_TEST-…">
                        <button type="button" @click="showSec.flutterwave=!showSec.flutterwave" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                            <svg x-show="!showSec.flutterwave" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <svg x-show="showSec.flutterwave" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                        </button>
                    </div>
                </div>
                <div>
                    <label class="form-label">Encryption Key</label>
                    <input type="text" name="flutterwave_encryption_key" value="{{ $pgFlutterwaveEncKey }}"
                           class="form-input font-mono text-sm" placeholder="Encryption key from dashboard…">
                </div>
            </div>
        </div>

        {{-- ② Hubtel credentials --}}
        <div x-show="gateway==='hubtel'" x-cloak
             class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-white/8 shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-white/6 flex items-center gap-2">
                <div class="w-2 h-2 rounded-full bg-blue-500 animate-pulse"></div>
                <h3 class="text-sm font-bold text-gray-900 dark:text-white">Hubtel API Credentials</h3>
                <a href="https://unity.hubtel.com/account/api-accounts" target="_blank"
                   class="ml-auto text-xs text-blue-600 hover:underline flex items-center gap-1">
                    Dashboard <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/></svg>
                </a>
            </div>
            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="form-label">Client ID <span class="text-gray-400 font-normal text-xs">(API username)</span></label>
                    <input type="text" name="hubtel_client_id" value="{{ $pgHubtelClientId }}"
                           class="form-input font-mono text-sm" placeholder="e.g. hbl_xxxxxxxxxxxxxxxx">
                </div>
                <div>
                    <label class="form-label">Client Secret <span class="text-gray-400 font-normal text-xs">(API password)</span></label>
                    <div class="relative">
                        <input :type="showSec.hubtelSecret ? 'text' : 'password'" name="hubtel_client_secret"
                               value="{{ $pgHubtelClientSecret }}"
                               class="form-input pr-10 font-mono text-sm" placeholder="Your Hubtel client secret…">
                        <button type="button" @click="showSec.hubtelSecret=!showSec.hubtelSecret" class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                            <svg x-show="!showSec.hubtelSecret" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                            <svg x-show="showSec.hubtelSecret" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                        </button>
                    </div>
                </div>
                <div>
                    <label class="form-label">Merchant Account Number <span class="text-gray-400 font-normal text-xs">(POS Sales ID)</span></label>
                    <input type="text" name="hubtel_merchant_account" value="{{ $pgHubtelMerchant }}"
                           class="form-input font-mono text-sm" placeholder="e.g. 2017101">
                </div>
                <div class="md:col-span-2 text-xs text-gray-500 bg-amber-50 border border-amber-200 rounded-lg p-3">
                    Every Hubtel payment is confirmed by asking Hubtel's Transaction Status API before it is recorded.
                    Ask Hubtel to whitelist this server's IP address for that API, or payments will stay pending
                    until it can be reached.
                </div>
            </div>
        </div>

        <div class="flex justify-end">
            <button type="submit" class="btn-primary px-6">Save Payment Settings</button>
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
            <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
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

    {{-- ── WhatsApp Business API ── --}}
    <div class="bg-white dark:bg-slate-900 rounded-2xl border border-gray-200 dark:border-slate-700/60 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-100 dark:border-slate-700/60 flex items-center gap-3">
            <div class="w-8 h-8 rounded-xl bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center flex-shrink-0">
                <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347z"/>
                    <path d="M12 0C5.373 0 0 5.373 0 12c0 2.138.563 4.14 1.539 5.875L.055 23.448a.5.5 0 00.612.612l5.618-1.476A11.952 11.952 0 0012 24c6.627 0 12-5.373 12-12S18.627 0 12 0zm0 22c-1.897 0-3.67-.52-5.19-1.427l-.373-.222-3.863 1.015 1.029-3.752-.243-.386A9.953 9.953 0 012 12C2 6.477 6.477 2 12 2s10 4.477 10 10-4.477 10-10 10z"/>
                </svg>
            </div>
            <div>
                <p class="text-sm font-semibold text-gray-900 dark:text-white">WhatsApp Business API</p>
                <p class="text-xs text-gray-400 dark:text-slate-500">Meta Cloud API — send fee reminders, birthday greetings, and bulk notifications via WhatsApp</p>
            </div>
        </div>
        <form action="{{ route('admin.settings.whatsapp') }}" method="POST" class="px-6 py-5 space-y-5"
              @submit.prevent="submitForm($event)">
            @csrf
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-sm font-semibold text-gray-800 dark:text-slate-200">Enable WhatsApp</p>
                    <p class="text-xs text-gray-400 dark:text-slate-500 mt-0.5">Activates WhatsApp sending across the system</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer">
                    <input type="checkbox" name="whatsapp_enabled" value="1" class="sr-only peer"
                           {{ $waEnabled ? 'checked' : '' }}>
                    <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-emerald-500 dark:bg-gray-700 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-600"></div>
                </label>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Phone Number ID</label>
                    <input type="text" name="whatsapp_phone_number_id" value="{{ $waPhoneNumberId }}"
                           placeholder="e.g. 123456789012345"
                           class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500 font-mono">
                    <p class="text-xs text-gray-400 mt-1">Found in Meta Business Suite → WhatsApp → API Setup</p>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Business Account ID</label>
                    <input type="text" name="whatsapp_business_account_id" value="{{ $waBusinessId }}"
                           placeholder="e.g. 987654321098765"
                           class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500 font-mono">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-gray-500 dark:text-slate-400 uppercase tracking-wide mb-1.5">Permanent Access Token</label>
                    <input type="password" name="whatsapp_access_token" value="{{ $waAccessToken }}"
                           placeholder="EAAxxxxxxxxx…"
                           class="w-full text-sm border border-gray-200 dark:border-slate-600 rounded-xl px-3 py-2.5 bg-white dark:bg-slate-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-emerald-500 font-mono">
                    <p class="text-xs text-gray-400 mt-1">Generate a permanent System User token in Meta Business Settings. Never use a temporary token.</p>
                </div>
            </div>
            <div class="flex justify-end">
                <button type="submit"
                        class="text-sm font-semibold bg-emerald-600 hover:bg-emerald-700 text-white px-5 py-2.5 rounded-xl transition-colors">
                    Save WhatsApp Settings
                </button>
            </div>
        </form>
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
