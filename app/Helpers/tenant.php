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
    /**
     * Return the currency symbol configured for the current school.
     * Falls back to the config default ('GHS') if no school is available.
     */
    function school_currency(): string {
        return current_school()?->currency()
            ?? config('school-erp.documents.currency', 'GHS');
    }
}
