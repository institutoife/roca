<?php

namespace Tests\Feature;

use App\Models\Himno;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HomePresentationTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_preserves_navigation_and_has_accessible_semantics_and_metadata(): void
    {
        $response = $this->get(route('welcome'))->assertOk();
        $html = $response->getContent();
        $this->assertSame(1, substr_count($html, '<h1 '));
        $response->assertSee('name="description"', false)->assertSee('rel="canonical"', false)
            ->assertSee('property="og:image"', false)->assertSee('name="twitter:card"', false)
            ->assertSee('aria-controls="home-navigation"', false)->assertSee('data-night', false)
            ->assertSee('Saltar al contenido')->assertSee('Todavía no hay un rol publicado.');
        foreach (['welcome', 'himnos.index', 'ministerios.index', 'actividades', 'coros.index',
            'estudios.index', 'iglesias.index', 'login', 'register'] as $name) {
            $response->assertSee('href="'.route($name).'"', false);
        }
        $this->assertStringContainsString('© '.now()->year, $html);
        $this->assertStringNotContainsString('adminlte.min.css', $html);
        $this->assertStringNotContainsString('fonts.googleapis.com', $html);
    }

    public function test_photographs_are_local_unique_accessible_and_optimized(): void
    {
        $html = $this->get(route('welcome'))->assertOk()->getContent();
        $dom = new \DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
        libxml_clear_errors();
        $sources = [];
        foreach ($dom->getElementsByTagName('img') as $image) {
            $path = parse_url($image->getAttribute('src'), PHP_URL_PATH);
            $this->assertStringStartsWith('/images/home/', $path);
            $this->assertNotEmpty($image->getAttribute('alt'));
            $this->assertFileExists(public_path($path));
            $size = getimagesize(public_path($path));
            $this->assertSame('image/webp', $size['mime']);
            $this->assertSame((int) $image->getAttribute('width'), $size[0]);
            $this->assertSame((int) $image->getAttribute('height'), $size[1]);
            $this->assertLessThan(120000, filesize(public_path($path)));
            $this->assertNotEmpty($image->getAttribute('srcset'));
            $this->assertSame(count($sources) === 0 ? 'eager' : 'lazy', $image->getAttribute('loading'));
            $sources[] = $path;
        }
        $this->assertCount(10, $sources);
        $this->assertSame(count($sources), count(array_unique($sources)));
    }

    public function test_recent_resources_only_show_the_latest_three_real_public_hymns(): void
    {
        $this->get(route('welcome'))->assertDontSee('Recursos recientes');
        foreach (range(1, 4) as $number) {
            Himno::create(['numero' => $number, 'titulo' => 'Recurso de prueba '.$number]);
        }
        $response = $this->get(route('welcome'))->assertOk();
        $response->assertViewHas('himnosRecientes', fn ($items) => $items->pluck('numero')->all() === [4, 3, 2]);
        $response->assertSee('Recursos recientes')->assertSee('Recurso de prueba 4')->assertDontSee('Recurso de prueba 1');
    }

    public function test_registration_flow_is_preserved(): void
    {
        DB::table('iglesias')->insert([
            'id' => 1, 'nombre' => 'Iglesia de prueba', 'Direccion' => 'Prueba',
            'pais_id' => 1, 'departamento_id' => 1, 'provincia_id' => 1, 'municipio_id' => 1,
        ]);
        $this->get(route('register'))->assertOk();
        $this->post(route('register'), [
            'name' => 'Visitante de prueba', 'email' => 'visitante@example.com',
            'password' => 'password-prueba', 'password_confirmation' => 'password-prueba',
        ])->assertRedirect('/home');
        $this->assertAuthenticated();
        $this->get(route('welcome'))->assertOk()->assertSee('href="'.route('home').'"', false);
    }
}
