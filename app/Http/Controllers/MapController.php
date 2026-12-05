<?php

namespace App\Http\Controllers;

use App\Support\ClinicSchedule;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;

class MapController extends Controller
{
    private const DAYS = [
        1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday',
        5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday',
    ];

    /** View Map (public): the clinic's pin, address, weekly hours and directions. Hours are read live. */
    public function __invoke(ClinicSchedule $schedule): View
    {
        $today = now()->isoWeekday();

        $hours = collect($schedule->weeklyHours())->map(fn (array $h, int $day) => [
            'day' => self::DAYS[$day],
            'today' => $day === $today,
            'label' => $h['open'] ? $this->time($h['opens']) . ' – ' . $this->time($h['closes']) : 'Closed',
        ])->values();

        $closedToday = in_array(today()->toDateString(), config('clinic.closed_dates', []), true);

        return view('user.map', [
            'hours' => $hours,
            'todayLabel' => $closedToday ? 'Closed today' : (($row = $hours->firstWhere('today', true)) && $row['label'] !== 'Closed'
                ? 'Open today ' . $row['label']
                : 'Closed today'),
        ]);
    }

    private function time(string $hhmm): string
    {
        return Carbon::createFromFormat('H:i', $hhmm)->format('g:i A');
    }
}
