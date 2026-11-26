<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('rel="manifest"', false);
        $response->assertSee('/pwa/install.js', false);
        $response->assertSee('/pwa/navigation.js', false);
        $response->assertSee('/pwa/navigation.css', false);
    }

    public function test_login_keeps_pwa_support_without_showing_install_instructions(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('/manifest.webmanifest', false)
            ->assertSee('/pwa/icons/apple-touch-icon.png', false)
            ->assertDontSee('data-pwa-install-button', false)
            ->assertDontSee('Install Anysio');
    }

    public function test_demo_selection_continues_to_registration_with_the_selected_role(): void
    {
        $this->post('/book-demo', ['role' => 'owner', 'has_agent' => 'yes'])
            ->assertRedirect('https://test-pms.anysio.com/register?role=owner&has_agent=no&ref_code=FORDE-MXQ4');

        $this->post('/book-demo', ['role' => 'agent'])
            ->assertRedirect('https://test-pms.anysio.com/register?role=agent&ref_code=FORDE-MXQ4');
    }

    public function test_demo_selection_requires_an_owner_or_agent(): void
    {
        foreach ([[], ['role' => 'tenant'], ['role' => 'admin'], ['role' => ['owner']]] as $data) {
            $this->from('/')->post('/book-demo', $data)
                ->assertRedirect('/')->assertSessionHasErrors('role');
        }
    }
}
