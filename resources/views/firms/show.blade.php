<x-layouts::app :title="__('Dashboard')">
    <div class="flex h-full w-full flex-col items-center justify-center gap-4">
        <div>
            <h1>{{ $firm->name }}</h1>
            <p>Slug: {{ $firm->slug }}</p>
            <p>Country: {{ $firm->country }}</p>
        </div>
    </div>
</x-layouts::app>
