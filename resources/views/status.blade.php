<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StatusPulse — Uptime, SSL & Incident Monitor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .uptime-bar { display: inline-flex; gap: 3px; align-items: center; }
        .uptime-tick { width: 8px; height: 22px; border-radius: 2px; display: inline-block; }
        .tick-up { background-color: #198754; }
        .tick-down { background-color: #dc3545; }
    </style>
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark mb-4">
    <div class="container">
        <span class="navbar-brand fw-semibold">StatusPulse Monitor</span>
        <span class="text-secondary small">Powered by Laravel 12 &amp; spatie/laravel-uptime-monitor</span>
    </div>
</nav>

<div class="container pb-5">
    @if(session('status'))
        <div class="alert alert-info alert-dismissible fade show">
            {{ session('status') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <!-- Overall System Banner -->
    @if($stats['down_count'] === 0)
        <div class="alert alert-success d-flex justify-content-between align-items-center shadow-sm border-0 mb-4">
            <span class="fw-semibold">All Systems Operational</span>
            <span class="small">{{ $stats['up_count'] }} / {{ $stats['total_monitors'] }} endpoints healthy</span>
        </div>
    @else
        <div class="alert alert-danger d-flex justify-content-between align-items-center shadow-sm border-0 mb-4">
            <span class="fw-semibold">Partial Service Outage Detected</span>
            <span class="small">{{ $stats['down_count'] }} endpoint(s) down · {{ $stats['open_incidents'] }} open incident(s)</span>
        </div>
    @endif

    <!-- KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card shadow-sm border-0"><div class="card-body">
                <div class="text-muted small">Endpoints Up</div>
                <div class="fs-3 fw-bold text-success">{{ $stats['up_count'] }} / {{ $stats['total_monitors'] }}</div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0"><div class="card-body">
                <div class="text-muted small">Endpoints Down</div>
                <div class="fs-3 fw-bold text-danger">{{ $stats['down_count'] }}</div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0"><div class="card-body">
                <div class="text-muted small">Avg Response Latency</div>
                <div class="fs-3 fw-bold text-primary">{{ $stats['avg_latency_ms'] }} ms</div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0"><div class="card-body">
                <div class="text-muted small">Open Incidents</div>
                <div class="fs-3 fw-bold text-warning">{{ $stats['open_incidents'] }}</div>
            </div></div>
        </div>
    </div>

    <!-- Add Endpoint Form -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white fw-semibold">Add Monitored Endpoint (Runs Immediate Live Probe)</div>
        <div class="card-body">
            <form method="POST" action="{{ route('monitors.store') }}" class="row g-2 align-items-end">
                @csrf
                <div class="col-md-7">
                    <label class="form-label small text-muted mb-1">Endpoint URL</label>
                    <input type="url" name="url" class="form-control form-control-sm" placeholder="https://example.com" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted mb-1">Check Interval (minutes)</label>
                    <input type="number" name="interval" class="form-control form-control-sm" value="5" min="1" max="60" required>
                </div>
                <div class="col-md-2 d-grid">
                    <button class="btn btn-sm btn-primary">Add &amp; Probe</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Monitors Table -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white fw-semibold">Monitored Endpoints &amp; Recent Uptime</div>
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Endpoint</th>
                        <th>Status</th>
                        <th>Last 10 Checks</th>
                        <th>Uptime</th>
                        <th>Avg Latency</th>
                        <th>SSL Certificate</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($monitors as $monitor)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $monitor->url }}</div>
                            @if($monitor->uptime_check_failure_reason)
                                <small class="text-danger">{{ $monitor->uptime_check_failure_reason }}</small>
                            @else
                                <small class="text-muted">Every {{ $monitor->uptime_check_interval_in_minutes }}m</small>
                            @endif
                        </td>
                        <td>
                            @if($monitor->uptime_status === \Spatie\UptimeMonitor\Models\Enums\UptimeStatus::UP)
                                <span class="badge bg-success">UP</span>
                            @else
                                <span class="badge bg-danger">DOWN</span>
                            @endif
                        </td>
                        <td>
                            <div class="uptime-bar" title="Recent checks (oldest to newest)">
                                @foreach($monitor->recent_checks as $c)
                                    <span class="uptime-tick {{ $c->status === 'up' ? 'tick-up' : 'tick-down' }}"
                                          title="{{ $c->status }} ({{ $c->response_time_ms }}ms)"></span>
                                @endforeach
                            </div>
                        </td>
                        <td><strong>{{ $monitor->uptime_pct }}%</strong></td>
                        <td>{{ $monitor->avg_latency_ms ? $monitor->avg_latency_ms . ' ms' : '—' }}</td>
                        <td>
                            @if($monitor->certificate_check_enabled && $monitor->certificate_expiration_date)
                                <span class="badge bg-info text-dark">Valid</span>
                                <small class="text-muted d-block">Exp {{ $monitor->certificate_expiration_date->diffForHumans() }}</small>
                            @else
                                <span class="text-muted small">N/A</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex flex-wrap gap-1">
                                <form method="POST" action="{{ route('monitors.check', $monitor) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-primary py-0 px-2">Check Now</button>
                                </form>
                                <form method="POST" action="{{ route('monitors.simulate', $monitor) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-warning py-0 px-2">
                                        {{ $monitor->uptime_status === \Spatie\UptimeMonitor\Models\Enums\UptimeStatus::DOWN ? 'Recover' : 'Sim Down' }}
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('monitors.destroy', $monitor) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger py-0 px-2">Remove</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">No endpoints configured yet.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Incident Timeline -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white fw-semibold">Incident Timeline</div>
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <th>Incident</th>
                        <th>Severity</th>
                        <th>Status</th>
                        <th>Started</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($incidents as $incident)
                    <tr>
                        <td>#{{ $incident->id }}</td>
                        <td>
                            <div class="fw-semibold">{{ $incident->title }}</div>
                            @if($incident->notes)
                                <small class="text-muted">{{ $incident->notes }}</small>
                            @endif
                        </td>
                        <td><span class="badge bg-danger">{{ $incident->severity }}</span></td>
                        <td>
                            <span class="badge {{ $incident->status === 'resolved' ? 'bg-success' : 'bg-warning text-dark' }}">
                                {{ $incident->status }}
                            </span>
                        </td>
                        <td class="small text-muted">{{ $incident->started_at->diffForHumans() }}</td>
                        <td>
                            @if($incident->status !== 'resolved')
                                <form method="POST" action="{{ route('incidents.resolve', $incident) }}">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-success py-0 px-2">Resolve</button>
                                </form>
                            @else
                                <span class="text-muted small">Resolved {{ $incident->resolved_at?->diffForHumans() }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No incidents recorded.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
