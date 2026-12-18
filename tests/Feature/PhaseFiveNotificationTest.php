<?php

use App\Models\User;
use App\Notifications\SystemActivityNotification;

it('localizes system notifications and only emails users who opt in', function () {
    $notification = new SystemActivityNotification(
        event: 'incident_approved',
        titleEn: 'Report approved',
        titleFil: 'Naaprubahan ang ulat',
        bodyEn: 'Your report is approved.',
        bodyFil: 'Naaprubahan ang iyong ulat.',
        url: '/incidents',
        referenceType: 'incident_report',
        referenceId: 23,
    );
    $optedOutUser = new User([
        'email' => 'resident@example.test',
        'email_opt_in' => false,
        'preferred_language' => 'fil',
    ]);
    $optedInUser = new User([
        'email' => 'resident@example.test',
        'email_opt_in' => true,
        'preferred_language' => 'fil',
    ]);

    expect($notification->via($optedOutUser))
        ->toBe(['database'])
        ->and($notification->via($optedInUser))
        ->toBe(['database', 'mail'])
        ->and($notification->toMail($optedInUser)->subject)
        ->toBe('Naaprubahan ang ulat')
        ->and($notification->toDatabase($optedInUser))
        ->toMatchArray([
            'event' => 'incident_approved',
            'title_en' => 'Report approved',
            'title_fil' => 'Naaprubahan ang ulat',
            'reference_type' => 'incident_report',
            'reference_id' => 23,
        ]);
});

it('emails report lifecycle updates even when the reporter did not opt in', function () {
    $optedOutUser = new User([
        'email' => 'reporter@example.test',
        'email_opt_in' => false,
        'preferred_language' => 'fil',
    ]);

    foreach ([
        ['incident_reported', 'Natanggap ang ulat'],
        ['incident_approved', 'Naaprubahan ang ulat'],
        ['incident_resolved', 'Nalutas na ang insidente'],
    ] as [$event, $titleFil]) {
        $notification = new SystemActivityNotification(
            event: $event,
            titleEn: 'Lifecycle update',
            titleFil: $titleFil,
            bodyEn: 'Lifecycle notification body.',
            bodyFil: 'Nilalaman ng lifecycle notification.',
            url: '/incidents/23',
            referenceType: 'incident_report',
            referenceId: 23,
            emailMode: 'always',
        );

        expect($notification->via($optedOutUser))
            ->toBe(['database', 'mail'])
            ->and($notification->toMail($optedOutUser)->subject)
            ->toBe($titleFil);
    }
});
