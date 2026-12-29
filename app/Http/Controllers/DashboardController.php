<?php

namespace App\Http\Controllers;

use App\Services\DashboardPayloadService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(DashboardPayloadService $payloadService): View
    {
        return view('dashboard', [
            'payload' => $payloadService->build(),
            'config' => [
                'importUrl' => route('aging.import'),
                'resetUrl' => route('aging.reset'),
                'exportApUrl' => route('aging.export', ['type' => 'ap']),
                'exportArUrl' => route('aging.export', ['type' => 'ar']),
            ],
        ]);
    }
}
