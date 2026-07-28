<?php

namespace App\Observers;

use App\Models\House;
use App\Models\Student;
use App\Events\HouseCapacityWarning;

class HouseObserver
{
    /**
     * After saving a house, update is_closed if capacity is reached.
     */
    public function saved(House $house): void
    {
        $this->syncClosedStatus($house);
    }

    /**
     * Model::increment()/decrement() (how HouseService adjusts current_count on
     * every student assignment) only fire 'updating'/'updated', never 'saving'/'saved' —
     * so this mirrors saved() to keep is_closed accurate on that path too.
     */
    public function updated(House $house): void
    {
        $this->syncClosedStatus($house);
    }

    private function syncClosedStatus(House $house): void
    {
        if ($house->isDirty('current_count') || $house->isDirty('capacity')) {
            $shouldBeClosed = $house->current_count >= $house->capacity;

            if ($shouldBeClosed && !$house->is_closed) {
                $house->updateQuietly(['is_closed' => true]);
            }

            // Trigger 90% capacity alert
            if ($house->isNearCapacity() && !$shouldBeClosed) {
                event(new HouseCapacityWarning($house));
            }
        }
    }
}
