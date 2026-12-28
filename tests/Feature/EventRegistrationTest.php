<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/** Each listener must be registered once, or every SMS/receipt/audit entry happens twice. */
class EventRegistrationTest extends TestCase
{
    public function test_no_listener_is_registered_twice(): void
    {
        foreach (Event::getRawListeners() as $event => $listeners) {
            $names = array_map(
                fn ($l) => is_string($l) ? explode('@', $l)[0] : (is_array($l) ? (is_object($l[0]) ? get_class($l[0]) : $l[0]) : spl_object_hash((object) $l)),
                $listeners
            );
            // Only our own listeners (the framework adds its unused email-verification listener per provider).
            $names = array_values(array_filter($names, fn ($n) => str_starts_with($n, 'App\\')));
            $this->assertSame(count($names), count(array_unique($names)), "Duplicate listener for {$event}");
        }

        $this->assertCount(1, Event::getRawListeners()[\App\Events\LetterStatusChanged::class]);
    }
}
