@extends('layouts.app')

@section('page-title', __('Audit Logs'))

@section('content')
    <h2 style="margin-bottom: 24px; color: var(--primary-blue);">{{ __('All Login History') }}</h2>
    
    <div style="background: white; border-radius: 8px; border: 1px solid var(--border-color); overflow: hidden;">
        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="background: #F9FAFB; border-bottom: 2px solid var(--border-color);">
                    <th style="padding: 12px 20px; font-size: 13px; color: var(--text-muted);">{{ __('User') }}</th>
                    <th style="padding: 12px 20px; font-size: 13px; color: var(--text-muted);">{{ __('Action') }}</th>
                    <th style="padding: 12px 20px; font-size: 13px; color: var(--text-muted);">{{ __('Date & Time') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($allLogs as $log)
                    <tr style="border-bottom: 1px solid var(--border-color);">
                        <td style="padding: 16px 20px; font-size: 14px; font-weight: 500;">
                            {{ $log->actor_name ?? __('System') }}
                        </td>
                        <td style="padding: 16px 20px; font-size: 14px;">
                            {{ $log->action }}
                        </td>
                        <td style="padding: 16px 20px; font-size: 13px; color: var(--text-muted);">
                            {{ \Carbon\Carbon::parse($log->created_at)->format('M d, Y h:i A') }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" style="padding: 24px; text-align: center; color: var(--text-muted);">
                            {{ __('No login history recorded yet.') }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection