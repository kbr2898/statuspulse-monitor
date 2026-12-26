<?php

namespace Database\Seeders;

use App\Models\Incident;
use App\Models\MonitorCheck;
use Illuminate\Database\Seeder;
use Spatie\UptimeMonitor\Models\Enums\CertificateStatus;
use Spatie\UptimeMonitor\Models\Enums\UptimeStatus;
use Spatie\UptimeMonitor\Models\Monitor;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (Monitor::count() > 0) {
            return;
        }

        $endpoints = [
            ['url' => 'https://laravel.com', 'status' => UptimeStatus::UP, 'lat' => 112, 'cert_days' => 75],
            ['url' => 'https://api.github.com', 'status' => UptimeStatus::UP, 'lat' => 84, 'cert_days' => 60],
            ['url' => 'https://cloudflare.com', 'status' => UptimeStatus::UP, 'lat' => 42, 'cert_days' => 88],
            ['url' => 'https://httpbin.org/status/200', 'status' => UptimeStatus::UP, 'lat' => 195, 'cert_days' => 50],
            ['url' => 'https://status.example-service.test/health', 'status' => UptimeStatus::DOWN, 'lat' => 5000, 'cert_days' => 12],
        ];

        foreach ($endpoints as $ep) {
            $isUp = $ep['status'] === UptimeStatus::UP;
            $monitor = Monitor::create([
                'url' => $ep['url'],
                'uptime_check_enabled' => true,
                'uptime_check_interval_in_minutes' => 5,
                'uptime_status' => $ep['status'],
                'uptime_last_check_date' => now()->subMinutes(2),
                'uptime_status_last_change_date' => now()->subHours(6),
                'uptime_check_failure_reason' => $isUp ? null : 'Connection timed out after 5000ms',
                'uptime_check_times_failed_in_a_row' => $isUp ? 0 : 3,
                'certificate_check_enabled' => true,
                'certificate_status' => CertificateStatus::VALID,
                'certificate_expiration_date' => now()->addDays($ep['cert_days']),
                'certificate_issuer' => "Let's Encrypt",
            ]);

            for ($i = 9; $i >= 0; $i--) {
                $checkUp = $isUp || $i > 2;
                MonitorCheck::create([
                    'monitor_id' => $monitor->id,
                    'status' => $checkUp ? 'up' : 'down',
                    'status_code' => $checkUp ? 200 : 503,
                    'response_time_ms' => $checkUp ? max(25, $ep['lat'] + random_int(-15, 25)) : 5000,
                    'error_message' => $checkUp ? null : '503 Service Unavailable',
                    'checked_at' => now()->subMinutes($i * 5),
                ]);
            }

            if (! $isUp) {
                Incident::create([
                    'monitor_id' => $monitor->id,
                    'title' => "Endpoint unreachable: {$ep['url']}",
                    'severity' => 'critical',
                    'status' => 'investigating',
                    'notes' => 'Connection timed out after 5000ms during scheduled probe.',
                    'started_at' => now()->subMinutes(15),
                ]);
            }
        }
    }
}
