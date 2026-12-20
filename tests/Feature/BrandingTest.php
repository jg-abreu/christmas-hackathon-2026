<?php

namespace Tests\Feature;

use Tests\TestCase;

class BrandingTest extends TestCase
{
    public function test_pages_link_the_logo_favicon_and_manifest(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('logo.svg', false)
            ->assertSee('favicon.ico', false)
            ->assertSee('site.webmanifest', false);
    }

    public function test_the_icon_files_exist(): void
    {
        foreach (['logo.svg', 'favicon.ico', 'apple-touch-icon.png', 'icon-192.png', 'icon-512.png'] as $file) {
            $this->assertFileExists(public_path($file));
        }

        $manifest = json_decode(file_get_contents(public_path('site.webmanifest')), true);
        $this->assertSame('Auditoria Noturna', $manifest['name']);
        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }
    }
}
