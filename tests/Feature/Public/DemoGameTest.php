<?php

declare(strict_types=1);

namespace Tests\Feature\Public;

use Tests\TestCase;

/** The little game inside the home page banner: its text, its sounds and what it must never do. */
final class DemoGameTest extends TestCase
{
    public function test_the_game_sits_in_the_banner_in_both_languages_with_five_rounds(): void
    {
        foreach (['en' => 'Play a first-step game with Kanyana', 'rw' => 'Kina umukino w’intambwe ya mbere na Kanyana'] as $locale => $title) {
            $html = $this->get("/{$locale}")->assertOk()->assertSee($title, false)->getContent();

            $this->assertStringContainsString('data-demo-game', $html);
            $this->assertStringNotContainsString('href="#play"', $html, 'there is no separate play button');
            preg_match('/data-rounds="([^"]*)"/', $html, $m);
            $rounds = json_decode(html_entity_decode($m[1]), true);
            $this->assertCount(5, $rounds);
            foreach ($rounds as $round) {
                $this->assertCount(1, array_filter($round['options'], fn (array $o): bool => $o['ok']), 'exactly one right answer per round');
            }
        }
    }

    public function test_every_sound_the_game_offers_is_a_real_small_file(): void
    {
        $html = $this->get('/en')->getContent();
        preg_match('/data-sounds="([^"]*)"/', $html, $m);
        $sounds = json_decode(html_entity_decode($m[1]), true);

        $this->assertEqualsCanonicalizing(['correct', 'step', 'level', 'retry'], array_keys($sounds));
        foreach ($sounds as $kind => $url) {
            $this->assertStringStartsWith('/sounds/', $url, 'same-origin path, so the security policy allows it');
            $this->assertFileExists(public_path(ltrim($url, '/')));
            $this->assertLessThan(150 * 1024, filesize(public_path(ltrim($url, '/'))), "{$kind} stays small");
        }
    }

    public function test_the_game_collects_and_stores_nothing(): void
    {
        $js = (string) file_get_contents(resource_path('js/demo-game.js'));

        foreach (['fetch(', 'XMLHttpRequest', 'sendBeacon', 'localStorage', 'sessionStorage', 'document.cookie', 'innerHTML = text', 'eval('] as $forbidden) {
            $this->assertStringNotContainsString($forbidden, $js, "the game must not use {$forbidden}");
        }
    }
}
