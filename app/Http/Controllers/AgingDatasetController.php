<?php

namespace App\Http\Controllers;

use App\Services\AgingDataService;
use App\Services\DashboardPayloadService;
use Illuminate\Http\JsonResponse;

class AgingDatasetController extends Controller
{
    public function destroy(
        AgingDataService $agingData,
        DashboardPayloadService $payloadService,
    ): JsonResponse {
        $agingData->resetToDefault();

        return response()->json([
            'message' => 'Data aging dikembalikan ke ringkasan bawaan.',
            'payload' => $payloadService->build(),
        ]);
    }
}
