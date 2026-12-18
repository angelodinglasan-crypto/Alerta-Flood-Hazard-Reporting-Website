@extends('layouts.app')

@section('page-title', __('Barangay Resident Verification'))

@section('content')
    <section style="background:white; border:1px solid var(--border-color); border-radius:8px; padding:24px;">
        <h2 style="margin-top:0;">{{ __('Barangay Bucayao resident list') }}</h2>
        <p>{{ __('Import a CSV containing') }} <code>full_name</code>, <code>sitio</code>, {{ __('and optional') }} <code>contact_number</code> {{ __('columns. Resident data is restricted to Superadmin access and is used only to verify report identities.') }}</p>

        @if (session('success'))
            <div role="status" style="background:#DEF7EC; color:#03543F; padding:12px; border-radius:6px; margin-bottom:16px;">
                {{ __(session('success')) }}
            </div>
        @endif
        @if ($errors->any())
            <div role="alert" style="background:#FEF2F2; color:#991B1B; padding:12px; border-radius:6px; margin-bottom:16px;">
                {{ __($errors->first()) }}
            </div>
        @endif

        <form action="{{ route('superadmin.residents.import') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <label for="resident-file">{{ __('Resident list CSV') }}</label>
            <input id="resident-file" name="resident_file" type="file" accept=".csv,.txt,text/csv,text/plain" required>
            <button type="submit">{{ __('Import resident list') }}</button>
        </form>

        <p><strong>{{ $residents->total() }}</strong> {{ __('resident records') }}</p>
        <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse;">
                <thead>
                    <tr>
                        <th style="text-align:left; padding:10px;">{{ __('Full name') }}</th>
                        <th style="text-align:left; padding:10px;">{{ __('Sitio') }}</th>
                        <th style="text-align:left; padding:10px;">{{ __('Contact number') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($residents as $resident)
                        <tr>
                            <td style="padding:10px;">{{ $resident->full_name }}</td>
                            <td style="padding:10px;">{{ $resident->sitio ?? __('Not provided') }}</td>
                            <td style="padding:10px;">{{ $resident->contact_number ?? __('Not provided') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" style="padding:10px;">{{ __('No resident records have been imported.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $residents->links() }}
    </section>
@endsection
