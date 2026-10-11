<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Hero logo carousel contracts: the landing page renders one slide per
 * configured placeholder with stable ids, the motto caption stays beneath
 * the carousel, and the slide config is well-formed for future CMS use.
 */
class LogoCarouselTest extends TestCase
{
    public function test_landing_renders_eleven_carousel_slides(): void
    {
        $response = $this->get('/')->assertOk();

        $response->assertSee('data-logo-carousel', false)
            ->assertSee('aria-roledescription="carousel"', false)
            ->assertSee('Student Council', false)
            ->assertSee('Department Logo 10', false)
            ->assertSee('Ne Quis Post Tergum', false);

        $content = $response->getContent();
        $this->assertSame(11, substr_count($content, 'data-logo-slide'));
        $this->assertSame(11, substr_count($content, 'data-logo-dot='));
        $this->assertSame(1, substr_count($content, 'logo-slide is-active'));
    }

    public function test_carousel_config_is_cms_ready(): void
    {
        $slides = config('landing.logo_carousel');

        $this->assertCount(11, $slides);

        $ids = array_column($slides, 'id');
        $this->assertSame($ids, array_unique($ids), 'Slide ids must be stable and unique.');

        $this->assertSame(range(1, 11), array_column($slides, 'order'));

        foreach ($slides as $slide) {
            $this->assertArrayHasKey('name', $slide);
            $this->assertArrayHasKey('image', $slide);
            $this->assertTrue($slide['visible']);
            $this->assertNotEmpty($slide['name']);
        }
    }
}
