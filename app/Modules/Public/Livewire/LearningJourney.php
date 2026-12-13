<?php

declare(strict_types=1);

namespace App\Modules\Public\Livewire;

use App\Support\Locale\LanguageRegistry;
use App\Support\Locale\LanguageRole;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The five-stage "How AkabaGO works" presentation: See it, Hear it, Recognize it,
 * Build it, Master it.
 *
 * Progressive enhancement: every stage is also a plain link (`?step=N`), so the page
 * works without JavaScript and on very slow connections. When Livewire is available
 * the click is handled in place without a full page load.
 */
final class LearningJourney extends Component
{
    public const STEP_COUNT = 5;

    #[Url(as: 'step', history: false)]
    public int $step = 1;

    /**
     * INTERFACE language of the page this component sits on. Livewire update requests do not
     * run the page's route middleware, so the locale is kept in component state and
     * re-applied on every request. Without this, a Kinyarwanda page would flip to the
     * default language after the first click.
     */
    public string $locale = '';

    public function mount(): void
    {
        $this->locale = app()->getLocale();
        $this->step = $this->clamp($this->step);
    }

    public function hydrate(): void
    {
        $this->applyLocale();
    }

    public function select(int $step): void
    {
        $this->applyLocale();
        $this->step = $this->clamp($step);
    }

    public function render(): View
    {
        $this->applyLocale();

        return view('public.livewire.learning-journey', [
            'steps' => range(1, self::STEP_COUNT),
        ]);
    }

    private function applyLocale(): void
    {
        $registry = app(LanguageRegistry::class);

        // The value comes from the browser, so it is validated against the configured list.
        if ($registry->supports(LanguageRole::Interface, $this->locale)) {
            app()->setLocale($this->locale);
        }
    }

    private function clamp(int $step): int
    {
        return max(1, min(self::STEP_COUNT, $step));
    }
}
