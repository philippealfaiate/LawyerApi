<?php

namespace App\Actions\Firm;

use App\Models\Firm;
use Illuminate\Support\Str;

class CreateNewFirm
{
    public function handle(array $data): Firm
    {
        if (!isset($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }
        if (!isset($data['country'])) {
            $data['country'] = getCountry();
        }

        return Firm::create($data);
    }
}