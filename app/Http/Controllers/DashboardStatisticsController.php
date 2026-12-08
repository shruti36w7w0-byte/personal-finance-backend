<?php

namespace App\Http\Controllers;

use App\Services\DashboardStatisticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardStatisticsController extends Controller
{
    public function __construct(
        private DashboardStatisticsService $statisticsService
    ) {
    }

    /**
     * Dashboard chart statistics.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $month = (int) $request->query('month', now()->month);
            $year = (int) $request->query('year', now()->year);

            if ($month < 1 || $month > 12) {
                return response()->json([
                    'success' => false,
                    'message' => 'Month must be between 1 and 12.',
                ], 400);
            }

            if ($year < 2000 || $year > 2100) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid year.',
                ], 400);
            }

            $statistics = $this->statisticsService->getStatistics(
                $request->user()->id,
                $month,
                $year
            );

            return response()->json([
                'success' => true,
                'message' => 'Dashboard statistics fetched successfully.',
                'data' => $statistics,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Unable to fetch dashboard statistics.',
            ], 500);
        }
    }
}
