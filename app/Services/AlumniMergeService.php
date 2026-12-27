<?php

namespace App\Services;

use App\Models\Alumni;
use App\Models\AlumniDonation;
use App\Models\AlumniDuePayment;
use App\Models\AlumniEducation;
use App\Models\AlumniMentor;
use App\Models\AlumniOfficer;
use App\Models\AlumniOpportunity;
use App\Models\AlumniSmsOptOut;
use App\Models\MentorshipRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Fold a duplicate alumni record into the one being kept. Everything linked
 * to the duplicate (payments, gifts, offices, education, mentoring, posts)
 * moves to the kept record; blank fields on the kept record are filled from
 * the duplicate; then the duplicate is deleted.
 */
class AlumniMergeService
{
    /** Filled on the kept record only when it is blank there. */
    private const FILLABLE = [
        'student_id', 'phone_number', 'email', 'program', 'house_id', 'current_occupation', 'current_location',
        'employer', 'job_title', 'industry', 'country', 'region_id', 'linkedin_url', 'bio',
        'contact_verified_at', 'consent_at', 'last_login_at', 'profile_photo',
    ];

    public function merge(Alumni $keep, Alumni $duplicate): Alumni
    {
        abort_if($keep->id === $duplicate->id, 422, 'Cannot merge a record into itself.');

        return DB::transaction(function () use ($keep, $duplicate) {
            foreach (self::FILLABLE as $field) {
                if (blank($keep->{$field}) && filled($duplicate->{$field})) {
                    $keep->{$field} = $duplicate->{$field};
                    if ($field === 'profile_photo') {
                        $duplicate->profile_photo = null;    // now owned by the kept record
                    }
                }
            }
            $keep->directory_visible = $keep->directory_visible || $duplicate->directory_visible;
            if ($keep->removal_requested_at === null && $duplicate->removal_requested_at !== null) {
                $keep->removal_requested_at = $duplicate->removal_requested_at;
            }

            // Portal login: keep the kept record's account, otherwise take the duplicate's.
            $retiredUser = null;
            if (! $keep->user_id && $duplicate->user_id) {
                $keep->user_id = $duplicate->user_id;
            } elseif ($duplicate->user_id && $duplicate->user_id !== $keep->user_id) {
                $retiredUser = $duplicate->user;
            }

            $duplicateUserId = $duplicate->user_id;
            // Clear links that may be unique before the kept record takes them over.
            $duplicate->forceFill(['user_id' => null, 'student_id' => null])->saveQuietly();
            $keep->save();

            foreach ([AlumniEducation::class, AlumniDuePayment::class, AlumniDonation::class, AlumniOfficer::class, AlumniOpportunity::class, AlumniSmsOptOut::class] as $model) {
                $model::where('alumni_id', $duplicate->id)->update(['alumni_id' => $keep->id]);
            }

            $this->mergeMentors($keep, $duplicate);

            if ($retiredUser && $retiredUser->role === 'alumni' && $retiredUser->id === $duplicateUserId) {
                $retiredUser->forceFill(['is_active' => false, 'deactivated_at' => now()])->save();
            }

            if ($duplicate->profile_photo && $duplicate->profile_photo !== $keep->profile_photo) {
                Storage::disk('private')->delete($duplicate->profile_photo);
            }

            $duplicate->delete();

            try {
                app(AuditService::class)->log('alumni.merged', $keep, null, [
                    'merged_id' => $duplicate->id, 'merged_name' => $duplicate->full_name, 'merged_index' => $duplicate->index_number,
                ], "Merged duplicate alumni record {$duplicate->index_number} into {$keep->index_number}");
            } catch (\Throwable $e) {}

            return $keep->fresh();
        });
    }

    private function mergeMentors(Alumni $keep, Alumni $duplicate): void
    {
        $dupMentor = AlumniMentor::where('alumni_id', $duplicate->id)->first();
        if (! $dupMentor) {
            return;
        }

        $keepMentor = AlumniMentor::where('alumni_id', $keep->id)->first();
        if (! $keepMentor) {
            $dupMentor->update(['alumni_id' => $keep->id]);

            return;
        }

        MentorshipRequest::where('alumni_mentor_id', $dupMentor->id)->update(['alumni_mentor_id' => $keepMentor->id]);
        $dupMentor->delete();
    }
}
