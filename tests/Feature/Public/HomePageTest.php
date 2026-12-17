<?php

declare(strict_types=1);

namespace Tests\Feature\Public;

use Tests\TestCase;

final class HomePageTest extends TestCase
{
    public function test_root_redirects_to_the_default_interface_language(): void
    {
        $this->get('/')->assertRedirect('/en');
    }

    public function test_root_follows_the_browser_language_when_supported(): void
    {
        $this->get('/', ['Accept-Language' => 'rw,en;q=0.5'])->assertRedirect('/rw');
    }

    public function test_root_falls_back_to_default_for_unsupported_browser_language(): void
    {
        $this->get('/', ['Accept-Language' => 'fr-FR,fr;q=0.9'])->assertRedirect('/en');
    }

    public function test_a_remembered_language_choice_beats_the_browser_language(): void
    {
        $this->get('/rw')->assertOk();

        $this->get('/', ['Accept-Language' => 'en'])->assertRedirect('/rw');
    }

    public function test_english_home_page_renders(): void
    {
        $this->get('/en')
            ->assertOk()
            ->assertSee('Every Great Journey Begins with a First Step.', false)
            ->assertSee('<html lang="en"', false)
            ->assertSee('Akaba aragiye', false);
    }

    public function test_kinyarwanda_home_page_renders(): void
    {
        $this->get('/rw')
            ->assertOk()
            ->assertSee('<html lang="rw"', false)
            ->assertSee('Urugendo rwose rukomeye rutangirana intambwe ya mbere.', false)
            ->assertDontSee('Every Great Journey Begins with a First Step.', false);
    }

    public function test_unsupported_language_prefix_is_not_found(): void
    {
        $this->get('/fr')->assertNotFound();
        $this->get('/xx/')->assertNotFound();
    }

    public function test_pages_declare_alternate_languages_for_search_engines(): void
    {
        $this->get('/en')
            ->assertSee('rel="alternate" hreflang="en"', false)
            ->assertSee('rel="alternate" hreflang="rw"', false)
            ->assertSee('rel="canonical" href="'.url('/en').'"', false);
    }

    public function test_the_page_has_exactly_one_h1_and_a_skip_link(): void
    {
        $html = $this->get('/en')->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('href="#main"', $html);
        $this->assertStringContainsString('id="main"', $html);
    }

    public function test_the_story_is_labelled_as_fictional_in_both_languages(): void
    {
        $this->get('/en')
            ->assertSee('An illustrative story')
            ->assertSee('fictional character');

        $this->get('/rw')
            ->assertSee('Inkuru y\'ikitegererezo')
            ->assertSee('impimbano');
    }

    public function test_planned_features_are_labelled_as_planned_in_each_section(): void
    {
        // The site-wide banner was removed on request; the per-feature labels must stay.
        $this->get('/en')
            ->assertSee('Planned. Sample cards are not available yet.')
            ->assertSee('Planned feature')
            ->assertSee('not available yet');
    }

    public function test_the_page_contains_no_invented_statistics(): void
    {
        foreach (['/en', '/rw'] as $url) {
            $html = (string) $this->get($url)->getContent();
            // Visible text only: drop <style>/<script> blocks that Livewire injects.
            $text = strip_tags((string) preg_replace('#<(style|script)\b.*?</\1>#is', '', $html));

            $this->assertDoesNotMatchRegularExpression('/\d+\s?%/', $text, "Percentage found on {$url}");
            $this->assertDoesNotMatchRegularExpression(
                '/\d[\d,.]*\+?\s+(children|learners|pupils|students|schools|teachers|parents|abana|abarimu|amashuri|ababyeyi)\b/iu',
                $text,
                "A count of users/children/schools appears on {$url}. Only verified numbers may be published.",
            );
        }
    }

    public function test_the_page_does_not_promise_outcomes(): void
    {
        $text = strip_tags((string) $this->get('/en')->getContent());

        $this->assertDoesNotMatchRegularExpression('/\b(proven|guaranteed results?|will improve|boosts? (your )?child)\b/i', $text);
        // The only mention of "guaranteed" must be the honest disclaimer.
        $this->assertStringContainsString('not magic or a guaranteed outcome', $text);
    }

    public function test_offline_support_is_not_claimed_as_available(): void
    {
        $this->get('/en')
            ->assertSee('Offline learning is planned and is not available yet.');
    }

    public function test_every_internal_anchor_target_exists_on_the_page(): void
    {
        $html = $this->get('/en')->getContent();

        preg_match_all('/href="[^"#]*#([a-z-]+)"/', $html, $matches);

        foreach (array_unique($matches[1]) as $anchor) {
            $this->assertStringContainsString('id="'.$anchor.'"', $html, "Missing target for #{$anchor}");
        }
    }

    public function test_health_endpoint_responds(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_design_system_page_is_available_in_testing(): void
    {
        $this->get('/en/design-system')->assertOk()->assertSee('AkabaGO design system');
    }
}
