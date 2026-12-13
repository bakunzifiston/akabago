<div>
    <x-flash />
    <p><a href="{{ route('content.library') }}" class="font-bold text-brand-800 underline underline-offset-4">← {{ __('content.library.title') }}</a></p>
    <h1 class="mt-2 text-3xl">{{ $item->content_code }} <x-badge tone="learn" class="align-middle">{{ __('content.types.'.$item->item_type) }}</x-badge></h1>
    <div class="mt-4"><x-form.errors /></div>

    <nav aria-label="{{ __('content.item.versions') }}" class="mt-4 flex flex-wrap gap-2">
        @foreach ($item->versions as $v)
            <a href="{{ route('content.item', ['itemId' => $item->public_id, 'v' => $v->version_no]) }}" @if ($v->id === $version->id) aria-current="page" @endif
               @class(['inline-flex min-h-10 items-center rounded-full px-4 text-sm font-extrabold', 'bg-brand-700 text-white' => $v->id === $version->id, 'bg-white ring-1 ring-ink/15 hover:bg-brand-50' => $v->id !== $version->id])>
                v{{ $v->version_no }} · {{ __('content.status.'.$v->status) }}</a>
        @endforeach
    </nav>

    @php $editable = $canManage && $version->status === 'draft'; @endphp

    {{-- Workflow --}}
    @if ($canManage)
        <section class="mt-6 flex flex-wrap items-center gap-3 rounded-card bg-brand-50 p-4" aria-label="{{ __('content.item.workflow') }}">
            <p class="font-bold">{{ __('content.status.'.$version->status) }}</p>
            @if ($version->status === 'draft')<x-button type="button" wire:click="submit">{{ __('content.item.submit') }}</x-button>@endif
            @if ($version->status === 'in_review')
                <x-button type="button" wire:click="approve">{{ __('content.item.approve') }}</x-button>
                <x-button type="button" variant="secondary" wire:click="returnToDraft">{{ __('content.item.return') }}</x-button>
            @endif
            @if ($version->status === 'approved')
                <x-button type="button" wire:click="publish" wire:confirm="{{ __('content.item.publish_confirm') }}">{{ __('content.item.publish') }}</x-button>
                <x-button type="button" variant="secondary" wire:click="returnToDraft">{{ __('content.item.return') }}</x-button>
            @endif
            @if ($version->status === 'published')<x-button type="button" variant="secondary" wire:click="retire" wire:confirm="{{ __('content.item.retire_confirm') }}">{{ __('content.item.retire') }}</x-button>@endif
            @if (in_array($version->status, ['published', 'retired'], true))<x-button type="button" variant="secondary" wire:click="newVersion">{{ __('content.item.new_version') }}</x-button>@endif
        </section>
        <p class="mt-2 text-sm text-ink-muted">{{ __('content.item.rules') }}</p>
    @endif

    <div class="mt-8 grid gap-8 lg:grid-cols-2">
        {{-- Wording --}}
        <section aria-labelledby="w-h" class="space-y-4">
            <h2 id="w-h" class="text-xl">{{ __('content.item.wording') }}</h2>
            @forelse ($version->translations as $t)
                <div class="rounded-card bg-white p-4 shadow-soft ring-1 ring-ink/5" wire:key="tr-{{ $t->id }}">
                    <p class="flex flex-wrap items-center gap-2 font-extrabold">{{ $t->title }} <x-badge tone="learn">{{ $t->locale }}</x-badge>
                        <x-badge :tone="$t->reviewed ? 'brand' : 'sun'">{{ $t->reviewed ? __('content.item.reviewed') : __('content.item.unreviewed') }}</x-badge></p>
                    @if ($t->body)<p class="mt-1 whitespace-pre-line">{{ $t->body }}</p>@endif
                    @if ($t->pronunciation_hint)<p class="text-sm text-ink-muted">{{ __('content.item.pronunciation') }}: {{ $t->pronunciation_hint }}</p>@endif
                    <div class="mt-2 flex flex-wrap items-center gap-3">
                        @if ($editable)
                            <button type="button" wire:click="editTranslation('{{ $t->locale }}')" class="font-bold text-brand-800 underline underline-offset-4">{{ __('content.item.edit') }}</button>
                            <button type="button" wire:click="removeTranslation('{{ $t->locale }}')" class="font-bold text-coral-700 underline underline-offset-4">{{ __('content.item.remove') }}</button>
                        @endif
                        @if ($canManage && $version->status === 'in_review' && ! $t->reviewed)
                            @if ($t->last_edited_by_user_id === $userId)<span class="text-xs text-ink-muted">{{ __('content.errors.own_wording') }}</span>
                            @else<x-button type="button" variant="secondary" wire:click="reviewTranslation({{ $t->id }})">{{ __('content.item.review') }}</x-button>@endif
                        @endif
                    </div>
                </div>
            @empty
                <p class="rounded-card bg-white p-5 text-ink-muted ring-1 ring-ink/5">{{ __('content.item.no_wording') }}</p>
            @endforelse

            @if ($editable)
                @if ($languages->isEmpty())
                    <p class="rounded-card bg-sun-100 p-4">{{ __('content.item.no_content_languages') }}</p>
                @else
                    <form wire:submit="saveTranslation" class="space-y-3 rounded-card bg-white p-5 shadow-soft ring-1 ring-ink/5">
                        <x-form.field for="tr_locale" :label="__('content.item.language')"><x-form.select id="tr_locale" wire:model="tr_locale" required><option value="">{{ __('portal.select') }}</option>@foreach ($languages as $l)<option value="{{ $l->code }}">{{ $l->name_native }}</option>@endforeach</x-form.select></x-form.field>
                        <x-form.field for="tr_title" :label="__('content.item.title')"><x-form.input id="tr_title" wire:model="tr_title" required maxlength="200" /></x-form.field>
                        <x-form.field for="tr_body" :label="__('content.item.body')"><x-form.input id="tr_body" wire:model="tr_body" /></x-form.field>
                        <x-form.field for="tr_hint" :label="__('content.item.pronunciation')"><x-form.input id="tr_hint" wire:model="tr_hint" /></x-form.field>
                        <x-button type="submit">{{ __('content.item.save_wording') }}</x-button>
                    </form>
                @endif
            @endif
        </section>

        {{-- Media and skills --}}
        <section class="space-y-6">
            <div class="space-y-3">
                <h2 class="text-xl">{{ __('content.item.media') }}</h2>
                @forelse ($version->assets as $a)
                    <div class="flex gap-4 rounded-card bg-white p-4 shadow-soft ring-1 ring-ink/5" wire:key="asset-{{ $a->id }}">
                        @if ($a->role === 'image')<img src="{{ route('media.show', $a->asset->public_id) }}" alt="{{ $a->alt_text }}" class="size-20 rounded-control object-cover" loading="lazy">
                        @else<audio controls preload="none" src="{{ route('media.show', $a->asset->public_id) }}" class="max-w-full"></audio>@endif
                        <div class="text-sm">
                            <p class="font-bold">{{ $a->role === 'image' ? $a->alt_text : __('content.item.audio_in', ['locale' => $a->locale]) }}</p>
                            <p class="text-ink-muted">{{ $a->asset->mime }} · {{ number_format($a->asset->size_bytes / 1024, 0) }} kB</p>
                            @if ($editable)<button type="button" wire:click="detachMedia({{ $a->id }})" class="font-bold text-coral-700 underline underline-offset-4">{{ __('content.item.remove') }}</button>@endif
                        </div>
                    </div>
                @empty
                    <p class="text-ink-muted">{{ __('content.item.no_media') }}</p>
                @endforelse

                @if ($editable)
                    <form wire:submit="uploadMedia" class="space-y-3 rounded-card bg-white p-5 shadow-soft ring-1 ring-ink/5">
                        <label for="upload" class="block font-bold">{{ __('content.item.upload') }}</label>
                        <input id="upload" type="file" wire:model="upload" accept="image/png,image/jpeg,image/webp,audio/mpeg,audio/ogg,audio/wav,audio/mp4" class="block w-full text-sm">
                        <p class="text-xs text-ink-muted">{{ __('content.item.upload_hint') }}</p>
                        <x-form.field for="media_alt" :label="__('content.item.alt_text')" :hint="__('content.item.alt_hint')"><x-form.input id="media_alt" wire:model="media_alt" /></x-form.field>
                        <x-form.field for="media_locale" :label="__('content.item.audio_language')">
                            <x-form.select id="media_locale" wire:model="media_locale"><option value="">{{ __('portal.select') }}</option>@foreach ($languages as $l)<option value="{{ $l->code }}">{{ $l->name_native }}</option>@endforeach</x-form.select>
                        </x-form.field>
                        <x-button type="submit">{{ __('content.item.attach') }}</x-button>
                    </form>
                @endif
            </div>

            <div class="space-y-3">
                <h2 class="text-xl">{{ __('content.item.skills') }}</h2>
                @if ($editable)
                    <form wire:submit="saveSkills" class="space-y-2 rounded-card bg-white p-5 shadow-soft ring-1 ring-ink/5">
                        @forelse ($skills as $s)
                            <label class="flex min-h-9 items-start gap-3"><input type="checkbox" wire:model="skill_ids" value="{{ $s['id'] }}" class="mt-1 size-5 shrink-0 rounded border-ink/40 text-brand-700"> <span>{{ $s['label'] }}</span></label>
                        @empty
                            <p class="text-ink-muted">{{ __('content.item.no_skills_available') }}</p>
                        @endforelse
                        @if ($skills->isNotEmpty())<x-button type="submit" variant="secondary">{{ __('content.item.save_skills') }}</x-button>@endif
                    </form>
                @else
                    <p class="text-ink-muted">{{ __('content.item.skills_locked') }}</p>
                @endif
            </div>
        </section>
    </div>
</div>
