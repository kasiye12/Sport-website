@extends('layouts.app')

@section('title', 'Football Standings - Sports Network')

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="text-center">
        <h1 class="text-3xl font-bold text-gray-800 mb-4">Standings Coming Soon</h1>
        <a href="{{ route('football.index') }}" class="text-red-600 hover:text-red-800">
            ← Back to Football
        </a>
    </div>
</div>
@endsection