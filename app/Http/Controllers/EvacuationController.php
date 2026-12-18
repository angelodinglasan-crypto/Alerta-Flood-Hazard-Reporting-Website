<?php

namespace App\Http\Controllers;

use App\Support\CalapanBoundary;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EvacuationController extends Controller
{
    // --- CITIZEN VIEW ---
    public function index(): View
    {
        $centers = DB::table('evacuation_sites')
            ->select('id', 'name', 'address', 'type', 'latitude', 'longitude', 'capacity', 'current_occupancy', 'status')
            ->whereNull('deleted_at')
            ->get();

        return view('evacuation.index', compact('centers'));
    }

    // --- ADMIN VIEW ---
    public function adminIndex(): View
    {
        $centers = DB::table('evacuation_sites')
            ->select('id', 'name', 'address', 'type', 'latitude', 'longitude', 'capacity', 'current_occupancy', 'status')
            ->whereNull('deleted_at')
            ->get();

        return view('dashboard.admin.evacuation', compact('centers'));
    }

    // --- SAVE NEW PIN ---
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', 'in:school,gymnasium,barangay_hall,other'],
            'address' => ['nullable', 'string', 'max:255'],
            'capacity' => ['required', 'integer', 'min:1', 'max:65535'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        if (! CalapanBoundary::isWithinAllowedLand((float) $validated['latitude'], (float) $validated['longitude'])) {
            return back()
                ->withErrors(['latitude' => __('The evacuation center must be located on land inside Calapan City.')])
                ->withInput();
        }

        DB::table('evacuation_sites')->insert([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'address' => $validated['address'] ?? null,
            'capacity' => $validated['capacity'],
            'current_occupancy' => 0,
            'status' => 'open',
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'location' => DB::raw("ST_SRID(POINT({$validated['longitude']}, {$validated['latitude']}), 4326)"),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return back()->with('success', __('Evacuation Center successfully pinned on the map!'));
    }
}
