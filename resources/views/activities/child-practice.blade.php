<section class="rounded-card bg-white p-6 shadow-soft ring-1 ring-ink/5" aria-labelledby="practice-h">
    <h2 id="practice-h" class="text-xl">{{ __('activities.practice.title') }}</h2>
    @if ($total === 0)
        <p class="mt-3 text-ink-muted">{{ __('activities.practice.none') }}</p>
    @else
        <p class="mt-3">{{ __('activities.practice.summary', ['count' => $total, 'date' => \Illuminate\Support\Carbon::parse($last)->format('Y-m-d')]) }}</p>
        <ul class="mt-3 space-y-1 text-sm">
            @foreach ($recent as $a)
                <li>{{ $a->occurred_at->format('Y-m-d') }}: {{ $a->version->translations->firstWhere('locale', $a->content_locale)?->title ?? '—' }}
                    <span class="text-ink-muted">({{ __('activities.practice.questions', ['count' => $a->questions_total]) }}{{ $a->outcome === 'abandoned' ? ', '.__('activities.practice.stopped') : '' }})</span></li>
            @endforeach
        </ul>
    @endif
</section>
