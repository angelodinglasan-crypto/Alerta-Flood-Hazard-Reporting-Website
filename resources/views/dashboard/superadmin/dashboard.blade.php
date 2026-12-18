@extends('layouts.app')

@section('page-title', __('Superadmin Workspace'))

@section('content')
    <style>
        /* Top Info Card */
        .info-card { 
            background: #F8FAFC; 
            border: 1px solid #E2E8F0; 
            border-radius: 8px; 
            padding: 16px 24px; 
            margin-bottom: 32px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
        }
        .info-card h3 { font-size: 14px; color: var(--primary-blue); margin: 0; font-weight: 600; }
        .info-card .count { font-size: 20px; font-weight: 700; color: var(--primary-blue); }

        /* Tables */
        .section-title { font-size: 14px; font-weight: 600; margin-bottom: 12px; color: var(--primary-blue); }
        .data-table { width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1); border: 1px solid var(--border-color); }
        .data-table th { background: #F9FAFB; padding: 12px 20px; font-size: 12px; color: var(--text-muted); text-transform: uppercase; font-weight: 600; text-align: left; border-bottom: 1px solid var(--border-color); }
        .data-table td { padding: 16px 20px; font-size: 14px; border-bottom: 1px solid var(--border-color); }
        .data-table tr:last-child td { border-bottom: none; }
        .data-date { font-size: 12px; color: var(--text-muted); }
    </style>

    <!-- Top Info Box: Total Accounts -->
    <div class="info-card">
        <h3>{{ __('Total Registered Accounts') }}</h3>
        <div class="count">{{ $totalUsers }}</div>
    </div>

    <!-- 5 Most Recently Created Accounts -->
    <h4 class="section-title">{{ __('5 Most Recently Created Accounts') }}</h4>
    <table class="data-table" style="margin-bottom: 32px;">
        <thead>
            <tr>
                <th>{{ __('Full Name') }}</th>
                <th>{{ __('Email') }}</th>
                <th>{{ __('Contact Number') }}</th>
                <th>{{ __('Date Created') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach($recentUsers as $user)
                <tr>
                    <td style="font-weight: 500;">{{ $user->name }}</td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->phone ?? __('N/A') }}</td>
                    <td class="data-date">{{ $user->created_at->format('M d, Y') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- 5 Recent Audit Logs -->
    <h4 class="section-title">{{ __('5 Recent Audit Logs') }}</h4>
    <table class="data-table">
        <thead>
            <tr>
                <th>{{ __('Actor') }}</th>
                <th>{{ __('Action') }}</th>
                <th>{{ __('Date & Time') }}</th>
            </tr>
        </thead>
        <tbody>
            @forelse($recentLogs as $log)
                <tr>
                    <td style="font-weight: 500;">{{ $log->actor_name ?? __('System') }}</td>
                    <td>{{ $log->action }}</td>
                    <td class="data-date">{{ \Carbon\Carbon::parse($log->created_at)->setTimezone('Asia/Manila')->format('M d, Y h:i A') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" style="text-align: center; color: var(--text-muted); padding: 24px;">
                        {{ __('No audit logs recorded yet.') }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
@endsection