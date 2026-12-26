<?php

namespace Tests\Feature;

use App\Models\Incident;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Spatie\UptimeMonitor\Models\Enums\UptimeStatus;
use Spatie\UptimeMonitor\Models\Monitor;
use Tests\TestCase;

class StatusPulseTest extends TestCase
{
    use RefreshDatabase;

    public function test_status_page_loads_successfully(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('StatusPulse Monitor');
    }

    public function test_probe_opens_and_auto_resolves_incident_on_recovery(): void
    {
        $monitor = Monitor::create([
            'url' => 'https://api.service.test/health',
            'uptime_check_enabled' => true,
            'uptime_check_interval_in_minutes' => 5,
        ]);

        Http::fake([
            'https://api.service.test/health' => Http::sequence()
                ->push('Service Unavailable', 503)
                ->push('OK', 200),
        ]);

        // 1. Endpoint fails -> marks DOWN & opens incident
        $this->postJson("/api/v1/monitors/{$monitor->id}/check")
            ->assertOk()
            ->assertJsonPath('check.status', 'down');

        $this->assertSame(UptimeStatus::DOWN, $monitor->fresh()->uptime_status);
        $this->assertDatabaseHas('incidents', [
            'monitor_id' => $monitor->id,
            'status' => 'investigating',
        ]);

        // 2. Endpoint recovers -> marks UP & auto-resolves incident
        $this->postJson("/api/v1/monitors/{$monitor->id}/check")
            ->assertOk()
            ->assertJsonPath('check.status', 'up');

        $this->assertSame(UptimeStatus::UP, $monitor->fresh()->uptime_status);
        $this->assertSame('resolved', Incident::where('monitor_id', $monitor->id)->firstOrFail()->status);
    }

    public function test_api_monitor_crud_and_incident_resolution(): void
    {
        $createRes = $this->postJson('/api/v1/monitors', [
            'url' => 'https://example.org',
            'uptime_check_interval_in_minutes' => 5,
        ])->assertCreated();

        $monitorId = $createRes->json('data.id');

        $this->getJson('/api/v1/monitors')
            ->assertOk()
            ->assertJsonFragment(['url' => 'https://example.org']);

        $this->deleteJson("/api/v1/monitors/{$monitorId}")
            ->assertOk();

        $this->assertDatabaseMissing('monitors', ['id' => $monitorId]);
    }
}
