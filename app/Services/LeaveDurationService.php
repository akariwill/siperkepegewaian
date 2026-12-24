<?php

namespace App\Services;

use App\Enums\DayBasis;
use App\Models\Holiday;
use App\Models\LeaveType;
use Carbon\CarbonImmutable;
use Illuminate\Validation\ValidationException;

class LeaveDurationService
{
    /**
     * Menentukan tanggal selesai berdasarkan jenis cuti.
     * Cuti Melahirkan dihitung tiga bulan kalender dikurangi satu hari.
     */
    public function resolveEndDate(
        LeaveType $type,
        string $startDate,
        ?string $requestedEndDate
    ): string {
        $start = CarbonImmutable::parse($startDate)->startOfDay();

        if ($this->isMaternityLeave($type)) {
            return $start
                ->addMonthsNoOverflow(3)
                ->subDay()
                ->toDateString();
        }

        if (! $requestedEndDate) {
            throw ValidationException::withMessages([
                'end_date' => 'Tanggal selesai cuti wajib diisi.',
            ]);
        }

        $end = CarbonImmutable::parse($requestedEndDate)->startOfDay();

        if ($end->lt($start)) {
            throw ValidationException::withMessages([
                'end_date' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            ]);
        }

        return $end->toDateString();
    }

    /**
     * Menghitung durasi sekaligus memvalidasi batas maksimum jenis cuti.
     */
    public function calculate(
        LeaveType $type,
        string $startDate,
        string $endDate
    ): int {
        $start = CarbonImmutable::parse($startDate)->startOfDay();

        $resolvedEndDate = $this->resolveEndDate(
            $type,
            $startDate,
            $endDate
        );

        $end = CarbonImmutable::parse($resolvedEndDate)->startOfDay();

        if ($end->lt($start)) {
            throw ValidationException::withMessages([
                'end_date' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            ]);
        }

        $this->validateMaximumCalendarPeriod($type, $start, $end);

        // Cuti Bersama mengikuti kalender resmi pemerintah,
        // bukan rentang tanggal bebas.
        if ($this->isCollectiveLeave($type)) {
            return $this->calculateCollectiveLeaveDuration($start, $end);
        }

        $holidayDates = $type->day_basis === DayBasis::Working
            ? Holiday::query()
                ->whereBetween('holiday_date', [
                    $start->toDateString(),
                    $end->toDateString(),
                ])
                ->pluck('holiday_date')
                ->map(fn ($date) => substr((string) $date, 0, 10))
                ->all()
            : [];

        $duration = 0;

        for (
            $date = $start;
            $date->lte($end);
            $date = $date->addDay()
        ) {
            if (
                $type->day_basis === DayBasis::Calendar
                || (
                    ! $date->isWeekend()
                    && ! in_array(
                        $date->toDateString(),
                        $holidayDates,
                        true
                    )
                )
            ) {
                $duration++;
            }
        }

        if (
            $type->max_days !== null
            && $duration > $type->max_days
        ) {
            throw ValidationException::withMessages([
                'end_date' => "Durasi cuti melebihi batas {$type->max_days} hari.",
            ]);
        }

        return $duration;
    }

    /**
     * Menghitung Cuti Bersama berdasarkan tanggal resmi yang terdaftar.
     *
     * Rentang boleh melewati akhir pekan atau hari libur resmi.
     * Setiap hari kerja dalam rentang harus merupakan tanggal
     * Cuti Bersama atau hari libur resmi lainnya.
     */
    private function calculateCollectiveLeaveDuration(
        CarbonImmutable $start,
        CarbonImmutable $end
    ): int {
        $startDate = $start->toDateString();
        $endDate = $end->toDateString();

        $holidayRecords = Holiday::query()
            ->whereBetween('holiday_date', [$startDate, $endDate])
            ->get(['holiday_date', 'name']);

        $allHolidayDates = $holidayRecords
            ->map(fn ($holiday) => $holiday->holiday_date->format('Y-m-d'))
            ->all();

        $collectiveDates = $holidayRecords
            ->filter(
                fn ($holiday) => str_starts_with(
                    strtolower($holiday->name),
                    'cuti bersama'
                )
            )
            ->map(fn ($holiday) => $holiday->holiday_date->format('Y-m-d'))
            ->unique()
            ->values()
            ->all();

        if (
            ! in_array($startDate, $collectiveDates, true)
            || ! in_array($endDate, $collectiveDates, true)
        ) {
            throw ValidationException::withMessages([
                'end_date' => 'Tanggal mulai dan selesai Cuti Bersama harus sesuai tanggal resmi pemerintah yang terdaftar.',
            ]);
        }

        for (
            $date = $start;
            $date->lte($end);
            $date = $date->addDay()
        ) {
            if ($date->isWeekend()) {
                continue;
            }

            $dateString = $date->toDateString();

            if (
                ! in_array($dateString, $collectiveDates, true)
                && ! in_array($dateString, $allHolidayDates, true)
            ) {
                throw ValidationException::withMessages([
                    'end_date' => 'Rentang Cuti Bersama tidak boleh mencakup hari kerja yang bukan tanggal resmi Cuti Bersama.',
                ]);
            }
        }

        // Durasi menghitung jumlah tanggal Cuti Bersama resmi,
        // bukan seluruh hari kalender dalam rentang.
        return count($collectiveDates);
    }

    /**
     * Batas maksimum berdasarkan bulan kalender untuk jenis cuti PNS.
     */
    private function maximumPeriodMonths(LeaveType $type): ?int
    {
        return match (strtoupper(trim((string) $type->code))) {
            'PNS-BESAR' => 3,
            'PNS-ALASAN-PENTING' => 1,
            'PNS-CLTN' => 36,
            default => null,
        };
    }

    /**
     * Memastikan tanggal selesai tidak melampaui batas kalender.
     */
    private function validateMaximumCalendarPeriod(
        LeaveType $type,
        CarbonImmutable $start,
        CarbonImmutable $end
    ): void {
        $maximumMonths = $this->maximumPeriodMonths($type);

        if ($maximumMonths === null) {
            return;
        }

        $maximumEndDate = $start
            ->addMonthsNoOverflow($maximumMonths)
            ->subDay();

        if ($end->gt($maximumEndDate)) {
            $limitLabel = match ($maximumMonths) {
                1 => '1 bulan kalender',
                3 => '3 bulan kalender',
                36 => '3 tahun kalender',
                default => "{$maximumMonths} bulan kalender",
            };

            throw ValidationException::withMessages([
                'end_date' => "Durasi {$type->name} tidak boleh melebihi {$limitLabel}.",
            ]);
        }
    }

    private function isCollectiveLeave(LeaveType $type): bool
    {
        return str_ends_with(
            strtoupper(trim((string) $type->code)),
            '-BERSAMA'
        ) || str_contains(
            strtolower((string) $type->name),
            'cuti bersama'
        );
    }

    private function isMaternityLeave(LeaveType $type): bool
    {
        return str_contains(
            strtoupper((string) $type->code),
            'MELAHIRKAN'
        ) || str_contains(
            strtolower((string) $type->name),
            'melahirkan'
        );
    }
}