<?php

namespace App\Services;

use App\Models\Incident;
use App\Models\MonitorCheck;
use Illuminate\Support\Facades\Http;
use Spatie\UptimeMonitor\Models\Enums\UptimeStatus;
use Spatie\UptimeMonitor\Models\Monitor;
use Throwable;

class EndpointProbeService
{
    /**
     * Run a live HTTP health check against a monitor, record latency, and manage incidents.
     */
    public function probe(Monitor $monitor): MonitorCheck
    {
        $start = microtime(true);
        $status = 'down';
        $statusCode = null;
        $errorMessage = null;

        try {
            $response = Http::timeout(5)->get((string) $monitor->url);
            $statusCode = $response->status();
            if ($response->successful()) {
                $status = 'up';
            } else {
                $errorMessage = "HTTP {$statusCode} returned from endpoint.";
            }
        } catch (Throwable $e) {
            $errorMessage = $e->getMessage();
        }

        $latencyMs = (int) round((microtime(true) - $start) * 1000);

        return $this->recordResult($monitor, $status, $statusCode, $latencyMs, $errorMessage);
    }

    public function recordResult(
        Monitor $monitor,
        string $status,
        ?int $statusCode,
        int $latencyMs,
        ?string $errorMessage = null
    ): MonitorCheck {
        $now = now();

        $check = MonitorCheck::create([
            'monitor_id' => $monitor->id,
            'status' => $status,
            'status_code' => $statusCode,
            'response_time_ms' => $latencyMs,
            'error_message' => $errorMessage,
            'checked_at' => $now,
        ]);

        if ($status === 'up') {
            $monitor->update([
                'uptime_status' => UptimeStatus::UP,
                'uptime_last_check_date' => $now,
                'uptime_status_last_change_date' => $monitor->uptime_status !== UptimeStatus::UP ? $now : $monitor->uptime_status_last_change_date,
                'uptime_check_failure_reason' => null,
                'uptime_check_times_failed_in_a_row' => 0,
            ]);

            Incident::where('monitor_id', $monitor->id)
                ->where('status', '!=', 'resolved')
                ->update([
                    'status' => 'resolved',
                    'resolved_at' => $now,
                    'notes' => 'Auto-resolved after endpoint recovered with HTTP ' . ($statusCode ?? 200) . '.',
                ]);
        } else {
            $monitor->update([
                'uptime_status' => UptimeStatus::DOWN,
                'uptime_last_check_date' => $now,
                'uptime_status_last_change_date' => $monitor->uptime_status !== UptimeStatus::DOWN ? $now : $monitor->uptime_status_last_change_date,
                'uptime_check_failure_reason' => $errorMessage,
                'uptime_check_times_failed_in_a_row' => ($monitor->uptime_check_times_failed_in_a_row ?? 0) + 1,
            ]);

            $hasOpenIncident = Incident::where('monitor_id', $monitor->id)
                ->where('status', '!=', 'resolved')
                ->exists();

            if (! $hasOpenIncident) {
                Incident::create([
                    'monitor_id' => $monitor->id,
                    'title' => "Endpoint unreachable: {$monitor->url}",
                    'severity' => 'critical',
                    'status' => 'investigating',
                    'notes' => $errorMessage,
                    'started_at' => $now,
                ]);
            }
        }

        return $check;
    }
}
