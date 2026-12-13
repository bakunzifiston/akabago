<nav aria-label="{{ __('curriculum.manage.title') }}" class="flex flex-wrap gap-2">
    @foreach ([['curriculum.manage', 'curriculum.levels.links.manage', 'manage'], ['curriculum.levels', 'curriculum.levels.links.levels', 'levels'], ['curriculum.wording', 'curriculum.levels.links.wording', 'wording']] as [$route, $label, $key])
        <a href="{{ route($route) }}" @if ($active === $key) aria-current="page" @endif
           @class(['inline-flex min-h-10 items-center rounded-full px-4 text-sm font-extrabold', 'bg-brand-700 text-white' => $active === $key, 'bg-white ring-1 ring-ink/15 hover:bg-brand-50' => $active !== $key])>{{ __($label) }}</a>
    @endforeach
</nav>
