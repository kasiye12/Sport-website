@extends('layouts.app')

@section('title', 'Competition Not Found - Sports Network')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="bg-white rounded-lg shadow-lg p-8 text-center">
        <i class="fas fa-exclamation-triangle text-yellow-500 text-6xl mb-4"></i>
        
        <h1 class="text-2xl font-bold text-gray-800 mb-4">Competition Not Found</h1>
        
        <p class="text-gray-600 mb-6">
            We couldn't find competition with code: <strong>{{ $code }}</strong>
        </p>
        
        @if($error)
        <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-6">
            <p class="text-red-700">{{ $error }}</p>
        </div>
        @endif
        
        <div class="mb-8">
            <h2 class="text-lg font-semibold text-gray-700 mb-3">Leagues Available in Database:</h2>
            @if($leagues_in_db->count() > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($leagues_in_db as $league)
                <a href="{{ route('football.competition', $league->slug) }}" 
                   class="bg-gray-50 hover:bg-gray-100 rounded-lg p-3 text-left transition">
                    <div class="font-medium text-gray-800">{{ $league->name }}</div>
                    <div class="text-sm text-gray-500">
                        Slug: {{ $league->slug }} | 
                        ID: {{ $league->external_id ?? 'N/A' }}
                    </div>
                </a>
                @endforeach
            </div>
            @else
            <p class="text-gray-500">No leagues found in database.</p>
            @endif
        </div>
        
        <div class="flex flex-col space-y-4">
            <a href="{{ route('football.index') }}" 
               class="inline-block bg-blue-600 hover:bg-blue-700 text-white font-medium py-2 px-6 rounded-lg transition">
                <i class="fas fa-home mr-2"></i>Back to Football Home
            </a>
            
            <div class="text-sm text-gray-500">
                <p>Try these common competition codes:</p>
                <div class="flex flex-wrap justify-center gap-2 mt-2">
                    <span class="bg-gray-100 px-3 py-1 rounded">PL (Premier League)</span>
                    <span class="bg-gray-100 px-3 py-1 rounded">CL (Champions League)</span>
                    <span class="bg-gray-100 px-3 py-1 rounded">BL1 (Bundesliga)</span>
                    <span class="bg-gray-100 px-3 py-1 rounded">SA (Serie A)</span>
                    <span class="bg-gray-100 px-3 py-1 rounded">PD (La Liga)</span>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection