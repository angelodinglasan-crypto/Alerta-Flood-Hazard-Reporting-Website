@extends('layouts.app')

@section('page-title', __('User Management'))

@section('content')
    <style>
        /* Table Styling */
        .user-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            border: 1px solid var(--border-color);
            overflow: hidden;
        }

        .user-table th {
            background: #F9FAFB;
            padding: 16px;
            text-align: left;
            font-size: 13px;
            color: var(--text-muted);
            border-bottom: 1px solid var(--border-color);
        }

        .user-table td {
            padding: 16px;
            border-bottom: 1px solid var(--border-color);
            font-size: 14px;
        }

        .account-management-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 20px;
        }

        .account-filters {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .account-filter-button {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 12px;
            border: 1px solid var(--border-color);
            border-radius: 6px;
            background: white;
            color: #374151;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
        }

        .account-filter-button[aria-pressed="true"] {
            border-color: var(--accent-blue);
            background: #EFF6FF;
            color: var(--accent-blue);
        }

        .account-filter-button:focus-visible {
            outline: 3px solid rgba(29, 78, 216, 0.3);
            outline-offset: 2px;
        }

        .account-count {
            min-width: 22px;
            padding: 2px 6px;
            border-radius: 999px;
            background: #F3F4F6;
            color: inherit;
            text-align: center;
            font-size: 11px;
        }

        .account-empty-state {
            padding: 20px 16px;
            color: var(--text-muted);
            font-size: 14px;
            text-align: center;
        }

        .archived-record-label {
            position: absolute;
            top: 24px;
            right: 24px;
            color: #6B7280;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.5px;
        }

        .rejected-record-label {
            position: absolute;
            top: 24px;
            right: 24px;
            color: #B91C1C;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.5px;
        }

        .info-btn {
            background: #6B7280;
            color: white;
            border: none;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            cursor: pointer;
            font-weight: bold;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .info-btn:hover {
            background: #4B5563;
        }

        /* Modal Overlay */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            padding: 16px;
            background: rgba(0, 0, 0, 0.5);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }

        .modal-overlay.active {
            display: flex;
        }

        /* Main Modal Content */
        .modal-content {
            background: white;
            width: min(560px, calc(100vw - 32px));
            max-height: calc(100vh - 32px);
            overflow-y: auto;
            border-radius: 12px;
            padding: 68px 28px 24px;
            position: relative;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
            border: 1px solid #E5E7EB;
        }

        .close-btn {
            position: absolute;
            top: 18px;
            left: 22px;
            background: none;
            border: none;
            font-size: 26px;
            cursor: pointer;
            color: #9CA3AF;
            line-height: 1;
        }

        .close-btn:hover {
            color: #4B5563;
        }

        /* Role Dropdown Alignment */
        .role-dropdown {
            position: absolute;
            top: 18px;
            right: 22px;
            display: flex;
            align-items: center;
            font-size: 11px;
            font-weight: 700;
            color: #1D4ED8;
            letter-spacing: 0.5px;
        }

        .role-dropdown span {
            margin-right: 8px;
        }

        .role-dropdown select {
            padding: 6px 12px;
            border-radius: 6px;
            border: 1px solid #D1D5DB;
            font-size: 12px;
            color: #111827;
            background: white;
            outline: none;
            margin-left: 4px;
        }

        /* ID Picture Box */
        .id-box {
            background: #F3F4F6;
            min-height: 150px;
            border-radius: 12px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            gap: 8px;
            margin: 0 0 20px;
            padding: 10px;
            color: #6B7280;
            font-weight: 600;
            border: 1px solid #E5E7EB;
            text-align: center;
        }

        .id-box img {
            display: block;
            max-width: 100%;
            max-height: 220px;
            object-fit: contain;
        }

        .id-box span {
            font-size: 12px;
        }

        /* Information Area */
        .info-section h4 {
            font-size: 15px;
            font-weight: 700;
            margin-bottom: 8px;
            color: #111827;
        }

        .info-details {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px 18px;
            font-size: 13px;
            line-height: 1.5;
            color: #374151;
            margin-bottom: 18px;
        }

        .info-details strong {
            color: #111827;
        }

        .account-note-form {
            display: flex;
            flex-direction: column;
            gap: 10px;
            width: 100%;
            margin-bottom: 18px;
        }

        .account-note-form label {
            color: #111827;
            font-size: 14px;
            font-weight: 600;
        }

        .account-note-form textarea {
            display: block;
            width: 100%;
            max-width: 100%;
            min-height: 120px;
            padding: 12px 14px;
            border: 1px solid #D1D5DB;
            border-radius: 8px;
            background: #FFFFFF;
            color: #111827;
            resize: vertical;
            font-family: inherit;
            font-size: 13px;
            line-height: 1.5;
        }

        .account-note-form textarea:focus {
            border-color: #1D4ED8;
            outline: 3px solid rgba(29, 78, 216, 0.15);
        }

        .account-note-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
        }

        .account-note-hint {
            color: #6B7280;
            font-size: 12px;
        }

        .account-note-form .btn-accept {
            align-self: flex-end;
            min-width: 112px;
        }

        /* Action Buttons */
        .action-bar {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            margin-top: 14px;
            padding-top: 14px;
            border-top: 1px solid #E5E7EB;
        }

        .rejected-account-card {
            width: 100%;
            background: linear-gradient(135deg, #FFF7F7 0%, #FFFFFF 100%);
            border: 1px solid #FECACA;
            border-left: 4px solid #DC2626;
            border-radius: 10px;
            padding: 14px 16px;
        }

        .rejected-account-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
        }

        .rejected-account-icon {
            width: 34px;
            height: 34px;
            flex: 0 0 34px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #FEE2E2;
            color: #B91C1C;
            font-size: 17px;
            font-weight: 800;
        }

        .rejected-account-status {
            color: #991B1B;
            font-size: 12px;
            font-weight: 800;
            letter-spacing: 0.35px;
            text-transform: uppercase;
        }

        .rejected-account-title {
            color: #7F1D1D;
            font-size: 14px;
            font-weight: 800;
            margin-top: 1px;
        }

        .rejected-reason-box {
            background: rgba(255, 255, 255, 0.82);
            border: 1px solid #FECACA;
            border-radius: 8px;
            padding: 10px 12px;
        }

        .rejected-reason-label {
            display: block;
            color: #7F1D1D;
            font-size: 11px;
            font-weight: 800;
            letter-spacing: 0.3px;
            margin-bottom: 4px;
            text-transform: uppercase;
        }

        .rejected-reason-text {
            color: #374151;
            font-size: 13px;
            line-height: 1.55;
            overflow-wrap: anywhere;
        }

        .btn-reject {
            background: #FEE2E2;
            color: #DC2626;
            border: 1px solid #FCA5A5;
            padding: 8px 24px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 700;
            font-size: 13px;
            transition: 0.2s;
        }

        .btn-reject:hover {
            background: #FECACA;
        }

        .btn-delete {
            background: #DC2626;
            color: white;
            border: 1px solid #B91C1C;
            padding: 8px 18px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 700;
            font-size: 13px;
            transition: 0.2s;
        }

        .btn-delete:hover {
            background: #B91C1C;
        }

        .btn-accept {
            background: #DEF7EC;
            color: #03543F;
            border: 1px solid #6EE7B7;
            padding: 8px 24px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 700;
            font-size: 13px;
            transition: 0.2s;
        }

        .btn-accept:hover {
            background: #D1FAE5;
        }

        /* Rejection View */
        .reject-view {
            display: none;
        }

        .reject-view.active {
            display: block;
        }

        .reject-view h3 {
            font-size: 14px;
            margin-bottom: 12px;
            color: #111827;
            font-weight: 700;
        }

        .reject-view textarea {
            width: 100%;
            height: 100px;
            padding: 12px;
            border-radius: 8px;
            border: 1px solid #D1D5DB;
            margin-bottom: 24px;
            resize: none;
            outline: none;
            font-family: 'Inter', sans-serif;
        }

        @media (max-width: 560px) {
            .modal-content {
                padding: 64px 18px 20px;
            }

            .info-details {
                grid-template-columns: 1fr;
                gap: 6px;
            }

            .account-note-footer {
                align-items: stretch;
                flex-direction: column;
            }

            .account-note-form .btn-accept {
                align-self: stretch;
            }
        }
    </style>

    @php
        $users = $users->map(function ($user) {
            $user->account_status = $user->application_status
                ?? ($user->status === 'pending'
                    ? 'pending'
                    : (!empty($user->deleted_at) ? 'archived' : 'approved'));

            return $user;
        });
        $approvedCount = $users->where('account_status', 'approved')->count();
        $pendingCount = $users->where('account_status', 'pending')->count();
        $rejectedCount = $users->where('account_status', 'rejected')->count();
        $archivedCount = $users->where('account_status', 'archived')->count();
    @endphp

    <div style="background: white; padding: 24px; border-radius: 8px; border: 1px solid var(--border-color);">
        @if(session('success'))
            <div role="status" style="background: #DEF7EC; color: #03543F; padding: 12px; border-radius: 6px; margin-bottom: 16px;">
                {{ __(session('success')) }}
            </div>
        @endif
        @if(isset($errors) && $errors->has('note'))
            <div role="alert" style="background: #FEF2F2; color: #991B1B; padding: 12px; border-radius: 6px; margin-bottom: 16px;">
                {{ __($errors->first('note')) }}
            </div>
        @endif
        @if(isset($errors) && $errors->has('email'))
            <div role="alert" style="background: #FEF2F2; color: #991B1B; padding: 12px; border-radius: 6px; margin-bottom: 16px;">
                {{ __($errors->first('email')) }}
            </div>
        @endif
        <div class="account-management-header">
            <h2 id="user-account-heading" aria-live="polite" aria-atomic="true"
                style="font-size: 18px; color: var(--primary-blue);">
                {{ __('Approved accounts') }} ({{ $approvedCount }})
            </h2>
            <div class="account-filters" role="group" aria-label="{{ __('Filter user accounts by status') }}">
                <button type="button" class="account-filter-button" aria-pressed="true"
                    data-account-filter="approved" data-account-label="{{ __('Approved') }}"
                    data-account-heading="{{ __('Approved accounts') }}" data-account-empty="{{ __('No approved accounts found.') }}"
                    data-account-count="{{ $approvedCount }}">
                    <span>{{ __('Approved') }}</span>
                    <span class="account-count">{{ $approvedCount }}</span>
                </button>
                <button type="button" class="account-filter-button" aria-pressed="false"
                    data-account-filter="pending" data-account-label="{{ __('Pending') }}"
                    data-account-heading="{{ __('Pending accounts') }}" data-account-empty="{{ __('No pending accounts found.') }}"
                    data-account-count="{{ $pendingCount }}">
                    <span>{{ __('Pending') }}</span>
                    <span class="account-count">{{ $pendingCount }}</span>
                </button>
                <button type="button" class="account-filter-button" aria-pressed="false"
                    data-account-filter="rejected" data-account-label="{{ __('Rejected') }}"
                    data-account-heading="{{ __('Rejected accounts') }}" data-account-empty="{{ __('No rejected accounts found.') }}"
                    data-account-count="{{ $rejectedCount }}">
                    <span>{{ __('Rejected') }}</span>
                    <span class="account-count">{{ $rejectedCount }}</span>
                </button>
                <button type="button" class="account-filter-button" aria-pressed="false"
                    data-account-filter="archived" data-account-label="{{ __('Archived') }}"
                    data-account-heading="{{ __('Archived accounts') }}" data-account-empty="{{ __('No archived accounts found.') }}"
                    data-account-count="{{ $archivedCount }}">
                    <span>{{ __('Archived') }}</span>
                    <span class="account-count">{{ $archivedCount }}</span>
                </button>
            </div>
        </div>

        <p id="user-account-empty" class="account-empty-state" @if($approvedCount > 0) hidden @endif>
            {{ __('No approved accounts found.') }}
        </p>

        <table id="user-accounts-table" class="user-table">
            <thead>
                <tr>
                    <th>{{ __('Name') }}</th>
                    <th>{{ __('Email') }}</th>
                    <th>{{ __('Contact Number') }}</th>
                    <th style="text-align: center;">{{ __('Action') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $user)
                    @php($accountGroup = $user->account_status)
                    <tr class="user-account-row" data-account-group="{{ $accountGroup }}"
                        @if($accountGroup !== 'approved') hidden @endif>
                        <td style="font-weight: 500;">{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->phone ?? 'N/A' }}</td>
                        <td style="text-align: center;">
                            <button class="info-btn" onclick="openModal('modal-{{ $user->id }}')">i</button>
                        </td>
                    </tr>

                    <!-- Hidden Modal -->
                    <div id="modal-{{ $user->id }}" class="modal-overlay">
                        <div class="modal-content">
                            <button class="close-btn" onclick="closeModal('modal-{{ $user->id }}')">✕</button>

                            <!-- Normal Profile View -->
                            <div id="profile-{{ $user->id }}">

                                <!-- Role Dropdown (Aligned) -->
                                @if(in_array($user->account_status, ['approved', 'pending'], true))
                                    <div class="role-dropdown">
                                        <span>{{ __('SET AS:') }}</span>
                                        <form action="{{ route('users.updateRole', $user->id) }}" method="POST" style="margin: 0;"
                                            data-site-confirm="{{ __('Change this account\'s role? Assigning Superadmin transfers system control to the selected account.') }}"
                                            data-site-confirm-title="{{ __('Change account role') }}"
                                            data-site-confirm-button="{{ __('Change role') }}">
                                            @csrf
                                            <select name="role_id" onchange="this.form.requestSubmit()">
                                                <option value="1" {{ $user->role_id == 1 ? 'selected' : '' }}>{{ __('Citizen') }}</option>
                                                <option value="2" {{ $user->role_id == 2 ? 'selected' : '' }}>{{ __('Responder') }}</option>
                                                <option value="3" {{ $user->role_id == 3 ? 'selected' : '' }}>{{ __('Admin') }}</option>
                                                <option value="4" {{ $user->role_id == 4 ? 'selected' : '' }}>{{ __('Superadmin') }}</option>
                                                <option value="5" {{ $user->role_id == 5 ? 'selected' : '' }}>{{ __('Team Leader') }}</option>
                                            </select>
                                        </form>
                                    </div>
                                @elseif($user->account_status === 'rejected')
                                    <span class="rejected-record-label">{{ __('REJECTED') }}</span>
                                @else
                                    <span class="archived-record-label">{{ __('ARCHIVED') }}</span>
                                @endif

                                <div class="id-box">
                                    @if($user->national_id_path)
                                        <a href="{{ route('users.national-id', $user->id) }}" target="_blank"
                                            rel="noopener noreferrer">
                                            <img src="{{ route('users.national-id', $user->id) }}"
                                                alt="{{ __('Uploaded National ID image, not verified') }}" loading="lazy">
                                        </a>
                                        <span>{{ __('Uploaded National ID · Not verified with PhilSys') }}</span>
                                    @else
                                        <span>{{ __('No National ID uploaded') }}</span>
                                    @endif
                                </div>

                                <div class="info-section">
                                    <h4>{{ __('Information:') }}</h4>
                                    <div class="info-details">
                                        <div><strong>{{ __('Full Name') }}:</strong> {{ $user->name }}</div>
                                        <div><strong>{{ __('Complete Address') }}:</strong> {{ $user->address ?? __('Not provided') }}</div>
                                        <div><strong>{{ __('Barangay') }}:</strong> {{ $user->barangay ?? __('Not provided') }}</div>
                                        <div><strong>{{ __('Age') }}:</strong> {{ $user->age ?? __('Not provided') }}</div>
                                        <div><strong>{{ __('Email') }}:</strong> {{ $user->email }}</div>
                                        <div><strong>{{ __('Contact Number') }}:</strong> {{ $user->phone ?? __('Not provided') }}</div>
                                    </div>

                                    @if(empty($user->deleted_at) && str_ends_with(strtolower($user->email ?? ''), '@alerta.com'))
                                        <form action="{{ route('users.note.update', $user->id) }}" method="POST"
                                            class="account-note-form">
                                            @csrf
                                            @method('PUT')
                                            <label for="account-note-{{ $user->id }}">{{ __('Account note') }}</label>
                                            <textarea id="account-note-{{ $user->id }}" name="note" maxlength="1000"
                                                placeholder="{{ __('Add an internal account note...') }}">{{ $user->admin_note ?? '' }}</textarea>
                                            <div class="account-note-footer">
                                                <span class="account-note-hint">{{ __('Only visible for @alerta.com accounts') }}</span>
                                                <button type="submit" class="btn-accept">{{ __('Save note') }}</button>
                                            </div>
                                        </form>
                                    @endif
                                </div>

                                <div class="action-bar">
                                    @if($user->status === 'pending')
                                        <button class="btn-reject"
                                            onclick="showReject('profile-{{ $user->id }}', 'reject-{{ $user->id }}')">{{ __('Reject') }}</button>

                                        <form action="{{ route('users.approve', $user->id) }}" method="POST" style="margin: 0;">
                                            @csrf
                                            <button type="submit" class="btn-accept">{{ __('Accept') }}</button>
                                        </form>
                                    @elseif($user->account_status === 'rejected')
                                        <div class="rejected-account-card">
                                            <div class="rejected-account-header">
                                                <span class="rejected-account-icon" aria-hidden="true">!</span>
                                                <div>
                                                    <div class="rejected-account-status">{{ __('Application rejected') }}</div>
                                                    <div class="rejected-account-title">{{ __('Account application decision') }}</div>
                                                </div>
                                            </div>
                                            @if(filled($user->rejection_reason))
                                                <div class="rejected-reason-box">
                                                    <span class="rejected-reason-label">{{ __('Reason for rejection') }}</span>
                                                    <div class="rejected-reason-text">{{ $user->rejection_reason }}</div>
                                                </div>
                                            @else
                                                <div class="rejected-reason-box">
                                                    <span class="rejected-reason-label">{{ __('Reason for rejection') }}</span>
                                                    <div class="rejected-reason-text">{{ __('No rejection reason was recorded.') }}</div>
                                                </div>
                                            @endif
                                        </div>
                                    @elseif($user->account_status === 'archived')
                                        <span style="color:#6B7280; font-weight:600; font-size:13px;">{{ __('Status: Archived') }}</span>
                                    @elseif($user->status === 'active')
                                        <form action="{{ route('users.deactivate', $user->id) }}" method="POST" style="margin: 0;"
                                            data-site-confirm="{{ __('Suspend this account? It will no longer be able to sign in.') }}"
                                            data-site-confirm-title="{{ __('Suspend account') }}"
                                            data-site-confirm-button="{{ __('Suspend account') }}"
                                            data-site-confirm-danger="true">
                                            @csrf
                                            <button type="submit" class="btn-reject">{{ __('Deactivate') }}</button>
                                        </form>
                                    @elseif($user->status === 'suspended')
                                        <span style="color: #DC2626; font-weight: 600; font-size: 13px;">{{ __('Status: Suspended') }}</span>
                                        <form action="{{ route('users.archive', $user->id) }}" method="POST" style="margin: 0;"
                                            data-site-confirm="{{ __('Archive this suspended account? Its application record, contact details, and ID will be preserved.') }}"
                                            data-site-confirm-title="{{ __('Archive suspended account') }}"
                                            data-site-confirm-button="{{ __('Archive account') }}"
                                            data-site-confirm-danger="true">
                                            @csrf
                                            <button type="submit" class="btn-delete">{{ __('Archive account') }}</button>
                                        </form>
                                    @else
                                        <span style="color: #6B7280; font-weight: 600; font-size: 13px;">Status: {{ ucfirst($user->status) }}</span>
                                    @endif
                                </div>
                            </div>

                            <!-- Rejection View -->
                            <div id="reject-{{ $user->id }}" class="reject-view">
                                <h3 style="padding-left: 32px; margin-top: 4px;">{{ __('Reason for rejection:') }}</h3>
                                <form action="{{ route('users.reject', $user->id) }}" method="POST"
                                    data-site-confirm="{{ __('Reject this application? It will be preserved in the Rejected tab.') }}"
                                    data-site-confirm-title="{{ __('Reject account') }}"
                                    data-site-confirm-button="{{ __('Reject account') }}"
                                    data-site-confirm-danger="true">
                                    @csrf
                                    <textarea name="reason" placeholder="{{ __('Enter reason here...') }}" required></textarea>
                                    <div class="action-bar">
                                        <!-- Cancel Button (Neutral Grey) -->
                                        <button type="button"
                                            style="background: #F3F4F6; color: #374151; border: 1px solid #D1D5DB; padding: 8px 24px; border-radius: 6px; font-weight: 700; font-size: 13px; cursor: pointer;"
                                            onclick="hideReject('profile-{{ $user->id }}', 'reject-{{ $user->id }}')">{{ __('Cancel') }}</button>

                                        <!-- Reject Button (Pastel Red matching main view) -->
                                        <button type="submit" class="btn-reject">{{ __('Reject') }}</button>
                                    </div>
                                </form>
                            </div>

                        </div>
                    </div>
                @endforeach
            </tbody>
        </table>
    </div>

    <script>
        const accountFilterButtons = document.querySelectorAll('[data-account-filter]');
        const accountRows = document.querySelectorAll('.user-account-row');
        const accountHeading = document.getElementById('user-account-heading');
        const accountEmptyState = document.getElementById('user-account-empty');

        accountFilterButtons.forEach(function (button) {
            button.addEventListener('click', function () {
                const selectedGroup = button.dataset.accountFilter;
                const selectedCount = Number(button.dataset.accountCount);

                accountRows.forEach(function (row) {
                    row.hidden = row.dataset.accountGroup !== selectedGroup;
                });

                accountFilterButtons.forEach(function (filterButton) {
                    filterButton.setAttribute('aria-pressed', filterButton === button ? 'true' : 'false');
                });

                accountHeading.textContent = `${button.dataset.accountHeading} (${selectedCount})`;
                accountEmptyState.textContent = button.dataset.accountEmpty;
                accountEmptyState.hidden = selectedCount > 0;
            });
        });

        function openModal(id) {
            document.getElementById(id).classList.add('active');
        }

        function closeModal(id) {
            document.getElementById(id).classList.remove('active');

            const profileView = document.getElementById(id.replace('modal-', 'profile-'));
            const rejectView = document.getElementById(id.replace('modal-', 'reject-'));
            if (profileView) profileView.style.display = 'block';
            if (rejectView) rejectView.classList.remove('active');
        }

        function showReject(profileId, rejectId) {
            document.getElementById(profileId).style.display = 'none';
            document.getElementById(rejectId).classList.add('active');
        }

        function hideReject(profileId, rejectId) {
            document.getElementById(profileId).style.display = 'block';
            document.getElementById(rejectId).classList.remove('active');
        }
    </script>
@endsection