<?php

namespace App\Helpers;

use Carbon\Carbon;
use Illuminate\Http\Request;

class DateRangeHelper
{

    public static  function getDateRange(Request $request): array
    {
        $range = $request->input('date_range', 'current_month');
        $now = Carbon::now();

        switch ($range) {
            case 'today':
                return [
                    'start' => $now->startOfDay(),
                    'end' => $now->copy()->endOfDay(),
                ];
            case 'last_seven_days':
                return [
                    'start' => $now->subDays(7),
                    'end' => Carbon::now(),
                ];
            case 'this_week':
                return [
                    'start' => $now->startOfWeek(),
                    'end' => $now->copy()->endOfWeek(),
                ];
            case 'current_month':
                return [
                    'start' => $now->startOfMonth(),
                    'end' => $now->copy()->endOfMonth(),
                ];
            case 'last_month':
                return [
                    'start' => $now->subMonth()->startOfMonth(),
                    'end' => $now->subMonth()->endOfMonth(),
                ];
            case 'last_3_months':
                return [
                    'start' => $now->subMonths(3)->startOfDay(),
                    'end' => Carbon::now(),
                ];
            case 'last_6_months':
                return [
                    'start' => $now->subMonths(6)->startOfDay(),
                    'end' => Carbon::now(),
                ];
            case 'this_year':
                return [
                    'start' => $now->startOfYear(),
                    'end' => Carbon::now(),
                ];
            case 'custom':
                return [
                    'start' => Carbon::parse($request->input('from_date')),
                    'end' => Carbon::parse($request->input('to_date')),
                ];
            default:
                return [
                    'start' => $now->startOfMonth(),
                    'end' => $now->endOfMonth(),
                ];
        }
    }
}