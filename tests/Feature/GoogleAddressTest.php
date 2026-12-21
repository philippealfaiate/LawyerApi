<?php

use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/**
 * @param  array<string, mixed>  $overrides
 */
function selectGoogleAddress(array $overrides = []): Testable
{
    $component = Livewire::test('googleadr');

    $values = array_merge([
        'address' => '10 Rue de Rivoli, 75004 Paris, France',
        'placeId' => 'ChIJLU7jZClu5kcR4PcOOO6p3I0',
        'streetNumber' => '10',
        'street' => 'Rue de Rivoli',
        'postalCode' => '75004',
        'city' => 'Paris',
        'country' => 'FR',
        'latitude' => 48.8556,
        'longitude' => 2.3601,
    ], $overrides);

    foreach ($values as $property => $value) {
        $component->set($property, $value);
    }

    return $component;
}

test('an address is required', function () {
    Livewire::test('googleadr')
        ->call('save')
        ->assertHasErrors(['address' => 'required', 'placeId' => 'required'])
        ->assertSet('savedAddress', null);
});

test('an address typed without selecting a google suggestion is rejected', function () {
    selectGoogleAddress(['placeId' => ''])
        ->call('save')
        ->assertHasErrors(['placeId' => 'required'])
        ->assertSee('Veuillez sélectionner une adresse dans la liste proposée.');
});

test('an address longer than 255 characters is rejected', function () {
    selectGoogleAddress(['address' => str_repeat('a', 256)])
        ->call('save')
        ->assertHasErrors(['address' => 'max']);
});

test('out of range coordinates are rejected', function () {
    selectGoogleAddress(['latitude' => 91, 'longitude' => -181])
        ->call('save')
        ->assertHasErrors(['latitude' => 'between', 'longitude' => 'between']);
});

test('a selected address is confirmed', function () {
    selectGoogleAddress()
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('savedAddress.city', 'Paris')
        ->assertSee('Adresse enregistrée')
        ->assertSeeInOrder([
            '10 Rue de Rivoli, 75004 Paris, France',
            'Rue de Rivoli',
            '75004',
            'Paris',
            'FR',
            '48.8556',
            '2.3601',
            'ChIJLU7jZClu5kcR4PcOOO6p3I0',
        ]);
});

test('an address without street number or coordinates is accepted', function () {
    selectGoogleAddress(['streetNumber' => '', 'latitude' => null, 'longitude' => null])
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee('—');
});
