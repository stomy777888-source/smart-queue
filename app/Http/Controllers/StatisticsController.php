<?php

namespace App\Http\Controllers;

use App\Models\Clinic;
use App\Support\Statistics;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StatisticsController extends Controller
{
    private const PERIODS = [1, 7, 30];

    public function __invoke(Request $request): View
    {
        $days = in_array($request->integer('days'), self::PERIODS, true) ? $request->integer('days') : 30;

        // Today is not finished yet, so it would make the longer periods look quieter than they are
        $until = $days === 1 ? CarbonImmutable::today() : CarbonImmutable::yesterday();
        $now = new Statistics($days, $until);
        $before = $now->before();

        $arrivals = $now->arrivals();
        $waits = $now->waitByClinic();

        return view('statistics', [
            'periods' => self::PERIODS,
            'days' => $days,
            'wait' => $now->averageWait(),
            'waitBefore' => $before->averageWait(),
            'endings' => $now->endings(),
            'arrivals' => $arrivals,
            'hours' => $arrivals->flatMap->keys()->unique()->sort()->values(),
            'most' => $arrivals->flatten()->max(),
            // The longest wait first: that is the clinic that needs help
            'clinics' => Clinic::findMany($waits->keys())->sortByDesc(fn (Clinic $clinic) => $waits[$clinic->id])->values(),
            'waits' => $waits,
        ]);
    }
}
