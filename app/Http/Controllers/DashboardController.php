<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Models\MonitorCheck;
use App\Services\EndpointProbeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\UptimeMonitor\Models\Enums\UptimeStatus;
use Spatie\UptimeMonitor\Models\Monitor;

class DashboardController extends Controller
{
    public function index(): View
    {
        $monitors = Monitor::orderBy('id')->get()->map(function (Monitor $monitor) {
            $checks = MonitorCheck::where('monitor_id', $monitor->id);
            $total = (clone $checks)->count();
            $up = (clone $checks)->where('status', 'up')->count();
            $avgLatency = (clone $checks)->whereNotNull('response_time_ms')->avg('response_time_ms');

            $monitor->uptime_pct = $total > 0 ? round(($up / $total) * 100, 1) : 100.0;
            $monitor->avg_latency_ms = $avgLatency ? (int) round($avgLatency) : null;
            $monitor->recent_checks = MonitorCheck::where('monitor_id', $monitor->id)
                ->latest('checked_at')
                ->limit(10)
                ->get()
                ->reverse()
                ->values();

            return $monitor;
        });

        $stats = [
            'total_monitors' => $monitors->count(),
            'up_count' => $monitors->where('uptime_status', UptimeStatus::UP)->count(),
            'down_count' => $monitors->where('uptime_status', UptimeStatus::DOWN)->count(),
            'avg_latency_ms' => (int) round(MonitorCheck::whereNotNull('response_time_ms')->avg('response_time_ms') ?? 0),
            'open_incidents' => Incident::where('status', '!=', 'resolved')->count(),
        ];

        $incidents = Incident::with('monitor')
            ->latest('started_at')
            ->limit(15)
            ->get();

        return view('status', compact('monitors', 'stats', 'incidents'));
    }

    public function storeMonitor(Request $request, EndpointProbeService $probeService): RedirectResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'url', 'unique:monitors,url'],
            'interval' => ['required', 'integer', 'min:1', 'max:60'],
        ]);

        $monitor = Monitor::create([
            'url' => $validated['url'],
            'uptime_check_enabled' => true,
            'uptime_check_interval_in_minutes' => $validated['interval'],
            'certificate_check_enabled' => str_starts_with($validated['url'], 'https://'),
        ]);

        $check = $probeService->probe($monitor);

        return back()->with('status', "Added {$monitor->url} (initial probe: {$check->status}, {$check->response_time_ms}ms).");
    }

    public function checkNow(Monitor $monitor, EndpointProbeService $probeService): RedirectResponse
    {
        $check = $probeService->probe($monitor);

        return back()->with('status', "Probed {$monitor->url}: {$check->status} (HTTP {$check->status_code}, {$check->response_time_ms}ms).");
    }

    public function simulateToggle(Monitor $monitor, EndpointProbeService $probeService): RedirectResponse
    {
        if ($monitor->uptime_status === UptimeStatus::DOWN) {
            $probeService->recordResult($monitor, 'up', 200, random_int(45, 130));
            return back()->with('status', "Simulated recovery for {$monitor->url}. Incident auto-resolved.");
        }

        $probeService->recordResult($monitor, 'down', 503, 5000, 'Simulated 503 Service Unavailable');
        return back()->with('status', "Simulated outage for {$monitor->url}. Incident opened.");
    }

    public function destroyMonitor(Monitor $monitor): RedirectResponse
    {
        $url = (string) $monitor->url;
        $monitor->delete();

        return back()->with('status', "Removed monitor {$url}.");
    }

    public function resolveIncident(Incident $incident): RedirectResponse
    {
        $incident->update([
            'status' => 'resolved',
            'resolved_at' => now(),
            'notes' => 'Marked resolved from operations console.',
        ]);

        return back()->with('status', "Incident #{$incident->id} marked resolved.");
    }
}
