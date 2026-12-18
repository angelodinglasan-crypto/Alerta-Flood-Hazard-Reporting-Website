@extends('layouts.app')

@section('page-title', __('Notifications'))

@section('content')
    <style>
        .notifications-page { display: grid; gap: 18px; }
        .notification-panel { background: white; border: 1px solid var(--border-color); border-radius: 9px; padding: 18px; }
        .notification-panel h1, .notification-panel h2 { color: var(--primary-blue); margin-bottom: 10px; }
        .notification-panel h1 { font-size: 22px; }
        .notification-panel h2 { font-size: 16px; }
        .notification-card { border: 1px solid var(--border-color); border-left: 4px solid #94A3B8; border-radius: 7px; margin-top: 12px; padding: 14px; }
        .notification-card.unread { border-left-color: var(--accent-blue); background: #F8FAFC; }
        .notification-title { color: var(--primary-blue); font-size: 14px; font-weight: 700; }
        .notification-body, .notification-meta { color: var(--text-muted); font-size: 12px; line-height: 1.5; margin-top: 6px; }
        .notification-actions { align-items: center; display: flex; flex-wrap: wrap; gap: 12px; margin-top: 10px; }
        .notification-actions a, .notification-actions button { background: none; border: 0; color: var(--accent-blue); cursor: pointer; font: inherit; font-size: 12px; font-weight: 700; padding: 0; text-decoration: underline; }
        .settings-grid { display: grid; gap: 12px; grid-template-columns: repeat(3, minmax(0, 1fr)); margin-top: 12px; }
        .settings-grid label { display: block; font-size: 12px; font-weight: 700; margin-bottom: 5px; }
        .settings-grid input, .settings-grid select { border: 1px solid var(--border-color); border-radius: 6px; font: inherit; font-size: 13px; padding: 9px 10px; width: 100%; }
        .notification-button { background: var(--accent-blue); border: 0; border-radius: 6px; color: white; cursor: pointer; font-weight: 700; margin-top: 12px; padding: 10px 14px; }
        .notification-empty { color: var(--text-muted); font-size: 13px; padding: 14px 0; }
        .notification-success { background: #DEF7EC; border-radius: 7px; color: #03543F; padding: 12px; }
        @media (max-width: 760px) {
            .settings-grid { grid-template-columns: 1fr; }
            .notification-panel { padding: 14px; }
        }
    </style>

    <div class="notifications-page">
        @if (session('success'))
            <div class="notification-success">{{ __(session('success')) }}</div>
        @endif

        <section class="notification-panel">
            <div style="align-items:center;display:flex;flex-wrap:wrap;gap:12px;justify-content:space-between;">
                <div>
                    <h1>{{ __('Notifications') }}</h1>
                    <p class="notification-body">{{ __('System updates about your account, reports, team assignments, and response activities.') }}</p>
                </div>
                @if ($unreadCount > 0)
                    <form method="POST" action="{{ route('notifications.read-all') }}">
                        @csrf
                        <button class="notification-button" type="submit">{{ __('Mark all as read') }}</button>
                    </form>
                @endif
            </div>

            @forelse ($notifications as $notification)
                @php($data = $notification->data)
                @php($isFilipino = app()->isLocale('fil'))
                <article class="notification-card {{ $notification->read_at ? '' : 'unread' }}">
                    <div class="notification-title">
                        {{ $isFilipino ? ($data['title_fil'] ?? $data['title_en'] ?? __('System update')) : ($data['title_en'] ?? __('System update')) }}
                    </div>
                    <div class="notification-body">
                        {{ $isFilipino ? ($data['body_fil'] ?? $data['body_en'] ?? '') : ($data['body_en'] ?? '') }}
                    </div>
                    <div class="notification-meta">{{ $notification->created_at->diffForHumans() }}</div>
                    <div class="notification-actions">
                        @if (($data['reference_type'] ?? null) === 'incident_report')
                            @if (filled($data['reference_id'] ?? null) && in_array((int) $user->role_id, [1, 2, 3, 5], true))
                                <a href="{{ route('notifications.incidents.show', (int) $data['reference_id']) }}">{{ __('View details') }}</a>
                            @endif
                        @elseif (! empty($data['url']))
                            <a href="{{ $data['url'] }}">{{ __('View details') }}</a>
                        @endif
                        @if ($notification->read_at === null)
                            <form method="POST" action="{{ route('notifications.read', $notification->id) }}">
                                @csrf
                                <button type="submit">{{ __('Mark as read') }}</button>
                            </form>
                        @else
                            <span class="notification-meta">{{ __('Read') }}</span>
                        @endif
                    </div>
                </article>
            @empty
                <div class="notification-empty">{{ __('You have no notifications yet.') }}</div>
            @endforelse

            {{ $notifications->links() }}
        </section>

        <section class="notification-panel">
            <h2>{{ __('Notification preferences and location') }}</h2>
            <p class="notification-body">{{ __('Email alerts are sent only when you turn them on. Accurate location details help deliver advisories to the right community.') }}</p>
            <form method="POST" action="{{ route('notifications.preferences.update') }}">
                @csrf
                @method('PUT')
                <label style="align-items:center;display:flex;gap:8px;font-size:13px;font-weight:700;margin-top:12px;">
                    <input type="checkbox" name="email_opt_in" value="1" @checked(old('email_opt_in', $user->email_opt_in))>
                    {{ __('Email me important system notifications and local advisories') }}
                </label>
                <div class="settings-grid">
                    <div>
                        <label for="notification-barangay">{{ __('Barangay') }}</label>
                        <select id="notification-barangay" name="barangay" required>
                            <option value="">{{ __('Select a barangay') }}</option>
                            @foreach ($barangays as $barangay)
                                <option value="{{ $barangay }}" @selected(old('barangay', $user->barangay) === $barangay)>{{ $barangay }}</option>
                            @endforeach
                        </select>
                        @error('barangay') <div class="notification-meta">{{ __($message) }}</div> @enderror
                    </div>
                    <div>
                        <label for="notification-sitio">{{ __('Sitio (optional)') }}</label>
                        <input id="notification-sitio" name="sitio" maxlength="100" value="{{ old('sitio', $user->sitio) }}">
                        @error('sitio') <div class="notification-meta">{{ __($message) }}</div> @enderror
                    </div>
                </div>
                <button class="notification-button" type="submit">{{ __('Save preferences') }}</button>
            </form>
        </section>
    </div>
@endsection
