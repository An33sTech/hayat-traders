<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class PrintLimits
{
    public const DOCUMENTS = 100;

    public const REPORT_ROWS = 1000;

    public static function fetch(Builder $query, int $maximum): Collection
    {
        $relations = $query->getEagerLoads();
        $rows = $query->withoutEagerLoads()->limit($maximum + 1)->get();

        if ($rows->count() > $maximum) {
            throw ValidationException::withMessages([
                'print' => "Print limit exceeded ({$maximum} records). Narrow your filters or date range and try again.",
            ]);
        }

        return $relations ? $rows->load($relations) : $rows;
    }
}
