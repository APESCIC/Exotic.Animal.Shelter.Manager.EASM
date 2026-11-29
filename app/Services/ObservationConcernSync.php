<?php

namespace App\Services;

use App\Models\AnimalObservation;
use App\Models\DiaryTask;
use App\Models\ObservationType;
use App\Support\UkDate;

/**
 * Opens a diary task when a concern observation is saved. Uses a stable reminder_key
 * so editing the same animal/type/day updates the task instead of creating a second one.
 */
class ObservationConcernSync
{
    public function sync(AnimalObservation $observation, ?int $createdBy = null): void
    {
        $type = $observation->observationType ?? ObservationType::query()->find($observation->observation_type_id);
        if ($type === null || ! $type->creates_concern_task) {
            return;
        }

        $text = trim($observation->displayValue());
        if ($text === '' || $text === '—') {
            return;
        }

        $animal = $observation->animal;
        $animalName = $animal?->name ?? 'animal';
        $date = $observation->observed_on;
        $key = $this->reminderKey(
            (int) $observation->animal_id,
            (int) $type->id,
            $date?->toDateString() ?? now()->toDateString(),
        );

        $title = "Observation concern: {$type->name} — {$animalName}";
        $body = $text;
        if ($date !== null) {
            $body .= ' (observed '.UkDate::format($date).').';
        }

        $task = DiaryTask::query()->firstOrCreate(
            ['reminder_key' => $key],
            [
                'animal_id' => $observation->animal_id,
                'created_by' => $createdBy,
                'title' => $title,
                'body' => $body,
                'due_on' => $date?->toDateString() ?? now()->toDateString(),
            ],
        );

        if (! $task->wasRecentlyCreated && $task->completed_at === null) {
            $task->update([
                'title' => $title,
                'body' => $body,
                'due_on' => $date?->toDateString() ?? $task->due_on,
            ]);
        }
    }

    public function reminderKey(int $animalId, int $typeId, string $observedOn): string
    {
        return "observation-concern:{$animalId}:{$typeId}:{$observedOn}";
    }
}
