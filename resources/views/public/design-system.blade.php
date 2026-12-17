<x-layouts.public title="AkabaGO design system" description="Developer style guide (local and testing environments only).">
    <x-section eyebrow="Developer only" title="AkabaGO design system"
               intro="Living style guide. Not routed outside local and testing environments. Contrast ratios are measured WCAG 2.x values.">

        <h3 class="mb-4 text-xl">Colour roles</h3>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @php
                $swatches = [
                    ['Primary Blue', 'brand-600', '#2563EB', 'bg-brand-600 text-white', 'Buttons, links, active states. White text 5.17:1.'],
                    ['Success Green', 'grow-500', '#16A34A', 'bg-grow-500 text-ink', 'Progress and growth. Fill with dark text (5.42:1); text shade grow-700.'],
                    ['Discovery Yellow', 'sun-500', '#F59E0B', 'bg-sun-500 text-ink', 'Fill with dark text only. Ink 8.31:1.'],
                    ['Energy Orange', 'coral-500', '#F97316', 'bg-coral-500 text-ink', 'Fill with dark text only. Ink 6.37:1.'],
                    ['Sky Blue', 'learn-500', '#38BDF8', 'bg-learn-500 text-ink', 'Fill with dark text (8.33:1); text shade learn-700 #0369A1.'],
                    ['Creative Purple', 'magic-600', '#8B5CF6 / #7C3AED', 'bg-magic-600 text-white', 'Official #8B5CF6 is 4.23:1 with white; use 600 for text and buttons (5.70:1).'],
                    ['Soft Pink', 'bloom-300', '#F9A8D4', 'bg-bloom-300 text-ink', 'Fill with dark text only. Ink 9.84:1.'],
                    ['Deep Navy', 'ink', '#0F172A', 'bg-ink text-white', 'Text and dark surfaces. 17.85:1 on white.'],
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
        <p class="mt-4 text-ink-muted">Text: <strong>ink #0F172A</strong> (17.85:1 on white), <strong>ink-muted #475569</strong> (7.6:1 on white, 7.1:1 on cream), <strong>secondary #64748B</strong> (official; 4.76:1 on white, 4.46:1 on cream so not for small text there). Surfaces: <strong>cream #FFF7E6</strong>, <strong>surface #F8FAFC</strong>, borders <strong>#E2E8F0</strong>.</p>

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
