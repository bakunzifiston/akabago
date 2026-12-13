<?php

declare(strict_types=1);

namespace Tests\Feature\Public;

use App\Modules\Public\Livewire\LearningJourney;
use Livewire\Livewire;
use Tests\TestCase;

final class LearningJourneyTest extends TestCase
{
    public function test_it_starts_at_the_first_stage(): void
    {
        Livewire::test(LearningJourney::class)
            ->assertSet('step', 1)
            ->assertSee('See it');
    }

    public function test_selecting_a_stage_changes_the_content(): void
    {
        Livewire::test(LearningJourney::class)
            ->call('select', 3)
            ->assertSet('step', 3)
            ->assertSee('Recognize it')
            ->assertSee('Stage 3 of 5');
    }

    public function test_out_of_range_stages_are_clamped(): void
    {
        Livewire::test(LearningJourney::class)
            ->call('select', 99)->assertSet('step', 5)
            ->call('select', -4)->assertSet('step', 1);
    }

    public function test_the_stage_can_be_deep_linked_from_the_url(): void
    {
        Livewire::withQueryParams(['step' => 4])
            ->test(LearningJourney::class)
            ->assertSet('step', 4)
            ->assertSee('Build it');
    }

    public function test_an_invalid_url_stage_is_clamped(): void
    {
        Livewire::withQueryParams(['step' => 42])
            ->test(LearningJourney::class)
            ->assertSet('step', 5);
    }

    public function test_the_page_language_survives_in_place_updates(): void
    {
        app()->setLocale('rw');

        Livewire::test(LearningJourney::class)
            ->assertSet('locale', 'rw')
            ->assertSee('Rebera')
            ->call('select', 2)
            ->assertSee('Umva')
            ->assertDontSee('Hear it');
    }

    public function test_a_tampered_locale_cannot_select_an_unsupported_language(): void
    {
        Livewire::test(LearningJourney::class)
            ->set('locale', 'xx')
            ->call('select', 2)
            ->assertSee('Hear it');

        $this->assertNotSame('xx', app()->getLocale());
    }

    public function test_stage_links_work_without_javascript(): void
    {
        $this->get('/rw?step=3')
            ->assertOk()
            ->assertSee('href="'.url('/rw?step=3').'#how"', false);
    }

    public function test_the_home_page_renders_the_requested_stage_on_the_server(): void
    {
        $this->get('/en?step=2')->assertOk()->assertSee('Stage 2 of 5');
    }
}
