@extends('layouts.app')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h4 class="mb-0">Rate Limit Dashboard</h4>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                                <tr>
                                    <th>API Key</th>
                                    <th>Current/Max</th>
                                    <th>Remaining</th>
                                    <th>Usage</th>
                                    <th>Status</th>
                                    <th>Reset In</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($rateLimits as $key => $limit)
                                <tr>
                                    <td>{{ $key }}</td>
                                    <td>{{ $limit['current'] }}/{{ $limit['max'] }}</td>
                                    <td>{{ $limit['remaining'] }}</td>
                                    <td>
                                        <div class="progress" style="height: 20px;">
                                            <div class="progress-bar 
                                                @if($limit['percentage'] >= 90) bg-danger
                                                @elseif($limit['percentage'] >= 70) bg-warning
                                                @else bg-success @endif" 
                                                role="progressbar" 
                                                style="width: {{ $limit['percentage'] }}%">
                                                {{ round($limit['percentage'], 1) }}%
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        @if($limit['percentage'] >= 90)
                                            <span class="badge bg-danger">Critical</span>
                                        @elseif($limit['percentage'] >= 70)
                                            <span class="badge bg-warning">Warning</span>
                                        @else
                                            <span class="badge bg-success">Normal</span>
                                        @endif
                                    </td>
                                    <td>{{ round($limit['reset_in'], 1) }}s</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    
                    <div class="mt-3">
                        <a href="{{ route('admin.rate-limits.clear') }}" class="btn btn-danger">
                            Clear All Rate Limits
                        </a>
                        <a href="{{ route('admin.rate-limits.refresh') }}" class="btn btn-primary">
                            Refresh Data
                        </a>
                    </div>
                </div>
                <div class="card-footer text-muted">
                    Last updated: {{ now()->format('Y-m-d H:i:s') }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection