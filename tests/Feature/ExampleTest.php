<?php

test('the root route redirects guests to sign in', function () {
    $this->get('/')
        ->assertRedirect(route('login'));
});
