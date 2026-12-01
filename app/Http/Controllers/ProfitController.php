<?php

namespace App\Http\Controllers;

use App\Services\ProfitDistribution;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class ProfitController extends Controller
{
    public function index(Request $request, ProfitDistribution $distribution)
    {
        $validated = $request->validate([
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:'.now()->year],
        ]);
        $month = (int) ($validated['month'] ?? now()->month);
        $year = (int) ($validated['year'] ?? now()->year);
        $monthStart = CarbonImmutable::create($year, $month, 1)->startOfDay();
        $yearStart = CarbonImmutable::create($year, 1, 1)->startOfDay();

        return view('profit.index', [
            'month' => $month,
            'year' => $year,
            'monthly' => $distribution->calculate($monthStart, $monthStart->endOfMonth()),
            'yearly' => $distribution->calculate($yearStart, $yearStart->endOfYear()),
        ]);
    }
}
