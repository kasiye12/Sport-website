@extends('layouts.app')

@section('title', 'Football Matches - Sports Network')

@section('breadcrumbs')
    <li><a href="{{ route('football.index') }}" class="text-red-600 hover:text-red-800">Football</a></li>
    <li><i class="fas fa-chevron-right text-gray-400 text-xs"></i></li>
    <li class="text-gray-600">Matches</li>
@endsection

@section('content')
<div class="container mx-auto px-4 py-8">
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-800 mb-2">Football Matches</h1>
        <p class="text-gray-600">Browse football matches by date and competition</p>
    </div>

    <!-- Coming Soon Message -->
    <div class="bg-white rounded-lg shadow p-8 text-center">
        <div class="mb-4">
            <i class="fas fa-futbol text-gray-300 text-6xl"></i>
        </div>
        <h3 class="text-xl font-bold text-gray-700 mb-2">Matches Page Coming Soon</h3>
        <p class="text-gray-600 mb-6">This feature is currently under development.</p>
        
        <a href="{{ route('football.index') }}" 
           class="inline-block bg-red-600 text-white px-6 py-3 rounded-lg font-medium hover:bg-red-700 transition">
            <i class="fas fa-arrow-left mr-2"></i>Return to Football Hub
        </a>
    </div>
</div>
@endsection