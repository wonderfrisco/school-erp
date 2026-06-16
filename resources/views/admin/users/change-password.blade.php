@extends('layouts.app')
@section('page_title', 'Change Password')

@section('content')
<div class="max-w-md mx-auto mt-8">
    <div class="card p-8">
        <div class="text-center mb-6">
            <div class="w-14 h-14 rounded-full bg-amber-100 dark:bg-amber-500/15 flex items-center justify-center mx-auto mb-3">
                <svg class="w-7 h-7 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
            </div>
            <h1 class="text-xl font-bold text-gray-900 dark:text-white">Set a New Password</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Your administrator has required you to change your password before continuing.</p>
        </div>

        <form method="POST" action="{{ route('admin.password.update') }}" class="space-y-4"
              x-data="{show:false, pwd:'', get strength() {
                  let s=0,p=this.pwd;
                  if(p.length>=8)s++; if(p.length>=12)s++;
                  if(/[A-Z]/.test(p))s++; if(/[a-z]/.test(p))s++;
                  if(/[0-9]/.test(p))s++; if(/[^A-Za-z0-9]/.test(p))s++;
                  return s<=2?{pct:25,color:'bg-red-400',label:'Weak',tc:'text-red-500'}:
                         s<=3?{pct:50,color:'bg-amber-400',label:'Fair',tc:'text-amber-500'}:
                         s<=4?{pct:75,color:'bg-blue-400',label:'Good',tc:'text-blue-500'}:
                              {pct:100,color:'bg-emerald-500',label:'Strong',tc:'text-emerald-600'};
              }}">
            @csrf

            <div>
                <label class="form-label">New Password <span class="text-red-500">*</span></label>
                <div class="relative">
                    <input :type="show ? 'text' : 'password'" name="password"
                           x-model="pwd" required minlength="8"
                           class="form-input w-full pr-10" autofocus
                           placeholder="Minimum 8 characters">
                    <button type="button" @click="show=!show"
                            class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-400 hover:text-gray-600">
                        <svg x-show="!show" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                        <svg x-show="show" x-cloak class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"/></svg>
                    </button>
                </div>
                <div class="mt-2" x-show="pwd.length > 0">
                    <div class="h-1.5 bg-gray-100 dark:bg-gray-700 rounded-full overflow-hidden">
                        <div :style="{width: strength.pct+'%'}" :class="strength.color" class="h-full rounded-full transition-all duration-300"></div>
                    </div>
                    <span x-text="strength.label" :class="strength.tc" class="text-xs mt-0.5 inline-block"></span>
                </div>
                @error('password')<p class="text-xs text-red-500 mt-1">{{ $message }}</p>@enderror
            </div>

            <div>
                <label class="form-label">Confirm New Password <span class="text-red-500">*</span></label>
                <input type="password" name="password_confirmation" required minlength="8"
                       class="form-input w-full" placeholder="Repeat your new password">
            </div>

            <button type="submit" class="btn-primary w-full justify-center">
                Set New Password & Continue →
            </button>
        </form>
    </div>
</div>
@endsection
