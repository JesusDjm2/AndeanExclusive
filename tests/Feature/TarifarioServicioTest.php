<?php

namespace Tests\Feature;

use App\Models\TarifarioServicio;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TarifarioServicioTest extends TestCase
{
    public function test_catalogo_maestro_calcula_escala_de_pasajeros_y_feriados(): void
    {
        $this->seed(\Database\Seeders\TarifarioAracari2027Seeder::class);

        $tour = TarifarioServicio::where('codigo', 'HINARC')->firstOrFail();

        // 1 pasajero normal: $152.78 (Catálogo Maestro contiene costos netos de proveedor: comisión 0%)
        $calc1 = $tour->calcularFinanciero(1, false);
        $this->assertEquals(152.78, $calc1['costo_neto']);
        $this->assertEquals(0.00, $calc1['comision_monto']);
        $this->assertEquals(0.00, $calc1['igv_monto']);
        $this->assertEquals(152.78, $calc1['total_venta']);

        // 4 pasajeros normal: $59.56
        $calc4 = $tour->calcularFinanciero(4, false);
        $this->assertEquals(59.56, $calc4['costo_neto']);
        $this->assertEquals(0.00, $calc4['comision_monto']);
        $this->assertEquals(0.00, $calc4['igv_monto']);
        $this->assertEquals(59.56, $calc4['total_venta']);

        // 4 pasajeros feriado: $75.81
        $calc4Feriado = $tour->calcularFinanciero(4, true);
        $this->assertEquals(75.81, $calc4Feriado['costo_neto']);
    }

    public function test_boletos_oficiales_calculan_adulto_y_nino(): void
    {
        $this->seed(\Database\Seeders\TarifarioAracari2027Seeder::class);

        $btg = TarifarioServicio::where('codigo', 'BTG')->firstOrFail();
        $this->assertEquals(39.39, $btg->calcularCosto(1, false, 'adulto'));
        $this->assertEquals(21.21, $btg->calcularCosto(1, false, 'nino'));

        $catedral = TarifarioServicio::where('codigo', 'ENT-CATEDRAL')->firstOrFail();
        $this->assertEquals(12.12, $catedral->calcularCosto(1, false, 'adulto'));
        $this->assertEquals(6.06, $catedral->calcularCosto(1, false, 'nino'));

        $consettur = TarifarioServicio::where('codigo', 'BUS-CONSETTUR-RT')->firstOrFail();
        $this->assertEquals(24.00, $consettur->calcularCosto(1, false, 'adulto'));
        $this->assertEquals(15.00, $consettur->calcularCosto(1, false, 'nino'));
    }

    public function test_vista_catalogo_maestro_carga_para_usuario_autenticado(): void
    {
        $this->seed(\Database\Seeders\TarifarioAracari2027Seeder::class);
        $user = $this->usuario('operaciones');

        $this->actingAs($user)
            ->get(route('tarifario-maestro.index'))
            ->assertOk()
            ->assertSee('Tarifario')
            ->assertDontSee('Maestro')
            ->assertSee('BTG');

        // Filtrado por categoría tours muestra FDAWA y permite buscar HINARC
        $this->actingAs($user)
            ->get(route('tarifario-maestro.index', ['cat' => 'tour']))
            ->assertOk()
            ->assertSee('FDAWA');

        $this->actingAs($user)
            ->get(route('tarifario-maestro.index', ['cat' => 'tour', 'q' => 'HINARC']))
            ->assertOk()
            ->assertSee('HINARC');

        $tour = TarifarioServicio::where('codigo', 'FDAWA')->firstOrFail();

        $this->actingAs($user)
            ->get(route('tarifario-maestro.show', $tour))
            ->assertOk()
            ->assertSee('Valle Sagrado')
            ->assertSee('Simulador de cotización')
            ->assertSee('no tiene tarifa de niño');

        // Servicios por persona también muestran la tabla de 1 a 20 pax con adulto y niño.
        $this->actingAs($user)
            ->get(route('tarifario-maestro.show', TarifarioServicio::where('codigo', 'BTG')->firstOrFail()))
            ->assertOk()
            ->assertSee('Precio por pasajero de 1 a 20 pax')
            ->assertSee('$21.21')
            ->assertSee('Tarifa de niño');

        // Un CHD igual al adulto (almuerzo) no es tarifa de niño.
        $chuncho = TarifarioServicio::where('codigo', 'ALM-CHUNCHO')->firstOrFail();
        $this->assertFalse($chuncho->tieneTarifaNino());
        $this->actingAs($user)
            ->get(route('tarifario-maestro.show', $chuncho))
            ->assertOk()
            ->assertSee('Precio por pasajero de 1 a 20 pax')
            ->assertSee('no tiene tarifa de niño')
            ->assertDontSee('fa-child me-1"></i>Tarifa de niño', false);

        // Un tour con hoja de niños muestra sus columnas y el filtro de tarifa de niño lo incluye (Valle no).
        $this->actingAs($user)
            ->get(route('tarifario-maestro.show', TarifarioServicio::where('codigo', 'HINARC')->firstOrFail()))
            ->assertOk()
            ->assertSee('Tarifa de niño')
            ->assertSee('$143.69');

        $this->actingAs($user)
            ->get(route('tarifario-maestro.index', ['cat' => 'tour', 'ninos' => 1]))
            ->assertOk()
            ->assertSee('HINARC')
            ->assertSee('FMAPI')
            ->assertDontSee('FDCHIM');
    }

    public function test_tours_con_hoja_de_ninos_cotizan_al_nino_con_su_escala(): void
    {
        $this->seed(\Database\Seeders\TarifarioAracari2027Seeder::class);

        $tour = TarifarioServicio::where('codigo', 'HINARC')->firstOrFail();
        $this->assertTrue($tour->tieneTarifaNino());

        // Grupo de 4 (2 adultos + 2 niños): hojas XP y XP NIÑOS, columna 4 pax.
        $this->assertSame(['adulto' => 59.56, 'nino' => 50.47], $tour->costosPorTipo(2, 2));
        $this->assertEquals(round((2 * 59.56 + 2 * 50.47) / 4, 2), $tour->costoPorPax(2, 2));
        $this->assertSame(['adulto' => 75.81, 'nino' => 66.72], $tour->costosPorTipo(2, 2, true));
        // Sin niños, todo sigue igual.
        $this->assertEquals(59.56, $tour->costoPorPax(4, 0));

        // Valle Sagrado no tiene hoja de niños: el niño paga como adulto.
        $valle = TarifarioServicio::where('codigo', 'FDAWA')->firstOrFail();
        $this->assertFalse($valle->tieneTarifaNino());
        $this->assertEquals($valle->costoPorPax(4, 0), $valle->costoPorPax(2, 2));

        // Machu Picchu: hoja MAPI NIÑOS.
        $mapi = TarifarioServicio::where('codigo', 'FMAPI')->firstOrFail();
        $porTipo = $mapi->costosPorTipo(1, 1);
        $this->assertLessThan($porTipo['adulto'], $porTipo['nino']);

        // El buscador del modal devuelve ambos costos.
        $item = collect($this->actingAs($this->usuario('operaciones'))
            ->getJson(route('tarifario-maestro.buscar', ['q' => 'HINARC', 'adultos' => 2, 'ninos' => 2]))
            ->assertOk()->json('items'))->firstWhere('codigo', 'HINARC');
        $this->assertTrue($item['tiene_nino']);
        $this->assertEquals(59.56, $item['costo_adulto']);
        $this->assertEquals(50.47, $item['costo_nino']);
        $this->assertEquals($tour->costoPorPax(2, 2), $item['costo_pax']);
    }

    public function test_desglose_con_ninos_suma_la_tarifa_ponderada(): void
    {
        $this->seed(\Database\Seeders\TarifarioAracari2027Seeder::class);
        $tour = TarifarioServicio::where('codigo', 'HINARC')->firstOrFail();

        $res = (new \App\Support\DesgloseTarifario($tour, 2, 2))->calcular();
        $suma = collect($res['partes'])->where('incluido', true)->sum('costo');
        $this->assertEqualsWithDelta($tour->costoPorPax(2, 2), $suma, 0.011);

        // En feriado aparece el suplemento del guía y también cuadra.
        $fer = (new \App\Support\DesgloseTarifario($tour, 4, 0, true))->calcular();
        $this->assertEqualsWithDelta(75.81, collect($fer['partes'])->where('incluido', true)->sum('costo'), 0.011);
        $normal = (new \App\Support\DesgloseTarifario($tour, 4, 0))->calcular();
        $this->assertFalse(collect($normal['partes'])->contains(fn ($p) => str_contains($p['nombre'], 'Suplemento feriado')));
    }

    public function test_que_incluye_cada_servicio_con_partes_de_adulto_y_nino(): void
    {
        $this->seed(\Database\Seeders\TarifarioAracari2027Seeder::class);
        $suma = fn (TarifarioServicio $s, string $sec, int $pax) => round(collect($s->partesParaVista())
            ->where('adicional', false)->sum(fn ($p) => $p['valores'][$sec][$pax - 1] ?? 0), 2);

        // Experiencias: las partes suman la tarifa de adulto y de niño (hoja XP NIÑOS) en todo tamaño de grupo.
        foreach (['HINARC', 'FSOUTH', 'HFOOT'] as $codigo) {
            $s = TarifarioServicio::where('codigo', $codigo)->firstOrFail();
            foreach ([1, 4, 9, 20] as $pax) {
                $this->assertEqualsWithDelta($s->calcularCosto($pax), $suma($s, 'normal', $pax), 0.031, "$codigo adulto $pax pax");
                $this->assertEqualsWithDelta($s->calcularCosto($pax, false, 'nino'), $suma($s, 'nino', $pax), 0.031, "$codigo niño $pax pax");
                $this->assertEqualsWithDelta($s->calcularCosto($pax, true, 'nino'), $suma($s, 'feriado_nino', $pax), 0.031, "$codigo niño feriado $pax pax");
            }
        }

        // Machu Picchu ahora tiene su detalle (bus, entrada, guía…) con la entrada y el bus de niño.
        $fmapi = TarifarioServicio::where('codigo', 'FMAPI')->firstOrFail();
        $partes = collect($fmapi->partesParaVista())->keyBy('nombre');
        $this->assertSame(24.0, $partes['Bus subida y bajada']['valores']['normal'][0]);
        $this->assertSame(15.0, $partes['Bus subida y bajada']['valores']['nino'][0]);
        $this->assertSame(26.06, $partes['Entrada a MP']['valores']['nino'][0]);
        $this->assertEqualsWithDelta($fmapi->calcularCosto(2), $suma($fmapi, 'normal', 2), 0.031);
        $this->assertEqualsWithDelta($fmapi->calcularCosto(2, true, 'nino'), $suma($fmapi, 'feriado_nino', 2), 0.031);
        // Totales exactos de la hoja (antes estaban redondeados a 1 decimal).
        $this->assertSame(140.85, $fmapi->calcularCosto(2));

        // En el programa, las entradas van como "entrada" (antes quedaban con un tipo que el itinerario no tiene)
        // y la mezcla adultos + niños suma la tarifa ponderada.
        $res = (new \App\Support\DesgloseTarifario($fmapi, 2, 1))->calcular();
        $this->assertContains('entrada', collect($res['partes'])->pluck('tipo')->all());
        $this->assertNotContains('boleto', collect($res['partes'])->pluck('tipo')->all());
        $this->assertEqualsWithDelta($fmapi->costoPorPax(2, 1), collect($res['partes'])->where('incluido', true)->sum('costo'), 0.011);

        $this->actingAs($this->usuario('operaciones'))
            ->get(route('tarifario-maestro.show', $fmapi))
            ->assertOk()
            ->assertSee('Qué incluye')
            ->assertSee('Entrada a MP');
    }

    public function test_edicion_de_la_tabla_de_tarifas_con_columna_de_ninos(): void
    {
        $this->seed(\Database\Seeders\TarifarioAracari2027Seeder::class);
        $user = $this->usuario('reservas');
        $valle = TarifarioServicio::where('codigo', 'FDAWA')->firstOrFail();
        $normal = $valle->escala('normal');
        $feriado = $valle->escala('feriado');

        $nino = array_map(fn ($v) => round($v - 10, 2), $normal);
        $this->actingAs($user)
            ->get(route('tarifario-maestro.edit', $valle))
            ->assertOk()
            ->assertSee('name="escala[nino][1]"', false);

        $this->actingAs($user)
            ->put(route('tarifario-maestro.update', $valle), [
                'nombre' => $valle->nombre,
                'categoria' => $valle->categoria,
                'comision_pct' => 0,
                'aplica_igv_comision' => '0',
                'escala' => [
                    'normal' => $normal,
                    'nino' => $nino,
                    'feriado' => $feriado,
                    'feriado_nino' => array_fill(1, 20, ''),
                ],
            ])
            ->assertRedirect(route('tarifario-maestro.show', $valle))
            ->assertSessionHasNoErrors();

        $valle->refresh();
        $this->assertTrue($valle->tieneTarifaNino());
        $this->assertEquals($nino['3'], $valle->calcularCosto(3, false, 'nino'));
        $this->assertSame([], $valle->escala('feriado_nino'));
        // Feriado sin escala de niño feriado: se cobra la de adulto feriado.
        $this->assertEquals((float) $feriado['3'], $valle->calcularCosto(3, true, 'nino'));
        $this->assertFalse($valle->aplica_igv_comision);

        // Vaciar la columna de niño la quita; una tabla sin ningún precio no se acepta.
        $this->actingAs($user)->put(route('tarifario-maestro.update', $valle), [
            'nombre' => $valle->nombre, 'categoria' => $valle->categoria, 'comision_pct' => 0,
            'escala' => ['nino' => array_fill(1, 20, '')],
        ])->assertSessionHasNoErrors();
        $this->assertFalse($valle->refresh()->tieneTarifaNino());
        $this->assertEquals($normal, $valle->escala('normal'));

        $this->actingAs($user)->put(route('tarifario-maestro.update', $valle), [
            'nombre' => $valle->nombre, 'categoria' => $valle->categoria, 'comision_pct' => 0,
            'escala' => array_fill_keys(['normal', 'nino', 'feriado', 'feriado_nino'], array_fill(1, 20, '')),
        ])->assertSessionHasErrors('escala');
    }

    public function test_api_cotizar_y_buscar_retornan_json(): void
    {
        $this->seed(\Database\Seeders\TarifarioAracari2027Seeder::class);
        $user = $this->usuario('operaciones');

        // Test API Cotizar
        $response = $this->actingAs($user)
            ->getJson(route('tarifario-maestro.cotizar', ['codigo' => 'FDAWA', 'pax' => 2]))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('codigo', 'FDAWA');

        $this->assertArrayHasKey('calculo', $response->json());

        // Test API Buscar
        $busqueda = $this->actingAs($user)
            ->getJson(route('tarifario-maestro.buscar', ['q' => 'Pisac', 'pax' => 2]))
            ->assertOk();

        $items = $busqueda->json('items');
        $this->assertNotEmpty($items);
        $this->assertEquals('FDAWA', $items[0]['codigo']);
    }

    public function test_programa_soporta_adultos_y_ninos_y_cotiza_tarifas_diferenciadas(): void
    {
        $this->seed(\Database\Seeders\TarifarioAracari2027Seeder::class);
        $user = $this->usuario('operaciones');

        // 1. Crear un programa con 2 adultos y 1 niño usando el helper del test
        $programa = $this->programa([
            'nombre' => 'Viaje Familiar Valle y Machu Picchu',
            'estado' => 'cotizacion',
            'moneda' => 'USD',
            'cantidad_adultos' => 2,
            'cantidad_ninos' => 1,
            'precioAdulto' => 500.00,
            'precioChild' => 350.00,
            'porcentaje_ganancia' => 20.00,
        ]);

        // Verifica que sincroniza cantidad_pax = 3
        $this->assertEquals(2, $programa->cantidad_adultos);
        $this->assertEquals(1, $programa->cantidad_ninos);
        $this->assertEquals(3, $programa->cantidad_pax);
        $this->assertEquals(3, $programa->pagantes());

        // Presupuesto con fórmula adultos + niños
        $pres = $programa->presupuesto();
        $this->assertEquals(2, $pres['adultos']);
        $this->assertEquals(1, $pres['ninos']);
        $this->assertEquals(1000.00, $pres['subtotalAdultos']); // 2 * 500
        $this->assertEquals(350.00, $pres['subtotalNinos']);    // 1 * 350
        $this->assertEquals(1350.00, $pres['subtotal']);

        // 2. Probar API de búsqueda para 2 adultos y 1 niño en boleto BTG
        $busqueda = $this->actingAs($user)
            ->getJson(route('tarifario-maestro.buscar', ['q' => 'BTG', 'adultos' => 2, 'ninos' => 1]))
            ->assertOk();

        $btgItem = collect($busqueda->json('items'))->firstWhere('codigo', 'BTG');
        $this->assertNotNull($btgItem);
        // Costo ponderado: (2 * 39.39 + 1 * 21.21) / 3 = 99.99 / 3 = 33.33
        $this->assertEquals(33.33, $btgItem['costo_pax']);
        $this->assertEquals(39.39, $btgItem['precio_adulto']);
        $this->assertEquals(21.21, $btgItem['precio_nino']);
    }

    public function test_componentes_desglosan_el_servicio_para_el_itinerario(): void
    {
        $this->seed(\Database\Seeders\TarifarioAracari2027Seeder::class);
        $user = $this->usuario('operaciones');
        $antes = TarifarioServicio::query()->get(['codigo', 'desglose', 'precios_escalonados'])->toJson();
        $partes = fn (string $codigo, int $adultos = 2) => $this->actingAs($user)
            ->getJson(route('tarifario-maestro.componentes', [TarifarioServicio::where('codigo', $codigo)->value('id'), 'adultos' => $adultos]))
            ->assertOk();

        // Full Day Valle (FDAWA): sincronizado con desglose oficial (transporte, viático, guía, snacks, bastones).
        $fdawa = $partes('FDAWA');
        $fdawa->assertJsonPath('total', 122.75);
        $lista = collect($fdawa->json('partes'));
        $this->assertEqualsWithDelta(122.75, $lista->where('incluido', true)->sum('costo'), 0.001);
        // Los tipos de la hoja se traducen a tipos del itinerario (snacks → comida; viático y bastones → otro).
        $this->assertSame(['traslado', 'otro', 'guia', 'comida', 'otro', 'comida', 'guia'], $lista->pluck('tipo')->all());
        $this->assertSame([true, false, false, false, false, false, false], $lista->pluck('visible_cliente')->all());

        // Machu Picchu: partes de la hoja MAPI (bus, entrada, guía, viáticos, agua, bastones) que suman la tarifa exacta.
        $mapi = $partes('FMAPI');
        $mapi->assertJsonPath('adicionales', false);
        $lista = collect($mapi->json('partes'));
        $this->assertSame(['traslado', 'entrada', 'guia'], $lista->pluck('tipo')->take(3)->all());
        $this->assertEqualsWithDelta($mapi->json('total'), $lista->where('incluido', true)->sum('costo'), 0.001);

        // Traslado aeropuerto (hoja TRFS): transporte, representante y agua suman la tarifa; la propina va aparte.
        $apthtl = $partes('APTHTL');
        $lista = collect($apthtl->json('partes'));
        $this->assertSame([10.0, 7.5, 1.3, 2.0], $lista->pluck('costo')->map(fn ($c) => (float) $c)->all());
        $this->assertSame([true, true, true, false], $lista->pluck('incluido')->all());
        // El representante es su propio tipo de servicio y lo reconoce el rubro «Representante» del proveedor.
        $this->assertSame('representante', $lista[1]['tipo']);
        $this->assertSame(['representante'], \App\Models\Servicio::tiposDeRubro('Representante'));
        $this->assertEqualsWithDelta(18.80, $lista->where('incluido', true)->sum('costo'), 0.001);
        // Desde 9 pax entra el 2.º representante y en feriado el representante se paga doble.
        $this->assertContains('2.º representante · Traslado Aeropuerto Cusco <-> Hotel Cusco',
            collect($partes('APTHTL', 9)->json('partes'))->pluck('nombre'));
        $feriado = $this->actingAs($user)->getJson(route('tarifario-maestro.componentes',
            [TarifarioServicio::where('codigo', 'APTHTL')->value('id'), 'adultos' => 2, 'feriado' => 'true']))->json();
        $this->assertEquals(15.0, $feriado['partes'][1]['costo']);
        $this->assertEqualsWithDelta(26.30, collect($feriado['partes'])->where('incluido', true)->sum('costo'), 0.001);

        // Los códigos alternos de la hoja también encuentran el traslado.
        $this->actingAs($user)->getJson(route('tarifario-maestro.buscar', ['q' => 'URUAPT']))
            ->assertOk()->assertJsonPath('items.0.codigo', 'APTOLL');

        // Un boleto se agrega entero, con su precio.
        $lista = collect($partes('BTG')->json('partes'));
        $this->assertCount(1, $lista);
        $this->assertSame('entrada', $lista[0]['tipo']);
        $this->assertEquals(39.39, $lista[0]['costo']);

        // Consultar el desglose no modifica el catálogo.
        $this->assertSame($antes, TarifarioServicio::query()->get(['codigo', 'desglose', 'precios_escalonados'])->toJson());
    }

    public function test_tipo_cambio_y_recalculo_de_boletos_soles(): void
    {
        $this->seed(\Database\Seeders\TarifarioAracari2027Seeder::class);
        $user = $this->usuario('reservas');

        // Actualizar tipo de cambio a 3.80 y recalcular boletos
        $response = $this->actingAs($user)->post(route('tarifario-maestro.tipo-cambio'), [
            'tipo_cambio'        => 3.80,
            'recalcular_boletos' => '1',
        ]);

        $response->assertRedirect(route('tarifario-maestro.index'));
        $this->assertEquals(3.80, \App\Models\TarifarioAjuste::tipoCambio());

        // BTG (S/ 130 adulto, S/ 70 niño) recalculado a 3.80:
        // 130 / 3.80 = 34.21, 70 / 3.80 = 18.42
        $btg = TarifarioServicio::where('codigo', 'BTG')->firstOrFail();
        $this->assertEquals(34.21, (float) $btg->precio_adulto);
        $this->assertEquals(18.42, (float) $btg->precio_nino);
    }

    public function test_crud_de_categorias_del_tarifario_maestro(): void
    {
        $this->seed(\Database\Seeders\TarifarioAracari2027Seeder::class);
        $user = $this->usuario('reservas');

        // 1. Ver listado de categorías
        $this->actingAs($user)
            ->get(route('tarifario-categorias.index'))
            ->assertOk()
            ->assertSee('Categorías del Tarifario')
            ->assertSee('Ceremonias Místicas');

        // 2. Crear nueva categoría
        $this->actingAs($user)
            ->post(route('tarifario-categorias.store'), [
                'nombre' => 'Experiencias de Lujo',
                'slug'   => 'xp-lujo',
                'icono'  => 'fa-gem',
                'orden'  => 15,
            ])
            ->assertRedirect(route('tarifario-categorias.index'));

        $cat = \App\Models\TarifarioCategoria::where('slug', 'xp-lujo')->firstOrFail();
        $this->assertSame('Experiencias de Lujo', $cat->nombre);

        // 3. Actualizar categoría
        $this->actingAs($user)
            ->put(route('tarifario-categorias.update', $cat), [
                'nombre' => 'Experiencias de Ultra Lujo',
                'slug'   => 'xp-ultra-lujo',
                'icono'  => 'fa-crown',
                'orden'  => 16,
                'activo' => '1',
            ])
            ->assertRedirect(route('tarifario-categorias.index'));

        $cat->refresh();
        $this->assertSame('Experiencias de Ultra Lujo', $cat->nombre);
        $this->assertSame('xp-ultra-lujo', $cat->slug);

        // 4. Eliminar categoría sin servicios
        $this->actingAs($user)
            ->delete(route('tarifario-categorias.destroy', $cat))
            ->assertRedirect(route('tarifario-categorias.index'));

        $this->assertNull(\App\Models\TarifarioCategoria::where('slug', 'xp-ultra-lujo')->first());
    }

    public function test_edicion_de_servicio_con_costo_grupo_y_categoria(): void
    {
        $this->seed(\Database\Seeders\TarifarioAracari2027Seeder::class);
        $user = $this->usuario('reservas');

        $ceremonia = TarifarioServicio::where('codigo', 'CEREM-CUSCO')->firstOrFail();

        $this->actingAs($user)
            ->put(route('tarifario-maestro.update', $ceremonia), [
                'nombre'         => 'Ceremonia de Pago a la Tierra en Cusco (Edición Especial)',
                'categoria'      => 'ceremonia',
                'comision_pct'   => 12.00,
                'duracion_horas' => 4.0,
                'costo_grupo'    => 420.00,
            ])
            ->assertRedirect(route('tarifario-maestro.show', $ceremonia));

        $ceremonia->refresh();
        $this->assertSame('Ceremonia de Pago a la Tierra en Cusco (Edición Especial)', $ceremonia->nombre);
        $this->assertSame('ceremonia', $ceremonia->categoria);
        $this->assertEquals(420.00, (float) $ceremonia->costo_grupo);
        $this->assertEquals(12.00, (float) $ceremonia->comision_pct);
    }
}
