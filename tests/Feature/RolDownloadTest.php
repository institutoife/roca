<?php

namespace Tests\Feature;

use App\Models\Detallerol;
use App\Models\Hermano;
use App\Models\Rol;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class RolDownloadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        DB::table('iglesias')->insert([
            'id' => 1, 'nombre' => 'Iglesia de prueba', 'Direccion' => 'Prueba',
            'pais_id' => 1, 'departamento_id' => 1, 'provincia_id' => 1, 'municipio_id' => 1,
        ]);
        DB::table('papels')->insert(['id' => 1, 'papel' => 'PRESIDE']);
        Hermano::factory()->create(['id' => 1, 'nombre' => 'SIN', 'apellidos' => 'ASIGNAR']);
        $this->actingAs(User::factory()->create());
    }

    private function participante(array $attributes = []): Hermano
    {
        $hermano = Hermano::factory()->create($attributes);
        $hermano->papeles()->attach(1);

        return $hermano;
    }

    private function rol(array $attributes = []): Rol
    {
        return Rol::factory()->create(array_merge(['mes' => 'Diciembre', 'gestion' => '2026'], $attributes));
    }

    private function detalle(Rol $rol, Hermano $preside, Hermano $ministra, array $attributes = []): Detallerol
    {
        return Detallerol::factory()->create(array_merge([
            'rol_id' => $rol->id, 'preside_id' => $preside->id, 'ministra_id' => $ministra->id,
            'fecha' => '2026-12-02', 'evento' => 'miercoles',
        ], $attributes));
    }

    private function esperaPdf(array $ids, int $detalles, string $nombre): void
    {
        $pdf = Mockery::mock(\Barryvdh\DomPDF\PDF::class);
        Pdf::shouldReceive('loadView')->once()->with('detallerol.descargarrol', Mockery::on(
            fn ($data) => $data['hermanos']->pluck('id')->sort()->values()->all() === $ids
                && $data['detalleAgrupados']->flatten()->count() === $detalles
        ))->andReturn($pdf);
        $pdf->shouldReceive('download')->once()->with($nombre)->andReturn(response('%PDF-prueba'));
    }

    public function test_selector_only_includes_enabled_members_assigned_to_this_role(): void
    {
        $rol = $this->rol();
        $a = $this->participante(['nombre' => 'Ana', 'apellidos' => 'Activa']);
        $b = $this->participante(['nombre' => 'Bruno', 'apellidos' => 'Activo']);
        $inactivo = $this->participante(['estado' => 0]);
        $sinPapel = Hermano::factory()->create();
        $sinTurno = $this->participante();
        $otroRol = $this->participante();
        $soloDetalleDeshabilitado = $this->participante();
        $this->detalle($rol, $a, $b);
        $this->detalle($rol, $inactivo, $sinPapel);
        $this->detalle($rol, Hermano::find(1), $a);
        $this->detalle($rol, $soloDetalleDeshabilitado, $b, ['estado' => 0]);
        $this->detalle($this->rol(), $otroRol, $otroRol);

        $this->get(route('detallerol.ver', $rol))->assertOk()
            ->assertViewHas('participantes', fn ($items) => $items->pluck('id')->all() === [$a->id, $b->id])
            ->assertSee('Descargar todo el rol')->assertSee('Descargar del hermano');
    }

    public function test_individual_download_contains_one_copy_and_keeps_the_complete_schedule(): void
    {
        $rol = $this->rol();
        $a = $this->participante(['nombre' => 'Ana', 'apellidos' => 'Activa']);
        $b = $this->participante();
        $this->detalle($rol, $a, $b);
        $this->detalle($rol, $b, $b, ['fecha' => '2026-12-05', 'evento' => 'sabados']);
        $this->esperaPdf([$a->id], 2, 'diciembre_2026_ana-activa.pdf');

        $this->get(route('descargar.rol', [$rol, 'hermano_id' => $a->id]))->assertOk();
    }

    public function test_complete_download_includes_each_enabled_participant_once(): void
    {
        $rol = $this->rol();
        $a = $this->participante();
        $b = $this->participante();
        $inactivo = $this->participante(['estado' => 0]);
        $this->detalle($rol, $a, $b);
        $this->detalle($rol, $a, $inactivo);
        $this->detalle($rol, $b, $a, ['estado' => 0]);
        $this->esperaPdf([$a->id, $b->id], 2, 'diciembre_2026.pdf');

        $this->get(route('descargar.rol', $rol))->assertOk();
    }

    public function test_disabled_unassigned_placeholder_and_invalid_members_cannot_be_downloaded(): void
    {
        $rol = $this->rol();
        $a = $this->participante();
        $inactivo = $this->participante(['estado' => 0]);
        $sinTurno = $this->participante();
        $this->detalle($rol, $a, $inactivo);
        Pdf::shouldReceive('loadView')->never();

        foreach ([1, $inactivo->id, $sinTurno->id, 9999, 'incorrecto'] as $id) {
            $this->from(route('detallerol.ver', $rol))
                ->get(route('descargar.rol', [$rol, 'hermano_id' => $id]))
                ->assertRedirect(route('detallerol.ver', $rol))->assertSessionHasErrors('hermano_id');
        }
    }

    public function test_latest_download_skips_disabled_and_empty_roles(): void
    {
        $a = $this->participante();
        $anterior = $this->rol(['mes' => 'Octubre']);
        $this->detalle($anterior, $a, $a);
        $ultimo = $this->rol(['mes' => 'Noviembre']);
        $this->detalle($ultimo, $a, $a);
        $deshabilitado = $this->rol(['estado' => 0]);
        $this->detalle($deshabilitado, $a, $a);
        $this->rol();
        $soloInactivo = $this->rol();
        $this->detalle($soloInactivo, $a, $a, ['estado' => 0]);
        $this->esperaPdf([$a->id], 1, 'noviembre_2026.pdf');

        $this->get(route('descargar.ultimo'))->assertOk();
    }

    public function test_empty_or_disabled_role_has_no_pdf_and_index_handles_no_roles(): void
    {
        $this->get(route('rol.index'))->assertOk()->assertDontSee('Descargar último rol');
        $this->get(route('descargar.ultimo'))->assertRedirect(route('welcome'))->assertSessionHas('error');
        $vacio = $this->rol();
        $this->get(route('descargar.rol', $vacio))->assertRedirect(route('detallerol.ver', $vacio));
        $inactivo = $this->rol(['estado' => 0]);
        $this->get(route('descargar.rol', $inactivo))->assertNotFound();
    }

    public function test_real_individual_pdf_renders_without_an_extra_blank_page(): void
    {
        $rol = $this->rol();
        $a = $this->participante(['nombre' => 'Ana', 'apellidos' => 'Activa']);
        $this->detalle($rol, $a, $a);

        $response = $this->get(route('descargar.rol', [$rol, 'hermano_id' => $a->id]));
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertSame(1, preg_match_all('/\/Type\s*\/Page\b/', $response->getContent()));
    }

    public function test_real_monthly_pdf_has_one_copy_per_participant_for_four_and_five_weeks(): void
    {
        $a = $this->participante(['nombre' => 'Ana', 'apellidos' => 'Activa']);
        $b = $this->participante(['nombre' => 'Bruno', 'apellidos' => 'Activo']);

        foreach ([4, 5] as $semanas) {
            $rol = $this->rol();
            for ($semana = 0; $semana < $semanas; $semana++) {
                foreach (['miercoles', 'sabados', 'domingos', 'predicacion'] as $evento) {
                    $this->detalle($rol, $a, $b, [
                        'fecha' => now()->setDate(2026, 12, 2)->addWeeks($semana)->toDateString(),
                        'evento' => $evento,
                    ]);
                }
            }

            $individual = $this->get(route('descargar.rol', [$rol, 'hermano_id' => $a->id]))->assertOk();
            $completo = $this->get(route('descargar.rol', $rol))->assertOk();
            $this->assertSame(1, preg_match_all('/\/Type\s*\/Page\b/', $individual->getContent()));
            $this->assertSame(2, preg_match_all('/\/Type\s*\/Page\b/', $completo->getContent()));
        }
    }

    public function test_editing_and_clearing_assignments_updates_the_download_selector(): void
    {
        $rol = $this->rol();
        $a = $this->participante();
        $detalle = $this->detalle($rol, Hermano::find(1), Hermano::find(1));

        $this->postJson(route('update.parcipantes'), [
            'id_detalle' => $detalle->id, 'id_presididor' => $a->id, 'id_ministro' => $a->id,
        ])->assertOk()->assertJsonPath('participantes.0.id', $a->id)->assertJsonCount(1, 'participantes');

        $this->postJson(route('delete.detalle'), ['id_detalle' => $detalle->id])
            ->assertOk()->assertJsonCount(0, 'participantes');
    }

    public function test_guests_can_download_the_complete_latest_role_from_the_homepage(): void
    {
        $this->app['auth']->guard()->logout();
        $a = $this->participante(['nombre' => 'Ana', 'apellidos' => 'Activa']);
        $b = $this->participante();
        $ultimo = $this->rol();
        $this->detalle($ultimo, $a, $b);
        $inactivo = $this->participante(['estado' => 0]);
        $this->detalle($ultimo, $a, $inactivo);
        $sinTurno = $this->participante();
        $this->rol(); // Un rol nuevo sin detalle no reemplaza al último disponible.

        $this->get(route('welcome'))->assertOk()
            ->assertViewHas('ultimoRol', fn ($rol) => $rol->id === $ultimo->id)
            ->assertViewHas('participantes', fn ($items) => $items->pluck('id')->sort()->values()->all() === [$a->id, $b->id])
            ->assertSee('Descargar todo el rol')->assertSee('Descargar por hermano')
            ->assertSee('<dialog id="descarga-individual-modal"', false)
            ->assertSee('name="hermano_id" required', false)
            ->assertSee('action="'.route('descargar.ultimo').'" method="GET"', false)
            ->assertSee('Inicie sesión para acceder al menú de opciones.');
        $this->esperaPdf([$a->id, $b->id], 2, 'diciembre_2026.pdf');
        $this->get(route('descargar.ultimo'))->assertOk();
        $this->assertGuest();
    }

    public function test_guests_can_download_an_individual_latest_role_without_logging_in(): void
    {
        $this->app['auth']->guard()->logout();
        $a = $this->participante(['nombre' => 'Ana', 'apellidos' => 'Activa']);
        $b = $this->participante();
        $rol = $this->rol();
        $this->detalle($rol, $a, $b);
        $this->esperaPdf([$a->id], 1, 'diciembre_2026_ana-activa.pdf');

        $this->get(route('descargar.ultimo', ['hermano_id' => $a->id]))->assertOk();
        $this->assertGuest();
    }

    public function test_invalid_public_selections_return_to_the_homepage_and_reopen_the_modal(): void
    {
        $this->app['auth']->guard()->logout();
        $a = $this->participante();
        $inactivo = $this->participante(['estado' => 0]);
        $sinTurno = $this->participante();
        $rol = $this->rol();
        $this->detalle($rol, $a, $inactivo);
        Pdf::shouldReceive('loadView')->never();

        foreach ([1, $inactivo->id, $sinTurno->id, 9999, 'incorrecto'] as $id) {
            $this->get(route('descargar.ultimo', ['hermano_id' => $id]))
                ->assertRedirect(route('welcome'))->assertSessionHasErrors('hermano_id');
            $this->get(route('welcome'))->assertOk()->assertSee('data-open="true"', false);
        }
        $this->assertGuest();
    }

    public function test_public_download_without_available_roles_or_participants_stays_public(): void
    {
        $this->app['auth']->guard()->logout();
        $this->get(route('welcome'))->assertOk()->assertDontSee('<dialog', false);
        $this->get(route('descargar.ultimo'))->assertRedirect(route('welcome'))->assertSessionHas('error');
        $rol = $this->rol();
        $this->detalle($rol, Hermano::find(1), Hermano::find(1));
        $this->get(route('descargar.ultimo'))->assertRedirect(route('welcome'))->assertSessionHas('error');
        $this->get(route('welcome'))->assertOk()->assertDontSee('<dialog', false);
    }
}
