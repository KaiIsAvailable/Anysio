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
