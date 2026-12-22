<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomePageTest extends TestCase
{
    public function test_the_vue_app_shell_is_served(): void
    {
        // withoutVite(): the test must not depend on built frontend assets.
        $this->withoutVite();

        $this->get('/')
            ->assertOk()
            ->assertSee('<div id="app"></div>', escape: false);
    }
}
