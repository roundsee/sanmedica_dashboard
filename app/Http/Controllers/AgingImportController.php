<?php

namespace App\Http\Controllers;

use App\Services\AgingDataService;
use App\Services\DashboardPayloadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AgingImportController extends Controller
{
    public function __invoke(
        Request $request,
        AgingDataService $agingData,
        DashboardPayloadService $payloadService,
    ): JsonResponse {
        $validated = $request->validate([
            'file' => ['required', 'file', 'extensions:xlsx,xls', 'max:20480'],
        ], [
            'file.required' => 'Pilih file Excel terlebih dahulu.',
            'file.extensions' => 'Format file harus .xlsx atau .xls.',
            'file.max' => 'Ukuran file maksimal 20 MB.',
        ]);

        $file = $validated['file'];
        $result = $agingData->import($file);

        return response()->json([
            'message' => sprintf(
                'Berhasil memuat penuh: %d vendor & %d penjamin/customer dari %s.',
                $result['ap'],
                $result['ar'],
                $file->getClientOriginalName(),
            ),
            'payload' => $payloadService->build(),
        ]);
    }
}
