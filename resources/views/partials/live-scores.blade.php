@if(count($liveEvents) > 0)
    @foreach($liveEvents as $event)
    <div class="p-4 hover:bg-gray-50 transition live-match" 
         data-match-id="{{ $event->id }}"
         data-status="{{ $event->status }}">
        <div class="flex justify-between items-center mb-2">
            <span class="text-xs font-medium text-gray-500">{{ $event->league->name ?? 'Unknown League' }}</span>
            @if($event->status === 'live')
            <span class="text-xs bg-red-100 text-red-800 px-2 py-1 rounded-full">
                <i class="fas fa-circle animate-pulse mr-1"></i>LIVE
            </span>
            @elseif($event->status === 'finished')
            <span class="text-xs bg-green-100 text-green-800 px-2 py-1 rounded-full">
                FINISHED
            </span>
            @else
            <span class="text-xs bg-blue-100 text-blue-800 px-2 py-1 rounded-full">
                UPCOMING
            </span>
            @endif
        </div>
        
        <div class="flex items-center justify-between">
            <div class="flex-1">
                <div class="font-bold">{{ $event->homeTeam->short_name ?? $event->homeTeam->name }}</div>
                <div class="text-xs text-gray-600">{{ $event->homeTeam->name ?? 'Unknown Team' }}</div>
            </div>
            <div class="text-center mx-2">
                <div class="text-xl font-bold live-score" 
                     data-home-score="{{ $event->home_team_score ?? 0 }}"
                     data-away-score="{{ $event->away_team_score ?? 0 }}">
                    {{ $event->home_team_score ?? '0' }} - {{ $event->away_team_score ?? '0' }}
                </div>
                <div class="text-xs text-gray-500">
                    @if($event->status === 'live')
                        {{ \Carbon\Carbon::parse($event->event_date)->diffInMinutes(now()) }}'
                    @elseif($event->status === 'finished')
                        FT
                    @else
                        {{ \Carbon\Carbon::parse($event->event_date)->format('H:i') }}
                    @endif
                </div>
            </div>
            <div class="flex-1 text-right">
                <div class="font-bold">{{ $event->awayTeam->short_name ?? $event->awayTeam->name }}</div>
                <div class="text-xs text-gray-600">{{ $event->awayTeam->name ?? 'Unknown Team' }}</div>
            </div>
        </div>
    </div>
    @endforeach
@else
    <div class="p-4 text-center text-gray-500">
        <i class="fas fa-tv text-gray-300 text-2xl mb-2"></i>
        <div>No live events at the moment</div>
        <div class="text-sm mt-1">Check back later for updates</div>
    </div>
@endif