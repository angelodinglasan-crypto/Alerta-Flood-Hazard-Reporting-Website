<?php

namespace App\Http\Controllers;

use App\Models\HazardType;
use App\Models\SeverityLevel;
use App\Models\User;
use App\Notifications\SystemActivityNotification;
use App\Support\CalapanBoundary;
use App\Support\HazardSeverityScorer;
use App\Support\SystemNotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use RuntimeException;
use Throwable;

class ReportController extends Controller
{
    public function create()
    {
        $hazardTypes = HazardType::all();
        $severities = SeverityLevel::all();

        return view('report.create', compact('hazardTypes', 'severities'));
    }

    public function store(
        Request $request,
        HazardSeverityScorer $severityScorer,
        SystemNotificationService $notifications,
    ): RedirectResponse
    {
        $validated = $request->validate([
            'hazard_type_id' => ['required', 'integer'],
            'severity_id' => ['prohibited'],
            'hazard_condition' => ['required', 'integer', 'between:1,4'],
            'affected_individuals' => ['required', 'integer', 'min:0', 'max:99999'],
            'trapped' => ['required', Rule::in(['no', 'yes'])],
            'evacuation' => ['required', Rule::in(['no', 'yes'])],
            'medical' => ['required', Rule::in(['no', 'yes'])],
            'description' => ['required', 'string'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'landmark' => ['required', 'string', 'max:255'],
            'photo' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:10240'],
            'custom_hazard' => ['nullable', 'string', 'max:255'],
            'identity_type' => ['nullable', Rule::in(['verified_resident', 'guest'])],
            'reporter_name' => ['nullable', 'required_if:identity_type,verified_resident', 'string', 'max:150'],
            'reporter_phone' => ['nullable', 'required_if:identity_type,verified_resident', 'string', 'max:20'],
            'location_method' => ['nullable', Rule::in(['gps', 'manual_pin'])],
        ]);

        if (! CalapanBoundary::isWithinAllowedLand((float) $validated['latitude'], (float) $validated['longitude'])) {
            return back()
                ->withErrors(['latitude' => __('The incident location must be on land within Calapan City.')])
                ->withInput();
        }

        $assessment = $severityScorer->assess(
            (int) $validated['hazard_condition'],
            (int) $validated['affected_individuals'],
            $validated['trapped'],
            $validated['evacuation'],
            $validated['medical'],
        );
        $severityLevels = SeverityLevel::query()
            ->whereIn('severity_rank', [$validated['hazard_condition'], $assessment['severity_rank']])
            ->get(['id', 'severity_rank'])
            ->keyBy('severity_rank');
        $submittedSeverity = $severityLevels->get((int) $validated['hazard_condition']);
        $recommendedSeverity = $severityLevels->get($assessment['severity_rank']);

        if ($submittedSeverity === null || $recommendedSeverity === null) {
            throw new RuntimeException('The configured severity levels do not cover the assessment result.');
        }

        $validated['severity_id'] = $recommendedSeverity->id;
        $validated['submitted_severity_id'] = $submittedSeverity->id;
        $validated['recommended_danger_level_id'] = $recommendedSeverity->id;
        $validated['danger_level_id'] = $recommendedSeverity->id;
        $validated['survey_responses'] = json_encode([
            'hazard_condition' => (int) $validated['hazard_condition'],
            'affected_individuals' => (int) $validated['affected_individuals'],
            'trapped' => $validated['trapped'],
            'evacuation' => $validated['evacuation'],
            'medical' => $validated['medical'],
            'assessment' => $assessment,
        ], JSON_THROW_ON_ERROR);

        if ($request->filled('custom_hazard')) {
            $validated['description'] = '[OTHER: '.$request->custom_hazard.'] '.$validated['description'];
        }

        $identityType = $validated['identity_type'] ?? 'guest';
        $barangayResidentId = null;
        $reporterName = filled($validated['reporter_name'] ?? null) ? trim($validated['reporter_name']) : null;
        $reporterPhone = filled($validated['reporter_phone'] ?? null) ? trim($validated['reporter_phone']) : null;

        if ($identityType === 'verified_resident') {
            $normalizedName = Str::lower(Str::squish($reporterName));
            $normalizedPhone = preg_replace('/\D+/', '', $reporterPhone);
            $resident = DB::table('barangay_residents')
                ->where('normalized_name', $normalizedName)
                ->where('normalized_contact', $normalizedPhone)
                ->first(['id']);

            if ($resident === null) {
                return back()
                    ->withErrors(['reporter_name' => __('We could not verify this name and contact number against the Barangay Bucayao resident list.')])
                    ->withInput();
            }

            $barangayResidentId = $resident->id;
        }

        $validated['current_status_id'] = 1;
        $validated['source'] = 'web';
        $validated['location_method'] = $validated['location_method'] ?? 'manual_pin';
        $validated['reported_at'] = now();
        $validated['publish_state'] = 'pending_review';
        $validated['credibility_score'] = 50.00;

        $photo = $validated['photo'];
        $photoPath = $photo->store('report-photos', 'local');

        if (! is_string($photoPath)) {
            throw new RuntimeException('Unable to store the submitted report photo.');
        }

        $reportId = 0;

        try {
            DB::transaction(function () use ($validated, $photo, $photoPath, $identityType, $reporterName, $reporterPhone, $barangayResidentId, &$reportId): void {
                DB::statement('
                    INSERT INTO incident_reports 
                    (hazard_type_id, severity_id, submitted_severity_id, recommended_danger_level_id, danger_level_id, survey_responses, affected_individuals, medical_assistance_required, evacuation_required, description, latitude, longitude, landmark, current_status_id, source, location_method, reported_at, publish_state, credibility_score, reporter_identity, reporter_name, reporter_phone, barangay_resident_id, location, reporter_id) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ST_SRID(POINT(?, ?), 4326), ?)
                ', [
                    $validated['hazard_type_id'], $validated['severity_id'],
                    $validated['submitted_severity_id'], $validated['recommended_danger_level_id'],
                    $validated['danger_level_id'], $validated['survey_responses'],
                    $validated['affected_individuals'], $validated['medical'] === 'yes',
                    $validated['evacuation'] === 'yes',
                    $validated['description'],
                    $validated['latitude'], $validated['longitude'], $validated['landmark'],
                    $validated['current_status_id'], $validated['source'], $validated['location_method'],
                    $validated['reported_at'], $validated['publish_state'], $validated['credibility_score'],
                    $identityType, $reporterName, $reporterPhone, $barangayResidentId,
                    $validated['longitude'], $validated['latitude'],
                    Auth::id(),
                ]);
                $reportId = (int) DB::getPdo()->lastInsertId();

                DB::table('report_photos')->insert([
                    'report_id' => $reportId,
                    'file_path' => $photoPath,
                    'mime_type' => $photo->getMimeType(),
                    'file_size_bytes' => $photo->getSize(),
                    'sort_order' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
        } catch (Throwable $exception) {
            if (! Storage::disk('local')->delete($photoPath)) {
                Log::error('Unable to remove a report photo after its report transaction failed.', [
                    'file_path' => $photoPath,
                ]);
            }

            throw $exception;
        }

        $notifications->sendTo(
            User::query()
                ->whereIn('role_id', [3, 4])
                ->where('status', 'active')
                ->whereNull('deleted_at'),
            new SystemActivityNotification(
                event: 'incident_reported',
                titleEn: 'New incident report',
                titleFil: 'Bagong ulat ng insidente',
                bodyEn: 'A new hazard report is waiting for review.',
                bodyFil: 'May bagong ulat ng panganib na naghihintay ng pagsusuri.',
                url: route('review.show', $reportId),
                referenceType: 'incident_report',
                referenceId: $reportId,
            ),
        );

        $reporter = Auth::user();

        if ($reporter instanceof User) {
            $notifications->send($reporter, new SystemActivityNotification(
                event: 'incident_reported',
                titleEn: 'Report received',
                titleFil: 'Natanggap ang ulat',
                bodyEn: 'Your hazard report was received and is waiting for official review.',
                bodyFil: 'Natanggap ang iyong ulat ng panganib at naghihintay ito ng opisyal na pagsusuri.',
                url: route('incidents.show', $reportId),
                referenceType: 'incident_report',
                referenceId: $reportId,
                emailMode: 'always',
            ));
        }

        return redirect()->route('map')->with('success', __('Report submitted! It is now pending official review.'));
    }
}
