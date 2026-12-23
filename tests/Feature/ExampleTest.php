<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Memastikan root mengarah ke login dan halaman login dapat diakses.
     */
    public function test_the_application_redirects_root_to_login_and_renders_login(): void
    {
        $response = $this->get('/');
        $response->assertRedirect(route('login'));

        $loginResponse = $this->get('/login');
        $loginResponse->assertStatus(200)->assertSee('Masuk ke ruang kerja');

        $registerResponse = $this->get('/register');
        $registerResponse->assertStatus(200)->assertSee('Buat akun baru');
    }
}
