<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Counts lease events per month for the dashboard "Lease Activity" chart.
 * By default it covers the last 12 months ending with the current month (for example Apr 26 - Mar 27);
 * with a start and end year it covers January of the start year to December of the end year.
 *
 * Each event is counted once, in the month it happened:
 * - New:       a first lease (no parent term) starts.        Date: start_date
 * - Renew:     a renewal term starts.                         Date: start_date
 * - End:       a lease ended and is still waiting for renewal or check-out (status End). Date: end_date
 * - Check Out: a tenant checked out.                          Date: checked_out_at
 * Cancelled leases are never counted.
 */
class LeaseActivityService
{
    public const TYPES = ['New', 'Renew', 'End', 'Check Out'];

    public const MONTHS = 12;

    /** Longest range a user can pick, in years, so the chart stays readable. */
    public const MAX_YEARS = 5;

    /**
     * First and last month to show. With no years: the last 12 months up to $today.
     * With one year only, that single year. Years given the wrong way round are swapped,
     * and a range longer than MAX_YEARS keeps the latest MAX_YEARS years.
     *
     * @return array{0: Carbon, 1: Carbon} [first month, last month], both on day 1.
     */
    public function range(?int $startYear, ?int $endYear, ?CarbonInterface $today = null): array
    {
        if ($startYear === null && $endYear === null) {
            $last = Carbon::instance($today ?? now())->startOfMonth();

            return [$last->copy()->subMonths(self::MONTHS - 1), $last];
        }

        $startYear ??= $endYear;
        $endYear ??= $startYear;
        [$startYear, $endYear] = [min($startYear, $endYear), max($startYear, $endYear)];
        $startYear = max($startYear, $endYear - self::MAX_YEARS + 1);

        return [Carbon::create($startYear, 1, 1)->startOfDay(), Carbon::create($endYear, 12, 1)->startOfDay()];
    }

    /** Years that hold any lease date, plus this year and next, newest first. */
    public function availableYears(Builder $leases): array
    {
        $earliest = (clone $leases)->whereNull('leases.cancelled_at')->min('leases.start_date');
        $first = $earliest ? Carbon::parse($earliest)->year : now()->year;

        return range(now()->year + 1, min($first, now()->year));
    }

    /**
     * @param  Builder  $leases  Leases the user may see (account scope already applied).
     * @param  CarbonInterface  $firstMonth  Any day in the first month to show.
     * @param  CarbonInterface  $lastMonth  Any day in the last month to show.
     * @return array{from: string, to: string, months: list<string>, series: array<string, list<int>>, totals: array<string, int>, busiest: array<string, ?string>}
     */
    public function monthly(Builder $leases, CarbonInterface $firstMonth, CarbonInterface $lastMonth): array
    {
        $first = Carbon::instance($firstMonth)->startOfMonth();
        $last = Carbon::instance($lastMonth)->startOfMonth();
        $monthCount = ($last->year - $first->year) * 12 + $last->month - $first->month + 1;
        $from = $first->toDateString();
        $to = $last->copy()->endOfMonth()->toDateString();

        // Month keys in order ("2026-04" => 0, ...) and their labels ("Apr 26").
        $index = $months = [];
        for ($month = $first->copy(), $i = 0; $i < $monthCount; $month->addMonth(), $i++) {
            $index[$month->format('Y-m')] = $i;
            $months[] = $month->format('M y');
        }

        $running = (clone $leases)->whereNull('leases.cancelled_at');
        $dates = [
            'New' => (clone $running)->whereNull('leases.parent_lease_id')->whereBetween('leases.start_date', [$from, $to])->pluck('leases.start_date'),
            'Renew' => (clone $running)->whereNotNull('leases.parent_lease_id')->whereBetween('leases.start_date', [$from, $to])->pluck('leases.start_date'),
            'End' => (clone $running)->where('leases.status', 'End')->whereBetween('leases.end_date', [$from, $to])->pluck('leases.end_date'),
            'Check Out' => (clone $running)->whereNotNull('leases.checked_out_at')->whereBetween('leases.checked_out_at', [$from, $to.' 23:59:59'])->pluck('leases.checked_out_at'),
        ];

        $series = $totals = $busiest = [];
        foreach ($dates as $type => $values) {
            $counts = array_fill(0, $monthCount, 0);
            foreach ($values as $date) {
                $key = ($date instanceof CarbonInterface ? $date : Carbon::parse($date))->format('Y-m');
                if (isset($index[$key])) {
                    $counts[$index[$key]]++;
                }
            }

            $series[$type] = $counts;
            $totals[$type] = array_sum($counts);
            $peak = max($counts);
            // Every month that shares the highest count, e.g. "Mar 26, Jul 26".
            $busiest[$type] = $peak > 0
                ? implode(', ', array_map(fn (int $i) => $months[$i], array_keys($counts, $peak, true)))
                : null;
        }

        return [
            'from' => $months[0],
            'to' => $months[$monthCount - 1],
            'months' => $months,
            'series' => $series,
            'totals' => $totals,
            'busiest' => $busiest,
        ];
    }
}
