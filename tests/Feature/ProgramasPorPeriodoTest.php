<?php

namespace Tests\Feature;

use App\Models\Anio;
use App\Models\Mes;
use Tests\TestCase;

class ProgramasPorPeriodoTest extends TestCase
{
    public function test_agenda_del_anio_por_mes_con_resumen_y_filtro_de_mes(): void
    {
        // El año y el mes del programa salen de su fecha de inicio.
        $this->programa(['nombre' => 'Salida de julio', 'inicio' => '2030-07-02', 'fin' => '2030-07-08', 'estado' => 'confirmado']);
        $this->programa(['nombre' => 'Segunda de mayo', 'inicio' => '2030-05-20', 'fin' => '2030-05-25']);
        $this->programa(['nombre' => 'Primera de mayo', 'inicio' => '2030-05-03', 'fin' => '2030-05-09']);

        $anio = Anio::where('anio', 2030)->firstOrFail();
        $mayo = Mes::where('numero', 5)->firstOrFail();
        $user = $this->usuario('operaciones');

        // Sin mes: agenda de todo el año, agrupada por mes y en orden de salida.
        $this->actingAs($user)
            ->get(route('programas.por-periodo', ['anio_id' => $anio->id]))
            ->assertOk()
            ->assertSee('Todo 2030')
            ->assertSee('3 viajes')
            ->assertSeeInOrder(['Primera de mayo', 'Segunda de mayo', 'Salida de julio'])
            ->assertDontSee('sin año o mes');

        // Con mes: solo ese mes.
        $this->actingAs($user)
            ->get(route('programas.por-periodo', ['anio_id' => $anio->id, 'mes_id' => $mayo->id]))
            ->assertOk()
            ->assertSee('2 viajes')
            ->assertSee('Primera de mayo')
            ->assertDontSee('Salida de julio');
    }
}
