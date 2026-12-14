<?php

namespace App\Http\Controllers;

use App\Models\SensorLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function index(): View
    {
        $initialLogs = SensorLog::query()
            ->where('user_id', Auth::id())
            ->latestReceived()
            ->take(30)
            ->get([
                'id',
                'temperature',
                'humidity',
                'gas_level',
                'created_at',
                'waktu_mulai',
                'waktu_selesai',
                'durasi_detik',
            ])
            ->reverse()
            ->values();

        return view('analytics', [
            'initialLogs' => $initialLogs,
        ]);
    }
}
