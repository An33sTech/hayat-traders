<?php

namespace App\Support;

use Carbon\CarbonInterface;

final class AppliedFilters
{
    /** Resolve text inputs, selected record names, and option labels from the query. */
    public static function fromQuery(array $fields): array
    {
        $filters = [];

        foreach ($fields as $key => $definition) {
            $value = request()->query($key);
            if (! is_scalar($value) || blank((string) $value)) {
                continue;
            }

            [$label, $display] = is_array($definition) ? $definition : [$definition, trim((string) $value)];
            if (is_array($display)) {
                $display = $display[$value] ?? null;
            }

            if (filled($display)) {
                $filters[$label] = $display;
            }
        }

        return $filters;
    }

    public static function reportPeriod(CarbonInterface $from, CarbonInterface $to): ?string
    {
        if ($to->isToday() && $from->isSameDay(today()->subDays(29))) {
            return null;
        }

        return $from->format('d M Y').' — '.$to->format('d M Y');
    }
}
