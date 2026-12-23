<?php

namespace App\Http\Controllers;

use DateTimeImmutable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

abstract class Controller
{
    use AuthorizesRequests;

    /** Read a scalar query filter without letting array inputs reach the query builder. */
    protected function stringFilter(Request $request, string $key): string
    {
        $value = $request->input($key);

        return is_string($value) ? trim($value) : '';
    }

    /** Read a date query filter as Y-m-d, ignoring malformed or non-scalar values. */
    protected function dateFilter(Request $request, string $key): ?string
    {
        $value = $this->stringFilter($request, $key);

        if ($value === '' || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date && $date->format('Y-m-d') === $value ? $value : null;
    }
}
