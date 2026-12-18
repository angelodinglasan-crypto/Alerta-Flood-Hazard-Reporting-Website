@extends('layouts.app')

@section('page-title', __('User Management'))

@section('content')
    @if(session('success'))
        <div style="background: #DEF7EC; color: #03543F; padding: 16px; border-radius: 6px; margin-bottom: 20px;">
            {{ __(session('success')) }}
        </div>
    @endif

    <div style="background: white; padding: 24px; border-radius: 8px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
            <h2 style="font-size: 18px; color: var(--primary-blue);">{{ __('User Accounts') }} ({{ $users->count() }})</h2>
            <button class="btn-primary">{{ __('+ Create New User') }}</button>
        </div>

        <table style="width: 100%; border-collapse: collapse; text-align: left;">
            <thead>
                <tr style="border-bottom: 2px solid var(--border-color); background: #F9FAFB;">
                    <th style="padding: 12px; font-size: 13px;">{{ __('Name') }}</th>
                    <th style="padding: 12px; font-size: 13px;">{{ __('Email') }}</th>
                    <th style="padding: 12px; font-size: 13px;">{{ __('Role') }}</th>
                    <th style="padding: 12px; font-size: 13px;">{{ __('Status') }}</th>
                    <th style="padding: 12px; font-size: 13px;">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $user)
                    <tr style="border-bottom: 1px solid var(--border-color);">
                        <!-- 1. Name -->
                        <td style="padding: 12px; font-size: 14px; font-weight: 500;">{{ $user->name }}</td>
                        
                        <!-- 2. Email -->
                        <td style="padding: 12px; font-size: 14px;">{{ $user->email }}</td>

                        <!-- 3. Role Dropdown -->
                        <td style="padding: 12px;">
                            <form action="{{ route('users.updateRole', $user->id) }}" method="POST" style="display: flex; gap: 8px;">
                                @csrf
                                <select name="role_id" style="padding: 4px; border-radius: 4px; border: 1px solid #ccc; font-size: 12px;">
                                    <option value="1" {{ $user->role_id == 1 ? 'selected' : '' }}>{{ __('Citizen') }}</option>
                                    <option value="2" {{ $user->role_id == 2 ? 'selected' : '' }}>{{ __('Responder') }}</option>
                                    <option value="3" {{ $user->role_id == 3 ? 'selected' : '' }}>{{ __('Admin') }}</option>
                                    <option value="4" {{ $user->role_id == 4 ? 'selected' : '' }}>{{ __('Superadmin') }}</option>
                                </select>
                                <button type="submit" style="background: var(--accent-blue); color: white; border: none; padding: 4px 8px; border-radius: 4px; cursor: pointer; font-size: 12px;">{{ __('Update') }}</button>
                            </form>
                        </td>

                        <!-- 4. Status Badge -->
                        <td style="padding: 12px;">
                            @if($user->status === 'active')
                                <span style="background: #DEF7EC; color: #03543F; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600;">{{ __('Active') }}</span>
                            @elseif($user->status === 'pending')
                                <span style="background: #FEF08A; color: #854D0E; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600;">{{ __('Pending') }}</span>
                            @else
                                <span style="background: #FEE2E2; color: #991B1B; padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 600;">{{ __('Suspended') }}</span>
                            @endif
                        </td>

                        <!-- 5. Actions (Approve / Deactivate) -->
                        <td style="padding: 12px;">
                            @if($user->status === 'pending')
                                <form action="{{ route('users.approve', $user->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" style="background: #10B981; color: white; border: none; padding: 4px 8px; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: 600;">{{ __('Approve') }}</button>
                                </form>
                            @elseif($user->status === 'active')
                                <form action="{{ route('users.deactivate', $user->id) }}" method="POST">
                                    @csrf
                                    <button type="submit" style="background: #EF4444; color: white; border: none; padding: 4px 8px; border-radius: 4px; cursor: pointer; font-size: 12px; font-weight: 600;">{{ __('Deactivate') }}</button>
                                </form>
                            @else
                                <span style="font-size: 12px; color: gray;">{{ __('No Actions') }}</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection