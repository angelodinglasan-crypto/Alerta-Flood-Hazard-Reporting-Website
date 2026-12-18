@extends('layouts.app')

@section('page-title', __('Manage team members'))

@section('content')
    <style>
        .team-page { display: grid; gap: 16px; }
        .panel { background: white; border: 1px solid var(--border-color); border-radius: 8px; padding: 18px; }
        .panel h1, .panel h2 { color: var(--primary-blue); margin-bottom: 10px; }
        .panel h1 { font-size: 22px; }
        .panel h2 { font-size: 16px; }
        .panel p, .empty-state, .member-meta { color: var(--text-muted); font-size: 12px; line-height: 1.5; }
        .team-card { border-top: 1px solid var(--border-color); margin-top: 14px; padding-top: 14px; }
        .team-card h3 { color: var(--primary-blue); font-size: 14px; }
        .team-form { display: grid; gap: 10px; margin-top: 12px; }
        .team-form label { display: block; font-size: 12px; font-weight: 700; margin-bottom: 5px; }
        .team-form input, .team-form select { border: 1px solid var(--border-color); border-radius: 6px; font: inherit; font-size: 13px; padding: 9px 10px; width: 100%; }
        .team-button { background: var(--accent-blue); border: 0; border-radius: 6px; color: white; cursor: pointer; font-weight: 700; padding: 10px 14px; }
        .team-button-danger { background: #B91C1C; }
        .team-member { align-items: center; border-top: 1px solid var(--border-color); display: grid; gap: 10px; grid-template-columns: minmax(0, 1fr) minmax(170px, .7fr) auto; margin-top: 12px; padding-top: 12px; }
        .team-member strong { color: var(--primary-blue); display: block; font-size: 13px; }
        .success-message, .error-message { border-radius: 6px; padding: 12px; }
        .success-message { background: #DEF7EC; color: #03543F; }
        .error-message { background: #FEF2F2; color: #991B1B; }
        @media (max-width: 760px) {
            .team-member { grid-template-columns: 1fr; }
            .team-button { width: 100%; }
        }
    </style>

    <div class="team-page">
        @if (session('success'))
            <div class="success-message">{{ __(session('success')) }}</div>
        @endif
        @if ($errors->any())
            <div class="error-message">
                <strong>{{ __('Please review the form:') }}</strong>
                <ul style="padding-left:20px;margin-top:6px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ __($error) }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="panel">
            <h1>{{ __('Manage team members') }}</h1>
            <p>{{ __('Manage responders and responsibilities for the teams linked to your account.') }}</p>
            @forelse ($teams as $team)
                <article class="team-card">
                    <h3>{{ $team->name }}</h3>
                    @if ($availableResponders->isNotEmpty())
                        <form class="team-form" method="POST" action="{{ route('teamleader.responders.store') }}">
                            @csrf
                            <input type="hidden" name="team_id" value="{{ $team->id }}">
                            <div>
                                <label for="responder-{{ $team->id }}">{{ __('Add an active responder') }}</label>
                                <select id="responder-{{ $team->id }}" name="user_id" required>
                                    <option value="">{{ __('Select a responder') }}</option>
                                    @foreach ($availableResponders as $responder)
                                        <option value="{{ $responder->id }}">{{ $responder->name }} ({{ $responder->email }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <button class="team-button" type="submit">{{ __('Add responder') }}</button>
                        </form>
                    @else
                        <div class="empty-state">{{ __('There are no active Responder accounts available to add.') }}</div>
                    @endif

                    @forelse ($teamMembersByTeam->get($team->id, collect()) as $member)
                        <div class="team-member">
                            <div>
                                <strong>{{ $member->user_name }}</strong>
                                <span class="member-meta">{{ $member->email }} · {{ $member->position_title ?: __('Responder') }}</span>
                            </div>
                            <form method="POST" action="{{ route('teamleader.responders.update', $member->membership_id) }}" class="team-form">
                                @csrf
                                @method('PUT')
                                <label for="responsibility-{{ $member->membership_id }}">{{ __('Responsibility or category') }}</label>
                                <input id="responsibility-{{ $member->membership_id }}" name="position_title" maxlength="80"
                                    value="{{ $member->position_title ?: __('Responder') }}">
                                <button class="team-button" type="submit">{{ __('Update responsibility') }}</button>
                            </form>
                            <form method="POST" action="{{ route('teamleader.responders.destroy', $member->membership_id) }}"
                                data-site-confirm="{{ __('Remove :name from :team?', ['name' => $member->user_name, 'team' => $team->name]) }}"
                                data-site-confirm-title="{{ __('Remove responder') }}"
                                data-site-confirm-button="{{ __('Remove responder') }}"
                                data-site-confirm-danger="true">
                                @csrf
                                @method('DELETE')
                                <button class="team-button team-button-danger" type="submit">{{ __('Remove') }}</button>
                            </form>
                        </div>
                    @empty
                        <div class="empty-state" style="margin-top:12px;">{{ __('No responders are assigned to this team yet.') }}</div>
                    @endforelse
                </article>
            @empty
                <div class="empty-state">{{ __('No active response teams are linked to your account. Contact an administrator.') }}</div>
            @endforelse
        </section>
    </div>
@endsection
