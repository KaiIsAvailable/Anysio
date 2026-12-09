<?php

namespace Tests\Unit;

use App\Services\LeaseActivityService;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

class LeaseActivityRangeTest extends TestCase
{
    private function range(?int $start, ?int $end, string $today = '2027-03-15'): array
    {
        [$first, $last] = (new LeaseActivityService())->range($start, $end, Carbon::parse($today));

        return [$first->format('Y-m'), $last->format('Y-m')];
    }

    public function test_no_years_shows_the_last_12_months_up_to_this_month(): void
    {
        $this->assertSame(['2026-04', '2027-03'], $this->range(null, null));
        $this->assertSame(['2026-01', '2026-12'], $this->range(null, null, '2026-12-09'));
    }

    public function test_years_cover_january_of_the_start_to_december_of_the_end(): void
    {
        $this->assertSame(['2025-01', '2026-12'], $this->range(2025, 2026));
        $this->assertSame(['2026-01', '2026-12'], $this->range(2026, null));
        $this->assertSame(['2024-01', '2024-12'], $this->range(null, 2024));
    }

    public function test_years_the_wrong_way_round_are_swapped_and_long_ranges_are_capped(): void
    {
        $this->assertSame(['2024-01', '2026-12'], $this->range(2026, 2024));
        $this->assertSame(['2022-01', '2026-12'], $this->range(2015, 2026));
    }
}
