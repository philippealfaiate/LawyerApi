<?php

use function Pest\Laravel\assertDatabaseHas;

beforeEach(function () {
    $this->firm = \App\Models\Firm::factory()->create();
});

it('creates a new office for a firm', function () {
    $action = app(\App\Actions\Office\CreateFirmOfficeAction::class);

    $office = $action->handle($this->firm, [
        'name' => 'Test Office',
    ]);

    assertDatabaseHas('offices', [
        'firm_id' => $this->firm->id,
        'name' => 'Test Office',
    ]);

    expect($office->address)->toBe(null);
});

it('creates a new office with the firm country', function () {
    $action = app(\App\Actions\Office\CreateFirmOfficeAction::class);

    $office = $action->handle($this->firm, [
        'name' => 'Test Office',
    ]);

    assertDatabaseHas('offices', [
        'firm_id' => $this->firm->id,
        'name' => 'Test Office',
        'country' => $this->firm->country,
    ]);

    expect($office->address)->toBe(null);
});

it('creates a new office and sets a different country of the firm', function () {
    $action = app(\App\Actions\Office\CreateFirmOfficeAction::class);

    $office = $action->handle($this->firm, [
        'name' => 'Test Office',
        'country' => 'PT',
    ]);

    expect($office->address)->toBe(null);
    expect($office->country)->not->toBe($this->firm->country);
});
