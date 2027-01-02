<?php

namespace Tests\Feature;

use Tests\TestCase;

class SpaFallbackTest extends TestCase
{
    public function test_screen_paths_return_the_built_app_and_api_paths_do_not(): void
    {
        $spa = public_path('index.html');
        file_put_contents($spa, '<!doctype html><div id="app"></div>');
        try {
            $this->get('/explore')->assertOk()->assertHeader('Content-Type', 'text/html; charset=UTF-8')->assertSee('id="app"', false);
            $this->get('/places/abc')->assertOk()->assertSee('id="app"', false);
            $this->getJson('/api/v1/nothing-here')->assertNotFound();
        } finally {
            unlink($spa);
        }
    }
}
