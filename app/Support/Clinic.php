<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Small helpers for the clinic details in config/clinic.php, so every page builds
 * map links and the opening-hours line the same way.
 */
class Clinic
{
    private const DAYS = [
        1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday',
        5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday',
    ];

    /** Google Maps page for the clinic. */
    public static function mapsUrl(): string
    {
        return 'https://www.google.com/maps/search/?api=1&query=' . urlencode(self::place());
    }

    /** Turn-by-turn directions from wherever the visitor is to the clinic. */
    public static function directionsUrl(): string
    {
        return 'https://www.google.com/maps/dir/?api=1&destination=' . urlencode(self::place());
    }

    /** Embeddable map (no API key needed) with the clinic pinned. */
    public static function mapEmbedUrl(): string
    {
        return 'https://maps.google.com/maps?q=' . urlencode(self::place())
            . '&z=' . (int) config('clinic.map.zoom', 17) . '&output=embed';
    }

    /** What Google Maps searches for: the clinic's Google listing when 'map.query' is set, otherwise the lat/lng pin. */
    public static function place(): string
    {
        return filled(config('clinic.map.query')) ? config('clinic.map.query') : self::latLng();
    }

    public static function latLng(): string
    {
        return config('clinic.map.lat') . ',' . config('clinic.map.lng');
    }

    /**
     * The weekly hours in one line, read live from the clinic schedule so it always matches the booking calendar.
     * e.g. "8:00 AM to 5:00 PM, Mondays to Saturdays".
     */
    public static function hoursSummary(): string
    {
        return once(function () {
            $groups = [];

            foreach (app(ClinicSchedule::class)->weeklyHours() as $day => $h) {
                if (! $h['open']) {
                    continue;
                }

                $last = array_key_last($groups);
                if ($last !== null
                    && $groups[$last]['to'] === $day - 1
                    && $groups[$last]['opens'] === $h['opens']
                    && $groups[$last]['closes'] === $h['closes']) {
                    $groups[$last]['to'] = $day;
                } else {
                    $groups[] = ['from' => $day, 'to' => $day, 'opens' => $h['opens'], 'closes' => $h['closes']];
                }
            }

            if ($groups === []) {
                return 'Please call the clinic for opening hours';
            }

            $days = fn (array $g) => $g['from'] === $g['to']
                ? self::DAYS[$g['from']] . 's'
                : self::DAYS[$g['from']] . 's to ' . self::DAYS[$g['to']] . 's';
            $time = fn (array $g) => self::time($g['opens']) . ' to ' . self::time($g['closes']);

            if (count($groups) === 1) {
                return $time($groups[0]) . ', ' . $days($groups[0]);
            }

            return collect($groups)->map(fn (array $g) => $days($g) . ': ' . $time($g))->implode('; ');
        });
    }

    private static function time(string $hhmm): string
    {
        return Carbon::createFromFormat('H:i', $hhmm)->format('g:i A');
    }
}
