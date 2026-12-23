<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $indexes = [
        'programas' => [
            'idx_programas_inicio' => ['inicio'],
            'idx_programas_fin' => ['fin'],
            'idx_programas_cerrado_at' => ['cerrado_at'],
            'idx_programas_estado_fin' => ['estado', 'fin'],
        ],
        'servicios' => [
            'idx_servicios_estado' => ['estado'],
            'idx_servicios_pagado_at' => ['pagado_at'],
            'idx_servicios_pago_solicitado_at' => ['pago_solicitado_at'],
            'idx_servicios_programa_estado' => ['programa_id', 'estado'],
            'idx_servicios_estado_fecha' => ['estado', 'fecha'],
        ],
        'pagos' => [
            'idx_pagos_fecha' => ['fecha'],
            'idx_pagos_deleted_at' => ['deleted_at'],
        ],
        'proveedor_pagos' => [
            'idx_proveedor_pagos_fecha' => ['fecha'],
            'idx_proveedor_pagos_deleted_at' => ['deleted_at'],
        ],
        'consultas' => [
            'idx_consultas_created_at' => ['created_at'],
        ],
        'habitacion_fechas' => [
            'idx_habitacion_fechas_ingreso' => ['fecha_ingreso'],
            'idx_habitacion_fechas_salida' => ['fecha_salida'],
        ],
        'tours' => ['idx_tours_slug' => ['slug']],
        'estours' => ['idx_estours_slug' => ['slug']],
        'categories' => ['idx_categories_slug' => ['slug']],
        'escategorias' => ['idx_escategorias_slug' => ['slug']],
        'enblogs' => ['idx_enblogs_slug' => ['slug']],
        'esblogs' => ['idx_esblogs_slug' => ['slug']],
        'entags' => ['idx_entags_slug' => ['slug']],
        'estags' => ['idx_estags_slug' => ['slug']],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $tableName => $tableIndexes) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            $existing = collect(Schema::getIndexes($tableName))->pluck('name')->all();

            Schema::table($tableName, function (Blueprint $table) use ($tableName, $tableIndexes, $existing) {
                foreach ($tableIndexes as $indexName => $columns) {
                    if (in_array($indexName, $existing, true)) {
                        continue;
                    }

                    $allColumnsExist = collect($columns)->every(fn (string $col) => Schema::hasColumn($tableName, $col));
                    if (! $allColumnsExist) {
                        continue;
                    }

                    $table->index($columns, $indexName);
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $tableName => $tableIndexes) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }

            $existing = collect(Schema::getIndexes($tableName))->pluck('name')->all();

            Schema::table($tableName, function (Blueprint $table) use ($tableIndexes, $existing) {
                foreach (array_keys($tableIndexes) as $indexName) {
                    if (in_array($indexName, $existing, true)) {
                        $table->dropIndex($indexName);
                    }
                }
            });
        }
    }
};
