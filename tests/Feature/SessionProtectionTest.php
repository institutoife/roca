<?php

namespace Tests\Feature;

use App\Http\Middleware\VerifyCsrfToken;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class EnforcedCsrfToken extends VerifyCsrfToken
{
    protected function runningUnitTests()
    {
        return false;
    }
}

class SessionProtectionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->app->bind(VerifyCsrfToken::class, EnforcedCsrfToken::class);
        Route::middleware('web')->match(['post', 'put', 'patch', 'delete'], '/session-test',
            fn (Request $request) => response()->json(['value' => $request->input('value')])
        );
    }

    public function test_token_endpoint_is_never_cached_and_does_not_rotate_an_existing_token(): void
    {
        $response = $this->withSession(['_token' => 'token-actual'])->getJson(route('session.csrf-token'));
        $response->assertOk()->assertJson(['token' => 'token-actual']);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_all_write_methods_require_the_current_token_and_preserve_the_payload(): void
    {
        foreach (['POST', 'PUT', 'PATCH', 'DELETE'] as $method) {
            $this->withSession(['_token' => 'token-actual'])->json($method, '/session-test', [
                '_token' => 'token-vencido', 'value' => 'datos del formulario',
            ])->assertStatus(419);

            $token = $this->getJson(route('session.csrf-token'))->assertOk()->json('token');
            $this->json($method, '/session-test', ['_token' => $token, 'value' => 'datos del formulario'])
                ->assertOk()->assertJson(['value' => 'datos del formulario']);
        }
    }

    public function test_token_can_be_obtained_after_session_expiration(): void
    {
        $this->app['session']->flush();
        $token = $this->getJson(route('session.csrf-token'))->assertOk()->json('token');
        $this->assertNotEmpty($token);
        $this->postJson('/session-test', ['_token' => $token, 'value' => 'recuperado'])
            ->assertOk()->assertJson(['value' => 'recuperado']);
    }

    public function test_login_and_forms_load_the_session_script_and_cannot_be_cached(): void
    {
        foreach (['login', 'register'] as $route) {
            $response = $this->get(route($route))->assertOk()->assertSee('js/session.js');
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        }
        $this->actingAs(User::factory()->make(['id' => 1]));
        foreach (['rol.create', 'papel.create'] as $route) {
            $response = $this->get(route($route))->assertOk()->assertSee('js/session.js');
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        }
    }

    public function test_role_edits_are_not_allowed_through_get_or_without_a_token(): void
    {
        $this->actingAs(User::factory()->make(['id' => 1]));
        foreach (['update.parcipantes', 'delete.detalle'] as $route) {
            $this->get(route($route))->assertStatus(405);
            $this->postJson(route($route))->assertStatus(419);
        }
    }
}
