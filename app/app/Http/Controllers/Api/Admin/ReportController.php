<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\AggregateReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    public function __invoke(Request $request, AggregateReport $report): JsonResponse
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'facility_id' => ['nullable', 'integer', Rule::exists('health_facilities', 'id')],
        ]);

        $facilityId = $request->user()->isAdministrator()
            ? (isset($filters['facility_id']) ? (int) $filters['facility_id'] : null)
            : $request->user()->facility_id;

        return response()->json(['data' => $report->build(
            isset($filters['from']) ? Carbon::parse($filters['from'])->startOfDay() : now()->subWeeks(11)->startOfWeek(),
            isset($filters['to']) ? Carbon::parse($filters['to'])->endOfDay() : now()->endOfDay(),
            $facilityId,
        )]);
    }
}
