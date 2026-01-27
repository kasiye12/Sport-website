<!DOCTYPE html>
<html>
<head>
    <title>All Events</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <div class="container mt-5">
        <h1>All Events</h1>
        
        @if($events->isEmpty())
            <div class="alert alert-warning">
                No events found. Please run: <code>php artisan sports:sync --today</code>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Match</th>
                            <th>League</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Score</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($events as $event)
                            <tr>
                                <td>{{ $event->id }}</td>
                                <td>
                                    {{ $event->homeTeam->short_name ?? 'HOME' }} vs 
                                    {{ $event->awayTeam->short_name ?? 'AWAY' }}
                                </td>
                                <td>{{ $event->league->short_name ?? 'N/A' }}</td>
                                <td>{{ $event->event_date->format('M d, H:i') }}</td>
                                <td>
                                    @if($event->status == 'live')
                                        <span class="badge bg-danger">LIVE</span>
                                    @elseif($event->status == 'finished')
                                        <span class="badge bg-success">FINISHED</span>
                                    @elseif($event->status == 'scheduled')
                                        <span class="badge bg-warning">SCHEDULED</span>
                                    @else
                                        <span class="badge bg-secondary">{{ $event->status }}</span>
                                    @endif
                                </td>
                                <td>
                                    {{ $event->home_team_score ?? 0 }} - {{ $event->away_team_score ?? 0 }}
                                </td>
                                <td>
                                    <a href="{{ route('events.show', $event->id) }}" class="btn btn-sm btn-primary">View</a>
                                    <a href="{{ route('events.statistics', $event->id) }}" class="btn btn-sm btn-info">Stats</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            
            {{ $events->links() }}
        @endif
        
        <div class="mt-4">
            <a href="{{ route('events.live') }}" class="btn btn-success">Live Events</a>
            <a href="{{ route('events.today') }}" class="btn btn-primary">Today's Events</a>
            <a href="{{ route('events.upcoming') }}" class="btn btn-warning">Upcoming Events</a>
        </div>
    </div>
</body>
</html>