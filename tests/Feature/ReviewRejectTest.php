<?php

use App\Http\Controllers\ReviewController;
use App\Models\IncidentReport;
use App\Support\SystemNotificationService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

test('validation queue asks for confirmation before submitting a rejection', function () {
    $report = new IncidentReport([
        'description' => 'Flooding near the bridge',
        'latitude' => 13.411,
        'longitude' => 121.18,
        'landmark' => 'Near Bucayao Central School',
        'reported_at' => now(),
    ]);
    $report->id = 42;
    $report->setRelation('reporter', null);
    $report->setRelation('photos', new Collection);

    $this->view('review.index', [
        'reports' => new LengthAwarePaginator([$report], 1, 25),
        'pendingReports' => new Collection([$report]),
        'counts' => ['all' => 1, 'pending' => 1, 'approved' => 0, 'rejected' => 0, 'archived' => 0],
        'activeStatus' => 'pending',
        'hazardTypes' => new Collection,
        'puroks' => new Collection,
        'severities' => new Collection,
        'teams' => new Collection,
    ])
        ->assertSee(route('review.show', 42), false)
        ->assertSee('data-site-confirm="Archive the selected reports? Records will be preserved."', false)
        ->assertSee('type="text" name="date_from"', false)
        ->assertSee('type="text" name="date_to"', false)
        ->assertSee('placeholder="YYYY-MM-DD"', false)
        ->assertDontSee('filter-date-hint', false)
        ->assertSee('<dialog id="site-dialog"', false)
        ->assertDontSee('return confirm(', false);
});

test('rejecting a pending report hides it from the validation queue', function () {
    $report = Mockery::mock(IncidentReport::class)->makePartial();
    $report->id = 42;
    $report->publish_state = 'pending_review';
    $report->shouldReceive('update')
        ->once()
        ->with(Mockery::on(fn (array $values): bool => $values['publish_state'] === 'hidden'
            && $values['rejection_reason'] === 'Duplicate report'
        ))
        ->andReturnTrue();

    $request = Request::create('/review/42/reject', 'POST', [
        'rejection_reason' => 'Duplicate report',
    ]);
    $notifications = Mockery::mock(SystemNotificationService::class);
    $response = app(ReviewController::class)->reject($request, $report, $notifications);

    expect($response)->toBeInstanceOf(RedirectResponse::class);
    expect($response->getSession()->get('success'))
        ->toBe('Report rejected and preserved.');
});

test('rejecting a report that is no longer pending is refused', function () {
    $report = new IncidentReport(['publish_state' => 'published']);
    $request = Request::create('/review/42/reject', 'POST', [
        'rejection_reason' => 'Not applicable',
    ]);
    $notifications = Mockery::mock(SystemNotificationService::class);

    expect(fn () => app(ReviewController::class)->reject($request, $report, $notifications))
        ->toThrow(NotFoundHttpException::class);
});
