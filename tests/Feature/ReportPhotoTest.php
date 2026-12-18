<?php

use App\Http\Controllers\ReviewController;
use App\Models\IncidentReport;
use App\Models\ReportPhoto;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

test('report photos are served inline only for their associated report', function () {
    Storage::fake('local');
    Storage::disk('local')->put('report-photos/proof.png', 'image proof');

    $report = new IncidentReport;
    $report->id = 42;

    $photo = new ReportPhoto([
        'report_id' => 42,
        'file_path' => 'report-photos/proof.png',
        'mime_type' => 'image/png',
    ]);

    $response = app(ReviewController::class)->showPhoto($report, $photo);

    expect($response->headers->get('Content-Type'))->toBe('image/png');
    expect($response->headers->get('Content-Disposition'))->toStartWith('inline');
    expect($response->headers->get('Cache-Control'))
        ->toContain('private')
        ->toContain('no-store');

    $photo->report_id = 43;

    expect(fn () => app(ReviewController::class)->showPhoto($report, $photo))
        ->toThrow(NotFoundHttpException::class);
});
