<?php

namespace Database\Factories;

use App\Models\Place;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Place>
 */
class PlaceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return $this->googlePlace('fr_FR');
    }

    private function googlePlace(string $country)
    {
        $rawAddress = fake($country)->address();

        [$line1, $line2] = explode("\n", $rawAddress);
        [$streetNumber, $street] = explode(',', trim($line1));
        [$postalCode, $city] = explode(' ', trim($line2), 2);
    
        return [
            'raw_address' => $rawAddress,
            'address' => trim($line1) . ', ' . trim($line2),
            'placeId' => fake($country)->uuid(),
            'streetNumber' => $streetNumber,
            'street' => $street,
            'postalCode' => $postalCode,
            'city' => $city,
            'country' =>   substr($country, 3, 2),
            'latitude' => fake($country)->latitude(),
            'longitude' => fake($country)->longitude(),
        ];
    }
}
