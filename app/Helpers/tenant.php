<?php

if (!function_exists('current_school')) {
    function current_school(): ?\App\Models\School {
        return request()->attributes->get('current_school');
    }
}

if (!function_exists('current_school_id')) {
    function current_school_id(): ?int {
        return request()->attributes->get('current_school_id');
    }
}

if (!function_exists('school_currency')) {
    function school_currency(): string {
        return current_school()?->currency()
            ?? config('school-erp.documents.currency', 'GHS');
    }
}

if (!function_exists('school_date')) {
    function school_date($date, ?string $fallback = null): string {
        if (!$date) return $fallback ?? '—';
        $format = current_school()?->getSetting('date_format', 'd M Y') ?? 'd M Y';
        return \Carbon\Carbon::parse($date)->format($format);
    }
}

if (!function_exists('school_number')) {
    function school_number(float $amount): string {
        $decimals = (int) (current_school()?->getSetting('currency_decimals', 2) ?? 2);
        return number_format($amount, $decimals);
    }
}

if (!function_exists('school_money')) {
    function school_money(float $amount): string {
        return school_currency() . ' ' . school_number($amount);
    }
}

if (!function_exists('school_setting')) {
    function school_setting(string $key, $default = null) {
        return current_school()?->getSetting($key, $default) ?? $default;
    }
}

if (!function_exists('school_primary_color')) {
    function school_primary_color(): string {
        return current_school()?->getSetting('primary_color', '#059669') ?? '#059669';
    }
}
