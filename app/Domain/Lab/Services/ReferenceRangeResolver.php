<?php

declare(strict_types=1);

namespace App\Domain\Lab\Services;

use App\Domain\Lab\Models\LabParameter;
use App\Domain\Lab\Models\LabReferenceRange;
use Carbon\Carbon;

class ReferenceRangeResolver
{
    /**
     * Resolve the matched reference range for a parameter, age (days) and sex.
     *
     * @return array{low: ?float, high: ?float, critical_low: ?float, critical_high: ?float, text_range: ?string}
     */
    public function resolve(LabParameter|int $parameter, int $ageInDays, string $sex = 'both'): array
    {
        $parameterId = $parameter instanceof LabParameter ? $parameter->id : $parameter;
        $normalizedSex = $this->normalizeSex($sex);

        // 1. Try exact sex + matching age bracket (narrowest bracket first)
        $range = LabReferenceRange::where('parameter_id', $parameterId)
            ->where('sex', $normalizedSex)
            ->where('age_from_days', '<=', $ageInDays)
            ->where('age_to_days', '>=', $ageInDays)
            ->orderByRaw('(age_to_days - age_from_days) ASC')
            ->first();

        // 2. Fallback to 'both' + matching age bracket (narrowest bracket first)
        if (! $range && $normalizedSex !== 'both') {
            $range = LabReferenceRange::where('parameter_id', $parameterId)
                ->where('sex', 'both')
                ->where('age_from_days', '<=', $ageInDays)
                ->where('age_to_days', '>=', $ageInDays)
                ->orderByRaw('(age_to_days - age_from_days) ASC')
                ->first();
        }

        // 3. Fallback to universal all-ages 'both' range (0..43800) only — never leak e.g. New Born to Adult
        if (! $range) {
            $range = LabReferenceRange::where('parameter_id', $parameterId)
                ->where('sex', 'both')
                ->where('age_from_days', 0)
                ->where('age_to_days', '>=', 43800)
                ->first();
        }

        if (! $range) {
            return [
                'low' => null,
                'high' => null,
                'critical_low' => null,
                'critical_high' => null,
                'text_range' => null,
            ];
        }

        return [
            'low' => $range->low !== null ? (float) $range->low : null,
            'high' => $range->high !== null ? (float) $range->high : null,
            'critical_low' => $range->critical_low !== null ? (float) $range->critical_low : null,
            'critical_high' => $range->critical_high !== null ? (float) $range->critical_high : null,
            'text_range' => $range->text_range,
        ];
    }

    /**
     * Normalize patient sex string to 'male', 'female', or 'both'.
     */
    public function normalizeSex(?string $sex): string
    {
        $normalized = strtolower(trim((string) $sex));
        if (in_array($normalized, ['m', 'male'], true)) {
            return 'male';
        }
        if (in_array($normalized, ['f', 'female'], true)) {
            return 'female';
        }

        return 'both';
    }

    /**
     * Calculate exact age in days from a Patient model (using DOB if available, else age in years).
     */
    public function resolveAgeInDaysForPatient(?object $patient): int
    {
        if (! $patient) {
            return 365 * 30;
        }

        if (! empty($patient->dob)) {
            try {
                $dob = Carbon::parse($patient->dob);
                $days = (int) $dob->diffInDays(Carbon::now(), false);
                if ($days >= 0) {
                    return $days;
                }
            } catch (\Throwable) {
                // Fall back to age column
            }
        }

        return $this->calculateAgeInDays((int) ($patient->age ?? 30));
    }

    /**
     * Return the standard age bracket metadata for a given age in days.
     *
     * @return array{name: string, from: int, to: int}
     */
    public function resolveBracketForAge(int $ageInDays): array
    {
        if ($ageInDays <= 30) {
            return ['name' => 'New Born', 'from' => 0, 'to' => 30];
        }
        if ($ageInDays <= 365) {
            return ['name' => 'Infant', 'from' => 31, 'to' => 365];
        }
        if ($ageInDays <= 4015) {
            return ['name' => 'Child', 'from' => 366, 'to' => 4015];
        }

        return ['name' => 'Adult', 'from' => 4016, 'to' => 43800];
    }

    /**
     * Convert age in years, months or days to total days.
     */
    public function calculateAgeInDays(int $ageYears, int $months = 0, int $days = 0): int
    {
        return ($ageYears * 365) + ($months * 30) + $days;
    }
}
