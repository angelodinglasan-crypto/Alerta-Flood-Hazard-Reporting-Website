<?php

namespace App\Http\Controllers;

use App\Support\AdvisoryTranslationService;
use App\Support\SystemNotificationService;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdvisoryController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $audienceRoleId = $user === null ? null : (int) $user->role_id;
        $reportIds = $user?->role_id == 1
            ? DB::table('incident_reports')
                ->where('reporter_id', $user->id)
                ->whereNull('deleted_at')
                ->pluck('id')
            : collect();

        $advisories = DB::table('advisories')
            ->where('status', 'sent')
            ->whereNull('archived_at')
            ->where(function (Builder $audiences) use ($user, $audienceRoleId, $reportIds): void {
                $audiences->where('audience_type', 'everyone');

                if ($user !== null && filled($user->barangay)) {
                    $audiences->orWhere(function (Builder $barangay) use ($user): void {
                        $barangay
                            ->where('audience_type', 'barangay')
                            ->where('audience_barangay', $user->barangay);
                    });
                }

                if ($user !== null && filled($user->sitio) && filled($user->barangay)) {
                    $audiences->orWhere(function (Builder $sitio) use ($user): void {
                        $sitio
                            ->where('audience_type', 'sitio')
                            ->where('audience_barangay', $user->barangay)
                            ->where('audience_sitio', $user->sitio);
                    });
                }

                $audiences->orWhere(function (Builder $legacy) use ($audienceRoleId, $reportIds): void {
                    $legacy
                        ->whereNull('audience_type')
                        ->where(function (Builder $roles) use ($audienceRoleId): void {
                            $roles->whereNull('audience_role_id');

                            if ($audienceRoleId !== null) {
                                $roles->orWhere('audience_role_id', $audienceRoleId);
                            }
                        })
                        ->where(function (Builder $targets) use ($reportIds): void {
                            $targets->whereNotExists(function (Builder $subquery): void {
                                $subquery->selectRaw('1')
                                    ->from('advisory_target_areas')
                                    ->whereColumn('advisory_target_areas.advisory_id', 'advisories.id');
                            });

                            if ($reportIds->isNotEmpty()) {
                                $targets->orWhereIn('incident_report_id', $reportIds);
                            }
                        });
                });
            })
            ->where(function (Builder $incidents) use ($reportIds): void {
                $incidents->whereNull('incident_report_id');

                if ($reportIds->isNotEmpty()) {
                    $incidents->orWhereIn('incident_report_id', $reportIds);
                }

            })
            ->orderByDesc('sent_at')
            ->get();

        return view('advisories.index', compact('advisories'));
    }

    public function adminIndex(): View
    {
        $publishedAdvisories = DB::table('advisories')
            ->where('status', 'sent')
            ->whereNull('archived_at')
            ->orderByDesc('sent_at')
            ->get();
        $draftAdvisories = DB::table('advisories')
            ->where('status', 'draft')
            ->whereNull('archived_at')
            ->orderByDesc('updated_at')
            ->get();
        $archivedAdvisories = DB::table('advisories')
            ->whereNotNull('archived_at')
            ->orderByDesc('archived_at')
            ->get();
        $barangays = AuthController::CALAPAN_BARANGAYS;

        return view('dashboard.admin.advisories', compact(
            'publishedAdvisories',
            'draftAdvisories',
            'archivedAdvisories',
            'barangays',
        ));
    }

    public function store(
        Request $request,
        SystemNotificationService $notifications,
        AdvisoryTranslationService $translations,
    ): RedirectResponse {
        $isPublishing = $request->input('publish_action') === 'publish';
        $validated = $request->validate([
            'publish_action' => ['required', Rule::in(['draft', 'publish'])],
        ]) + $this->validateAdvisory($request, $isPublishing);
        $translated = $this->resolveTranslations($request, $validated, $translations);
        $now = now();

        $advisoryId = DB::transaction(function () use ($request, $validated, $translated, $isPublishing, $now): int {
            $advisoryId = DB::table('advisories')->insertGetId([
                'type' => $validated['type'],
                'incident_report_id' => null,
                'audience_role_id' => null,
                'audience_type' => $validated['audience_type'],
                'audience_barangay' => in_array($validated['audience_type'], ['barangay', 'sitio'], true)
                    ? trim($validated['audience_barangay'])
                    : null,
                'audience_sitio' => $validated['audience_type'] === 'sitio'
                    ? trim($validated['audience_sitio'])
                    : null,
                'title_en' => $translated['title_en'],
                'body_en' => $translated['body_en'],
                'title_fil' => $translated['title_fil'],
                'body_fil' => $translated['body_fil'],
                'original_language' => $translated['original_language'],
                'original_title' => $translated['original_title'],
                'original_message' => $translated['original_message'],
                'translation_status' => $translated['translation_status'],
                'translation_error' => $translated['translation_error'],
                'translation_reviewed_at' => $request->boolean('translation_reviewed') ? $now : null,
                'status' => $isPublishing ? 'sent' : 'draft',
                'created_by' => Auth::id(),
                'approved_by' => $isPublishing ? Auth::id() : null,
                'approved_at' => $isPublishing ? $now : null,
                'sent_at' => $isPublishing ? $now : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return (int) $advisoryId;
        });

        if ($isPublishing) {
            $notifications->notifyAdvisory($advisoryId);
        }

        return back()->with(
            'success',
            $isPublishing ? __('Advisory published successfully.') : __('Advisory draft saved.'),
        );
    }

    public function update(
        Request $request,
        int $advisoryId,
        SystemNotificationService $notifications,
        AdvisoryTranslationService $translations,
    ): RedirectResponse {
        $advisory = DB::table('advisories')->where('id', $advisoryId)->first();
        abort_if($advisory === null || $advisory->archived_at !== null, 404);
        $isPublished = $advisory->status === 'sent';
        $validated = $this->validateAdvisory($request, $isPublished);
        $translated = $this->resolveTranslations($request, $validated, $translations);

        DB::transaction(function () use ($advisoryId, $validated, $translated, $request): void {
            $lockedAdvisory = DB::table('advisories')
                ->where('id', $advisoryId)
                ->lockForUpdate()
                ->first();
            abort_if($lockedAdvisory === null || $lockedAdvisory->archived_at !== null, 404);

            DB::table('advisories')->where('id', $advisoryId)->update([
                'type' => $validated['type'],
                'audience_role_id' => null,
                'audience_type' => $validated['audience_type'],
                'audience_barangay' => in_array($validated['audience_type'], ['barangay', 'sitio'], true)
                    ? trim($validated['audience_barangay'])
                    : null,
                'audience_sitio' => $validated['audience_type'] === 'sitio'
                    ? trim($validated['audience_sitio'])
                    : null,
                'title_en' => $translated['title_en'],
                'body_en' => $translated['body_en'],
                'title_fil' => $translated['title_fil'],
                'body_fil' => $translated['body_fil'],
                'original_language' => $translated['original_language'],
                'original_title' => $translated['original_title'],
                'original_message' => $translated['original_message'],
                'translation_status' => $translated['translation_status'],
                'translation_error' => $translated['translation_error'],
                'translation_reviewed_at' => $request->boolean('translation_reviewed') ? now() : null,
                'updated_at' => now(),
            ]);
        });

        if ($isPublished) {
            $notifications->notifyAdvisory($advisoryId);
        }

        return back()->with('success', __('Advisory updated successfully.'));
    }

    public function publish(int $advisoryId, SystemNotificationService $notifications): RedirectResponse
    {
        $advisory = DB::table('advisories')
            ->where('id', $advisoryId)
            ->where('status', 'draft')
            ->whereNull('archived_at')
            ->first();
        abort_unless($advisory !== null, 404);

        if (! filled($advisory->title_fil) || ! filled($advisory->body_fil)) {
            throw ValidationException::withMessages([
                'title_fil' => __('Add a Filipino title and message before publishing.'),
            ]);
        }

        DB::transaction(function () use ($advisoryId): void {
            $lockedAdvisory = DB::table('advisories')
                ->where('id', $advisoryId)
                ->where('status', 'draft')
                ->whereNull('archived_at')
                ->lockForUpdate()
                ->first();
            abort_unless($lockedAdvisory !== null, 404);

            DB::table('advisories')->where('id', $advisoryId)->update([
                'status' => 'sent',
                'approved_by' => Auth::id(),
                'approved_at' => now(),
                'sent_at' => now(),
                'updated_at' => now(),
            ]);
        });

        $notifications->notifyAdvisory($advisoryId);

        return back()->with('success', __('Advisory published successfully.'));
    }

    public function archive(int $advisoryId): RedirectResponse
    {
        $updated = DB::table('advisories')
            ->where('id', $advisoryId)
            ->whereNull('archived_at')
            ->update([
                'archived_at' => now(),
                'updated_at' => now(),
            ]);
        abort_unless($updated > 0, 404);

        return back()->with('success', __('Advisory archived.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAdvisory(Request $request, bool $isPublishing): array
    {
        return $request->validate([
            'type' => ['required', Rule::in(['advisory', 'evacuation_order', 'all_clear'])],
            'audience_type' => ['required', Rule::in(['everyone', 'barangay', 'sitio'])],
            'audience_barangay' => [
                'nullable',
                'required_if:audience_type,barangay,sitio',
                'string',
                'max:150',
                Rule::in(AuthController::CALAPAN_BARANGAYS),
            ],
            'audience_sitio' => ['nullable', 'required_if:audience_type,sitio', 'string', 'max:100'],
            'source_language' => ['nullable', Rule::in(['en', 'fil'])],
            'title_original' => ['nullable', 'string', 'max:200'],
            'body_original' => ['nullable', 'string', 'max:10000'],
            'title_en' => ['nullable', 'required_without:title_original', 'string', 'max:200'],
            'body_en' => ['nullable', 'required_without:body_original', 'string', 'max:10000'],
            'title_fil' => ['nullable', 'string', 'max:200'],
            'body_fil' => ['nullable', 'string', 'max:10000'],
            'translation_reviewed' => ['nullable', 'boolean'],
        ]);
    }

    public function translate(
        Request $request,
        AdvisoryTranslationService $translations,
    ): JsonResponse {
        $validated = $request->validate([
            'source_language' => ['required', Rule::in(['en', 'fil'])],
            'title_original' => ['required', 'string', 'max:200'],
            'body_original' => ['required', 'string', 'max:10000'],
        ]);

        try {
            $translated = $translations->translatePair(
                $validated['title_original'],
                $validated['body_original'],
                $validated['source_language'],
            );

            if ($validated['source_language'] === 'en') {
                return response()->json([
                    'title_en' => trim($validated['title_original']),
                    'body_en' => trim($validated['body_original']),
                    'title_fil' => $translated['title'],
                    'body_fil' => $translated['message'],
                    'status' => 'complete',
                ]);
            }

            return response()->json([
                'title_fil' => trim($validated['title_original']),
                'body_fil' => trim($validated['body_original']),
                'title_en' => $translated['title'],
                'body_en' => $translated['message'],
                'status' => 'complete',
            ]);
        } catch (\RuntimeException $exception) {
            return response()->json([
                'status' => 'failed',
                'message' => $exception->getMessage(),
            ], 503);
        }
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function resolveTranslations(
        Request $request,
        array $validated,
        AdvisoryTranslationService $translations,
    ): array {
        $sourceLanguage = $request->input('source_language');
        if (! in_array($sourceLanguage, ['en', 'fil'], true)) {
            $sourceLanguage = filled($validated['title_en'] ?? null) ? 'en' : 'fil';
        }

        $originalTitle = trim((string) ($validated['title_original'] ?? (
            $sourceLanguage === 'fil'
                ? ($validated['title_fil'] ?? '')
                : ($validated['title_en'] ?? '')
        )));
        $originalMessage = trim((string) ($validated['body_original'] ?? (
            $sourceLanguage === 'fil'
                ? ($validated['body_fil'] ?? '')
                : ($validated['body_en'] ?? '')
        )));

        $titleEn = $sourceLanguage === 'en'
            ? $originalTitle
            : trim((string) ($validated['title_en'] ?? ''));
        $bodyEn = $sourceLanguage === 'en'
            ? $originalMessage
            : trim((string) ($validated['body_en'] ?? ''));
        $titleFil = $sourceLanguage === 'fil'
            ? $originalTitle
            : trim((string) ($validated['title_fil'] ?? ''));
        $bodyFil = $sourceLanguage === 'fil'
            ? $originalMessage
            : trim((string) ($validated['body_fil'] ?? ''));

        $status = 'complete';
        $error = null;

        if (! $request->boolean('translation_reviewed') || trim($sourceLanguage === 'en' ? $titleFil : $titleEn) === '') {
            try {
                $translated = $translations->translatePair(
                    $originalTitle,
                    $originalMessage,
                    $sourceLanguage,
                );
                if ($sourceLanguage === 'en') {
                    $titleFil = $translated['title'];
                    $bodyFil = $translated['message'];
                } else {
                    $titleEn = $translated['title'];
                    $bodyEn = $translated['message'];
                }
            } catch (\RuntimeException $exception) {
                $status = 'failed';
                $error = $exception->getMessage();
            }
        }

        if ($request->boolean('translation_reviewed')) {
            $status = 'reviewed';
            $error = null;
        }

        return [
            'title_en' => $titleEn,
            'body_en' => $bodyEn,
            'title_fil' => $titleFil,
            'body_fil' => $bodyFil,
            'original_language' => $sourceLanguage,
            'original_title' => $originalTitle,
            'original_message' => $originalMessage,
            'translation_status' => $status,
            'translation_error' => $error,
        ];
    }
}
