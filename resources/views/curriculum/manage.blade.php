<div>
    <x-flash />
    @include('curriculum.partials.tabs', ['active' => 'manage'])
    <h1 class="mt-4 text-3xl">{{ __('curriculum.manage.title') }}</h1>
    <p class="mt-2 max-w-3xl text-ink-muted">{{ __('curriculum.manage.intro') }}</p>
    <div class="mt-4"><x-form.errors /></div>

    <div class="mt-8 grid gap-8 lg:grid-cols-2">
        {{-- Source documents --}}
        <section aria-labelledby="src-h" class="space-y-4">
            <h2 id="src-h" class="text-xl">{{ __('curriculum.manage.sources') }}</h2>
            @forelse ($sources as $doc)
                <div class="rounded-card bg-white p-4 shadow-soft ring-1 ring-ink/5" wire:key="doc-{{ $doc->public_id }}">
                    <p class="font-extrabold">{{ $doc->title }}</p>
                    <p class="text-sm text-ink-muted">{{ $doc->issuer }} · {{ $doc->edition }}@if ($doc->year) · {{ $doc->year }}@endif</p>
                    @if ($doc->isReviewed())
                        <x-badge tone="brand" class="mt-2">{{ __('curriculum.manage.reviewed_by', ['name' => $doc->reviewer?->name]) }}</x-badge>
                    @else
                        <x-badge tone="sun" class="mt-2">{{ __('curriculum.manage.not_reviewed') }}</x-badge>
                        @can('review', $doc)
                            <button type="button" wire:click="review('{{ $doc->public_id }}')" class="ml-2 font-bold text-brand-800 underline underline-offset-4">{{ __('curriculum.manage.review') }}</button>
                        @else
                            <span class="ml-2 text-xs text-ink-muted">{{ $doc->created_by_user_id === $userId ? __('curriculum.manage.review_rule') : '' }}</span>
                        @endcan
                    @endif
                </div>
            @empty
                <p class="text-ink-muted">{{ __('curriculum.manage.no_sources') }}</p>
            @endforelse

            <form wire:submit="createSource" class="space-y-3 rounded-card bg-white p-5 shadow-soft ring-1 ring-ink/5">
                <h3 class="text-lg">{{ __('curriculum.manage.add_source') }}</h3>
                <x-form.field for="doc_title" :label="__('curriculum.manage.doc.title')"><x-form.input id="doc_title" wire:model="doc_title" required /></x-form.field>
                <x-form.field for="doc_issuer" :label="__('curriculum.manage.doc.issuer')"><x-form.input id="doc_issuer" wire:model="doc_issuer" required /></x-form.field>
                <div class="grid grid-cols-2 gap-3">
                    <x-form.field for="doc_edition" :label="__('curriculum.manage.doc.edition')"><x-form.input id="doc_edition" wire:model="doc_edition" required /></x-form.field>
                    <x-form.field for="doc_year" :label="__('curriculum.manage.doc.year')"><x-form.input id="doc_year" type="number" wire:model="doc_year" /></x-form.field>
                </div>
                <x-form.field for="doc_url" :label="__('curriculum.manage.doc.url')"><x-form.input id="doc_url" wire:model="doc_url" /></x-form.field>
                <x-form.field for="doc_licence" :label="__('curriculum.manage.doc.licence')"><x-form.input id="doc_licence" wire:model="doc_licence" /></x-form.field>
                <x-button type="submit">{{ __('curriculum.manage.add_source') }}</x-button>
            </form>
        </section>

        {{-- Frameworks --}}
        <section aria-labelledby="fw-h" class="space-y-4">
            <h2 id="fw-h" class="text-xl">{{ __('curriculum.manage.frameworks') }}</h2>
            @forelse ($frameworks as $fw)
                <div class="rounded-card bg-white p-4 shadow-soft ring-1 ring-ink/5" wire:key="fw-{{ $fw->public_id }}">
                    <p class="flex flex-wrap items-center gap-2 font-extrabold">{{ $fw->name }} · {{ $fw->version }}
                        <x-badge :tone="$fw->status === 'active' ? 'brand' : ($fw->status === 'draft' ? 'sun' : 'coral')">{{ __('curriculum.browser.status.'.$fw->status) }}</x-badge>
                        <x-badge :tone="$fw->precedence === 'primary' ? 'brand' : 'learn'">{{ __('curriculum.manage.precedences.'.$fw->precedence) }}</x-badge></p>
                    <p class="text-sm text-ink-muted">{{ __('curriculum.manage.jurisdictions.'.$fw->jurisdiction) }} · {{ $fw->sourceDocument?->title ?? __('curriculum.manage.no_source_attached') }} · {{ __('curriculum.manage.counts', ['skills' => $fw->skills_count, 'outcomes' => $fw->learning_outcomes_count]) }}</p>

                    @if ($fw->status === 'draft')
                        <div class="mt-3 space-y-2">
                            @if ($fw->skills_count === 0)
                                <label for="csv-{{ $fw->public_id }}" class="block text-sm font-bold">{{ __('curriculum.manage.import_title') }}</label>
                                <input id="csv-{{ $fw->public_id }}" type="file" accept=".csv,text/csv,text/plain" wire:model="csv.{{ $fw->public_id }}" class="block w-full text-sm">
                                <p class="text-xs text-ink-muted">{{ __('curriculum.manage.import_hint') }}</p>
                                <x-button type="button" variant="secondary" wire:click="import('{{ $fw->public_id }}')">{{ __('curriculum.manage.import_button') }}</x-button>
                            @endif
                            @if ($canPublish)<x-button type="button" wire:click="activate('{{ $fw->public_id }}')">{{ __('curriculum.manage.activate') }}</x-button>@endif
                        </div>
                    @elseif ($fw->status === 'active' && $canPublish)
                        <x-button type="button" variant="secondary" class="mt-3" wire:click="retire('{{ $fw->public_id }}')">{{ __('curriculum.manage.retire') }}</x-button>
                    @endif
                </div>
            @empty
                <p class="text-ink-muted">{{ __('curriculum.manage.no_frameworks') }}</p>
            @endforelse

            <form wire:submit="createFramework" class="space-y-3 rounded-card bg-white p-5 shadow-soft ring-1 ring-ink/5">
                <h3 class="text-lg">{{ __('curriculum.manage.add_framework') }}</h3>
                <x-form.field for="fw_name" :label="__('curriculum.manage.fw.name')"><x-form.input id="fw_name" wire:model="fw_name" required /></x-form.field>
                <x-form.field for="fw_issuer" :label="__('curriculum.manage.fw.issuer')"><x-form.input id="fw_issuer" wire:model="fw_issuer" required /></x-form.field>
                <x-form.field for="fw_version" :label="__('curriculum.manage.fw.version')"><x-form.input id="fw_version" wire:model="fw_version" required /></x-form.field>
                <div class="grid grid-cols-2 gap-3">
                    <x-form.field for="fw_jurisdiction" :label="__('curriculum.manage.fw.jurisdiction')">
                        <x-form.select id="fw_jurisdiction" wire:model="fw_jurisdiction">@foreach (['national', 'international_reference', 'internal'] as $j)<option value="{{ $j }}">{{ __('curriculum.manage.jurisdictions.'.$j) }}</option>@endforeach</x-form.select>
                    </x-form.field>
                    <x-form.field for="fw_precedence" :label="__('curriculum.manage.fw.precedence')">
                        <x-form.select id="fw_precedence" wire:model="fw_precedence">@foreach (['primary', 'supplementary'] as $p)<option value="{{ $p }}">{{ __('curriculum.manage.precedences.'.$p) }}</option>@endforeach</x-form.select>
                    </x-form.field>
                </div>
                <x-form.field for="fw_level" :label="__('curriculum.manage.fw.level')">
                    <x-form.select id="fw_level" wire:model="fw_level"><option value="">{{ __('curriculum.manage.choose') }}</option>@foreach ($levels as $l)<option value="{{ $l->id }}">{{ $l->code }}</option>@endforeach</x-form.select>
                </x-form.field>
                <x-form.field for="fw_source" :label="__('curriculum.manage.fw.source')">
                    <x-form.select id="fw_source" wire:model="fw_source"><option value="">{{ __('curriculum.manage.choose') }}</option>@foreach ($sources as $doc)<option value="{{ $doc->id }}">{{ $doc->title }} ({{ $doc->edition }})</option>@endforeach</x-form.select>
                </x-form.field>
                <x-button type="submit">{{ __('curriculum.manage.add_framework') }}</x-button>
            </form>
        </section>
    </div>
</div>
