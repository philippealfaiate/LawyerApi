<x-layouts::app :title="__('Dashboard')">
    <div class="flex h-full w-full flex-col items-center justify-center gap-4">
        <form method="POST" action="{{ route('firms.store') }}"
            class="flex flex-col gap-4 w-2xl"
        >
            @csrf
            <flux:field>
                <flux:label>Firm Name</flux:label>
                <flux:input type="text" name="name" />
                <flux:error name="name" />
            </flux:field>

            <div>
                <flux:button type="submit" variant="primary">Create Firm</flux:button>
            </div>

        </form>
    </div>
</x-layouts::app>
