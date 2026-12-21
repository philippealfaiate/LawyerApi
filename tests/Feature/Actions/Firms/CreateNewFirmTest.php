<?php

use App\Actions\Firm\CreateNewFirm;

use function Pest\Laravel\assertDatabaseHas;
use function Pest\Laravel\assertModelExists;
use function Pest\Laravel\postJson;


it('derives the slug from the name and default the country', function () {
    $firm = app(CreateNewFirm::class)->handle(['name' => 'Test Firm']);

    assertDatabaseHas('firms', [
        'name' => 'Test Firm',
        'slug' => 'test-firm',
        'country' => getCountry(),
    ]);
});

it('defaults the slug when not provided', function () {
    $firm = app(CreateNewFirm::class)->handle(['name' => 'Test Firm']);

    assertDatabaseHas('firms', [
        'name' => 'Test Firm',
        'slug' => 'test-firm',
        'country' => getCountry(),
    ]);
});

it('defaults the country to set locale when not provided', function () {

    setCountry('PT');

    $firm = app(CreateNewFirm::class)->handle(['name' => 'Test Firm']);

    assertDatabaseHas('firms', [
        'name' => 'Test Firm',
        'slug' => 'test-firm',
        'country' => 'PT',
    ]);
});

it('keeps the slug and country when they are provided', function () {
    $firm = app(CreateNewFirm::class)->handle([
        'name' => 'Test Firm',
        'slug' => 'custom-slug',
        'country' => 'BE',
    ]);

    assertDatabaseHas('firms', [
        'name' => 'Test Firm',
        'slug' => 'custom-slug',
        'country' => 'BE',
    ]);
});

it('creates a firm through the API', function () {
    $response = postJson(route('api.firms.store'), ['name' => 'Test Firm']);

    $response
        ->assertCreated()
        ->assertJson([
            'name' => 'Test Firm',
            'slug' => 'test-firm',
            'country' => getCountry(),
        ]);
    
    assertDatabaseHas('firms', [
        'name' => 'Test Firm',
        'slug' => 'test-firm',
        'country' => getCountry(),
    ]);
});
