<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProxyUrlTest extends TestCase
{
    public function test_local_https_proxy_generates_secure_assets_and_login_action(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeaders(['Host' => 'phone.example.test', 'X-Forwarded-Proto' => 'https'])
            ->get('http://phone.example.test/login')
            ->assertOk()
            ->assertSee('href="https://phone.example.test/css/main.css', false)
            ->assertSee('src="https://phone.example.test/js/password-toggle.js', false)
            ->assertSee('action="https://phone.example.test/login"', false);
    }

    public function test_direct_local_http_still_generates_http_urls(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])
            ->withHeaders(['Host' => 'sosmart.test'])
            ->get('http://sosmart.test/login')
            ->assertOk()
            ->assertSee('href="http://sosmart.test/css/main.css', false)
            ->assertSee('action="http://sosmart.test/login"', false);
    }

    public function test_untrusted_client_cannot_override_the_url_scheme(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '192.0.2.10'])
            ->withHeaders(['Host' => 'sosmart.test', 'X-Forwarded-Proto' => 'https'])
            ->get('http://sosmart.test/login')
            ->assertOk()
            ->assertSee('action="http://sosmart.test/login"', false);
    }
}
