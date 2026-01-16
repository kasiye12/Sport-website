<div class="inline-flex items-center space-x-3 px-3 py-1 bg-gray-800 rounded-lg">
    <div class="flex items-center space-x-2">
        <img src="{{ $match['homeTeam']['crest'] ?? 'https://via.placeholder.com/16' }}" 
             alt="{{ $match['homeTeam']['shortName'] }}" class="h-4 w-4">
        <span class="font-bold text-sm">{{ $match['homeTeam']['shortName'] }}</span>
    </div>
    <div class="text-sm font-bold bg-gray-700 px-2 py-1 rounded">
        {{ $match['score']['fullTime']['home'] ?? '0' }} - {{ $match['score']['fullTime']['away'] ?? '0' }}
    </div>
    <div class="flex items-center space-x-2">
        <span class="font-bold text-sm">{{ $match['awayTeam']['shortName'] }}</span>
        <img src="{{ $match['awayTeam']['crest'] ?? 'https://via.placeholder.com/16' }}" 
             alt="{{ $match['awayTeam']['shortName'] }}" class="h-4 w-4">
    </div>
    <span class="text-xs text-red-400">{{ $match['minute'] ?? 'LIVE' }}</span>
</div>