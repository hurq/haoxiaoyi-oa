<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_root_shows_landing_page_for_guest(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('好小蚁OA系统')
            ->assertSee('免费注册');
    }

    public function test_register_page_available_for_guest(): void
    {
        $this->get('/register')->assertOk()
            ->assertSee('立即免费注册');
    }
}
