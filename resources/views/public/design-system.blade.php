<x-layouts.public title="AkabaGO design system" description="Developer style guide (local and testing environments only).">
    <x-section eyebrow="Developer only" title="AkabaGO design system"
               intro="Living style guide. Not routed outside local and testing environments. Contrast ratios are measured WCAG 2.x values.">

        <h3 class="mb-4 text-xl">Colour roles</h3>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            @php
                $swatches = [
                    ['Growth green', 'brand-500', '#159B62', 'bg-brand-500 text-white', 'Fills, icons, large display text. White text 3.56:1 (large text only).'],
                    ['Green (action)', 'brand-700', '#0F7A4D', 'bg-brand-700 text-white', 'Buttons and links. White text 5.37:1.'],
                    ['Discovery yellow', 'sun-500', '#F5BD45', 'bg-sun-500 text-ink', 'Fill with dark text only. Ink 7.75:1.'],
                    ['Playful coral', 'coral-500', '#F28C68', 'bg-coral-500 text-ink', 'Fill with dark text only. Ink 5.52:1.'],
                    ['Learning blue', 'learn-700', '#3F63AD', 'bg-learn-700 text-white', 'Brand blue #5C80C9 is 3.90:1 with white; use this step for text. 5.83:1.'],
                ];
            @endphp
            @foreach ($swatches as [$name, $token, $hex, $classes, $note])
                <div class="overflow-hidden rounded-card ring-1 ring-ink/10">
                    <div class="{{ $classes }} p-5 text-lg font-extrabold">{{ $name }}</div>
                    <div class="bg-white p-4 text-sm">
                        <p class="font-bold">{{ $token }} · {{ $hex }}</p>
                        <p class="mt-1 text-ink-muted">{{ $note }}</p>
                    </div>
                </div>
            @endforeach
        </div>
        <p class="mt-4 text-ink-muted">Text: <strong>ink #17352B</strong> (13.3:1 on white), <strong>ink-muted #4A6359</strong> (6.5:1 on white). Surface: <strong>cream #FFF9EC</strong>.</p>

        <h3 class="mb-4 mt-12 text-xl">Buttons</h3>
        <div class="flex flex-wrap gap-3">
            <x-button>Primary</x-button>
            <x-button variant="secondary">Secondary</x-button>
            <x-button variant="accent">Accent</x-button>
            <x-button variant="ghost">Ghost</x-button>
        </div>

        <h3 class="mb-4 mt-12 text-xl">Badges and notices</h3>
        <div class="flex flex-wrap gap-3">
            <x-badge tone="brand">Brand</x-badge>
            <x-badge tone="sun">Sun</x-badge>
            <x-badge tone="coral">Coral</x-badge>
            <x-badge tone="learn">Learn</x-badge>
            <x-badge tone="ink">Ink</x-badge>
        </div>
        <div class="mt-4 overflow-hidden rounded-card"><x-notice label="Note" tone="brand">Notice component.</x-notice></div>

        <h3 class="mb-4 mt-12 text-xl">Cards</h3>
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach (['brand', 'sun', 'coral', 'learn'] as $accent)
                <x-card :accent="$accent"><p class="font-extrabold">{{ ucfirst($accent) }} accent</p><p class="mt-1 text-ink-muted">Card body text.</p></x-card>
            @endforeach
        </div>

        <h3 class="mb-4 mt-12 text-xl">Letter tiles (decorative motif)</h3>
        <div class="grid max-w-md grid-cols-4 gap-3">
            <x-letter-tile tone="brand">A</x-letter-tile>
            <x-letter-tile tone="sun">b</x-letter-tile>
            <x-letter-tile tone="coral">1</x-letter-tile>
            <x-letter-tile tone="learn">ka</x-letter-tile>
        </div>

        <h3 class="mb-4 mt-12 text-xl">Typography</h3>
        <p class="text-5xl font-extrabold">Display, Nunito 800</p>
        <p class="mt-2 text-2xl font-extrabold">Heading, Nunito 800</p>
        <p class="mt-2 text-lg">Body text uses Nunito at 16 to 18px with a relaxed line height for readability.</p>
        <p class="mt-2 text-ink-muted">Muted text for secondary information.</p>
    </x-section>
</x-layouts.public>
