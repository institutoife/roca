<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_administrative_route_requires_login_including_direct_requests(): void
    {
        $publicControllers = ['HimnoController', 'IglesiaController'];
        $publicActions = ['RolController@portada', 'DetallerolController@descargarUltimo'];
        $protectedClosures = ['inicio', 'detalle/formulario', 'users/{id}'];

        foreach (Route::getRoutes() as $route) {
            $action = str_replace('App\\Http\\Controllers\\', '', $route->getActionName());
            $controller = explode('@', $action)[0];
            $administrative = str_starts_with($route->getActionName(), 'App\\Http\\Controllers\\')
                && ! str_starts_with($action, 'Auth\\')
                && ! in_array($controller, $publicControllers)
                && ! in_array($action, $publicActions);

            if (! $administrative && ! in_array($route->uri(), $protectedClosures)) {
                continue;
            }

            $this->assertContains('auth', $route->gatherMiddleware(), $route->uri());
            $uri = '/'.preg_replace('/\{[^}]+\}/', '1', $route->uri());
            $this->call($route->methods()[0], $uri)->assertRedirect(route('login'));
        }
        $this->assertGuest();
    }

    public function test_guest_ajax_requests_cannot_read_or_change_panel_data(): void
    {
        $this->getJson(route('get.participantes', ['id_detalle' => 1]))->assertUnauthorized();
        $this->postJson(route('update.parcipantes'), [
            'id_detalle' => 1, 'id_presididor' => 1, 'id_ministro' => 1,
        ])->assertUnauthorized();
        $this->postJson(route('delete.detalle'), ['id_detalle' => 1])->assertUnauthorized();
        $this->postJson(route('guardar.pista.ajax'), [])->assertUnauthorized();
        $this->assertDatabaseCount('detallerols', 0);
    }

    public function test_login_returns_the_user_to_the_panel_they_requested(): void
    {
        DB::table('iglesias')->insert([
            'id' => 1, 'nombre' => 'Iglesia de prueba', 'Direccion' => 'Prueba',
            'pais_id' => 1, 'departamento_id' => 1, 'provincia_id' => 1, 'municipio_id' => 1,
        ]);
        $user = User::factory()->create();
        $this->get(route('rol.index'))->assertRedirect(route('login'));
        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('rol.index'));
        $this->assertAuthenticatedAs($user);
        $this->get(route('rol.index'))->assertOk()->assertSee('Listado de roles');
        $this->get(route('home'))->assertOk();
    }

    public function test_public_content_remains_accessible_without_the_options_menu(): void
    {
        $this->withoutVite();
        foreach (['welcome', 'himnos.index', 'iglesias.index', 'coros.index', 'estudios.index', 'actividades'] as $name) {
            $this->get(route($name))->assertOk()->assertDontSee('class="main-sidebar', false);
        }
        $this->assertGuest();
    }
}
