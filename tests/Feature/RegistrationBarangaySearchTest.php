<?php

test('registration offers all Calapan barangays through a searchable dropdown', function () {
    $response = $this->get(route('register'));

    $response->assertOk()
        ->assertSee('list="calapan-barangays"', false)
        ->assertSee('placeholder="Search or select your barangay"', false)
        ->assertSee('value="" placeholder="Search or select your barangay"', false)
        ->assertDontSee('value="Bucayao" placeholder="Search or select your barangay"', false)
        ->assertSee('enctype="multipart/form-data"', false)
        ->assertSee('name="address"', false)
        ->assertSee('autocomplete="street-address"', false)
        ->assertSee('type="tel" name="phone"', false)
        ->assertSee('maxlength="20" required', false)
        ->assertSee('type="file" id="national-id" name="national_id"', false)
        ->assertSee('name="national_id"', false)
        ->assertSee('Required for application review', false)
        ->assertSee('<datalist id="calapan-barangays">', false)
        ->assertSee('<option value="Bucayao">', false)
        ->assertSee('<option value="Wawa">', false);

    preg_match('/<datalist id="calapan-barangays">(.*?)<\/datalist>/s', $response->getContent(), $options);

    expect($options)->toHaveCount(2)
        ->and(substr_count($options[1], '<option value="'))->toBe(62);
});
