<?php

use App\Mail\UserApplicationRejected;

it('escapes applicant names and rejection reasons in the email', function () {
    $name = "<script>alert('name')</script>";
    $reason = '<img src=x onerror=alert(1)>';
    $content = (new UserApplicationRejected($name, $reason))->render();

    expect($content)
        ->toContain('&lt;script&gt;')
        ->toContain('&lt;img')
        ->not->toContain($name)
        ->not->toContain($reason);
});

it('renders account rejection emails in the applicant preferred language', function () {
    $mail = new UserApplicationRejected('Ana', 'Hindi kumpleto ang dokumento.', 'fil');

    expect($mail->envelope()->subject)
        ->toBe('Update sa iyong aplikasyon para sa ALERTA')
        ->and($mail->render())
        ->toContain('Dahilan ng pagtanggi')
        ->toContain('Hindi naaprubahan ang iyong aplikasyon para sa ALERTA citizen account.');
});
