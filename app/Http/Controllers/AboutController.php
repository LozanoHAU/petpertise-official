<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Pet;
use App\Models\Staff;
use App\Models\Vaccination;
use App\Support\ClinicSchedule;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class AboutController extends Controller
{
    private const DAYS = [
        1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday',
        5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday',
    ];

    /** About Us (public). Hours, services and team are read live; the story wording lives in the view. */
    public function __invoke(ClinicSchedule $schedule): View
    {
        $weekly = $schedule->weeklyHours();

        // One row per weekday for the hours table
        $hours = collect($weekly)->map(fn (array $h, int $day) => [
            'weekday' => $day,
            'day' => self::DAYS[$day],
            'open' => $h['open'],
            'label' => $h['open'] ? $this->time($h['opens']) . ' – ' . $this->time($h['closes']) : 'Closed',
        ])->values();

        $todayWeekday = now()->isoWeekday();

        // Everything the "Open now" badge needs to keep itself correct in the browser (clinic timezone, not the visitor's)
        $clock = [
            'tz' => config('app.timezone'),
            'week' => $weekly,
            'days' => self::DAYS,
            'closed' => array_values(config('clinic.closed_dates', [])),
        ];

        $categories = collect(config('clinic.services', []))
            ->map(fn (array $s, string $slug) => [
                'slug' => $slug,
                'title' => $s['title'],
                'category' => $s['category'],
                'duration' => $s['duration'],
                'blurb' => Str::limit(strip_tags($s['description']), 150),
            ])
            ->groupBy('category');

        $team = Staff::query()
            ->orderByRaw("CASE WHEN role = 'Veterinarian' THEN 0 ELSE 1 END")
            ->orderBy('full_name')
            ->get(['staff_id', 'full_name', 'role']);

        $closures = collect(config('clinic.closed_dates', []))
            ->filter(fn (string $date) => $date >= today()->toDateString())
            ->sort()
            ->map(fn (string $date) => Carbon::parse($date)->format('F j, Y'))
            ->values();

        $stats = [
            ['label' => 'Pets registered', 'value' => Pet::count()],
            ['label' => 'Visits completed', 'value' => Appointment::where('status', 'Completed')->count()],
            ['label' => 'Vaccinations recorded', 'value' => Vaccination::count()],
        ];

        return view('user.about', [
            'hours' => $hours,
            'todayRow' => $hours->firstWhere('weekday', $todayWeekday),
            'todayWeekday' => $todayWeekday,
            'clock' => $clock,
            'categories' => $categories,
            'team' => $team,
            'closures' => $closures,
            'stats' => collect($stats)->filter(fn (array $s) => $s['value'] > 0)->values(),
        ]);
    }

    private function time(string $hhmm): string
    {
        return Carbon::createFromFormat('H:i', $hhmm)->format('g:i A');
    }
}
