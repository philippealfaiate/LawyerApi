<?php

use Livewire\Component;

new class extends Component
{
    public string $address = '';

    public string $placeId = '';

    public string $streetNumber = '';

    public string $street = '';

    public string $postalCode = '';

    public string $city = '';

    public string $country = '';

    public ?float $latitude = null;

    public ?float $longitude = null;

    /**
     * @var array{address: string, placeId: string, streetNumber: string, street: string, postalCode: string, city: string, country: string, latitude: ?float, longitude: ?float}|null
     */
    public ?array $savedAddress = null;

    /**
     * Validate the address selected through the Google Places autocomplete.
     */
    public function save(): void
    {
        $this->validate([
            'address' => ['required', 'string', 'max:255'],
            'placeId' => ['required', 'string', 'max:255'],
            'streetNumber' => ['nullable', 'string', 'max:20'],
            'street' => ['nullable', 'string', 'max:255'],
            'postalCode' => ['nullable', 'string', 'max:20'],
            'city' => ['nullable', 'string', 'max:255'],
            'country' => ['nullable', 'string', 'size:2'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ], [
            'placeId.required' => 'Veuillez sélectionner une adresse dans la liste proposée.',
        ]);

        $this->savedAddress = $this->only([
            'address',
            'placeId',
            'streetNumber',
            'street',
            'postalCode',
            'city',
            'country',
            'latitude',
            'longitude',
        ]);
    }
};
?>
<div>
    <form wire:submit="save" class="space-y-4">
        <div wire:ignore>
            <span class="block text-sm font-medium">Adresse</span>
            <div id="autocomplete-container" class="mt-1"></div>
        </div>

        @error('address')
            <span class="text-red-500 text-xs">{{ $message }}</span>
        @enderror

        @error('placeId')
            <span class="text-red-500 text-xs">{{ $message }}</span>
        @enderror

        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded">
            Valider
        </button>
    </form>

    @if ($savedAddress)
        <div class="mt-4 rounded border border-green-600 bg-white p-4 text-sm text-zinc-800">
            <p class="mb-3 font-medium text-green-600">Adresse enregistrée</p>

            <dl class="grid grid-cols-[max-content_1fr] gap-x-4 gap-y-1">
                @foreach ([
                    'Adresse complète' => $savedAddress['address'],
                    'Numéro' => $savedAddress['streetNumber'],
                    'Rue' => $savedAddress['street'],
                    'Code postal' => $savedAddress['postalCode'],
                    'Ville' => $savedAddress['city'],
                    'Pays' => $savedAddress['country'],
                    'Latitude' => $savedAddress['latitude'],
                    'Longitude' => $savedAddress['longitude'],
                    'Place ID' => $savedAddress['placeId'],
                ] as $label => $value)
                    <dt class="font-medium" wire:key="saved-address-label-{{ $loop->index }}">{{ $label }}</dt>
                    <dd wire:key="saved-address-value-{{ $loop->index }}">{{ filled($value) ? $value : '—' }}</dd>
                @endforeach
            </dl>
        </div>
    @endif
</div>

@script
<script>
    const emptyAddress = {
        address: '',
        placeId: '',
        streetNumber: '',
        street: '',
        postalCode: '',
        city: '',
        country: '',
        latitude: null,
        longitude: null,
    };

    const fillAddress = (values) => {
        Object.entries(values).forEach(([property, value]) => {
            $wire[property] = value;
        });
    };

    const initGoogleAutocomplete = async () => {
        const container = document.getElementById('autocomplete-container');
        if (!container || container.hasChildNodes()) return;

        const { PlaceAutocompleteElement } = await google.maps.importLibrary('places');

        const placeAutocomplete = new PlaceAutocompleteElement({
            includedRegionCodes: ['fr'],
            includedPrimaryTypes: ['street_address', 'premise', 'subpremise'],
        });
        placeAutocomplete.setAttribute('aria-label', 'Adresse');

        container.appendChild(placeAutocomplete);

        placeAutocomplete.addEventListener('gmp-select', async ({ placePrediction }) => {
            const place = placePrediction.toPlace();
            await place.fetchFields({
                fields: ['id', 'formattedAddress', 'addressComponents', 'location'],
            });

            const component = (type) =>
                place.addressComponents?.find((addressComponent) => addressComponent.types.includes(type));

            fillAddress({
                address: place.formattedAddress ?? '',
                placeId: place.id ?? '',
                streetNumber: component('street_number')?.longText ?? '',
                street: component('route')?.longText ?? '',
                postalCode: component('postal_code')?.longText ?? '',
                city: component('locality')?.longText ?? '',
                country: component('country')?.shortText ?? '',
                latitude: place.location?.lat() ?? null,
                longitude: place.location?.lng() ?? null,
            });
        });

        // Toute saisie manuelle invalide l'adresse précédemment sélectionnée.
        placeAutocomplete.addEventListener('input', () => fillAddress(emptyAddress));
    };

    initGoogleAutocomplete();
</script>
@endscript
