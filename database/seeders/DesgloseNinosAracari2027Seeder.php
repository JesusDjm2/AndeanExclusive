<?php

namespace Database\Seeders;

use App\Models\TarifarioServicio;
use Illuminate\Database\Seeder;

/**
 * Detalle de lo que incluye cada servicio con tarifa de niño (Experiencias Cusco y Machu Picchu / Camino Inca),
 * tomado del Excel oficial Aracari 2027: cada parte (transporte, guía, entradas, snacks…) con su costo por pasajero
 * de 1 a 20 pax para adulto, niño, feriado y niño en feriado. En Machu Picchu también corrige los totales, que
 * estaban redondeados a 1 decimal.
 *
 * Lo usan la migración 2026_11_14_000001 (para la base que ya existe) y TarifarioAracari2027Seeder.
 */
class DesgloseNinosAracari2027Seeder extends Seeder
{
    public function run(): void
    {
        $datos = json_decode(file_get_contents(database_path('data/tarifario_desglose_ninos_2027.json')), true);

        foreach ($datos['servicios'] as $codigo => $cambios) {
            $servicio = TarifarioServicio::where('codigo', $codigo)->first();
            if (! $servicio) {
                continue;
            }

            $servicio->desglose = $cambios['desglose'];
            if (! empty($cambios['precios_escalonados'])) {
                $servicio->precios_escalonados = $cambios['precios_escalonados'];
            }
            $servicio->save();
        }
    }
}
