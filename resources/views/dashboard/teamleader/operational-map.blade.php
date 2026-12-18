@extends('layouts.app')

@section('page-title', __('Operational Map'))

@section('content')
    <style>
        .operational-page { display: grid; gap: 14px; }
        .operational-heading h1 { margin-bottom: 5px; color: var(--primary-blue); font-size: 24px; }
        .operational-heading p { color: var(--text-muted); font-size: 13px; }
        .operational-feedback { padding: 11px 14px; border: 1px solid transparent; border-radius: 7px; font-size: 13px; }
        .operational-feedback.success { border-color: #A7F3D0; background: #DEF7EC; color: #03543F; }
        .operational-feedback.error { border-color: #FECACA; background: #FEF2F2; color: #991B1B; }
        .operational-feedback ul { margin: 6px 0 0 18px; }
    </style>

    <main class="operational-page">
        <header class="operational-heading">
            <h1>{{ __('Operational Map') }}</h1>
            <p>{{ __('View active team assignments and operational pins across Calapan City.') }}</p>
        </header>

        @if (session('success'))
            <div class="operational-feedback success" role="status">{{ __(session('success')) }}</div>
        @endif
        @if ($errors->any())
            <div class="operational-feedback error" role="alert">
                <strong>{{ __('Please review the highlighted information.') }}</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @include('dashboard.teamleader.partials.operational-map')
    </main>
@endsection
