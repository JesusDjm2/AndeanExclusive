<?php

use Database\Seeders\DesgloseNinosAracari2027Seeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Carga el detalle por partes con tarifa de niño (XP NIÑOS y MAPI NIÑOS del Excel Aracari 2027) en los servicios
 * que ya existen. Solo toca los códigos del archivo database/data/tarifario_desglose_ninos_2027.json.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tarifario_servicios')) {
            (new DesgloseNinosAracari2027Seeder())->run();
        }
    }

    public function down(): void
    {
        // Sin vuelta atrás automática: el detalle anterior no tenía tarifa de niño y se puede volver a sembrar.
    }
};
