<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OfficeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        // return parent::toArray($request);

        return [
            'id' => $this->id,
            'name' => $this->name,
            // 'address' => explode("\n", fake('fr_FR')->address)[0],
            'place' => $this->place,
            'phone_number' => $this->phoneNumber,
            'links' => [
                'self' => route('api.firms.offices.show', ['firm' => $this->firm_id, 'office' => $this->id])
            ]
        ];
    }
}
