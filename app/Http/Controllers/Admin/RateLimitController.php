<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Helpers\RateLimiter;
use Illuminate\Http\Request;

class RateLimitController extends Controller
{
    public function index()
    {
        $rateLimits = RateLimiter::getAllStatuses();
        
        return view('admin.rate-limits', compact('rateLimits'));
    }
    
    public function clear()
    {
        RateLimiter::clear('football_data_api');
        RateLimiter::clear('live_sync');
        RateLimiter::clear('match_sync');
        RateLimiter::clear('standings_sync');
        
        return redirect()->route('admin.rate-limits')
            ->with('success', 'All rate limits cleared successfully!');
    }
}