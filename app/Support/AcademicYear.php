<?php

namespace App\Support;

use Carbon\Carbon;
use InvalidArgumentException;

final class AcademicYear
{
    public const SESSION_KEY = 'selected_academic_year';
    public const SESSION_PREFIX = 'selected_academic_year_'; // compatibility with earlier builds

    /**
     * Връща етикет във формат 2026-2027 според учебната година,
     * която започва на 15 септември и приключва на 14 септември включително.
     */
    public static function labelForDate(Carbon|string|null $date = null): string
    {
        $date = $date instanceof Carbon
            ? $date->copy()
            : Carbon::parse($date ?? now('Europe/Sofia'));

        $year = (int) $date->year;
        $month = (int) $date->month;
        $day = (int) $date->day;

        if ($month > 9 || ($month === 9 && $day >= 15)) {
            return self::makeLabel($year);
        }

        return self::makeLabel($year - 1);
    }

    /**
     * Текущата учебна година за зададената дата.
     */
    public static function defaultLabel(Carbon|string|null $date = null): string
    {
        return self::labelForDate($date);
    }

    public static function makeLabel(int $startYear): string
    {
        return $startYear . '-' . ($startYear + 1);
    }

    public static function isValidLabel(?string $label): bool
    {
        if (!$label || !preg_match('/^(\d{4})-(\d{4})$/', $label, $matches)) {
            return false;
        }

        return ((int) $matches[2]) === ((int) $matches[1] + 1);
    }

    public static function startYear(string $label): int
    {
        self::assertValid($label);
        return (int) substr($label, 0, 4);
    }

    /** @return array{0: Carbon, 1: Carbon} */
    public static function range(string $label): array
    {
        self::assertValid($label);

        $startYear = self::startYear($label);

        $start = Carbon::create($startYear, 9, 15, 0, 0, 0, 'Europe/Sofia')->startOfDay();
        $end = Carbon::create($startYear + 1, 9, 14, 23, 59, 59, 'Europe/Sofia')->endOfDay();

        return [$start, $end];
    }

    /**
     * Плащането в системата се отнася за предходния календарен месец.
     * При учебна година 15.09-14.09 съответните плащания попадат от
     * октомври на началната година до октомври на следващата година включително.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function paymentCreatedAtRange(string $label): array
    {
        [$start, $end] = self::range($label);

        return [
            $start->copy()->addMonthNoOverflow()->startOfMonth(),
            $end->copy()->addMonthNoOverflow()->endOfMonth(),
        ];
    }

    public static function selected(string $system): string
    {
        self::assertSystem($system);

        $selected = session(self::SESSION_KEY);

        // Ако има стойност от по-ранна версия, прехвърляме я към глобалния избор.
        if (!self::isValidLabel($selected)) {
            $legacySelected = session(self::SESSION_PREFIX . $system);
            $selected = self::isValidLabel($legacySelected) ? $legacySelected : self::defaultLabel();
            session([self::SESSION_KEY => $selected]);
        }

        return $selected;
    }

    /** @return array{0: Carbon, 1: Carbon} */
    public static function selectedRange(string $system): array
    {
        return self::range(self::selected($system));
    }

    public static function isSelectedCurrent(string $system): bool
    {
        return self::selected($system) === self::defaultLabel();
    }

    /**
     * Генерира динамичен списък: една предстояща + текущата + 7 предходни години.
     * Винаги включва текущо избраната година, дори ако е извън този диапазон.
     *
     * @return array<int, string>
     */
    public static function options(?string $selected = null): array
    {
        $defaultStartYear = self::startYear(self::defaultLabel());
        $startYears = range($defaultStartYear + 1, $defaultStartYear - 7);

        if ($selected && self::isValidLabel($selected)) {
            $selectedStartYear = self::startYear($selected);
            if (!in_array($selectedStartYear, $startYears, true)) {
                $startYears[] = $selectedStartYear;
                rsort($startYears, SORT_NUMERIC);
            }
        }

        return array_map(fn (int $year) => self::makeLabel($year), $startYears);
    }

    public static function displayLabel(string $label): string
    {
        self::assertValid($label);
        return str_replace('-', '/', $label);
    }

    public static function periodText(string $label): string
    {
        [$start, $end] = self::range($label);

        return $start->format('d.m.Y') . ' – ' . $end->format('d.m.Y');
    }

    /**
     * Подходяща дата по подразбиране за форма в избраната учебна година.
     */
    public static function defaultDateInSelectedRange(string $system): string
    {
        [$start, $end] = self::selectedRange($system);
        $today = Carbon::today('Europe/Sofia');

        if ($today->lt($start)) {
            return $start->toDateString();
        }

        if ($today->gt($end)) {
            return $end->toDateString();
        }

        return $today->toDateString();
    }

    public static function contains(string $label, Carbon|string $date): bool
    {
        [$start, $end] = self::range($label);
        $date = $date instanceof Carbon ? $date->copy() : Carbon::parse($date, 'Europe/Sofia');

        return $date->betweenIncluded($start, $end);
    }

    private static function assertValid(string $label): void
    {
        if (!self::isValidLabel($label)) {
            throw new InvalidArgumentException('Невалиден формат на учебна година: ' . $label);
        }
    }

    private static function assertSystem(string $system): void
    {
        if (!in_array($system, ['english'], true)) {
            throw new InvalidArgumentException('Невалидна система.');
        }
    }
}
