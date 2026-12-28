<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Letter;
use App\Models\LetterRoutingRule;
use App\Models\User;
use App\Services\LetterSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class LetterSettingsController extends Controller
{
    private const PRIORITIES = ['urgent', 'high', 'normal', 'low'];
    private const TYPES      = ['incoming', 'outgoing', 'internal'];

    public function index()
    {
        $this->authorize('manage_letters');

        $settings = LetterSettings::for();
        $cfg      = $settings->all();
        $rules    = LetterRoutingRule::orderBy('sort_order')->orderBy('id')->get()->map(fn ($r) => [
            'id' => $r->id, 'name' => $r->name, 'is_active' => (bool) $r->is_active,
            'sender_type' => $r->sender_type ?? '', 'letter_type' => $r->letter_type ?? '', 'letter_category' => $r->letter_category ?? '',
            'priority' => $r->priority ?? '', 'keyword' => $r->keyword ?? '',
            'assign_to_user_id' => $r->assign_to_user_id ? (string) $r->assign_to_user_id : '',
            'set_priority' => $r->set_priority ?? '', 'set_category' => $r->set_category ?? '',
        ])->values();

        $users = User::where('school_id', LetterSettings::contextSchool()?->id)->where('is_active', true)->orderBy('name')->get(['id', 'name']);

        // Recent letters let the page show how many each routing rule would catch (subjects of confidential letters stay server-side)
        $sample = Letter::latest('id')->limit(300)
            ->get(['sender_type', 'letter_type', 'letter_category', 'priority', 'subject', 'description', 'confidential'])
            ->map(fn ($l) => [
                's' => $l->sender_type, 't' => $l->letter_type, 'c' => $l->letter_category, 'p' => $l->priority,
                'x' => $l->confidential ? '' : mb_strtolower(mb_substr($l->subject . ' ' . $l->description, 0, 400)),
            ])->values();

        // Actual reply times (hours) per priority over the last 180 days, to judge proposed deadlines
        $replyHours = Letter::whereNotNull('responded_at')->where('created_at', '>=', now()->subDays(180))
            ->get(['priority', 'created_at', 'responded_at'])
            ->groupBy('priority')
            ->map(fn ($g) => $g->map(fn ($l) => round(max(0, $l->created_at->diffInMinutes($l->responded_at, false)) / 60, 1))->values());

        $lastRef  = Letter::where('reference_number', 'like', $settings->refPattern())->orderByDesc('id')->value('reference_number');
        $nextRef  = $settings->nextRef($lastRef);
        $openCount = Letter::whereIn('status', ['received', 'under_review'])->count();

        /** @var User $me */
        $me      = Auth::user();
        $canEdit = $me->hasAnyRole(['school_admin', 'headmaster']);

        return view('admin.letters.settings', [
            'cfg' => $cfg, 'rules' => $rules, 'users' => $users, 'sample' => $sample, 'replyHours' => $replyHours,
            'nextRef' => $nextRef, 'openCount' => $openCount, 'canEdit' => $canEdit,
            'defaults' => LetterSettings::DEFAULTS, 'placeholders' => LetterSettings::PLACEHOLDERS,
            'categories' => Letter::categories(), 'senderTypes' => Letter::senderTypes(),
        ]);
    }

    public function update(Request $request)
    {
        $this->authorize('manage_letters');
        /** @var User $me */
        $me = Auth::user();
        abort_unless($me->hasAnyRole(['school_admin', 'headmaster']), 403, 'Only the head or a school admin can change letter settings.');

        $schoolId = LetterSettings::contextSchool()?->id;
        $cats     = array_keys(Letter::categories());
        $senders  = array_keys(Letter::senderTypes());
        $staffIds = Rule::exists('users', 'id')->where('school_id', $schoolId);

        $v = $request->validate([
            'sla'                => 'required|array',
            'sla.*'              => 'required|integer|min:1|max:2160',
            'escalate_sms'       => 'required|boolean',
            'escalate_every'     => 'required|integer|min:1|max:336',
            'reapply_sla'        => 'nullable|boolean',
            'ref_prefix'         => ['required', 'regex:/^[A-Za-z0-9]{1,10}$/'],
            'ref_digits'         => 'required|integer|min:3|max:7',
            'ref_reset'          => 'required|in:yearly,never',
            'auto_notify'        => 'required|boolean',
            'receipt_enabled'    => 'required|boolean',
            'receipt_sms'        => 'required|string|max:480',
            'update_sms'         => 'required|string|max:480',
            'default_assignee'   => ['nullable', $staffIds],
            'signatory_name'     => 'nullable|string|max:100',
            'signatory_title'    => 'required|string|max:100',
            'closing'            => 'required|string|max:60',
            'rules'                     => 'nullable|array|max:50',
            'rules.*.id'                => 'nullable|integer',
            'rules.*.name'              => 'required|string|max:100',
            'rules.*.is_active'         => 'required|boolean',
            'rules.*.sender_type'       => ['nullable', Rule::in($senders)],
            'rules.*.letter_type'       => ['nullable', Rule::in(self::TYPES)],
            'rules.*.letter_category'   => ['nullable', Rule::in($cats)],
            'rules.*.priority'          => ['nullable', Rule::in(self::PRIORITIES)],
            'rules.*.keyword'           => 'nullable|string|max:100',
            'rules.*.assign_to_user_id' => ['nullable', $staffIds],
            'rules.*.set_priority'      => ['nullable', Rule::in(self::PRIORITIES)],
            'rules.*.set_category'      => ['nullable', Rule::in($cats)],
        ], [
            'ref_prefix.regex' => 'The reference prefix can only use letters and numbers (no spaces or dashes), up to 10 characters.',
            'rules.*.name.required' => 'Every routing rule needs a name.',
        ]);

        $blank = array_fill_keys(['id', 'sender_type', 'letter_type', 'letter_category', 'priority', 'keyword', 'assign_to_user_id', 'set_priority', 'set_category'], null);
        $rules = array_map(fn ($r) => array_merge($blank, $r), array_values($v['rules'] ?? []));
        $errors = [];
        foreach ($rules as $i => $r) {
            $n = $i + 1;
            if (! array_filter([$r['sender_type'] ?? null, $r['letter_type'] ?? null, $r['letter_category'] ?? null, $r['priority'] ?? null, trim($r['keyword'] ?? '')])) {
                $errors["rules.$i.keyword"] = "Rule $n (\"{$r['name']}\") has no condition, so it would catch every letter. Add at least one condition.";
            }
            if (! array_filter([$r['assign_to_user_id'] ?? null, $r['set_priority'] ?? null, $r['set_category'] ?? null])) {
                $errors["rules.$i.assign_to_user_id"] = "Rule $n (\"{$r['name']}\") does nothing. Choose who to assign to, or a priority or category to set.";
            }
        }
        if ($errors) throw ValidationException::withMessages($errors);

        $school = LetterSettings::contextSchool();
        $sla    = [];
        foreach (self::PRIORITIES as $p) $sla[$p] = (int) ($v['sla'][$p] ?? LetterSettings::DEFAULTS['sla_hours'][$p]);

        DB::transaction(function () use ($school, $v, $sla, $rules, $request) {
            $put = fn ($k, $val) => $school->setSetting('letters.' . $k, $val);
            $put('sla_hours', json_encode($sla));
            $put('escalate_sms', $v['escalate_sms'] ? '1' : '0');
            $put('escalate_every', (string) (int) $v['escalate_every']);
            $put('ref_prefix', strtoupper($v['ref_prefix']));
            $put('ref_digits', (string) (int) $v['ref_digits']);
            $put('ref_reset', $v['ref_reset']);
            $put('auto_notify', $v['auto_notify'] ? '1' : '0');
            $put('receipt_enabled', $v['receipt_enabled'] ? '1' : '0');
            $put('receipt_sms', trim($v['receipt_sms']));
            $put('update_sms', trim($v['update_sms']));
            $put('default_assignee', $v['default_assignee'] ? (string) (int) $v['default_assignee'] : '');
            $put('signatory_name', trim((string) ($v['signatory_name'] ?? '')));
            $put('signatory_title', trim($v['signatory_title']));
            $put('closing', trim($v['closing']));

            // Routing rules: the page sends the full ordered list; anything missing was deleted
            $keep = [];
            foreach ($rules as $i => $r) {
                $attrs = [
                    'name' => trim($r['name']), 'is_active' => (bool) $r['is_active'], 'sort_order' => ($i + 1) * 10,
                    'sender_type' => $r['sender_type'] ?: null, 'letter_type' => $r['letter_type'] ?: null,
                    'letter_category' => $r['letter_category'] ?: null, 'priority' => $r['priority'] ?: null,
                    'keyword' => trim((string) ($r['keyword'] ?? '')) ?: null,
                    'assign_to_user_id' => $r['assign_to_user_id'] ?: null,
                    'set_priority' => $r['set_priority'] ?: null, 'set_category' => $r['set_category'] ?: null,
                ];
                $rule = ! empty($r['id']) ? LetterRoutingRule::find($r['id']) : null;
                $rule ? $rule->update($attrs) : $rule = LetterRoutingRule::create($attrs + ['school_id' => $school->id]);
                $keep[] = $rule->id;
            }
            LetterRoutingRule::whereNotIn('id', $keep ?: [0])->delete();

            // Optionally move the deadlines of letters that are still open
            if ($request->boolean('reapply_sla')) {
                Letter::whereIn('status', ['received', 'under_review'])->whereNotNull('received_date')
                    ->select(['id', 'priority', 'received_date'])
                    ->chunkById(500, function ($letters) use ($sla) {
                        foreach ($letters as $l) {
                            $deadline = $l->received_date->copy()->startOfDay()->addHours($sla[$l->priority] ?? $sla['normal']);
                            Letter::whereKey($l->id)->update(['sla_deadline' => $deadline, 'sla_breached' => $deadline->isPast()]);
                        }
                    });
            }
        });

        return redirect()->route('admin.letters.settings')->with('success', 'Letter settings saved.'
            . ($request->boolean('reapply_sla') ? ' Deadlines of open letters were updated.' : ''));
    }
}
