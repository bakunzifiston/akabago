<div class="tone-sun">
    <x-flash />

    <x-ui.page-header icon="graduation-cap" tone="sun">{{ __('portal.my_classes.title') }}</x-ui.page-header>
    <p class="mt-2 max-w-2xl text-ink-muted">{{ __('portal.my_classes.intro') }}</p>

    <ul class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($classes as $class)
            <li class="surface p-5">
                <p class="text-lg font-extrabold"><a href="{{ route('people.class', $class->public_id) }}" class="underline decoration-brand-500 decoration-2 underline-offset-4 hover:text-brand-800">{{ $class->name }}</a>@if ($class->stream) · {{ $class->stream }}@endif</p>
                <p class="text-sm text-ink-muted">{{ $class->gradeLevel->name }} · {{ $class->academicYear->name }}</p>
            </li>
        @empty
            <li class="rounded-card bg-white p-6 text-ink-muted ring-1 ring-ink/5 sm:col-span-2 lg:col-span-3">{{ __('portal.my_classes.empty') }}</li>
        @endforelse
    </ul>
</div>
