<?php

namespace App\Gdpr;

use App\Models\SubjectAccessRequest;
use Carbon\Carbon;

class SarDueDate
{
    public static function calculate(SubjectAccessRequest $sar): Carbon
    {
        $anchors = array_filter([
            $sar->received_on?->toDateString(),
            $sar->id_received_on?->toDateString(),
            $sar->fee_paid_on?->toDateString(),
        ]);

        $start = Carbon::parse(max($anchors))->startOfDay();

        if ($sar->clarification_asked_on && $sar->clarification_answered_on) {
            $asked = Carbon::parse($sar->clarification_asked_on)->startOfDay();
            $answered = Carbon::parse($sar->clarification_answered_on)->startOfDay();
            if ($answered->greaterThanOrEqualTo($asked)) {
                $paused = (int) $asked->diffInDays($answered);
                $start = $start->copy()->addDays($paused);
            }
        }

        $due = EnglandWalesWorkingDay::addOneMonth($start);

        $months = (int) ($sar->extension_months ?? 0);
        if ($months > 0 && $sar->extension_notice_on) {
            for ($i = 0; $i < $months; $i++) {
                $due = EnglandWalesWorkingDay::addOneMonth($due);
            }
        }

        return $due;
    }

    public static function canExtend(SubjectAccessRequest $sar, ?Carbon $today = null): bool
    {
        $today ??= now()->startOfDay();
        $start = Carbon::parse($sar->received_on)->startOfDay();
        $firstMonthEnd = EnglandWalesWorkingDay::addOneMonth($start);

        return $today->lessThanOrEqualTo($firstMonthEnd) && $sar->extension_notice_on === null;
    }
}
