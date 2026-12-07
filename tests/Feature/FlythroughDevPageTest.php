<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * The flythrough blockout page is a development tool. Its route is registered
 * only when APP_ENV=local, so it must not exist anywhere else (tests run as
 * "testing", the same way production runs as "production").
 */
class FlythroughDevPageTest extends TestCase
{
    public function test_the_flythrough_dev_page_does_not_exist_outside_local(): void
    {
        $this->assertFalse(app('router')->has('dev.flythrough'));

        $this->get('/dev/flythrough?debug=1')->assertNotFound();
    }
}
