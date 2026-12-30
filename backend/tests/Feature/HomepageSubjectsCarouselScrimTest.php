<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomepageSubjectsCarouselScrimTest extends TestCase
{
    public function test_subjects_card_title_scrim_reaches_opacity_before_text_padding(): void
    {
        $cssPath = dirname(__DIR__, 3).'/public-website/assets/css/home-redesign.css';
        $css = file_get_contents($cssPath);
        $this->assertIsString($css);

        // Title band uses 64px top padding; solid scrim must finish above where text starts (~45% on two-line mobile).
        $this->assertMatchesRegularExpression(
            '/\.subj-bg h3\s*\{[^}]*background:\s*linear-gradient\([^;]*rgba\(3,\s*37,\s*83,\s*0\.98\)\s*35%/s',
            $css
        );
        $this->assertStringNotContainsString('0.95) 65%', $css);
    }
}