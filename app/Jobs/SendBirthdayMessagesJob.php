<?php

namespace App\Jobs;

use App\Models\School;
use App\Models\SmsTemplate;
use App\Models\Student;
use App\Services\SmsService;
use App\Services\WhatsAppService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SendBirthdayMessagesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public function handle(SmsService $sms, WhatsAppService $wa): void
    {
        $today = now();
        $schools = School::select('id', 'name')->get();

        foreach ($schools as $school) {
            $smsEnabled = $school->getSetting('birthday_sms_enabled', 'false') === 'true';
            $waEnabled = $school->getSetting('birthday_whatsapp_enabled', 'false') === 'true';

            if (! $smsEnabled && ! $waEnabled) {
                continue;
            }

            $smsTemplate = $school->getSetting(
                'birthday_sms_template',
                'Happy Birthday {student_name}! Wishing you a wonderful day from all of us at {school_name}.'
            );
            $waTemplate = $school->getSetting('birthday_whatsapp_template', '');

            // Students born on today's month/day
            $students = Student::withoutGlobalScopes()
                ->where('school_id', $school->id)
                ->whereNotNull('date_of_birth')
                ->whereRaw('MONTH(date_of_birth) = ? AND DAY(date_of_birth) = ?', [
                    $today->month,
                    $today->day,
                ])
                ->with(['guardians'])
                ->get();

            foreach ($students as $student) {
                $message = SmsTemplate::renderRaw($smsTemplate, [
                    'student_name' => $student->full_name,
                    'school_name' => $school->name,
                    'first_name' => explode(' ', $student->full_name)[0],
                ]);

                $phones = $student->guardians->pluck('phone_number')
                    ->push($student->contact)
                    ->filter()
                    ->unique()
                    ->values()
                    ->toArray();

                foreach ($phones as $phone) {
                    if ($smsEnabled) {
                        try {
                            $sms->send($phone, $message, $school);
                        } catch (\Throwable $e) {
                            Log::warning("Birthday SMS failed for student {$student->id}: ".$e->getMessage());
                        }
                    }

                    if ($waEnabled && $waTemplate) {
                        try {
                            $wa->sendTemplate(
                                $phone,
                                $waTemplate,
                                WhatsAppService::bodyParams([
                                    explode(' ', $student->full_name)[0],
                                    $school->name,
                                ]),
                                'en',
                                $school,
                                'birthday'
                            );
                        } catch (\Throwable $e) {
                            Log::warning("Birthday WhatsApp failed for student {$student->id}: ".$e->getMessage());
                        }
                    }
                }
            }
        }
    }
}
