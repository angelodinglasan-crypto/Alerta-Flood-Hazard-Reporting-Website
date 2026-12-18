@extends('layouts.app')

@section('page-title', __('Team Management'))

@section('content')
    <style>
        .team-grid{display:grid;grid-template-columns:minmax(280px,.8fr) minmax(0,1.2fr);gap:16px}
        .team-panel{background:white;border:1px solid var(--border-color);border-radius:8px;padding:16px}
        .team-panel h1,.team-panel h2{color:var(--primary-blue)}
        .team-panel h1{font-size:22px;margin-bottom:12px}.team-panel h2{font-size:16px;margin-bottom:12px}
        .team-form{display:grid;gap:10px}.team-form label{font-size:12px;font-weight:700}.team-form input,.team-form select{width:100%;border:1px solid var(--border-color);border-radius:6px;padding:9px}
        .team-button{border:0;border-radius:6px;background:var(--accent-blue);color:white;padding:9px 12px;font-weight:700;cursor:pointer}.team-button-danger{background:#B91C1C}
        .team-card{border:1px solid var(--border-color);border-radius:8px;padding:14px;margin-bottom:12px}.team-card-head{display:flex;justify-content:space-between;gap:10px}.team-card h3{color:var(--primary-blue);font-size:15px}
        .member-row{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:10px;border-top:1px solid var(--border-color);padding-top:10px;margin-top:10px}.member-name{font-size:13px;font-weight:700}.member-meta{color:var(--text-muted);font-size:11px}.member-actions{display:flex;gap:6px}.member-actions form{display:flex;gap:6px}
        .member-actions input{width:150px}.empty-state{color:var(--text-muted);font-size:13px;padding:16px 0}.success{background:#DEF7EC;color:#03543F;border-radius:6px;padding:12px;margin-bottom:14px}.error{background:#FEF2F2;color:#991B1B;border-radius:6px;padding:12px;margin-bottom:14px}
        @media(max-width:850px){.team-grid{grid-template-columns:1fr}.member-row{grid-template-columns:1fr}.member-actions form{flex-wrap:wrap}.member-actions input{width:100%}}
    </style>

    @if(session('success'))<div class="success">{{ __(session('success')) }}</div>@endif
    @if($errors->any())<div class="error">{{ $errors->first() }}</div>@endif

    <div class="team-grid">
        <section class="team-panel">
            <h1>{{ __('Team Management') }}</h1>
            <h2>{{ __('Create team') }}</h2>
            <form class="team-form" method="POST" action="{{ route('superadmin.teams.store') }}">
                @csrf
                <label>{{ __('Team name') }}<input name="name" maxlength="120" required></label>
                <label>{{ __('Contact number') }}<input name="contact_number" maxlength="20"></label>
                <label>{{ __('Team leader') }}
                    <select name="team_leader_id" required>
                        <option value="">{{ __('Select a team leader') }}</option>
                        @foreach($teamLeaders as $leader)
                            <option value="{{ $leader->id }}">{{ $leader->name }} ({{ $leader->email }})</option>
                        @endforeach
                    </select>
                </label>
                <button class="team-button" type="submit">{{ __('Create team') }}</button>
            </form>
        </section>

        <section class="team-panel">
            <h2>{{ __('Active response teams') }}</h2>
            @forelse($teams as $team)
                <article class="team-card">
                    <div class="team-card-head">
                        <div>
                            <h3>{{ $team->name }}</h3>
                            <div class="member-meta">{{ __('Contact') }}: {{ $team->contact_number ?: __('Not provided') }}</div>
                        </div>
                        <form method="POST" action="{{ route('superadmin.teams.deactivate',$team->id) }}" data-site-confirm="{{ __('Deactivate this team and its active memberships?') }}" data-site-confirm-title="{{ __('Deactivate team') }}" data-site-confirm-button="{{ __('Deactivate') }}" data-site-confirm-danger="true">
                            @csrf
                            <button class="team-button team-button-danger" type="submit">{{ __('Deactivate') }}</button>
                        </form>
                    </div>

                    <form class="team-form" method="POST" action="{{ route('superadmin.teams.update',$team->id) }}" style="margin-top:10px;">
                        @csrf
                        @method('PUT')
                        <label>{{ __('Team name') }}<input name="name" maxlength="120" value="{{ $team->name }}" required></label>
                        <label>{{ __('Contact number') }}<input name="contact_number" maxlength="20" value="{{ $team->contact_number }}"></label>
                        <button class="team-button" type="submit">{{ __('Save team information') }}</button>
                    </form>

                    <form class="team-form" method="POST" action="{{ route('superadmin.teams.members.store',$team->id) }}" style="margin-top:12px;">
                        @csrf
                        <label>{{ __('Add responder or team leader') }}
                            <select name="user_id" required>
                                <option value="">{{ __('Select person') }}</option>
                                @foreach($availableUsers as $person)
                                    <option value="{{ $person->id }}">{{ $person->name }} ({{ $person->role_id == 5 ? __('Team Leader') : __('Responder') }})</option>
                                @endforeach
                            </select>
                        </label>
                        <label>{{ __('Responsibility or category') }}<input name="position_title" maxlength="80" placeholder="{{ __('Responder, Medic, Logistics, etc.') }}"></label>
                        <button class="team-button" type="submit">{{ __('Add member') }}</button>
                    </form>

                    @forelse($membersByTeam->get($team->id, collect()) as $member)
                        <div class="member-row">
                            <div>
                                <div class="member-name">{{ $member->name }} @if($member->is_team_leader)({{ __('Team Leader') }})@endif</div>
                                <div class="member-meta">{{ $member->email }} · {{ $member->position_title ?: __('Member') }}</div>
                            </div>
                            <div class="member-actions">
                                <form method="POST" action="{{ route('superadmin.teams.members.update',$member->membership_id) }}">
                                    @csrf
                                    @method('PUT')
                                    <input name="position_title" maxlength="80" value="{{ $member->position_title }}" aria-label="{{ __('Responsibility') }}" required>
                                    <button class="team-button" type="submit">{{ __('Update') }}</button>
                                </form>
                                @if(!$member->is_team_leader)
                                    <form method="POST" action="{{ route('superadmin.teams.members.destroy',$member->membership_id) }}" data-site-confirm="{{ __('Deactivate :name?', ['name'=>$member->name]) }}" data-site-confirm-danger="true">
                                        @csrf
                                        @method('DELETE')
                                        <button class="team-button team-button-danger" type="submit">{{ __('Deactivate member') }}</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="empty-state">{{ __('No active members.') }}</div>
                    @endforelse
                </article>
            @empty
                <div class="empty-state">{{ __('No active response teams.') }}</div>
            @endforelse
        </section>
    </div>
@endsection
