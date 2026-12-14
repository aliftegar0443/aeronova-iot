<?php

namespace App\Http\Controllers;

use App\Models\SensorLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SensorLogController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'tanggal' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
        ]);
        $date = $request->filled('tanggal') ? $validated['tanggal'] : null;
        $logs = SensorLog::query()
            ->where('user_id', Auth::id())
            ->when(
                $date !== null,
                static fn (Builder $query) => $query->whereDate('waktu_mulai', $date),
            )
            ->latestReceived()
            ->paginate(10)
            ->withQueryString();

        return view('monitoring', compact('logs'));
    }

    public function export(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'tanggal' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
        ]);
        $date = $validated['tanggal'] ?? null;
        $sensorLogs = SensorLog::query()
            ->where('user_id', Auth::id())
            ->when(
                $date !== null,
                static fn (Builder $query) => $query->whereDate('waktu_mulai', $date),
            )
            ->orderByDesc('waktu_mulai');
        $fileName = 'Riwayat_Sensor_AeroNova_'.($date ?? 'Semua').'.csv';

        return response()->streamDownload(function () use ($sensorLogs): void {
            $handle = fopen('php://output', 'wb');

            if ($handle === false) {
                throw new RuntimeException('Unable to open the CSV output stream.');
            }

            try {
                if (fwrite($handle, "\xEF\xBB\xBF") !== 3) {
                    throw new RuntimeException('Unable to write the UTF-8 BOM to the CSV output stream.');
                }

                $headers = [
                    'No',
                    'Waktu Mulai',
                    'Waktu Selesai',
                    'Durasi (Detik)',
                    'Suhu (C)',
                    'Kelembapan (%)',
                    'Kadar Asap (PPM)',
                    'Jarak Pandang (CM)',
                    'Status Kipas',
                ];

                if (fputcsv($handle, $headers, ',', '"', '', "\r\n") === false) {
                    throw new RuntimeException('Unable to write the CSV header.');
                }

                $number = 1;

                foreach ($sensorLogs->cursor() as $sensorLog) {
                    $values = [
                        $number++,
                        $sensorLog->waktu_mulai?->format('Y-m-d H:i:s') ?? '',
                        $sensorLog->waktu_selesai?->format('Y-m-d H:i:s') ?? '',
                        $sensorLog->durasi_detik,
                        $sensorLog->temperature,
                        $sensorLog->humidity,
                        $sensorLog->gas_level,
                        $sensorLog->distance,
                        $sensorLog->relay_status ? 'ON' : 'OFF',
                    ];

                    if (fputcsv($handle, $values, ',', '"', '', "\r\n") === false) {
                        throw new RuntimeException('Unable to write a sensor row to the CSV output stream.');
                    }
                }
            } finally {
                fclose($handle);
            }
        }, null, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$fileName.'"',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        abort_unless($user instanceof User, 401);

        $user->sensorLogs()->create($this->sensorAttributes($this->validateSensorLog($request)));

        return back()->with('success', 'Data sensor manual berhasil ditambahkan.');
    }

    public function update(Request $request, int $sensorLog): RedirectResponse
    {
        $sensorLogRecord = SensorLog::query()
            ->where('user_id', Auth::id())
            ->findOrFail($sensorLog);
        $sensorLogRecord->update($this->sensorAttributes($this->validateSensorLog($request)));

        return back()->with('success', 'Data sensor berhasil diperbarui.');
    }

    public function destroy(int $sensorLog): RedirectResponse
    {
        $sensorLogRecord = SensorLog::query()
            ->where('user_id', Auth::id())
            ->findOrFail($sensorLog);
        $sensorLogRecord->delete();

        return back()->with('success', 'Data sensor berhasil dihapus.');
    }

    /**
     * @return array{
     *     waktu_mulai: string,
     *     waktu_selesai: string,
     *     suhu: float,
     *     kelembapan: float,
     *     kadar_asap: int,
     *     jarak_pandang: int,
     *     status_kipas: string
     * }
     */
    private function validateSensorLog(Request $request): array
    {
        $validated = $request->validate([
            'waktu_mulai' => ['required', 'date'],
            'waktu_selesai' => ['required', 'date', 'after_or_equal:waktu_mulai'],
            'suhu' => ['required', 'numeric', 'between:-40,125'],
            'kelembapan' => ['required', 'numeric', 'between:0,100'],
            'kadar_asap' => ['required', 'integer', 'between:0,3000'],
            'jarak_pandang' => ['required', 'integer', 'between:0,200'],
            'status_kipas' => ['required', 'in:ON,OFF'],
        ], [
            'waktu_selesai.after_or_equal' => 'Waktu selesai tidak boleh sebelum waktu mulai.',
        ]);

        return [
            'waktu_mulai' => (string) $validated['waktu_mulai'],
            'waktu_selesai' => (string) $validated['waktu_selesai'],
            'suhu' => (float) $validated['suhu'],
            'kelembapan' => (float) $validated['kelembapan'],
            'kadar_asap' => (int) $validated['kadar_asap'],
            'jarak_pandang' => (int) $validated['jarak_pandang'],
            'status_kipas' => (string) $validated['status_kipas'],
        ];
    }

    /**
     * @param array{
     *     waktu_mulai: string,
     *     waktu_selesai: string,
     *     suhu: float,
     *     kelembapan: float,
     *     kadar_asap: int,
     *     jarak_pandang: int,
     *     status_kipas: string
     * } $validated
     * @return array{
     *     temperature: float,
     *     humidity: float,
     *     distance: int,
     *     gas_level: int,
     *     relay_status: bool,
     *     waktu_mulai: string,
     *     waktu_selesai: string,
     *     durasi_detik: int
     * }
     */
    private function sensorAttributes(array $validated): array
    {
        $startTime = Carbon::parse($validated['waktu_mulai']);
        $endTime = Carbon::parse($validated['waktu_selesai']);

        return [
            'temperature' => (float) $validated['suhu'],
            'humidity' => (float) $validated['kelembapan'],
            'distance' => (int) $validated['jarak_pandang'],
            'gas_level' => (int) $validated['kadar_asap'],
            'relay_status' => $validated['status_kipas'] === 'ON',
            'waktu_mulai' => $startTime->toDateTimeString(),
            'waktu_selesai' => $endTime->toDateTimeString(),
            'durasi_detik' => (int) $startTime->diffInSeconds($endTime),
        ];
    }
}
