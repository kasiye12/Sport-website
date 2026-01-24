@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1 class="h2">Upcoming Matches</h1>
                <div>
                    <a href="{{ route('events.today') }}" class="btn btn-outline-primary btn-sm">Today's Matches</a>
                    <a href="{{ route('events.live') }}" class="btn btn-outline-danger btn-sm">Live Matches</a>
                    <a href="{{ route('events.finished') }}" class="btn btn-outline-secondary btn-sm">Finished Matches</a>
                </div>
            </div>

            @if(isset($error))
                <div class="alert alert-danger">
                    {{ $error }}
                </div>
            @endif

            @if($events->isEmpty())
                <div class="alert alert-info">
                    No upcoming matches scheduled at the moment.
                </div>
            @else
                <div class="row">
                    @foreach($formattedEvents as $event)
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card h-100 shadow-sm">
                            <div class="card-header bg-light">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div class="d-flex align-items-center">
                                        @if($event['league']['logo'])
                                            <img src="{{ asset('storage/' . $event['league']['logo']) }}" 
                                                 alt="{{ $event['league']['name'] }}" 
                                                 class="me-2" style="width: 20px; height: 20px;">
                                        @endif
                                        <small class="text-muted">{{ $event['league']['name'] }}</small>
                                    </div>
                                    <small class="text-muted">{{ $event['date'] }} {{ $event['time'] }}</small>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <!-- Home Team -->
                                    <div class="col-5 text-end">
                                        <div class="d-flex flex-column align-items-end">
                                            @if($event['home_team']['logo'])
                                                <img src="{{ asset('storage/' . $event['home_team']['logo']) }}" 
                                                     alt="{{ $event['home_team']['name'] }}" 
                                                     class="mb-2" style="width: 40px; height: 40px;">
                                            @endif
                                            <h6 class="mb-0">{{ $event['home_team']['name'] }}</h6>
                                            <small class="text-muted">{{ $event['home_team']['short_name'] }}</small>
                                        </div>
                                    </div>
                                    
                                    <!-- VS -->
                                    <div class="col-2 text-center">
                                        <div class="vs-circle">VS</div>
                                        <div class="mt-2">
                                            <span class="badge bg-info">{{ $event['status'] }}</span>
                                        </div>
                                    </div>
                                    
                                    <!-- Away Team -->
                                    <div class="col-5 text-start">
                                        <div class="d-flex flex-column align-items-start">
                                            @if($event['away_team']['logo'])
                                                <img src="{{ asset('storage/' . $event['away_team']['logo']) }}" 
                                                     alt="{{ $event['away_team']['name'] }}" 
                                                     class="mb-2" style="width: 40px; height: 40px;">
                                            @endif
                                            <h6 class="mb-0">{{ $event['away_team']['name'] }}</h6>
                                            <small class="text-muted">{{ $event['away_team']['short_name'] }}</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mt-3 pt-3 border-top">
                                    <div class="row text-center">
                                        <div class="col-6">
                                            <small class="text-muted d-block">Venue</small>
                                            <small class="text-dark">{{ $event['venue'] }}</small>
                                        </div>
                                        <div class="col-6">
                                            <small class="text-muted d-block">Broadcast</small>
                                            <small class="text-dark">TBC</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer bg-transparent">
                                <div class="d-flex justify-content-between">
                                    <a href="{{ route('events.show', $event['id']) }}" 
                                       class="btn btn-sm btn-outline-primary">View Details</a>
                                    <button class="btn btn-sm btn-outline-success">Set Reminder</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

<style>
.vs-circle {
    width: 40px;
    height: 40px;
    background: #f8f9fa;
    border: 2px solid #dee2e6;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: bold;
    margin: 0 auto;
}
</style>
@endsection