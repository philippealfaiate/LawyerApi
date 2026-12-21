<?php

namespace App\Actions\Office;

use App\Models\Firm;

class CreateFirmOfficeAction
{
    public function handle(Firm $firm, array $data)
    {
        if (!isset($data['country'])) {
            $data['country'] = $firm->country;
        }

        return $firm->offices()->create($data);
    }
}
