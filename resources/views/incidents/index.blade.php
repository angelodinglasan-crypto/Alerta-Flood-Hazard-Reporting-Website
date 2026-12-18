@extends('layouts.app')

@section('page-title', __('Incident Reports'))

@section('content')
    <style>
        .data-table { width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1); }
        .data-table th, .data-table td { padding: 12px 16px; text-align: left; border-bottom: 1px solid var(--border-color); font-size: 14px; }
        .data-table th { background: var(--primary-blue); color: white; font-weight: 600; }
        .badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600; }
        .badge-pending { background: #FEF08A; color: #854D0E; }
        .badge-published { background: #D1FAE5; color: #065F46; }
    </style>

    <div style="background: white; padding: 24px; border-radius: 8px;">
        <h2 style="margin-bottom: 12px; font-size: 18px;">{{ __('Published Incident Reports') }}</h2>
        <p role="note" style="margin: 0 0 20px; color: var(--text-muted); font-size: 13px;">
            {{ __('These are community-submitted reports reviewed before publication. They are not an official flood-risk assessment or forecast; details may be incomplete. Follow official emergency advisories.') }}
        </p>
        
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>{{ __('Date') }}</th>
                    <th>{{ __('Description') }}</th>
                    <th>{{ __('Location (Lat, Lng)') }}</th>
                    <th>{{ __('Status') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reports as $report)
                    <tr>
                        <td>#{{ $report->id }}</td>
                        <td style="padding: 12px;">{{ \Carbon\Carbon::parse($report->reported_at)->format('M d, Y h:i A') }}</td>
                        <td>{{ Str::limit($report->description, 50) }}</td>
                        <td>{{ $report->latitude }}, {{ $report->longitude }}</td>
                        <td>
                            <span class="badge badge-{{ $report->publish_state === 'published' ? 'published' : 'pending' }}">
                                {{ __(ucfirst($report->publish_state)) }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" style="text-align: center; color: gray;">{{ __('No reports found.') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        <div style="margin-top: 16px;">
            {{ $reports->links() }}
        </div>
    </div>
@endsection