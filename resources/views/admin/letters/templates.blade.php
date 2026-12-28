@extends('layouts.app')
@section('page_title', 'Response templates')

@section('breadcrumb')
    <a href="{{ route('admin.letters.index') }}" class="hover:text-primary-600">Letters</a>
    <span class="mx-2">/</span><span>Templates</span>
@endsection

@include('admin.letters._styles')

@php
    $catColors = ['complaint'=>'#e11d48','inquiry'=>'#0284c7','request'=>'#7c3aed','notification'=>'#0891b2','disciplinary'=>'#ea580c','financial'=>'#059669','academic'=>'#2563eb','administrative'=>'#64748b','other'=>'#94a3b8'];
    $types     = ['incoming' => 'Incoming', 'outgoing' => 'Outgoing', 'internal' => 'Internal'];

    // Re-open the editor with the submitted values after a validation error
    $oldEditor = old('_editing');
    $oldForm   = $oldEditor === null ? null : [
        'id'       => $oldEditor === 'new' ? null : (int) $oldEditor,
        'name'     => (string) old('name', ''),
        'category' => (string) old('letter_category', ''),
        'type'     => (string) old('letter_type', ''),
        'body'     => (string) old('body', ''),
        'active'   => (bool) old('is_active', true),
    ];
@endphp

@push('styles')
<style>
.lt-work{display:grid;grid-template-columns:minmax(300px,380px) minmax(0,1fr);gap:16px;align-items:start}
@media (max-width:1100px){.lt-work{grid-template-columns:1fr}}
.lt-list{overflow:clip}
.lt-items{max-height:calc(100vh - 290px);min-height:240px;overflow-y:auto}
@media (max-width:1100px){.lt-items{max-height:none}}
.lt-item{display:block;width:100%;text-align:left;padding:13px 14px 12px;border:0;border-bottom:1px solid var(--lx-border-soft);background:transparent;color:inherit;position:relative;transition:background .12s}
.lt-item:hover{background:var(--lx-surface-2)}
.lt-item.is-on{background:var(--lx-accent-soft)}
.lt-item.is-on::before{content:"";position:absolute;left:0;top:10px;bottom:10px;width:3px;border-radius:0 3px 3px 0;background:var(--lx-accent)}
.lt-item.is-off .lt-name{color:var(--lx-muted)}
.lt-top{display:flex;align-items:center;gap:8px}
.lt-name{font-weight:700;font-size:13.5px;flex:1;min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.lt-snip{font-size:12.5px;color:var(--lx-muted);line-height:1.5;margin:4px 0 7px;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.lt-meta{display:flex;flex-wrap:wrap;align-items:center;gap:6px;font-size:11.5px;color:var(--lx-faint)}
.lt-badge{display:inline-flex;align-items:center;gap:5px;height:20px;padding:0 8px;border-radius:99px;font-size:11px;font-weight:650;background:var(--lx-surface-3);color:var(--lx-sub)}
.lt-badge .lx-dot{width:6px;height:6px}
.lt-badge.off{background:transparent;border:1px dashed var(--lx-border);color:var(--lx-faint)}
.lt-ed-head{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding:16px 20px;border-bottom:1px solid var(--lx-border-soft)}
.lt-ed-title{font-size:16px;font-weight:800;letter-spacing:-.01em;display:flex;align-items:center;gap:8px}
.lt-dirty{font-size:11px;font-weight:700;color:var(--lx-amber);background:var(--lx-amber-soft);padding:2px 8px;border-radius:99px}
.lt-ed-body{padding:18px 20px;display:grid;gap:16px}
.lt-scope{display:flex;flex-wrap:wrap;gap:6px}
.lt-bar{display:flex;flex-wrap:wrap;align-items:center;gap:6px;padding:8px 10px;border-bottom:1px solid var(--lx-border-soft);background:var(--lx-surface-2)}
.lt-ph-btn{display:inline-flex;align-items:center;gap:4px;height:26px;padding:0 9px;border-radius:7px;border:1px solid var(--lx-border);background:var(--lx-surface);font-size:11.5px;font-weight:650;color:var(--lx-sub);font-family:ui-monospace,SFMono-Regular,Menlo,monospace!important}
.lt-ph-btn:hover{border-color:var(--lx-accent);color:var(--lx-accent)}
.lt-ph-btn.is-used{background:var(--lx-accent-soft);border-color:color-mix(in srgb,var(--lx-accent) 35%,var(--lx-border));color:var(--lx-accent)}
.lt-panes{display:grid;grid-template-columns:1fr}
.lt-panes.split{grid-template-columns:1fr 1fr}
.lt-panes.split .lt-pane+.lt-pane{border-left:1px solid var(--lx-border-soft)}
@media (max-width:760px){.lt-panes.split{grid-template-columns:1fr}.lt-panes.split .lt-pane+.lt-pane{border-left:0;border-top:1px solid var(--lx-border-soft)}}
.lt-pane textarea{display:block;width:100%;min-height:340px;height:100%;padding:14px 16px;border:0;outline:none;resize:vertical;background:transparent;color:var(--lx-text);font-size:13.5px;line-height:1.75;font-family:ui-monospace,SFMono-Regular,Menlo,Consolas,monospace}
.lt-paper-wrap{padding:16px;background:var(--lx-surface-3);min-height:340px}
.lt-paper{background:#fff;color:#1f2937;border-radius:6px;box-shadow:0 1px 3px rgba(0,0,0,.12);padding:22px 26px;font-family:Georgia,'Times New Roman',serif;font-size:13px;line-height:1.65;max-width:620px;margin:0 auto}
.lt-paper-hd{border-bottom:2px solid #1e3a8a;padding-bottom:8px;margin-bottom:14px;text-align:center}
.lt-paper-hd b{display:block;font-size:14px;letter-spacing:.04em;text-transform:uppercase;color:#1e3a8a}
.lt-paper-hd span{font-size:11px;color:#6b7280}
.lt-paper-meta{display:flex;justify-content:space-between;font-size:11.5px;color:#4b5563;margin-bottom:12px}
.lt-paper p{margin:0 0 10px}
.lt-paper .lt-re{font-weight:700;text-decoration:underline;text-transform:uppercase;font-size:12px}
.lt-paper .lt-sign{margin-top:18px;color:#4b5563}
.lt-paper mark{background:#ecfdf5;color:#047857;border-radius:3px;padding:0 2px;border-bottom:1px dashed #34d399}
.lt-paper mark.bad{background:#fef2f2;color:#b91c1c;border-bottom-color:#f87171}
.lt-paper-empty{color:#9ca3af;font-style:italic}
.lt-stats{display:flex;flex-wrap:wrap;align-items:center;gap:12px;padding:8px 12px;border-top:1px solid var(--lx-border-soft);font-size:11.5px;color:var(--lx-muted)}
.lt-stats .is-near{color:var(--lx-amber);font-weight:700}
.lt-checks{display:grid;gap:6px}
.lt-check{display:flex;gap:9px;align-items:flex-start;font-size:12.5px;line-height:1.45;padding:9px 11px;border-radius:10px;background:var(--lx-surface-2);color:var(--lx-sub)}
.lt-check svg{width:15px;height:15px;flex-shrink:0;margin-top:1px}
.lt-check.warn{background:var(--lx-amber-soft);color:var(--lx-amber)}
.lt-check.ok{background:var(--lx-green-soft);color:var(--lx-green)}
.lt-check code{font-size:11.5px;font-family:ui-monospace,monospace;background:rgba(127,127,127,.12);padding:0 4px;border-radius:4px}
.lt-toggle{display:flex;align-items:center;gap:12px;padding:12px;border-radius:12px;border:1px solid var(--lx-border);cursor:pointer;user-select:none}
.lt-toggle.is-on{border-color:color-mix(in srgb,var(--lx-green) 40%,var(--lx-border));background:var(--lx-green-soft)}
.lt-track{width:36px;height:20px;border-radius:99px;background:var(--lx-border);position:relative;flex-shrink:0;transition:background .15s}
.lt-track::after{content:"";position:absolute;top:2px;left:2px;width:16px;height:16px;border-radius:99px;background:#fff;box-shadow:0 1px 2px rgba(0,0,0,.25);transition:transform .15s}
.lt-toggle.is-on .lt-track{background:var(--lx-green)}
.lt-toggle.is-on .lt-track::after{transform:translateX(16px)}
.lt-toggle b{display:block;font-size:13px}
.lt-toggle span{display:block;font-size:11.5px;color:var(--lx-muted)}
.lt-ed-foot{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;padding:14px 20px;border-top:1px solid var(--lx-border-soft);background:var(--lx-surface-2);border-radius:0 0 16px 16px}
.lt-err{font-size:11.5px;color:var(--lx-red);margin-top:5px}
.lt-starters{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
@media (max-width:640px){.lt-starters{grid-template-columns:1fr}}
.lt-starter{text-align:left;padding:13px 14px;border-radius:12px;border:1px solid var(--lx-border);background:var(--lx-surface);color:inherit;transition:all .12s}
.lt-starter:hover{border-color:var(--lx-accent);box-shadow:0 0 0 3px var(--lx-accent-soft);transform:translateY(-1px)}
.lt-starter b{display:block;font-size:13.5px;margin-bottom:3px}
.lt-starter p{font-size:12px;color:var(--lx-muted);line-height:1.45;margin:0 0 8px;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
.lt-modal{position:fixed;inset:0;z-index:62;display:flex;align-items:flex-start;justify-content:center;padding:6vh 16px;overflow-y:auto}
.lt-modal-card{width:min(760px,100%);background:var(--lx-surface);border:1px solid var(--lx-border);border-radius:18px;box-shadow:var(--lx-shadow-lg)}
.lt-howto{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px;padding:14px}
@media (max-width:760px){.lt-howto{grid-template-columns:1fr}}
.lt-howto div{font-size:12px;color:var(--lx-muted);line-height:1.5}
.lt-howto b{display:block;color:var(--lx-text);font-size:12.5px;margin-bottom:2px}
</style>
@endpush

@section('content')
<div class="lx" x-data="tplDesk()"
     @keydown.window.ctrl.s.prevent="save()" @keydown.window.meta.s.prevent="save()"
     @keydown.window="hotkey($event)">

    <a href="{{ route('admin.letters.index') }}" class="lx-back">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/></svg>
        Correspondence desk
    </a>

    <header class="lx-head" style="margin-bottom:16px">
        <div>
            <div class="lx-eyebrow">Correspondence desk</div>
            <h1 class="lx-title">Response templates</h1>
            <div class="lx-summary">
                <span x-text="summary()"></span>
                <span>· offered in the reply composer of every matching letter</span>
            </div>
        </div>
        <div class="lx-actions">
            <button type="button" class="lx-btn" @click="starters = true">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z"/></svg>
                Starter library
            </button>
            <button type="button" class="lx-btn lx-btn-primary" @click="newTemplate()">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg>
                New template <span class="lx-kbd" style="margin-left:2px">N</span>
            </button>
        </div>
    </header>

    @if($errors->any())
    <div class="lx-errbox" role="alert">
        <strong>The template was not saved — please fix {{ $errors->count() === 1 ? 'this' : 'these' }}:</strong>
        <ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
    @endif

    <div class="lt-work">

        {{-- ═══ LIST ═══ --}}
        <section class="lx-card lt-list">
            <div class="lx-tools">
                <div class="lx-search">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M20 20l-3.5-3.5"/></svg>
                    <input x-ref="search" type="search" x-model="q" placeholder="Search templates…" aria-label="Search templates">
                    <span class="lx-kbd">/</span>
                </div>
                <div class="lx-seg" role="tablist" aria-label="Filter by status">
                    <button type="button" :class="show === 'all' && 'is-on'" @click="show = 'all'">All <span x-text="items.length"></span></button>
                    <button type="button" :class="show === 'active' && 'is-on'" @click="show = 'active'">Active</button>
                    <button type="button" :class="show === 'off' && 'is-on'" @click="show = 'off'">Off</button>
                </div>
                <select class="lx-select" :class="cat && 'is-set'" x-model="cat" aria-label="Filter by category" style="flex:1 1 140px">
                    <option value="">Any category</option>
                    <option value="__all">For all categories</option>
                    @foreach($categories as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach
                </select>
            </div>

            <div class="lt-items">
                <template x-for="t in filtered" :key="t.id">
                    <button type="button" class="lt-item" :class="{ 'is-on': f.id === t.id, 'is-off': !t.active }" @click="open(t)">
                        <div class="lt-top">
                            <span class="lt-name" x-text="t.name"></span>
                            <span class="lt-badge off" x-show="!t.active">Off</span>
                        </div>
                        <div class="lt-snip" x-text="t.body.replace(/\s+/g, ' ')"></div>
                        <div class="lt-meta">
                            <span class="lt-badge">
                                <span class="lx-dot" :style="`background:${catColor(t.category)}`"></span>
                                <span x-text="t.category ? (categories[t.category] || t.category) : 'All categories'"></span>
                            </span>
                            <span class="lt-badge" x-show="t.type" x-text="types[t.type]"></span>
                            <span x-text="(t.by ? t.by + ' · ' : '') + (t.updated || '')"></span>
                        </div>
                    </button>
                </template>

                <div class="lx-empty" x-show="!items.length" style="padding:48px 20px">
                    <div style="font-weight:700;color:var(--lx-text);margin-bottom:4px">No templates yet</div>
                    <p style="font-size:12.5px;margin:0 0 14px">Templates turn a five-minute reply into one click.<br>Start from a ready-made one and adjust it.</p>
                    <button type="button" class="lx-btn lx-btn-primary" @click="starters = true">Browse starters</button>
                </div>
                <div class="lx-empty" x-show="items.length && !filtered.length" style="padding:40px 20px">
                    <div style="font-weight:700;color:var(--lx-text);margin-bottom:4px">Nothing matches</div>
                    <button type="button" class="lx-linkbtn" @click="q = ''; show = 'all'; cat = ''">Clear filters</button>
                </div>
            </div>
        </section>

        {{-- ═══ EDITOR ═══ --}}
        <section class="lx-card">
            <form x-ref="form" method="POST" :action="f.id ? current()?.updateUrl : @js(route('admin.letters.templates.store'))" @submit.prevent="save()" novalidate>
                @csrf
                <template x-if="f.id"><input type="hidden" name="_method" value="PUT"></template>
                <input type="hidden" name="_editing" :value="f.id || 'new'">
                <input type="hidden" name="letter_category" :value="f.category">
                <input type="hidden" name="letter_type" :value="f.type">
                <input type="hidden" name="is_active" :value="f.active ? 1 : 0">

                <div class="lt-ed-head">
                    <div class="lt-ed-title">
                        <span x-text="f.id ? 'Edit template' : (f.fromStarter ? 'New from starter' : 'New template')"></span>
                        <span class="lt-dirty" x-show="dirty()">Unsaved</span>
                    </div>
                    <div class="lx-actions" x-show="f.id">
                        <button type="button" class="lx-btn lx-btn-sm" @click="duplicate()" title="Copy into a new template">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 00-2-2H6a2 2 0 00-2 2v8a2 2 0 002 2h2"/></svg>
                            Duplicate
                        </button>
                        <button type="button" class="lx-btn lx-btn-sm" @click="toggleSaved()" x-text="current()?.active ? 'Deactivate' : 'Activate'"></button>
                        <button type="button" class="lx-btn lx-btn-sm" style="color:var(--lx-red)" @click="remove()">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6M14 11v6M5 7l1 12a2 2 0 002 2h8a2 2 0 002-2l1-12M9 7V4h6v3"/></svg>
                            Delete
                        </button>
                    </div>
                </div>

                <div class="lt-ed-body">
                    <div>
                        <label class="lx-label" for="tpl-name">Template name <small x-text="f.name.length + '/100'"></small></label>
                        <input id="tpl-name" x-ref="name" type="text" name="name" x-model="f.name" maxlength="100" class="lx-input" :class="err.name && 'is-err'"
                               placeholder="e.g. Transfer request — approved">
                        <div class="lt-err" x-show="err.name" x-text="err.name"></div>
                    </div>

                    <div>
                        <div class="lx-label">Offer it for <small>leave on “Any” to offer it on every letter</small></div>
                        <div class="lt-scope" style="margin-bottom:8px">
                            <button type="button" class="lx-cchip" :class="!f.category && 'is-on'" @click="f.category = ''">Any category</button>
                            @foreach($categories as $v => $l)
                            <button type="button" class="lx-cchip" :class="f.category === @js($v) && 'is-on'" @click="f.category = @js($v)">
                                <span class="lx-dot" style="background:{{ $catColors[$v] ?? '#94a3b8' }}"></span>{{ $l }}
                            </button>
                            @endforeach
                        </div>
                        <div class="lx-seg" aria-label="Letter type">
                            <button type="button" :class="!f.type && 'is-on'" @click="f.type = ''">Any type</button>
                            @foreach($types as $v => $l)
                            <button type="button" :class="f.type === @js($v) && 'is-on'" @click="f.type = @js($v)">{{ $l }}</button>
                            @endforeach
                        </div>
                    </div>

                    <div>
                        <div class="lx-label">
                            <span>Reply text</span>
                            <div class="lx-seg" style="padding:2px">
                                <button type="button" style="height:26px" :class="mode === 'write' && 'is-on'" @click="mode = 'write'">Write</button>
                                <button type="button" style="height:26px" :class="mode === 'split' && 'is-on'" @click="mode = 'split'">Side by side</button>
                                <button type="button" style="height:26px" :class="mode === 'preview' && 'is-on'" @click="mode = 'preview'">Preview</button>
                            </div>
                        </div>
                        <div class="lx-editor" :style="err.body && 'border-color:var(--lx-red)'">
                            <div class="lt-bar">
                                <span style="font-size:11.5px;font-weight:650;color:var(--lx-muted);margin-right:2px">Insert</span>
                                <template x-for="(label, key) in placeholders" :key="key">
                                    <button type="button" class="lt-ph-btn" :class="used().includes(key) && 'is-used'" :title="label" @click="insert(key)" x-text="key"></button>
                                </template>
                            </div>
                            <div class="lt-panes" :class="mode === 'split' && 'split'">
                                <div class="lt-pane" x-show="mode !== 'preview'">
                                    <textarea x-ref="body" name="body" x-model="f.body" maxlength="10000" spellcheck="true"
                                              placeholder="Write the reply body. Click a placeholder above to drop in the sender's name, the reference and so on."></textarea>
                                </div>
                                <div class="lt-pane lt-paper-wrap" x-show="mode !== 'write'">
                                    <div class="lt-paper">
                                        <div class="lt-paper-hd"><b x-text="sample.school_name"></b><span x-text="[sample.school_address, sample.school_phone].filter(Boolean).join(' · ')"></span></div>
                                        <div class="lt-paper-meta"><span>Our ref: <span x-text="sample.reference"></span></span><span x-text="sample.today"></span></div>
                                        <div x-html="previewHtml()"></div>
                                        <div class="lt-sign">Yours faithfully,<br><br>…………………………<br>Headmaster</div>
                                    </div>
                                    <p style="font-size:11px;color:var(--lx-muted);text-align:center;margin:10px 0 0">
                                        @if($sampleFrom)Filled in with letter {{ $sampleFrom }}.@else Filled in with sample details.@endif
                                        Letterhead, greeting and signature come from the reply PDF.
                                    </p>
                                </div>
                            </div>
                            <div class="lt-stats">
                                <span x-text="words() + ' words'"></span>
                                <span :class="f.body.length > 9000 && 'is-near'" x-text="f.body.length.toLocaleString() + ' / 10,000 characters'"></span>
                                <span x-text="used().length ? used().length + ' placeholder' + (used().length === 1 ? '' : 's') : 'No placeholders yet'"></span>
                            </div>
                        </div>
                        <div class="lt-err" x-show="err.body" x-text="err.body"></div>
                    </div>

                    <div class="lt-checks" x-show="f.body.trim()">
                        <template x-for="c in checks()" :key="c.text">
                            <div class="lt-check" :class="c.tone">
                                <svg x-show="c.tone === 'warn'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.3 3.9L1.8 18a2 2 0 001.7 3h17a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z"/></svg>
                                <svg x-show="c.tone === 'ok'" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                <svg x-show="!c.tone" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 11v5M12 8h.01"/></svg>
                                <span x-html="c.text"></span>
                            </div>
                        </template>
                    </div>

                    <div class="lt-toggle" :class="f.active && 'is-on'" @click="f.active = !f.active" role="switch" :aria-checked="f.active" tabindex="0" @keydown.space.prevent="f.active = !f.active">
                        <span class="lt-track"></span>
                        <div>
                            <b x-text="f.active ? 'Active' : 'Inactive'"></b>
                            <span x-text="f.active ? 'Shown in the Insert template menu on matching letters.' : 'Kept here, but hidden from the reply composer.'"></span>
                        </div>
                    </div>
                </div>

                <div class="lt-ed-foot">
                    <span style="font-size:12px;color:var(--lx-muted)" x-text="f.id ? ('Last saved ' + (current()?.updated || '')) : 'Ctrl + S to save'"></span>
                    <div class="lx-actions">
                        <button type="button" class="lx-btn" x-show="dirty()" @click="discard()">Discard changes</button>
                        <button type="submit" class="lx-btn lx-btn-primary" :disabled="saving || (f.id && !dirty())" :style="(f.id && !dirty()) && 'opacity:.5;cursor:default'">
                            <span x-text="saving ? 'Saving…' : (f.id ? 'Save changes' : 'Create template')"></span>
                        </button>
                    </div>
                </div>
            </form>
        </section>
    </div>

    <div class="lx-card" style="margin-top:16px">
        <div class="lt-howto">
            <div><b>1 · Write once</b>Keep it to the reply body. The PDF adds the letterhead, “Dear …”, the closing and the signature.</div>
            <div><b>2 · Placeholders fill themselves</b>Sender name, reference, subject and dates are filled in from the letter you are answering.</div>
            <div><b>3 · Use it on a letter</b>Open a letter, go to the Response tab and pick it from <em>Insert template…</em>. Edit before you send.</div>
        </div>
    </div>

    {{-- Hidden forms for list actions --}}
    <form x-ref="toggleForm" method="POST" class="hidden">
        @csrf @method('PUT')
        <input type="hidden" name="_toggle" value="1">
        <input type="hidden" name="name"><input type="hidden" name="letter_category"><input type="hidden" name="letter_type">
        <input type="hidden" name="body"><input type="hidden" name="is_active">
    </form>
    <form x-ref="deleteForm" method="POST" class="hidden">@csrf @method('DELETE')</form>

    {{-- ═══ STARTER LIBRARY ═══ --}}
    <div x-show="starters" x-cloak>
        <div class="lx-scrim" @click="starters = false"></div>
        <div class="lt-modal" @click.self="starters = false">
            <div class="lt-modal-card" role="dialog" aria-label="Starter templates">
                <div class="lt-ed-head">
                    <div>
                        <div class="lt-ed-title">Starter library</div>
                        <div style="font-size:12.5px;color:var(--lx-muted)">Pick one to open it in the editor. Nothing is saved until you click Create.</div>
                    </div>
                    <button type="button" class="lx-icon-btn" @click="starters = false" aria-label="Close">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                    </button>
                </div>
                <div style="padding:16px 20px 20px" class="lt-starters">
                    <template x-for="s in starterList" :key="s.name">
                        <button type="button" class="lt-starter" @click="useStarter(s)">
                            <b x-text="s.name"></b>
                            <p x-text="fill(s.body).replace(/\s+/g, ' ')"></p>
                            <span class="lt-badge">
                                <span class="lx-dot" :style="`background:${catColor(s.category)}`"></span>
                                <span x-text="s.category ? categories[s.category] : 'All categories'"></span>
                            </span>
                            <span class="lt-badge" x-show="exists(s.name)" style="margin-left:4px">Already added</span>
                        </button>
                    </template>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function tplDesk() {
    // Built in two halves so Blade does not treat them as echo tags
    const O = '{' + '{', C = '}' + '}';
    const TOKEN = /\{\{\s*([a-z_]+)\s*\}\}/gi;
    const tok = k => O + k + C;
    const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const blank = () => ({ id: null, name: '', category: '', type: '', body: '', active: true, fromStarter: false });
    const pick = t => ({ id: t.id, name: t.name, category: t.category || '', type: t.type || '', body: t.body, active: !!t.active, fromStarter: false });
    const sig = f => JSON.stringify([f.name, f.category, f.type, f.body, !!f.active]);
    const S = b => b.replace(/\[\[(\w+)\]\]/g, (m, k) => tok(k));

    return {
        items: @json($templatesJson),
        categories: @json($categories),
        types: @json($types),
        placeholders: @json($placeholders),
        sample: @json($sample),
        catColors: @json($catColors),
        q: '', show: 'all', cat: '',
        f: blank(), snap: sig(blank()), err: {}, mode: 'split', saving: false, starters: false,

        starterList: [
            { name: 'Acknowledgement of receipt', category: '', body: S("We acknowledge receipt of your letter dated [[date]] (Ref: [[reference]]) on the subject \"[[subject]]\".\n\nYour letter has been received and is under review by the relevant office. We will get back to you within five (5) working days.\n\nFor any enquiries, kindly call [[school_phone]] and quote the reference above.") },
            { name: 'Request approved', category: 'request', body: S("With reference to your letter dated [[date]] (Ref: [[reference]]) concerning \"[[subject]]\", we are pleased to inform you that your request has been reviewed and approved.\n\nPlease proceed accordingly and contact the school office should you require further assistance.") },
            { name: 'Request declined', category: 'request', body: S("With reference to your letter dated [[date]] (Ref: [[reference]]) concerning \"[[subject]]\", we regret to inform you that after careful consideration we are unable to approve your request at this time.\n\nWe appreciate your understanding. You are welcome to resubmit with supporting documents or to visit the school office to discuss other options.") },
            { name: 'Complaint — response', category: 'complaint', body: S("Thank you for bringing your concern dated [[date]] (Ref: [[reference]]) to our attention. We take every complaint seriously.\n\nThe matter has been investigated and the following steps have been taken:\n\n1. \n2. \n\nWe trust this resolves the issue. Should you remain dissatisfied, kindly contact the Headmaster's office on [[school_phone]].") },
            { name: 'Enquiry — answer', category: 'inquiry', body: S("Thank you for your enquiry dated [[date]] (Ref: [[reference]]) regarding \"[[subject]]\".\n\nIn response, please note the following:\n\n\n\nWe hope this information is helpful. Do not hesitate to contact us for any further clarification.") },
            { name: 'More information needed', category: '', body: S("Thank you for your letter dated [[date]] (Ref: [[reference]]). In order to process your request, we require the following additional information or documents:\n\n1. \n2. \n\nKindly submit these to the school office at your earliest convenience, quoting the reference above.") },
            { name: 'Fees — payment arrangement', category: 'financial', body: S("With reference to your letter dated [[date]] (Ref: [[reference]]) on the payment of fees, the school has agreed to the following arrangement:\n\n\n\nKindly ensure that payments are made on or before the agreed dates and that receipts are presented to the accounts office.") },
            { name: 'Forwarded to department', category: '', body: S("This is to inform you that your letter dated [[date]] (Ref: [[reference]]) has been forwarded to the appropriate department for the necessary action.\n\nYou will be contacted with a response in due course.") },
        ],

        init() {
            const old = @json($oldForm);
            const openId = Number(new URLSearchParams(location.search).get('open')) || null;
            if (old) {
                this.f = { ...blank(), ...old };
                const saved = old.id && this.items.find(i => i.id === old.id);
                this.snap = saved ? sig(pick(saved)) : sig(blank());
            } else if (openId && this.items.find(i => i.id === openId)) {
                this.open(this.items.find(i => i.id === openId), true);
            } else if (this.items.length) {
                this.open(this.items[0], true);
            }
            try { const m = localStorage.getItem('lx_tpl_mode'); if (m) this.mode = m; } catch (e) {}
            if (window.innerWidth < 760 && this.mode === 'split') this.mode = 'write';
            this.$watch('mode', m => { try { localStorage.setItem('lx_tpl_mode', m); } catch (e) {} });
            window.addEventListener('beforeunload', e => { if (this.dirty() && !this.saving) { e.preventDefault(); e.returnValue = ''; } });
        },

        get filtered() {
            const q = this.q.trim().toLowerCase();
            return this.items.filter(t =>
                (this.show === 'all' || (this.show === 'active') === t.active) &&
                (!this.cat || (this.cat === '__all' ? !t.category : t.category === this.cat)) &&
                (!q || (t.name + ' ' + t.body + ' ' + (this.categories[t.category] || '')).toLowerCase().includes(q))
            );
        },
        summary() {
            const n = this.items.length, a = this.items.filter(t => t.active).length;
            if (!n) return 'No templates yet';
            return `${n} template${n === 1 ? '' : 's'} · ${a} active`;
        },
        catColor(c) { return this.catColors[c] || 'var(--lx-faint)'; },
        current() { return this.items.find(i => i.id === this.f.id); },
        dirty() { return sig(this.f) !== this.snap; },
        exists(name) { return this.items.some(i => i.name.toLowerCase() === name.toLowerCase()); },

        async confirmLeave() {
            if (!this.dirty()) return true;
            return window._showModal
                ? await window._showModal({ title: 'Discard unsaved changes?', text: 'Your edits to this template have not been saved.', confirmText: 'Discard' })
                : confirm('Discard unsaved changes?');
        },
        async open(t, silent = false) {
            if (!silent && t.id === this.f.id) return;
            if (!silent && !(await this.confirmLeave())) return;
            this.f = pick(t); this.snap = sig(this.f); this.err = {};
            history.replaceState(null, '', '?open=' + t.id);
        },
        async newTemplate(prefill = null) {
            if (!(await this.confirmLeave())) return;
            this.f = { ...blank(), ...(prefill || {}) }; this.snap = sig(blank()); this.err = {};
            history.replaceState(null, '', location.pathname);
            this.$nextTick(() => this.$refs.name.focus());
        },
        duplicate() {
            const src = { ...this.f };
            this.newTemplate({ name: (src.name + ' (copy)').slice(0, 100), category: src.category, type: src.type, body: src.body, active: src.active });
        },
        useStarter(s) {
            this.starters = false;
            this.newTemplate({ name: s.name, category: s.category, body: s.body, fromStarter: true });
        },
        discard() {
            const t = this.current();
            this.f = t ? pick(t) : blank(); this.snap = sig(this.f); this.err = {};
        },

        insert(key) {
            if (this.mode === 'preview') this.mode = 'split';
            this.$nextTick(() => {
                const ta = this.$refs.body, t = tok(key);
                const s = ta.selectionStart ?? this.f.body.length, e = ta.selectionEnd ?? s;
                this.f.body = this.f.body.slice(0, s) + t + this.f.body.slice(e);
                this.$nextTick(() => { ta.focus(); ta.setSelectionRange(s + t.length, s + t.length); });
            });
        },
        used() {
            const out = [];
            for (const m of this.f.body.matchAll(TOKEN)) { const k = m[1].toLowerCase(); if (this.placeholders[k] && !out.includes(k)) out.push(k); }
            return out;
        },
        unknown() {
            const out = [];
            for (const m of this.f.body.matchAll(TOKEN)) { if (!this.placeholders[m[1].toLowerCase()] && !out.includes(m[0])) out.push(m[0]); }
            return out;
        },
        words() { const w = this.f.body.trim(); return w ? w.split(/\s+/).length : 0; },
        fill(body) { return body.replace(TOKEN, (m, k) => this.sample[k.toLowerCase()] ?? m); },

        // Mirrors reply-pdf.blade.php: a leading "Dear …" paragraph replaces the default greeting
        // and everything from "Yours faithfully/sincerely" down is dropped.
        previewHtml() {
            let raw = this.f.body.replace(/\r\n?/g, '\n').replace(/\n*yours\s+(sincerely|faithfully)[,.]?\s*\n[\s\S]*/i, '').trim();
            if (!raw) return '<p class="lt-paper-empty">Start typing to see the reply here.</p>';
            let paras = raw.split(/\n{2,}/).filter(p => p.trim());
            const own = paras.length && /^dear\s/i.test(paras[0].trim()) ? paras.shift() : null;
            const html = p => esc(p).replace(/\{\{\s*([a-z_]+)\s*\}\}/gi, (m, k) => {
                const v = this.sample[k.toLowerCase()];
                return v !== undefined ? `<mark title="${k}">${esc(v)}</mark>` : `<mark class="bad" title="Not a known placeholder">${m}</mark>`;
            }).replace(/\n/g, '<br>');
            return `<p>${own ? html(own) : 'Dear ' + esc(this.sample.sender_name) + ','}</p>`
                + `<p class="lt-re">Re: ${esc(this.sample.subject)}</p>`
                + paras.map(p => `<p>${html(p)}</p>`).join('');
        },

        checks() {
            const out = [], b = this.f.body;
            this.unknown().forEach(u => out.push({ tone: 'warn', text: `<code>${esc(u)}</code> is not a known placeholder, so it will print exactly as typed.` }));
            const single = b.match(/(^|[^{])\{\s*(sender_name|reference|subject|date|today|school_name|school_address|school_phone)\s*\}(?!\})/i)
                || b.match(/\[\s*(sender_name|reference|subject|date|today|school_name|school_address|school_phone)\s*\]/i);
            if (single) out.push({ tone: 'warn', text: `Placeholders need double braces: use <code>${esc(tok((single[2] || single[1]).toLowerCase()))}</code>. Click a button above to insert one.` });
            if (/\byours\s+(sincerely|faithfully)/i.test(b)) out.push({ tone: '', text: 'The reply PDF adds its own closing and signature, so everything from “Yours faithfully” down is left out.' });
            if (/^\s*dear\s/i.test(b)) out.push({ tone: '', text: 'Your own greeting will be used instead of the automatic “Dear sender,”.' });
            if (!this.used().includes('reference')) out.push({ tone: '', text: `Tip: quote <code>${esc(tok('reference'))}</code> so the sender can match your reply to their letter.` });
            const clash = this.items.find(i => i.id !== this.f.id && i.name.trim().toLowerCase() === this.f.name.trim().toLowerCase() && this.f.name.trim());
            if (clash) out.push({ tone: 'warn', text: 'Another template already has this name. A distinct name makes the Insert menu easier to scan.' });
            if (/\n\s*\d\.\s*(\n|$)/.test(b)) out.push({ tone: '', text: 'There are empty numbered points. They are fine as prompts, but fill them in on the letter before sending.' });
            if (!out.length) out.push({ tone: 'ok', text: 'Looks good: placeholders are valid and the layout matches the reply PDF.' });
            return out;
        },

        validate() {
            this.err = {};
            if (!this.f.name.trim()) this.err.name = 'Give the template a name.';
            if (!this.f.body.trim()) this.err.body = 'The reply text cannot be empty.';
            return !Object.keys(this.err).length;
        },
        save() {
            if (this.saving || (this.f.id && !this.dirty())) return;
            if (!this.validate()) { this.$nextTick(() => (this.err.name ? this.$refs.name : this.$refs.body)?.focus()); return; }
            this.saving = true;
            this.$nextTick(() => this.$refs.form.submit());
        },
        toggleSaved() {
            const t = this.current(); if (!t) return;
            if (this.dirty()) { this.f.active = !this.f.active; return; }   // fold into the pending save
            const fm = this.$refs.toggleForm, el = fm.elements;
            fm.action = t.updateUrl;
            el['name'].value = t.name; el['letter_category'].value = t.category; el['letter_type'].value = t.type;
            el['body'].value = t.body; el['is_active'].value = t.active ? 0 : 1;
            this.saving = true; fm.submit();
        },
        async remove() {
            const t = this.current(); if (!t) return;
            const ok = window._showModal
                ? await window._showModal({ title: 'Delete “' + t.name + '”?', text: 'It disappears from the reply composer. Replies already written with it are not affected.', confirmText: 'Delete' })
                : confirm('Delete this template?');
            if (!ok) return;
            this.$refs.deleteForm.action = t.destroyUrl;
            this.saving = true; this.$refs.deleteForm.submit();
        },

        hotkey(e) {
            if (e.ctrlKey || e.metaKey || e.altKey) return;
            if (e.key === 'Escape' && this.starters) { this.starters = false; return; }
            if (['INPUT', 'TEXTAREA', 'SELECT'].includes(e.target.tagName) || e.target.isContentEditable) return;
            if (e.key === '/') { e.preventDefault(); this.$refs.search.focus(); }
            else if (e.key === 'n' || e.key === 'N') { e.preventDefault(); this.newTemplate(); }
        },
    };
}
</script>
@endpush
