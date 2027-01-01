<?php

namespace App\Http\Controllers\Admin\Concerns;

use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;

/** Shared by the PTA admin controllers: who may open them, and sending texts to many parents. */
trait PtaAccess
{
    /** Call from the constructor: staff who manage or view the PTA only. */
    protected function requirePtaAccess(): void
    {
        $this->middleware(function ($request, $next) {
            abort_unless(auth()->user()?->canAny(['manage_pta', 'view_pta']), 403);

            return $next($request);
        });
    }

    protected function requireManagePta(): void
    {
        abort_unless(auth()->user()->can('manage_pta'), 403);
    }

    /** Taking payments, receipts, the money log and instalment plans: managers and treasurers. */
    protected function requireCollectPta(): void
    {
        abort_unless(auth()->user()->canAny(['manage_pta', 'collect_pta_dues']), 403);
    }

    /** Stops a double click from texting every parent twice. */
    protected function smsLock(string $key): bool
    {
        return Cache::add('pta-sms:'.$key, 1, now()->addMinutes(5));
    }

    protected function smsQueuedResponse(int $queued, string $what, string $none): RedirectResponse
    {
        if ($queued === 0) {
            return back()->with('error', $none);
        }

        return back()->with('success', "{$what} is being sent to ".number_format($queued).' members in the background. It can take a few minutes to reach everyone.');
    }
}
