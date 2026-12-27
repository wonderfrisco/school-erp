<!DOCTYPE html>
<html lang="en"
      x-data="{
          sidebarOpen: false,
          sidebarCollapsed: JSON.parse(localStorage.getItem('student-sb-collapsed') || 'false'),
          darkMode: localStorage.getItem('student-dark') === 'true',
          isMobile: window.innerWidth < 1024,
          init() {
              window.addEventListener('resize', () => {
                  this.isMobile = window.innerWidth < 1024;
                  if (this.isMobile) this.sidebarOpen = false;
              });
          },
          toggleSidebar() {
              if (this.isMobile) {
                  this.sidebarOpen = !this.sidebarOpen;
              } else {
                  this.sidebarCollapsed = !this.sidebarCollapsed;
                  localStorage.setItem('student-sb-collapsed', this.sidebarCollapsed);
              }
          },
          toggleDark() {
              this.darkMode = !this.darkMode;
              localStorage.setItem('student-dark', this.darkMode);
          }
      }"
      :class="{ 'dark': darkMode }">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#059669">
    <link rel="manifest" href="/manifest.json">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <title>@yield('title', 'Student Portal') — {{ current_school()?->name ?? 'School ERP' }}</title>
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
    <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { darkMode: 'class' }</script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <style>
        [x-cloak]{display:none!important}
        @media (min-width:1024px){
            aside.sb-rail { width:4rem !important; }
        }
        .sb-flyout {
            position:fixed;z-index:9999;
            background:#1e293b;color:#fff;
            font-size:13px;font-weight:500;
            padding:5px 12px;border-radius:8px;
            white-space:nowrap;pointer-events:none;
            box-shadow:0 4px 14px rgba(0,0,0,.22);
        }
    </style>
    @stack('styles')
</head>
<body class="bg-gray-50 dark:bg-slate-950 h-screen overflow-hidden font-sans transition-colors duration-200">

<div class="flex h-screen overflow-hidden">

    {{-- Mobile overlay --}}
    <div x-show="sidebarOpen && isMobile" x-cloak @click="sidebarOpen=false"
         class="fixed inset-0 z-20 bg-black/50 lg:hidden"></div>

    {{-- ── SIDEBAR ─────────────────────────────────────────────────────── --}}
    <aside id="student-sidebar"
           :class="[
               isMobile ? (sidebarOpen ? 'translate-x-0' : '-translate-x-full') : '',
               (sidebarCollapsed && !isMobile) ? 'sb-rail' : ''
           ]"
           class="fixed inset-y-0 left-0 z-30 w-64 bg-white dark:bg-slate-900 border-r border-gray-200 dark:border-slate-700/60 flex flex-col lg:relative lg:translate-x-0 transition-all duration-300 overflow-hidden">

        {{-- Logo --}}
        <div class="p-4 border-b border-gray-200 dark:border-slate-700/60 flex-shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-green-600 flex items-center justify-center text-white font-bold text-base flex-shrink-0">
                    {{ strtoupper(substr(current_school()?->name ?? 'S', 0, 1)) }}
                </div>
                <div x-show="!sidebarCollapsed" x-cloak class="min-w-0">
                    <p class="text-sm font-semibold truncate text-gray-900 dark:text-white">{{ current_school()?->name }}</p>
                    <p class="text-xs text-gray-500 dark:text-slate-400">Student Portal</p>
                </div>
            </div>
        </div>

        @php
            $student = null;
            $portalUser = auth('student_portal')->user();
            if ($portalUser) {
                $student = \App\Models\Student::where('user_id', $portalUser->id)
                    ->with(['class','stream','house'])
                    ->first();
                if ($student) $student->refresh();
            }
        @endphp
        @if($student)
        <div class="px-3 py-2 border-b border-gray-100 dark:border-slate-700/60 flex-shrink-0">
            <div class="flex items-center gap-3 px-2 py-2 bg-green-50 dark:bg-green-900/20 rounded-lg">
                @if($student->passport_photo && file_exists(storage_path('app/public/' . $student->passport_photo)))
                    <img src="{{ asset('storage/' . $student->passport_photo) }}"
                         class="w-8 h-8 rounded-full object-cover object-top flex-shrink-0 border-2 border-green-300 dark:border-green-700"
                         alt="{{ $student->full_name }}" title="{{ $student->full_name }}">
                @else
                    <div class="w-8 h-8 rounded-full bg-green-200 dark:bg-green-800 flex items-center justify-center text-green-700 dark:text-green-300 font-bold text-sm flex-shrink-0"
                         title="{{ $student->full_name }}">
                        {{ strtoupper(substr($student->full_name, 0, 1)) }}
                    </div>
                @endif
                <div x-show="!sidebarCollapsed" x-cloak class="flex-1 min-w-0">
                    <p class="text-xs font-semibold truncate text-gray-900 dark:text-white">{{ $student->full_name }}</p>
                    @if($student->student_id_number)
                    <p class="text-xs text-emerald-600 dark:text-emerald-400 font-mono font-semibold leading-tight">{{ $student->student_id_number }}</p>
                    @else
                    <p class="text-xs text-gray-500 dark:text-slate-400 font-mono leading-tight">{{ $student->index_number }}</p>
                    @endif
                </div>
            </div>
        </div>
        @endif

        {{-- Nav --}}
        <nav class="flex-1 overflow-y-auto py-2 px-2 space-y-0.5">
            @php
                $r = request()->route()?->getName();
                $admitted = isset($student) && $student->admission_status === 'admitted';
            @endphp

            {{-- Dashboard --}}
            <a href="{{ route('student.dashboard') }}" data-flyout="Dashboard"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-colors {{ $r==='student.dashboard' ? 'bg-green-600 text-white' : 'text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800' }}"
               :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                <span x-show="!sidebarCollapsed" x-cloak>Dashboard</span>
            </a>

            @if($admitted)

            <p x-show="!sidebarCollapsed" x-cloak class="pt-3 pb-1 px-3 text-[10px] font-bold text-gray-400 dark:text-slate-500 uppercase tracking-wider">Admission</p>

            <a href="{{ route('student.admission-form') }}" data-flyout="Admission Form"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-colors {{ str_starts_with($r,'student.admission') ? 'bg-green-600 text-white' : 'text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800' }}"
               :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span x-show="!sidebarCollapsed" x-cloak>Admission Form</span>
            </a>

            <a href="{{ route('student.downloads') }}" data-flyout="Downloads"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-colors {{ $r==='student.downloads' ? 'bg-green-600 text-white' : 'text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800' }}"
               :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M3 17V7a2 2 0 012-2h6l2 2h6a2 2 0 012 2v8a2 2 0 01-2 2H5a2 2 0 01-2-2z"/></svg>
                <span x-show="!sidebarCollapsed" x-cloak>Downloads</span>
            </a>

            <p x-show="!sidebarCollapsed" x-cloak class="pt-3 pb-1 px-3 text-[10px] font-bold text-gray-400 dark:text-slate-500 uppercase tracking-wider">Academics</p>

            <a href="{{ route('student.grades') }}" data-flyout="Results &amp; Grades"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-colors {{ $r==='student.grades' ? 'bg-green-600 text-white' : 'text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800' }}"
               :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                <span x-show="!sidebarCollapsed" x-cloak>Results &amp; Grades</span>
            </a>

            <a href="{{ route('student.attendance') }}" data-flyout="Attendance"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-colors {{ $r==='student.attendance' ? 'bg-green-600 text-white' : 'text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800' }}"
               :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <span x-show="!sidebarCollapsed" x-cloak>Attendance</span>
            </a>

            <a href="{{ route('student.lms') }}" data-flyout="LMS"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-colors {{ str_starts_with($r, 'student.lms') ? 'bg-green-600 text-white' : 'text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800' }}"
               :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                <span x-show="!sidebarCollapsed" x-cloak>My Courses</span>
            </a>

            <a href="{{ route('student.timetable') }}" data-flyout="Timetable"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-colors {{ $r==='student.timetable' ? 'bg-green-600 text-white' : 'text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800' }}"
               :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <span x-show="!sidebarCollapsed" x-cloak>Timetable</span>
            </a>

            <a href="{{ route('student.library') }}" data-flyout="Library"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-colors {{ str_starts_with($r, 'student.library') ? 'bg-green-600 text-white' : 'text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800' }}"
               :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                <span x-show="!sidebarCollapsed" x-cloak>Library</span>
            </a>

            <a href="{{ route('student.exeat') }}" data-flyout="Exeat"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-colors {{ str_starts_with($r, 'student.exeat') ? 'bg-green-600 text-white' : 'text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800' }}"
               :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                <span x-show="!sidebarCollapsed" x-cloak>Exeat</span>
            </a>

            <a href="{{ route('student.documents') }}" data-flyout="My Documents"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-colors {{ $r==='student.documents' ? 'bg-green-600 text-white' : 'text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800' }}"
               :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                <span x-show="!sidebarCollapsed" x-cloak>My Documents</span>
            </a>

            <a href="{{ route('student.fees') }}" data-flyout="My Fees"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-colors {{ $r==='student.fees' ? 'bg-green-600 text-white' : 'text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800' }}"
               :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span x-show="!sidebarCollapsed" x-cloak>My Fees</span>
            </a>

            <p x-show="!sidebarCollapsed" x-cloak class="pt-3 pb-1 px-3 text-[10px] font-bold text-gray-400 dark:text-slate-500 uppercase tracking-wider">Personal</p>

            <a href="{{ route('student.planner') }}" data-flyout="My Planner"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-colors {{ str_starts_with($r,'student.planner') ? 'bg-green-600 text-white' : 'text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800' }}"
               :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                <span x-show="!sidebarCollapsed" x-cloak>My Planner</span>
            </a>

            <a href="{{ route('student.mentors') }}" data-flyout="Alumni Mentors"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-colors {{ str_starts_with($r,'student.mentors') ? 'bg-green-600 text-white' : 'text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800' }}"
               :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422A12.083 12.083 0 0121 17.5c-2.67.97-5.53 1.5-9 1.5s-6.33-.53-9-1.5a12.083 12.083 0 012.84-6.922L12 14z"/></svg>
                <span x-show="!sidebarCollapsed" x-cloak>Alumni Mentors</span>
            </a>

            <a href="{{ route('student.opportunities') }}" data-flyout="Opportunities"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-colors {{ str_starts_with($r,'student.opportunities') ? 'bg-green-600 text-white' : 'text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800' }}"
               :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                <span x-show="!sidebarCollapsed" x-cloak>Opportunities</span>
            </a>

            <a href="{{ route('student.tutoring') }}" data-flyout="Peer Tutoring"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-colors {{ str_starts_with($r,'student.tutoring') ? 'bg-green-600 text-white' : 'text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800' }}"
               :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                <span x-show="!sidebarCollapsed" x-cloak>Peer Tutoring</span>
            </a>

            <p x-show="!sidebarCollapsed" x-cloak class="pt-3 pb-1 px-3 text-[10px] font-bold text-gray-400 dark:text-slate-500 uppercase tracking-wider">School Life</p>

            <a href="{{ route('student.events') }}" data-flyout="Events"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-colors {{ $r==='student.events' ? 'bg-green-600 text-white' : 'text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800' }}"
               :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <span x-show="!sidebarCollapsed" x-cloak>Events</span>
            </a>

            <a href="{{ route('student.voting.index') }}" data-flyout="Elections"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-colors {{ str_starts_with($r,'student.voting') ? 'bg-green-600 text-white' : 'text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800' }}"
               :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>
                <span x-show="!sidebarCollapsed" x-cloak>Elections</span>
            </a>

            <p x-show="!sidebarCollapsed" x-cloak class="pt-3 pb-1 px-3 text-[10px] font-bold text-gray-400 dark:text-slate-500 uppercase tracking-wider">Account</p>

            <a href="{{ route('student.notifications') }}" data-flyout="Notifications"
               class="relative flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-colors {{ $r==='student.notifications' ? 'bg-green-600 text-white' : 'text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800' }}"
               :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                @php try { $unread = $student->user?->unreadNotifications()->count() ?? 0; } catch(\Throwable $e) { $unread = 0; } @endphp
                <span x-show="!sidebarCollapsed" x-cloak class="flex items-center gap-2">
                    Notifications
                    @if($unread > 0)<span class="bg-red-500 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full leading-none">{{ $unread }}</span>@endif
                </span>
                @if($unread > 0)
                <span x-show="sidebarCollapsed" x-cloak
                      class="absolute top-1.5 right-2 w-2 h-2 bg-red-500 rounded-full"></span>
                @endif
            </a>

            <a href="{{ route('student.profile') }}" data-flyout="My Profile"
               class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium transition-colors {{ $r==='student.profile' ? 'bg-green-600 text-white' : 'text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800' }}"
               :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                <span x-show="!sidebarCollapsed" x-cloak>My Profile</span>
            </a>

            @endif {{-- end admitted --}}
        </nav>

        {{-- Bottom: logout --}}
        <div class="p-3 border-t border-gray-200 dark:border-slate-700/60 flex-shrink-0 space-y-1">
            {{-- Logout --}}
            <form method="POST" action="{{ route('student.logout') }}">
                @csrf
                <button type="submit" data-flyout="Sign Out"
                        class="flex items-center gap-3 w-full px-3 py-2 text-sm text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/30 rounded-xl transition-colors"
                        :class="sidebarCollapsed ? 'justify-center' : ''">
                    <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                    <span x-show="!sidebarCollapsed" x-cloak>Sign Out</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- ── MAIN CONTENT ────────────────────────────────────────────────── --}}
    <div class="flex-1 flex flex-col overflow-hidden">
        <header class="bg-white dark:bg-slate-900 border-b border-gray-200 dark:border-slate-700/60 px-4 py-3 flex items-center justify-between">
            <button @click="toggleSidebar()"
                    class="p-1.5 rounded-lg text-gray-500 dark:text-slate-400 hover:text-gray-700 dark:hover:text-white hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>

            <h1 class="text-base font-semibold text-gray-900 dark:text-white">@yield('page_title', 'Dashboard')</h1>

            <div class="flex items-center gap-1">
                {{-- Dark toggle --}}
                <button @click="toggleDark()"
                        class="p-1.5 rounded-lg text-gray-500 dark:text-slate-400 hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors">
                    <svg x-show="!darkMode" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
                    </svg>
                    <svg x-show="darkMode" x-cloak class="w-5 h-5 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707M17.657 17.657l-.707-.707M6.343 6.343l-.707-.707M12 8a4 4 0 100 8 4 4 0 000-8z"/>
                    </svg>
                </button>

                {{-- Notification Bell --}}
                @php
                    try {
                        $bellUnread = 0;
                        if ($student) {
                            $readIds = \DB::table('student_notification_reads')
                                ->where('student_id', $student->id)
                                ->pluck('announcement_id');
                            $bellUnread = \App\Models\Announcement::where('school_id', $student->school_id)
                                ->whereIn('audience', ['all','students'])
                                ->where('published_at', '<=', now())
                                ->where(fn($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                                ->whereNotIn('id', $readIds)
                                ->count();
                        }
                    } catch(\Throwable $e) {
                        $bellUnread = 0;
                    }
                @endphp
                <a href="{{ route('student.notifications') }}"
                   class="relative flex items-center justify-center w-9 h-9 rounded-xl hover:bg-gray-100 dark:hover:bg-slate-800 transition-colors group">
                    <svg class="w-5 h-5 text-gray-500 dark:text-slate-400 group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                    </svg>
                    @if($bellUnread > 0)
                    <span class="absolute -top-0.5 -right-0.5 flex items-center justify-center min-w-[18px] h-[18px] px-1 bg-red-500 text-white text-[10px] font-bold rounded-full leading-none">
                        {{ $bellUnread > 99 ? '99+' : $bellUnread }}
                    </span>
                    @endif
                </a>
            </div>
        </header>

        <main class="flex-1 overflow-y-auto p-4 md:p-6">
            @if(session('success'))
            <div x-data="{show:true}" x-show="show" x-init="setTimeout(()=>show=false,5000)"
                 class="mb-4 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-700/50 rounded-xl p-3 flex items-center gap-3">
                <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                <p class="text-sm text-green-700 dark:text-green-300">{{ session('success') }}</p>
            </div>
            @endif
            @if($errors->any())
            <div class="mb-4 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-700/50 rounded-xl p-3">
                @foreach($errors->all() as $e)<p class="text-sm text-red-700 dark:text-red-300">{{ $e }}</p>@endforeach
            </div>
            @endif
            @yield('content')
        </main>

        <div class="px-4 py-3 border-t border-gray-100 dark:border-slate-700/60 flex-shrink-0 text-center">
            <p class="text-xs text-gray-400 dark:text-slate-500">Powered by <span class="font-semibold"><span style="color:#1B75BC">Wonda</span><span style="color:#F5821F">Tek</span></span></p>
        </div>
    </div>
</div>

<script>
(function () {
    var tip = null, timer = null;
    function isRail() {
        return document.getElementById('student-sidebar')?.classList.contains('sb-rail');
    }
    function show(el) {
        clearTimeout(timer);
        if (tip) { tip.remove(); tip = null; }
        if (!isRail()) return;
        var label = el.getAttribute('data-flyout');
        if (!label) return;
        var rect = el.getBoundingClientRect();
        tip = document.createElement('div');
        tip.className = 'sb-flyout';
        tip.textContent = label;
        tip.style.top  = (rect.top + rect.height / 2 - 14) + 'px';
        tip.style.left = '72px';
        document.body.appendChild(tip);
    }
    function hide() {
        timer = setTimeout(function () {
            if (tip) { tip.remove(); tip = null; }
        }, 80);
    }
    document.addEventListener('mouseover', function (e) {
        var item = e.target.closest('[data-flyout]');
        if (item) { show(item); }
        else if (!e.target.closest('.sb-flyout')) { hide(); }
    });
    document.addEventListener('mouseleave', hide);
})();
</script>
@stack('scripts')
<script>if('serviceWorker' in navigator) navigator.serviceWorker.register('/sw.js').catch(()=>{});</script>
</body>
</html>
