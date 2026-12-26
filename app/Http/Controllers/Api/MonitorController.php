<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Incident;
use App\Models\MonitorCheck;
use App\Services\EndpointProbeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\UptimeMonitor\Models\Monitor;

class MonitorController extends Controller
{
    public function __construct(private readonly EndpointProbeService $probeService) {}

    public function index(): JsonResponse
    {
        $monitors = Monitor::orderBy('id')->get()->map(function (Monitor $monitor) {
            $checks = MonitorCheck::where('monitor_id', $monitor->id);
            $total = (clone $checks)->count();
            $up = (clone $checks)->where('status', 'up')->count();
            $avgLatency = (clone $checks)->whereNotNull('response_time_ms')->avg('response_time_ms');

            return [
                'id' => $monitor->id,
                'url' => (string) $monitor->url,
                'uptime_status' => $monitor->uptime_status,
                'uptime_percentage' => $total > 0 ? round(($up / $total) * 100, 2) : 100.0,
                'avg_latency_ms' => $avgLatency ? (int) round($avgLatency) : null,
                'certificate_status' => $monitor->certificate_status,
                'last_checked_at' => $monitor->uptime_last_check_date,
            ];
        });

        return response()->json(['data' => $monitors]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'url', 'unique:monitors,url'],
            'uptime_check_interval_in_minutes' => ['sometimes', 'integer', 'min:1', 'max:60'],
            'certificate_check_enabled' => ['sometimes', 'boolean'],
        ]);

        $monitor = Monitor::create([
            'url' => $validated['url'],
            'uptime_check_enabled' => true,
            'uptime_check_interval_in_minutes' => $validated['uptime_check_interval_in_minutes'] ?? 5,
            'certificate_check_enabled' => $validated['certificate_check_enabled'] ?? str_starts_with($validated['url'], 'https://'),
        ]);

        return response()->json(['data' => $monitor], 201);
    }

    public function check(Monitor $monitor): JsonResponse
    {
        $check = $this->probeService->probe($monitor);

        return response()->json([
            'monitor' => $monitor->fresh(),
            'check' => $check,
        ]);
    }

    public function destroy(Monitor $monitor): JsonResponse
    {
        $monitor->delete();

        return response()->json(['message' => 'Monitor deleted.']);
    }

    public function incidents(): JsonResponse
    {
        return response()->json([
            'data' => Incident::with('monitor')->latest('started_at')->get(),
        ]);
    }

    public function resolveIncident(Request $request, Incident $incident): JsonResponse
    {
        $incident->update([
            'status' => 'resolved',
            'resolved_at' => now(),
            'notes' => $request->input('notes', 'Resolved via API.'),
        ]);

        return response()->json(['data' => $incident->fresh()]);
    }
}
