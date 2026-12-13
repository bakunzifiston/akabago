<x-layouts.learner :title="__('activities.learner.home_title')">
    <div class="mx-auto max-w-4xl">
        <h1 class="mt-4 text-4xl font-black sm:text-5xl">{{ __('activities.learner.hello', ['name' => $name]) }}</h1>
        <p class="mt-2 text-xl text-ink-muted">{{ __('activities.learner.pick') }}</p>

        <ul class="mt-8 grid gap-5 sm:grid-cols-2">
            @forelse ($cards as $i => $card)
                <li>
                    <a href="{{ route('learn.play', $card['id']) }}"
                       class="flex min-h-36 items-center justify-center rounded-3xl p-6 text-center text-3xl font-black text-ink shadow-soft focus-visible:outline-4 {{ ['bg-sun-500', 'bg-coral-500', 'bg-brand-200', 'bg-learn-200'][$i % 4] }}">
                        {{ $card['title'] }}
                    </a>
                </li>
            @empty
                <li class="rounded-3xl bg-white p-8 text-xl text-ink-muted sm:col-span-2">{{ __('activities.learner.none') }}</li>
            @endforelse
        </ul>
    </div>
</x-layouts.learner>
