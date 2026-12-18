<?php

use App\Http\Middleware\RoleMiddleware;
use App\Models\User;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

it('allows an active account with the matching role', function (int $roleId) {
    $user = new User([
        'role_id' => $roleId,
        'status' => 'active',
        'application_status' => 'approved',
    ]);
    $request = Request::create('/');
    $request->setUserResolver(fn (): User => $user);

    $response = (new RoleMiddleware)->handle(
        $request,
        fn () => response('authorized'),
        (string) $roleId,
    );

    expect($response->getContent())->toBe('authorized');
})->with([1, 2, 3, 4, 5]);

it('forbids accounts with the wrong role or an unapproved application', function (array $attributes, string $requiredRole) {
    $user = new User($attributes);
    $request = Request::create('/');
    $request->setUserResolver(fn (): User => $user);

    expect(fn () => (new RoleMiddleware)->handle(
        $request,
        fn () => response('authorized'),
        $requiredRole,
    ))->toThrow(HttpException::class);
})->with([
    'different role' => [['role_id' => 1, 'status' => 'active', 'application_status' => 'approved'], '4'],
    'inactive account' => [['role_id' => 4, 'status' => 'suspended', 'application_status' => 'approved'], '4'],
    'pending application' => [['role_id' => 1, 'status' => 'active', 'application_status' => 'pending'], '1'],
    'rejected application' => [['role_id' => 1, 'status' => 'active', 'application_status' => 'rejected'], '1'],
    'archived application' => [['role_id' => 1, 'status' => 'active', 'application_status' => 'archived'], '1'],
]);

it('forbids guests from role-protected actions', function () {
    $request = Request::create('/');
    $request->setUserResolver(fn (): null => null);

    expect(fn () => (new RoleMiddleware)->handle(
        $request,
        fn () => response('authorized'),
        '4',
    ))->toThrow(HttpException::class);
});

it('returns forbidden when a citizen requests the Superadmin resident list', function () {
    $citizen = new User([
        'role_id' => 1,
        'status' => 'active',
        'application_status' => 'approved',
    ]);
    $citizen->id = 91;

    $this->actingAs($citizen)
        ->get(route('superadmin.residents'))
        ->assertForbidden();
});
