<?php

namespace Tests\Unit;

use App\Support\AcademicYear;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class AcademicYearTest extends TestCase
{
    public function test_range_matches_required_boundaries(): void
    {
        [$start, $end] = AcademicYear::range('2026-2027');

        $this->assertSame('2026-09-15 00:00:00', $start->format('Y-m-d H:i:s'));
        $this->assertSame('2027-09-14 23:59:59', $end->format('Y-m-d H:i:s'));
    }

    public function test_dates_are_mapped_to_correct_academic_year(): void
    {
        $this->assertSame('2025-2026', AcademicYear::labelForDate(Carbon::parse('2026-09-14')));
        $this->assertSame('2026-2027', AcademicYear::labelForDate(Carbon::parse('2026-09-15')));
        $this->assertSame('2026-2027', AcademicYear::labelForDate(Carbon::parse('2026-09-30')));
        $this->assertSame('2026-2027', AcademicYear::labelForDate(Carbon::parse('2027-09-14')));
        $this->assertSame('2027-2028', AcademicYear::labelForDate(Carbon::parse('2027-09-15')));
    }

    public function test_there_is_no_gap_between_academic_years(): void
    {
        $this->assertSame('2025-2026', AcademicYear::defaultLabel(Carbon::parse('2026-09-14')));
        $this->assertSame('2026-2027', AcademicYear::defaultLabel(Carbon::parse('2026-09-15')));
    }

    public function test_payment_range_covers_corresponding_following_payment_months(): void
    {
        [$start, $end] = AcademicYear::paymentCreatedAtRange('2026-2027');

        $this->assertSame('2026-10-01', $start->toDateString());
        $this->assertSame('2027-10-31', $end->toDateString());
    }

    public function test_contains_includes_both_boundary_dates(): void
    {
        $this->assertTrue(AcademicYear::contains('2026-2027', '2026-09-15'));
        $this->assertTrue(AcademicYear::contains('2026-2027', '2027-09-14'));
        $this->assertFalse(AcademicYear::contains('2026-2027', '2026-09-14'));
        $this->assertFalse(AcademicYear::contains('2026-2027', '2027-09-15'));
    }
}
