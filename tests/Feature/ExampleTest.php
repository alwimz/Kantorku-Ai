<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_login_page_and_health_endpoint_return_successful_responses(): void
    {
        $this->get(route('login'))->assertOk();
        $this->get('/up')->assertOk();
    }
}
