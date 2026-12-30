<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SmsOptOut;
use App\Models\SmsSavedAudience;
use App\Services\AuditService;
use App\Services\PhoneFixService;
use App\Services\SmsWriterService;
use App\Support\PhoneNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** The bulk SMS extras: do-not-text list, saved audiences and AI writing help. */
class SmsToolsController extends Controller
{
    public function __construct(private AuditService $audit) {}

    // ── Do-not-text list ────────────────────────────────────────────────────

    public function optOuts(Request $request): View
    {
        $this->authorize('send_sms');

        $optOuts = SmsOptOut::with('creator:id,name')
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->where('phone', 'like', '%'.preg_replace('/\D/', '', (string) $request->q).'%')
                ->orWhere('name', 'like', '%'.$request->q.'%')))
            ->latest()->paginate(50)->withQueryString();

        return view('admin.communication.opt-outs', compact('optOuts'));
    }

    public function storeOptOut(Request $request): RedirectResponse
    {
        $this->authorize('send_sms');
        $data = $request->validate([
            'phones' => 'required|string|max:5000',
            'name'   => 'nullable|string|max:255',
            'reason' => 'nullable|string|max:255',
        ]);

        $added = 0;
        $invalid = [];
        foreach (preg_split('/[,;\r\n]+/', $data['phones'], -1, PREG_SPLIT_NO_EMPTY) as $raw) {
            $phone = PhoneNumber::normalizeGhana(trim($raw));
            if (! $phone) {
                $invalid[] = trim($raw);
                continue;
            }
            $optOut = SmsOptOut::firstOrCreate(['school_id' => current_school_id(), 'phone' => $phone], [
                'name' => $data['name'] ?? null, 'reason' => $data['reason'] ?? null, 'created_by' => $request->user()->id,
            ]);
            $added += (int) $optOut->wasRecentlyCreated;
        }
        if ($added) {
            $this->audit->log('sms.opt_out.added', null, null, null, "Added {$added} number(s) to the do-not-text list");
        }

        $msg = $added ? "{$added} number(s) added. They will be skipped in every bulk SMS." : 'Those numbers were already on the list.';
        if ($invalid) {
            $msg .= ' Not valid Ghana numbers: '.implode(', ', array_slice($invalid, 0, 5)).(count($invalid) > 5 ? '…' : '');
        }

        return back()->with($added ? 'success' : 'error', $msg);
    }

    public function destroyOptOut(SmsOptOut $optOut): RedirectResponse
    {
        $this->authorize('send_sms');
        $optOut->delete();
        $this->audit->log('sms.opt_out.removed', null, null, null, "Removed {$optOut->phone} from the do-not-text list");

        return back()->with('success', $optOut->phone.' can receive bulk SMS again.');
    }

    // ── Phone numbers to fix ────────────────────────────────────────────────

    public function numbersToFix(Request $request, PhoneFixService $fixes): View
    {
        $this->authorize('send_sms');

        $all = $fixes->issues();
        $counts = $fixes->counts($all);
        $type = array_key_exists((string) $request->type, PhoneFixService::TYPES) ? $request->type : 'fix';
        $issues = $all->where('type', $type)
            ->when($request->filled('q'), fn ($c) => $c->filter(fn ($r) => str_contains(mb_strtolower($r['who'].' '.$r['role'].' '.$r['phone']), mb_strtolower((string) $request->q))))
            ->sortBy('problem')->values();

        $canFix = collect(PhoneFixService::ABILITY)->map(fn ($ability) => $request->user()->can($ability))->all();

        return view('admin.communication.numbers-to-fix', compact('issues', 'counts', 'type', 'canFix'));
    }

    /** Correct one number in place on the fix list. */
    public function fixNumber(Request $request, PhoneFixService $fixes, string $kind, int $id): RedirectResponse
    {
        $this->authorize('send_sms');
        abort_unless(isset(PhoneFixService::ABILITY[$kind]), 404);
        $this->authorize(PhoneFixService::ABILITY[$kind]);

        $other = $kind === 'guardian' ? 'Add the other number to the student’s other guardian.' : 'Keep one number here.';
        $data = $request->validate(['phone' => ['required', 'string', 'max:40', new \App\Rules\OnePhoneNumber($other)]],
            ['phone.required' => 'Type the correct number.']);
        $phone = PhoneNumber::forStorage($data['phone']);

        $changed = $fixes->update($kind, $id, $phone);
        $this->audit->log('sms.number_fixed', null, null, ['kind' => $kind, 'id' => $id, 'phone' => $phone], "Corrected a {$kind} phone number on the SMS fix list");

        return back()->with('success', "Saved $phone".($changed > 1 ? ' on '.$changed.' records (the same person for brothers and sisters).' : '.'));
    }

    /** Tidy every "readable, but typed oddly" number at once. */
    public function tidyNumbers(Request $request, PhoneFixService $fixes): RedirectResponse
    {
        $this->authorize('send_sms');

        $result = $fixes->tidyAll(fn ($kind) => $request->user()->can(PhoneFixService::ABILITY[$kind]));
        $this->audit->log('sms.numbers_tidied', null, null, $result, "Tidied {$result['tidied']} phone number(s) on the SMS fix list");

        return redirect()->route('admin.communication.sms.numbers-to-fix', ['type' => 'tidy'])->with('success',
            number_format($result['tidied']).' numbers tidied.'.($result['left'] ? ' '.number_format($result['left']).' left as they are (see the reason on each).' : ''));
    }

    // ── Saved audiences ─────────────────────────────────────────────────────

    public function storeAudience(Request $request): JsonResponse
    {
        $this->authorize('send_sms');
        $data = $request->validate([
            'name'           => 'required|string|max:100',
            'audience'       => 'required|array',
            'audience.group' => 'required|in:'.implode(',', \App\Services\SmsAudienceService::GROUPS),
        ]);

        $audience = SmsSavedAudience::updateOrCreate(
            ['school_id' => current_school_id(), 'name' => trim($data['name'])],
            ['audience' => $request->input('audience'), 'created_by' => $request->user()->id],
        );

        return response()->json(['id' => $audience->id, 'name' => $audience->name, 'audience' => $audience->audience]);
    }

    public function destroyAudience(SmsSavedAudience $audience): JsonResponse
    {
        $this->authorize('send_sms');
        $audience->delete();

        return response()->json(['ok' => true]);
    }

    // ── AI writing help ─────────────────────────────────────────────────────

    public function rewrite(Request $request, SmsWriterService $writer): JsonResponse
    {
        $this->authorize('send_sms');
        $data = $request->validate([
            'message'  => 'required|string|max:2000',
            'action'   => 'required|in:'.implode(',', array_keys(SmsWriterService::ACTIONS)),
            'language' => 'nullable|required_if:action,translate|in:'.implode(',', array_keys(SmsWriterService::LANGUAGES)),
        ]);

        try {
            return response()->json($writer->rewrite($data['message'], $data['action'], $data['language'] ?? null));
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}
