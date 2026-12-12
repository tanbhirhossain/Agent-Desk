<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class DesignFoundationTest extends TestCase
{
    public function test_homepage_has_bilingual_keyboard_accessible_theme_controls(): void
    {
        $this->get('/')
            ->assertSuccessful()
            ->assertSee('<html lang="en"', false)
            ->assertSee('Skip to main content', false)
            ->assertSee('aria-live="polite"', false)
            ->assertSee('aria-pressed="false"', false)
            ->assertSee('data-theme-toggle', false)
            ->assertSee('data-language-toggle', false)
            ->assertSee('for="sample-name"', false)
            ->assertSee('data-en=', false)
            ->assertSee('data-bn=', false)
            ->assertDontSee('fonts.bunny.net', false);
    }
}
