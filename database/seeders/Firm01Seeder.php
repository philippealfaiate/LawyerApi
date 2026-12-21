<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;

use App\Models\Address;
use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Seeder;

class Firm01Seeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $firm = \App\Models\Firm::factory()
            ->create([
                'name' => 'Dupont et Associés',
                'slug' => 'dupont-et-associes',
                'country' => 'FR',
                'legal' => new \App\Data\FirmLegalFRData(
                    siren: '123456789',
                    siret: '12345678900010',
                    rcs: 'Paris B 123 456 789'
                )
            ]);

        $office75 = \App\Models\Office::factory()
            ->hasPhoneNumber([
                'phone_e164' => '+33102037500',
                'iso_country' => 'FR',
                'phone_type' => \App\Enums\PhoneType::Landline,
                'is_primary' => true
            ])
            ->hasPlace()
            ->create([
                'name' => 'Paris Office',
                'country' => 'FR',
                'firm_id' => $firm->id,
            ]);

        $office33 = \App\Models\Office::factory()
            ->hasPhoneNumber([
                'phone_e164' => '+33502033300',
                'iso_country' => 'FR',
                'phone_type' => \App\Enums\PhoneType::Landline,
                'is_primary' => true
            ])
            ->hasPlace()
            ->create([
                'name' => 'Bordeaux Office',
                'country' => 'FR',
                'firm_id' => $firm->id,
            ]);

        \App\Models\Lawyer::factory()
            ->hasAttached($firm, function ($lawyer) {
                // $firm = $lawyer->firms->first();
                return [
                    'email' => 'lawyer' . $lawyer->id . '@firm.com',
                ];
            })
            ->hasPhoneNumbers(2, new Sequence(
                [
                    'phone_e164' => '+33123456710',
                    'iso_country' => 'FR',
                    'phone_type' => \App\Enums\PhoneType::Landline,
                    'is_primary' => true
                ],
                [
                    'phone_e164' => '+33607080910',
                    'iso_country' => 'FR',
                    'phone_type' => \App\Enums\PhoneType::Mobile,
                    'is_primary' => true
                ]
            ))
            ->create();

    }
}
