<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\SystemNotification;
use Illuminate\Support\Collection;

class NotificationService
{
    public static function send(User $user, string $type, string $title, string $message, array $extra = []): void
    {
        $user->notify(new SystemNotification(
            type: $type,
            title: $title,
            message: $message,
            priority: $extra['priority'] ?? 'info',
            actionUrl: $extra['action_url'] ?? null,
            icon: $extra['icon'] ?? null,
            module: $extra['module'] ?? null,
        ));
    }

    public static function sendToMany(Collection|array $users, string $type, string $title, string $message, array $extra = []): void
    {
        $notification = new SystemNotification(
            type: $type,
            title: $title,
            message: $message,
            priority: $extra['priority'] ?? 'info',
            actionUrl: $extra['action_url'] ?? null,
            icon: $extra['icon'] ?? null,
            module: $extra['module'] ?? null,
        );

        foreach ($users as $user) {
            $user->notify($notification);
        }
    }

    public static function sendToRole(string $role, string $type, string $title, string $message, array $extra = []): void
    {
        $schoolId = current_school()?->id;
        $users = User::where('is_active', true)
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->role($role)->get();

        self::sendToMany($users, $type, $title, $message, $extra);
    }

    public static function sendToSchoolAdmins(string $type, string $title, string $message, array $extra = []): void
    {
        $schoolId = current_school()?->id;
        $admins = User::where('is_active', true)
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))
            ->whereIn('role', ['admin', 'super_admin'])
            ->get();

        self::sendToMany($admins, $type, $title, $message, $extra);
    }

    // ── Finance ──

    public static function paymentReceived(User $user, string $studentName, float $amount, string $currency = 'GHS'): void
    {
        self::send($user, 'payment_received', 'Payment Received',
            "{$currency} " . number_format($amount, 2) . " received from {$studentName}.",
            ['priority' => 'success', 'module' => 'finance', 'icon' => 'currency']);
    }

    public static function feeOverdue(User $user, string $studentName, string $feeType): void
    {
        self::send($user, 'fee_overdue', 'Fee Overdue',
            "{$studentName}'s {$feeType} payment is overdue.",
            ['priority' => 'warning', 'module' => 'finance', 'icon' => 'alert']);
    }

    // ── Grades ──

    public static function gradesPublished(User $user, string $className, string $subject, string $term): void
    {
        self::send($user, 'grades_published', 'Grades Published',
            "Grades for {$subject} ({$className}) have been published for {$term}.",
            ['priority' => 'info', 'module' => 'academics', 'icon' => 'academic']);
    }

    // ── Attendance ──

    public static function lowAttendance(User $user, string $studentName, float $percentage): void
    {
        self::send($user, 'low_attendance', 'Low Attendance Alert',
            "{$studentName}'s attendance has dropped to " . round($percentage) . "%.",
            ['priority' => 'danger', 'module' => 'attendance', 'icon' => 'alert']);
    }

    // ── Discipline ──

    public static function disciplineAction(User $user, string $studentName, string $action): void
    {
        self::send($user, 'discipline_action', 'Discipline Record',
            "A {$action} has been recorded for {$studentName}.",
            ['priority' => 'warning', 'module' => 'discipline', 'icon' => 'shield']);
    }

    // ── System ──

    public static function systemAlert(User $user, string $title, string $message): void
    {
        self::send($user, 'system_alert', $title, $message,
            ['priority' => 'danger', 'module' => 'system', 'icon' => 'system']);
    }

    public static function settingChanged(User $user, string $setting, string $changedBy): void
    {
        self::send($user, 'setting_changed', 'Settings Updated',
            "'{$setting}' was updated by {$changedBy}.",
            ['priority' => 'info', 'module' => 'settings', 'icon' => 'cog']);
    }
}
