<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * One parent account per family: only a student's first (primary) guardian
 * may have an account. This removes the accounts that exist only because
 * someone is a second guardian.
 *
 * - Unlinks every second guardian from its account (the guardian record and
 *   its phone number stay, so SMS to both parents still works).
 * - An account still linked as some student's first guardian is kept.
 * - The rest are deactivated and soft-deleted (restorable), and their PTA
 *   memberships removed. Auto-enrol restores such an account if that person
 *   later becomes a first guardian.
 * - An account with any PTA activity (dues, donations, attendance, committee
 *   seat, executive role) is left alone and listed for the school to review.
 *
 * Dry run by default; pass --force to apply.
 */
class OneParentAccountPerFamily extends Command
{
    protected $signature = 'parents:one-account-per-family {--school= : Only this school ID} {--force : Apply the changes (otherwise a dry run)}';

    protected $description = 'Remove parent accounts that belong to a second guardian, so each family has one account';

    public function handle(): int
    {
        $school = $this->option('school') ? (int) $this->option('school') : null;

        $secondary = fn () => DB::table('guardians')
            ->where('priority', '!=', 'primary')->whereNotNull('user_id')
            ->when($school, fn ($q) => $q->where('school_id', $school));

        $linked = $secondary()->distinct()->pluck('user_id');
        $stillPrimary = DB::table('guardians')->where('priority', 'primary')
            ->whereIn('user_id', $linked)->distinct()->pluck('user_id')->flip();

        $candidates = User::whereIn('id', $linked->reject(fn ($id) => isset($stillPrimary[$id]))->all())
            ->where('role', 'parent')->pluck('id');

        $busy = $this->withPtaActivity($candidates);
        $remove = $candidates->diff($busy)->values();

        $unlink = $secondary()->whereNotIn('user_id', $busy->all() ?: [0]);
        $members = DB::table('pta_members')->whereIn('user_id', $remove->all() ?: [0]);

        $this->table(['', 'Count'], [
            ['Second guardians to unlink from an account', $unlink->count()],
            ['Accounts kept (also a first guardian)', $stillPrimary->count()],
            ['Accounts to remove', $remove->count()],
            ['PTA memberships to remove', $members->count()],
            ['Accounts skipped: have PTA activity', $busy->count()],
        ]);

        if ($busy->isNotEmpty()) {
            $this->warn('Skipped (review by hand): user IDs '.$busy->implode(', '));
        }

        if (! $this->option('force')) {
            $this->info('Dry run: nothing changed. Run again with --force to apply.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($unlink, $members, $remove) {
            $unlink->update(['user_id' => null, 'updated_at' => now()]);
            $members->delete();
            foreach ($remove->chunk(500) as $ids) {
                User::whereIn('id', $ids->all())->update(['is_active' => false]);
                User::whereIn('id', $ids->all())->delete();
            }
        });

        $this->info("Done: {$remove->count()} accounts removed. Each family now has one parent account.");

        return self::SUCCESS;
    }

    /** Candidates whose PTA membership has any history worth keeping. */
    private function withPtaActivity(Collection $userIds): Collection
    {
        if ($userIds->isEmpty()) {
            return collect();
        }

        $active = DB::table('pta_members')->whereIn('user_id', $userIds->all())
            ->where(fn ($q) => $q->where('role', '!=', 'member')
                ->orWhereIn('id', DB::table('pta_dues')->select('member_id'))
                ->orWhereIn('id', DB::table('pta_donations')->whereNotNull('member_id')->select('member_id'))
                ->orWhereIn('id', DB::table('pta_meeting_attendance')->select('member_id'))
                ->orWhereIn('id', DB::table('pta_committees')->select('member_id')))
            ->pluck('user_id');

        return $active->unique()->values();
    }
}
