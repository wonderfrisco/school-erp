{{--
    Bulk SMS composer: Who (audience builder with live count) → What (message
    with personal fields, true cost counter, phone preview) → Review & send
    (background campaign). Server: SmsCampaignController, SmsAudienceService.
    The counter mirrors App\Support\SmsText.
--}}
@php
    $tplOptions = $templates->map(fn ($t) => [
        'id' => $t->id, 'name' => $t->name, 'body' => $t->body,
        'category' => \App\Models\SmsTemplate::CATEGORIES[$t->category] ?? $t->category,
    ])->values();
@endphp
<div x-data="smsComposer(@js($smsOptions), @js($tplOptions))" x-init="init()" class="space-y-5">

    {{-- ── 1 · WHO ─────────────────────────────────────────────────────── --}}
    <section class="rounded-2xl border border-gray-200 dark:border-white/10 p-4 sm:p-5 space-y-4">
        <div class="flex items-center gap-2">
            <span class="w-6 h-6 rounded-full bg-emerald-600 text-white text-xs font-bold flex items-center justify-center">1</span>
            <h3 class="text-sm font-bold text-gray-800 dark:text-gray-100">Who should get it?</h3>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
            <template x-for="g in groups" :key="g.key">
                <button type="button" @click="setGroup(g.key)"
                        class="flex items-center gap-2 px-3 py-2.5 rounded-xl border text-left transition-colors"
                        :class="a.group === g.key ? 'border-emerald-500 bg-emerald-50 dark:bg-emerald-500/10 ring-1 ring-emerald-500' : 'border-gray-200 dark:border-white/10 hover:border-gray-300 dark:hover:border-white/20'">
                    <span class="text-lg leading-none" x-text="g.icon"></span>
                    <span>
                        <span class="block text-sm font-semibold text-gray-800 dark:text-gray-100" x-text="g.label"></span>
                        <span class="block text-[11px] text-gray-400" x-text="g.hint"></span>
                    </span>
                </button>
            </template>
        </div>

        {{-- Filters for parents / students --}}
        <div x-show="a.group === 'parents' || a.group === 'students'" class="space-y-3">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-semibold text-gray-500 w-16">Form</span>
                <button type="button" @click="a.levels = []" class="sms-pill" :class="!a.levels.length && 'sms-pill-on'">All</button>
                <template x-for="l in opts.levels" :key="l">
                    <button type="button" @click="toggle('levels', l)" class="sms-pill" :class="a.levels.includes(l) && 'sms-pill-on'" x-text="'Form ' + l"></button>
                </template>
            </div>

            <div class="grid sm:grid-cols-3 gap-2">
                <template x-for="f in [{key:'class_ids', label:'Classes', list: opts.classes}, {key:'program_ids', label:'Programmes', list: opts.programs}, {key:'house_ids', label:'Houses', list: opts.houses}]" :key="f.key">
                    <div class="relative" x-data="{ open: false, q: '' }" @click.outside="open = false">
                        <button type="button" @click="open = !open" class="form-input w-full text-left text-sm">
                            <span class="flex items-center justify-between gap-2">
                                <span class="truncate" :class="a[f.key].length ? 'font-semibold text-gray-800 dark:text-gray-100' : 'text-gray-400'"
                                      x-text="a[f.key].length ? namesOf(f.list, a[f.key]) : 'All ' + f.label.toLowerCase()"></span>
                                <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                            </span>
                        </button>
                        <div x-show="open" x-cloak class="absolute z-30 mt-1 w-full bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-xl shadow-xl p-2">
                            <input type="text" x-model="q" placeholder="Search…" class="form-input w-full text-sm mb-1">
                            <div class="overflow-y-auto" style="max-height:13rem">
                                <template x-for="o in f.list.filter(o => !q || o.name.toLowerCase().includes(q.toLowerCase()))" :key="o.id">
                                    <label class="flex items-center gap-2 px-2 py-1.5 rounded-lg text-sm hover:bg-gray-50 dark:hover:bg-gray-700 cursor-pointer">
                                        <input type="checkbox" :checked="a[f.key].includes(o.id)" @change="toggle(f.key, o.id)" class="rounded text-emerald-600">
                                        <span x-text="o.name"></span>
                                    </label>
                                </template>
                                <p x-show="!f.list.length" class="text-xs text-gray-400 p-2">None set up yet.</p>
                            </div>
                            <button type="button" x-show="a[f.key].length" @click="a[f.key] = []" class="text-xs text-red-500 hover:underline px-2 pt-1">Clear</button>
                        </div>
                    </div>
                </template>
            </div>

            <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                <div class="flex items-center gap-1.5">
                    <span class="text-xs font-semibold text-gray-500 mr-1">Residence</span>
                    <template x-for="r in [['', 'Any'], ['Day', 'Day'], ['Boarding', 'Boarding']]" :key="r[0]">
                        <button type="button" @click="a.residence = r[0]" class="sms-pill" :class="a.residence === r[0] && 'sms-pill-on'" x-text="r[1]"></button>
                    </template>
                </div>
                <div class="flex items-center gap-1.5">
                    <span class="text-xs font-semibold text-gray-500 mr-1">Gender</span>
                    <template x-for="r in [['', 'Any'], ['male', 'Male'], ['female', 'Female']]" :key="r[0]">
                        <button type="button" @click="a.gender = r[0]" class="sms-pill" :class="a.gender === r[0] && 'sms-pill-on'" x-text="r[1]"></button>
                    </template>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-x-5 gap-y-2">
                <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="checkbox" x-model="owingOn" class="rounded text-emerald-600">
                    Owing fees this term of at least
                    <span class="text-xs text-gray-400" x-text="opts.currency"></span>
                    <input type="number" min="0" step="1" x-model="a.owing_min" :disabled="!owingOn" placeholder="1"
                           class="form-input text-sm" style="width:6.5rem;padding-top:.3rem;padding-bottom:.3rem">
                </label>
                <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                    <input type="checkbox" x-model="a.absent_today" class="rounded text-emerald-600"> Absent today
                </label>
                <label x-show="a.group === 'parents'" class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300"
                       title="Only the first (primary) guardian of each student. Untick to include second guardians too.">
                    <input type="checkbox" x-model="a.primary_only" class="rounded text-emerald-600"> Primary guardian only
                </label>
            </div>
        </div>

        {{-- Filters for staff --}}
        <div x-show="a.group === 'staff'" x-cloak class="flex flex-wrap items-center gap-2">
            <span class="text-xs font-semibold text-gray-500 mr-1">Department</span>
            <button type="button" @click="a.departments = []" class="sms-pill" :class="!a.departments.length && 'sms-pill-on'">All</button>
            <template x-for="d in opts.departments" :key="d">
                <button type="button" @click="toggle('departments', d)" class="sms-pill" :class="a.departments.includes(d) && 'sms-pill-on'" x-text="d"></button>
            </template>
            <span class="text-xs font-semibold text-gray-500 ml-3 mr-1">Gender</span>
            <template x-for="r in [['', 'Any'], ['male', 'Male'], ['female', 'Female']]" :key="'s' + r[0]">
                <button type="button" @click="a.gender = r[0]" class="sms-pill" :class="a.gender === r[0] && 'sms-pill-on'" x-text="r[1]"></button>
            </template>
        </div>

        {{-- Custom numbers --}}
        <div x-show="a.group === 'custom'" x-cloak class="space-y-1.5">
            <textarea x-model.debounce.400ms="a.phones" rows="3" class="form-input w-full font-mono text-sm"
                      placeholder="0244000001, 0201234567 … (commas, spaces or one per line)"></textarea>
            <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-700 dark:text-emerald-400 cursor-pointer hover:underline">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5-5m0 0l5 5m-5-5v12"/></svg>
                Load numbers from a CSV or text file
                <input type="file" accept=".csv,.txt,text/csv,text/plain" class="hidden" @change="loadFile($event)">
            </label>
        </div>

        {{-- Live audience count --}}
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 rounded-xl bg-gray-50 dark:bg-white/5 px-4 py-3">
            <svg x-show="loading" class="w-4 h-4 animate-spin text-emerald-600" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
            <span class="text-sm text-gray-700 dark:text-gray-200">
                <span class="text-lg font-bold text-gray-900 dark:text-white" x-text="fmt(p.count)"></span>
                <span x-text="p.count === 1 ? 'recipient' : 'recipients'"></span>
            </span>
            <button type="button" x-show="p.skipped_count" @click="showSkipped = !showSkipped"
                    class="text-sm text-amber-700 dark:text-amber-400 hover:underline">
                <span x-text="fmt(p.skipped_count)"></span> skipped (no valid number) <span x-text="showSkipped ? '▴' : '▾'"></span>
            </button>
            <span class="text-xs text-gray-400 w-full sm:w-auto sm:ml-auto" x-text="p.label"></span>
        </div>
        <div x-show="showSkipped && p.skipped_count" x-cloak class="rounded-xl border border-amber-200 dark:border-amber-500/30 overflow-hidden">
            <div class="overflow-y-auto" style="max-height:14rem">
                <table class="w-full text-xs">
                    <template x-for="(s, i) in p.skipped" :key="i">
                        <tr class="border-b border-amber-100 dark:border-amber-500/10 last:border-0">
                            <td class="px-3 py-1.5 text-gray-700 dark:text-gray-200" x-text="s.name || '—'"></td>
                            <td class="px-3 py-1.5 font-mono text-gray-500" x-text="s.phone || '—'"></td>
                            <td class="px-3 py-1.5 text-amber-700 dark:text-amber-400" x-text="s.reason"></td>
                        </tr>
                    </template>
                </table>
            </div>
            <p x-show="p.skipped_count > p.skipped.length" class="text-[11px] text-gray-400 px-3 py-1.5">Showing the first <span x-text="p.skipped.length"></span>.</p>
        </div>
    </section>

    {{-- ── 2 · WHAT ────────────────────────────────────────────────────── --}}
    <section class="rounded-2xl border border-gray-200 dark:border-white/10 p-4 sm:p-5">
        <div class="flex items-center gap-2 mb-4">
            <span class="w-6 h-6 rounded-full bg-emerald-600 text-white text-xs font-bold flex items-center justify-center">2</span>
            <h3 class="text-sm font-bold text-gray-800 dark:text-gray-100">What do you want to say?</h3>
        </div>

        <div class="grid lg:grid-cols-5 gap-5">
            <div class="lg:col-span-3 space-y-3">
                <div class="flex flex-wrap items-center gap-2">
                    <select @change="useTemplate($event.target.value); $event.target.value = ''" class="form-input text-sm" style="width:auto;flex:1;min-width:12rem">
                        <option value="">Start from a template…</option>
                        <template x-for="t in templates" :key="t.id">
                            <option :value="t.id" x-text="t.name + ' (' + t.category + ')'"></option>
                        </template>
                    </select>
                    <button type="button" @click="saveTemplate()" :disabled="!message.trim()" class="btn-secondary text-xs">Save as template</button>
                    <a href="{{ route('admin.communication.sms-templates') }}" class="text-xs font-semibold text-emerald-700 dark:text-emerald-400 hover:underline">Manage</a>
                </div>

                <div>
                    <p class="text-[11px] font-semibold text-gray-500 mb-1">Personal fields — click to insert; each person gets their own details</p>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="(desc, key) in placeholders" :key="key">
                            <button type="button" @click="insert('{' + key + '}')" :title="desc"
                                    class="px-2 py-0.5 rounded-md text-xs font-mono bg-violet-50 text-violet-700 ring-1 ring-violet-200 hover:bg-violet-100 dark:bg-violet-500/10 dark:text-violet-300 dark:ring-violet-500/30"
                                    x-text="'{' + key + '}'"></button>
                        </template>
                    </div>
                </div>

                <textarea x-ref="msg" x-model="message" rows="6" class="form-input w-full resize-y"
                          placeholder="e.g. Dear {parent_name}, {first_name}'s fees balance for {term} is {balance}. Kindly pay by Friday. – {school}"></textarea>

                {{-- True cost counter --}}
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="px-2 py-0.5 rounded-full font-semibold"
                          :class="c.encoding === 'gsm' ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-400' : 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300'"
                          x-text="c.encoding === 'gsm' ? 'Standard text' : 'Unicode — costs more'"></span>
                    <span class="text-gray-500"><span class="font-semibold text-gray-700 dark:text-gray-200" x-text="c.length"></span> characters</span>
                    <span class="text-gray-500">·</span>
                    <span :class="c.segments > opts.max_segments ? 'text-red-600 font-bold' : 'text-gray-500'">
                        <span class="font-semibold" x-text="c.segments"></span> SMS per person
                    </span>
                    <span class="text-gray-400" x-show="c.segments" x-text="'(' + c.per_segment + ' chars each' + (personalised ? ', before names are filled in' : '') + ')'"></span>
                </div>
                <div class="h-1 bg-gray-100 dark:bg-white/10 rounded-full overflow-hidden">
                    <div class="h-full rounded-full transition-all" :class="c.encoding === 'gsm' ? 'bg-emerald-500' : 'bg-amber-500'"
                         :style="`width:${c.segments ? Math.min(100, (c.length - (c.segments - 1) * c.per_segment) / c.per_segment * 100) : 0}%`"></div>
                </div>

                <div x-show="c.fixable.length" x-cloak class="flex flex-wrap items-center gap-2 rounded-lg bg-amber-50 dark:bg-amber-500/10 ring-1 ring-amber-200 dark:ring-amber-500/30 px-3 py-2 text-xs text-amber-800 dark:text-amber-300">
                    <span>Special characters <span class="font-mono font-bold" x-text="c.fixable.join(' ')"></span> make this a Unicode SMS (70 characters instead of 160).</span>
                    <button type="button" @click="fixChars()" class="font-semibold underline">Replace with plain characters</button>
                </div>
                <div x-show="c.other.length" x-cloak class="rounded-lg bg-amber-50 dark:bg-amber-500/10 ring-1 ring-amber-200 dark:ring-amber-500/30 px-3 py-2 text-xs text-amber-800 dark:text-amber-300">
                    <span class="font-mono font-bold" x-text="c.other.join(' ')"></span> can only be sent as Unicode SMS (70 characters each), which roughly doubles the cost.
                </div>
                <div x-show="p.unknown_placeholders && p.unknown_placeholders.length" x-cloak class="rounded-lg bg-red-50 dark:bg-red-500/10 ring-1 ring-red-200 dark:ring-red-500/30 px-3 py-2 text-xs text-red-700 dark:text-red-300">
                    <span class="font-mono font-bold" x-text="(p.unknown_placeholders || []).join(' ')"></span> can't be filled in for this audience. Remove it, or it would be sent as typed.
                </div>
            </div>

            {{-- Phone preview --}}
            <div class="lg:col-span-2">
                <div class="mx-auto rounded-[2rem] border-[6px] border-gray-800 dark:border-gray-600 bg-gray-100 dark:bg-gray-900 p-3 shadow-lg" style="max-width:19rem">
                    <div class="flex items-center justify-between text-[10px] text-gray-500 px-1 pb-2">
                        <span class="font-semibold" x-text="opts.sender || 'SMS'"></span>
                        <span x-text="sample ? (sample.name || sample.phone) : ''" class="truncate ml-2"></span>
                    </div>
                    <div class="min-h-[9rem]">
                        <div x-show="sample && message.trim()" class="rounded-2xl rounded-tl-sm bg-white dark:bg-gray-800 px-3 py-2 text-[13px] leading-snug text-gray-800 dark:text-gray-100 shadow-sm whitespace-pre-wrap break-words" x-text="sample ? sample.message : ''"></div>
                        <p x-show="!message.trim()" class="text-xs text-gray-400 text-center pt-10">Your message preview appears here.</p>
                        <p x-show="message.trim() && !sample && !loading" class="text-xs text-gray-400 text-center pt-10">No recipients to preview.</p>
                    </div>
                    <div x-show="p.samples.length > 1" class="flex items-center justify-between pt-2 text-[11px] text-gray-500">
                        <button type="button" @click="si = (si + p.samples.length - 1) % p.samples.length" class="px-2 hover:text-gray-800 dark:hover:text-gray-200">‹ Prev</button>
                        <span x-text="(si + 1) + ' of ' + p.samples.length + ' samples'"></span>
                        <button type="button" @click="si = (si + 1) % p.samples.length" class="px-2 hover:text-gray-800 dark:hover:text-gray-200">Next ›</button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ── 3 · REVIEW & SEND ───────────────────────────────────────────── --}}
    <section class="rounded-2xl border border-gray-200 dark:border-white/10 p-4 sm:p-5 flex flex-wrap items-center gap-3">
        <span class="w-6 h-6 rounded-full bg-emerald-600 text-white text-xs font-bold flex items-center justify-center">3</span>
        <div class="text-sm text-gray-700 dark:text-gray-200">
            <span class="font-bold" x-text="fmt(p.count)"></span> recipients ·
            <span class="font-bold" x-text="fmt(p.credits)"></span> SMS credits
            <span x-show="opts.quiet_until" class="block text-xs text-amber-700 dark:text-amber-400">Quiet hours now — it will start sending at <span x-text="opts.quiet_until"></span>.</span>
        </div>
        <span x-show="testMsg" x-cloak class="text-xs" :class="testOk ? 'text-emerald-700 dark:text-emerald-400' : 'text-red-600'" x-text="testMsg"></span>
        <div class="ml-auto flex items-center gap-2">
            <button type="button" @click="sendTest()" :disabled="!canSend || testing" class="btn-secondary text-sm">
                <span x-text="testing ? 'Sending test…' : 'Send test to my phone'"></span>
            </button>
            <button type="button" @click="review = true" :disabled="!canSend" class="btn-primary text-sm inline-flex items-center gap-2">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/></svg>
                Review &amp; send
            </button>
        </div>
    </section>

    {{-- Review dialog --}}
    <div x-show="review" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" @keydown.escape.window="review = false">
        <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-2xl w-full max-w-lg max-h-[90vh] overflow-y-auto" @click.outside="if (!sending) review = false">
            <div class="px-6 py-4 border-b border-gray-100 dark:border-white/10">
                <h3 class="text-base font-bold text-gray-900 dark:text-white">Review before sending</h3>
                <p class="text-xs text-gray-500" x-text="p.label"></p>
            </div>
            <div class="px-6 py-4 space-y-3 text-sm">
                <div class="grid grid-cols-3 gap-2 text-center">
                    <div class="rounded-xl bg-emerald-50 dark:bg-emerald-500/10 py-2"><div class="text-lg font-bold text-emerald-700 dark:text-emerald-400" x-text="fmt(p.count)"></div><div class="text-[11px] text-gray-500">recipients</div></div>
                    <div class="rounded-xl bg-gray-50 dark:bg-white/5 py-2"><div class="text-lg font-bold text-gray-800 dark:text-gray-100" x-text="fmt(p.credits)"></div><div class="text-[11px] text-gray-500">SMS credits</div></div>
                    <div class="rounded-xl py-2" :class="p.skipped_count ? 'bg-amber-50 dark:bg-amber-500/10' : 'bg-gray-50 dark:bg-white/5'"><div class="text-lg font-bold" :class="p.skipped_count ? 'text-amber-700 dark:text-amber-400' : 'text-gray-800 dark:text-gray-100'" x-text="fmt(p.skipped_count)"></div><div class="text-[11px] text-gray-500">skipped</div></div>
                </div>
                <p x-show="p.unicode_recipients" class="text-xs text-amber-700 dark:text-amber-400">
                    <span x-text="fmt(p.unicode_recipients)"></span> message(s) contain special characters and are counted as Unicode (70 characters per SMS).
                </p>
                <p x-show="personalised" class="text-xs text-gray-500">Personalised — each person gets their own details. Credits are counted per message after filling in names.</p>
                <div>
                    <p class="text-[11px] font-semibold text-gray-500 mb-1" x-text="'Example' + (sample && sample.name ? ' — to ' + sample.name : '')"></p>
                    <div class="rounded-xl bg-gray-50 dark:bg-white/5 px-3 py-2 text-[13px] whitespace-pre-wrap break-words text-gray-800 dark:text-gray-100" x-text="sample ? sample.message : ''"></div>
                </div>
                <p x-show="opts.quiet_until" class="text-xs text-amber-700 dark:text-amber-400">It's quiet hours: sending starts at <span x-text="opts.quiet_until"></span>.</p>
                <p class="text-xs text-gray-500">Sending runs in the background — you can leave the page. You'll see live progress next.</p>
                <p x-show="sendError" class="text-xs text-red-600" x-text="sendError"></p>
            </div>
            <div class="px-6 py-4 border-t border-gray-100 dark:border-white/10 flex justify-end gap-2">
                <button type="button" @click="review = false" :disabled="sending" class="btn-secondary text-sm">Back</button>
                <button type="button" @click="send()" :disabled="sending" class="btn-primary text-sm">
                    <span x-text="sending ? 'Starting…' : 'Send to ' + fmt(p.count) + (p.count === 1 ? ' person' : ' people')"></span>
                </button>
            </div>
        </div>
    </div>

    {{-- Recent broadcasts --}}
    @if($recentCampaigns->isNotEmpty())
    <section>
        <h3 class="text-xs font-bold text-gray-500 uppercase tracking-wide mb-2">Recent broadcasts</h3>
        <div class="rounded-2xl border border-gray-200 dark:border-white/10 overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-white/5 text-left text-[11px] uppercase tracking-wide text-gray-500">
                    <tr><th class="px-4 py-2">When</th><th class="px-4 py-2">Audience</th><th class="px-4 py-2">Message</th><th class="px-4 py-2 text-right">Sent</th><th class="px-4 py-2">Status</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                    @foreach($recentCampaigns as $cmp)
                    <tr class="hover:bg-gray-50 dark:hover:bg-white/5 cursor-pointer" onclick="location.href='{{ route('admin.communication.sms.campaigns.show', $cmp) }}'">
                        <td class="px-4 py-2 whitespace-nowrap text-gray-500">{{ $cmp->created_at->format('j M, g:i a') }}</td>
                        <td class="px-4 py-2 text-gray-700 dark:text-gray-200">{{ $cmp->audience_label }}</td>
                        <td class="px-4 py-2 text-gray-500 max-w-xs truncate">{{ \Illuminate\Support\Str::limit($cmp->message, 60) }}</td>
                        <td class="px-4 py-2 text-right whitespace-nowrap">
                            <span class="font-semibold text-gray-800 dark:text-gray-100">{{ number_format($cmp->sent_count) }}</span><span class="text-gray-400"> / {{ number_format($cmp->recipients_count) }}</span>
                            @if($cmp->failed_count)<span class="text-red-500 text-xs"> · {{ $cmp->failed_count }} failed</span>@endif
                        </td>
                        <td class="px-4 py-2 whitespace-nowrap">
                            <span class="text-xs font-semibold {{ $cmp->status === 'completed' ? 'text-emerald-600' : 'text-amber-600' }}">{{ $cmp->statusLabel() }}</span>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
    @endif
</div>

@once
@push('styles')
<style>
    .sms-pill { padding: .25rem .7rem; border-radius: 9999px; font-size: .75rem; font-weight: 600; border: 1px solid rgb(229 231 235); color: rgb(75 85 99); background: transparent; transition: all .15s; }
    .sms-pill:hover { border-color: rgb(209 213 219); }
    .sms-pill-on { background: #059669; border-color: #059669; color: #fff; }
    .dark .sms-pill { border-color: rgba(255,255,255,.12); color: rgb(209 213 219); }
    .dark .sms-pill-on { background: #059669; border-color: #059669; color: #fff; }
</style>
@endpush
@push('scripts')
<script>
function smsComposer(opts, templates) {
    const blank = () => ({ group: 'parents', primary_only: true, class_ids: [], levels: [], program_ids: [], house_ids: [],
        residence: '', gender: '', owing_min: '', absent_today: false, departments: [], phones: '' });
    const [GSM, EXT] = opts.gsm;
    const REPL = opts.replacements;

    return {
        opts, templates,
        groups: [
            { key: 'parents',  icon: '👪', label: 'Parents',        hint: 'Guardians of students' },
            { key: 'students', icon: '🎒', label: 'Students',       hint: 'Students’ own numbers' },
            { key: 'staff',    icon: '🧑‍🏫', label: 'Staff',          hint: 'Teaching & non-teaching' },
            { key: 'custom',   icon: '📋', label: 'Custom numbers', hint: 'Paste or upload' },
        ],
        a: blank(), owingOn: false, message: '',
        p: { count: 0, skipped_count: 0, skipped: [], credits: 0, samples: [], label: '', unknown_placeholders: [], unicode_recipients: 0 },
        loading: false, showSkipped: false, si: 0, review: false, sending: false, sendError: '',
        testing: false, testMsg: '', testOk: false, _t: null, _seq: 0,

        init() {
            this.$watch('a', () => this.refresh(), { deep: true });
            this.$watch('message', () => this.refresh());
            this.$watch('owingOn', on => { if (!on) this.a.owing_min = ''; else if (this.a.owing_min === '') this.a.owing_min = 1; });
            this.refresh(0);
        },

        get placeholders() { return this.opts.placeholders[this.a.group] || {}; },
        get personalised() { return /\{\w+\}/.test(this.message); },
        get sample() { return this.p.samples[this.si] || null; },
        get canSend() {
            return this.message.trim() && this.p.count > 0 && !this.loading && this.c.segments <= this.opts.max_segments
                && !(this.p.unknown_placeholders || []).length;
        },

        // Mirrors App\Support\SmsText::analyse()
        get c() {
            const chars = Array.from(this.message);
            let units = 0; const uni = new Set();
            for (const ch of chars) {
                if (GSM.includes(ch)) units++;
                else if (EXT.includes(ch)) units += 2;
                else uni.add(ch);
            }
            const unicode = uni.size > 0;
            const length = unicode ? chars.reduce((n, ch) => n + (ch.codePointAt(0) > 0xFFFF ? 2 : 1), 0) : units;
            const [single, multi] = unicode ? [70, 67] : [160, 153];
            const segments = length === 0 ? 0 : (length <= single ? 1 : Math.ceil(length / multi));
            const list = [...uni];
            return { encoding: unicode ? 'unicode' : 'gsm', length, segments, per_segment: segments > 1 ? multi : single,
                     fixable: list.filter(ch => ch in REPL), other: list.filter(ch => !(ch in REPL)) };
        },

        setGroup(g) { const keep = this.a.primary_only; this.a = { ...blank(), group: g, primary_only: keep }; this.owingOn = false; },
        toggle(key, v) { const arr = this.a[key]; const i = arr.indexOf(v); i === -1 ? arr.push(v) : arr.splice(i, 1); },
        namesOf(list, ids) { return list.filter(o => ids.includes(o.id)).map(o => o.name).join(', '); },
        fmt(n) { return Number(n || 0).toLocaleString(); },

        insert(text) {
            const el = this.$refs.msg; const s = el.selectionStart ?? this.message.length; const e = el.selectionEnd ?? s;
            this.message = this.message.slice(0, s) + text + this.message.slice(e);
            this.$nextTick(() => { el.focus(); el.selectionStart = el.selectionEnd = s + text.length; });
        },
        fixChars() { let m = this.message; for (const [k, v] of Object.entries(REPL)) m = m.split(k).join(v); this.message = m; },
        useTemplate(id) { const t = this.templates.find(t => String(t.id) === String(id)); if (t) this.message = t.body; },
        loadFile(e) {
            const f = e.target.files[0]; if (!f) return;
            const r = new FileReader();
            r.onload = () => { const nums = (r.result.match(/\+?\d[\d\s-]{7,}\d/g) || []).map(n => n.replace(/[\s-]/g, ''));
                               this.a.phones = [this.a.phones.trim(), ...nums].filter(Boolean).join(', '); };
            r.readAsText(f); e.target.value = '';
        },

        payload() { return { audience: { ...this.a, owing_min: this.owingOn ? this.a.owing_min : '' }, message: this.message }; },
        async post(url, body) {
            const res = await fetch(url, { method: 'POST', body: JSON.stringify(body), headers: {
                'Content-Type': 'application/json', 'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content } });
            const data = await res.json().catch(() => ({}));
            if (!res.ok) throw new Error(data.message || 'Something went wrong (' + res.status + ').');
            return data;
        },
        refresh(delay = 450) {
            clearTimeout(this._t);
            this.loading = true;
            this._t = setTimeout(async () => {
                const seq = ++this._seq;
                try {
                    const data = await this.post(@js(route('admin.communication.sms.preview')), this.payload());
                    if (seq !== this._seq) return;
                    this.p = data; if (this.si >= data.samples.length) this.si = 0;
                } catch (e) { /* keep the last good preview */ }
                if (seq === this._seq) this.loading = false;
            }, delay);
        },
        async sendTest() {
            this.testing = true; this.testMsg = '';
            try { const d = await this.post(@js(route('admin.communication.sms.test')), this.payload()); this.testOk = d.ok; this.testMsg = d.message; }
            catch (e) { this.testOk = false; this.testMsg = e.message; }
            this.testing = false;
        },
        async send() {
            this.sending = true; this.sendError = '';
            try { const d = await this.post(@js(route('admin.communication.sms.campaigns.store')), this.payload()); window.location = d.redirect; }
            catch (e) { this.sendError = e.message; this.sending = false; }
        },
        async saveTemplate() {
            const name = prompt('Template name'); if (!name) return;
            const body = new FormData();
            body.append('name', name); body.append('category', 'general'); body.append('body', this.message);
            body.append('_token', document.querySelector('meta[name="csrf-token"]').content);
            const res = await fetch(@js(route('admin.communication.sms-templates.store')), { method: 'POST', body, headers: { 'Accept': 'text/html' } });
            if (res.ok) { this.templates.push({ id: 'new-' + Date.now(), name, body: this.message, category: 'General' }); alert('Template saved.'); }
            else alert('Could not save the template.');
        },
    };
}
</script>
@endpush
@endonce
