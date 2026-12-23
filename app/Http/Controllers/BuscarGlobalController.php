<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use App\Models\Enblog;
use App\Models\Esblog;
use App\Models\Estour;
use App\Models\Programa;
use App\Models\Proveedor;
use App\Models\TarifarioServicio;
use App\Models\Tour;
use App\Support\Permisos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BuscarGlobalController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();
        $q = trim((string) $request->query('q', ''));
        $isBranding = $user->hasRole(Permisos::BRANDING) && ! $user->hasRole(Permisos::ADMIN);

        $shortcuts = $this->shortcuts($user, $isBranding, $q);

        if (mb_strlen($q) < 2) {
            return response()->json([
                'q' => $q,
                'groups' => $shortcuts ? [['label' => 'Accesos rápidos', 'items' => $shortcuts]] : [],
            ]);
        }

        $like = '%' . addcslashes($q, '%_\\') . '%';
        $groups = [];

        if ($shortcuts) {
            $groups[] = ['label' => 'Accesos rápidos', 'items' => $shortcuts];
        }

        if (! $isBranding) {
            $programas = Programa::query()
                ->select('id', 'codigo', 'nombre', 'estado', 'inicio')
                ->where(fn ($sub) => $sub
                    ->where('codigo', 'like', $like)
                    ->orWhere('nombre', 'like', $like))
                ->orderByDesc('inicio')
                ->limit(5)
                ->get()
                ->map(fn (Programa $p) => [
                    'title' => trim(($p->codigo ? "[{$p->codigo}] " : '') . $p->nombre),
                    'meta' => trim(ucfirst((string) $p->estado) . ($p->inicio ? ' · ' . $p->inicio->format('d/m/Y') : '')),
                    'icon' => 'fa-suitcase-rolling',
                    'url' => route('programas.edit', $p),
                ])->all();
            if ($programas) {
                $groups[] = ['label' => 'Programas', 'items' => $programas];
            }

            $clientes = Cliente::query()
                ->select('id', 'nombre', 'correo', 'telefono')
                ->where(fn ($sub) => $sub
                    ->where('nombre', 'like', $like)
                    ->orWhere('correo', 'like', $like))
                ->orderBy('nombre')
                ->limit(5)
                ->get()
                ->map(fn (Cliente $c) => [
                    'title' => $c->nombre,
                    'meta' => $c->correo ?: ($c->telefono ?: 'Cliente'),
                    'icon' => 'fa-user-tie',
                    'url' => route('clientes.edit', $c),
                ])->all();
            if ($clientes) {
                $groups[] = ['label' => 'Clientes', 'items' => $clientes];
            }

            $proveedores = Proveedor::query()
                ->select('id', 'nombre', 'correo', 'telefono')
                ->where(fn ($sub) => $sub
                    ->where('nombre', 'like', $like)
                    ->orWhere('correo', 'like', $like))
                ->orderBy('nombre')
                ->limit(5)
                ->get()
                ->map(fn (Proveedor $p) => [
                    'title' => $p->nombre,
                    'meta' => $p->correo ?: ($p->telefono ?: 'Proveedor'),
                    'icon' => 'fa-handshake',
                    'url' => route('proveedors.show', $p),
                ])->all();
            if ($proveedores) {
                $groups[] = ['label' => 'Proveedores', 'items' => $proveedores];
            }

            $tarifario = TarifarioServicio::query()
                ->select('id', 'codigo', 'nombre', 'categoria')
                ->where(fn ($sub) => $sub
                    ->where('codigo', 'like', $like)
                    ->orWhere('nombre', 'like', $like))
                ->orderBy('nombre')
                ->limit(5)
                ->get()
                ->map(fn (TarifarioServicio $t) => [
                    'title' => trim(($t->codigo ? "[{$t->codigo}] " : '') . $t->nombre),
                    'meta' => $t->categoria ?: 'Tarifario maestro',
                    'icon' => 'fa-tags',
                    'url' => route('tarifario-maestro.edit', $t),
                ])->all();
            if ($tarifario) {
                $groups[] = ['label' => 'Tarifario maestro', 'items' => $tarifario];
            }
        }

        $toursEn = Tour::query()->select('id', 'nombre', 'slug')
            ->where(fn ($sub) => $sub->where('nombre', 'like', $like)->orWhere('slug', 'like', $like))
            ->limit(4)->get()
            ->map(fn (Tour $t) => [
                'title' => $t->nombre,
                'meta' => 'Tour (EN) · /en/' . $t->slug,
                'icon' => 'fa-map-marked-alt',
                'url' => route('tours.edit', $t->id),
            ])->all();

        $toursEs = Estour::query()->select('id', 'nombre', 'slug')
            ->where(fn ($sub) => $sub->where('nombre', 'like', $like)->orWhere('slug', 'like', $like))
            ->limit(4)->get()
            ->map(fn (Estour $t) => [
                'title' => $t->nombre,
                'meta' => 'Tour (ES) · /' . $t->slug,
                'icon' => 'fa-map-marked-alt',
                'url' => route('estours.edit', $t->id),
            ])->all();

        $tours = array_merge($toursEn, $toursEs);
        if ($tours) {
            $groups[] = ['label' => 'Tours web', 'items' => $tours];
        }

        $blogsEn = Enblog::query()->select('id', 'nombre', 'slug')
            ->where(fn ($sub) => $sub->where('nombre', 'like', $like)->orWhere('slug', 'like', $like))
            ->limit(3)->get()
            ->map(fn (Enblog $b) => [
                'title' => $b->nombre,
                'meta' => 'Blog (EN)',
                'icon' => 'fa-newspaper',
                'url' => route('enblogs.edit', $b->id),
            ])->all();

        $blogsEs = Esblog::query()->select('id', 'nombre', 'slug')
            ->where(fn ($sub) => $sub->where('nombre', 'like', $like)->orWhere('slug', 'like', $like))
            ->limit(3)->get()
            ->map(fn (Esblog $b) => [
                'title' => $b->nombre,
                'meta' => 'Blog (ES)',
                'icon' => 'fa-newspaper',
                'url' => route('esblogs.edit', $b->id),
            ])->all();

        $blogs = array_merge($blogsEn, $blogsEs);
        if ($blogs) {
            $groups[] = ['label' => 'Blog', 'items' => $blogs];
        }

        return response()->json([
            'q' => $q,
            'groups' => $groups,
        ]);
    }

    private function shortcuts($user, bool $isBranding, string $q): array
    {
        $all = $isBranding ? [
            ['title' => 'Inicio del panel', 'meta' => 'Resumen', 'icon' => 'fa-home', 'url' => route('home')],
            ['title' => 'Tours en inglés', 'meta' => 'Contenido web', 'icon' => 'fa-map-marked-alt', 'url' => route('tours.index')],
            ['title' => 'Tours en español', 'meta' => 'Contenido web', 'icon' => 'fa-map-marked-alt', 'url' => route('estours.index')],
            ['title' => 'Blogs en inglés', 'meta' => 'Contenido web', 'icon' => 'fa-newspaper', 'url' => route('enblogs.index')],
            ['title' => 'Blogs en español', 'meta' => 'Contenido web', 'icon' => 'fa-newspaper', 'url' => route('esblogs.index')],
        ] : [
            ['title' => 'Programas', 'meta' => 'Lista de viajes', 'icon' => 'fa-suitcase-rolling', 'url' => route('programas.index')],
            ['title' => 'Nuevo programa', 'meta' => 'Crear cotización o viaje', 'icon' => 'fa-plus-circle', 'url' => route('programas.create'), 'can' => 'programas.gestionar'],
            ['title' => 'Operaciones diarias', 'meta' => 'Agenda de hoy', 'icon' => 'fa-calendar-check', 'url' => route('operaciones.index')],
            ['title' => 'Reservas y mensajes', 'meta' => 'Bandeja de proveedores', 'icon' => 'fa-envelope-open-text', 'url' => route('reservas.index')],
            ['title' => 'Cuentas por pagar', 'meta' => 'Pagos a proveedores', 'icon' => 'fa-file-invoice-dollar', 'url' => route('cuentas.index')],
            ['title' => 'Consultas web', 'meta' => 'Solicitudes entrantes', 'icon' => 'fa-inbox', 'url' => route('consultas.index')],
            ['title' => 'Clientes', 'meta' => 'Directorio', 'icon' => 'fa-user-tie', 'url' => route('clientes.index')],
            ['title' => 'Proveedores', 'meta' => 'Hoteles y operadores', 'icon' => 'fa-handshake', 'url' => route('proveedors.index')],
            ['title' => 'Tarifario maestro', 'meta' => 'Costos y escalas', 'icon' => 'fa-tags', 'url' => route('tarifario-maestro.index')],
            ['title' => 'Reportes', 'meta' => 'Exportar CSV', 'icon' => 'fa-chart-bar', 'url' => route('reportes.index')],
        ];

        $needle = mb_strtolower($q);

        return collect($all)
            ->filter(fn (array $item) => empty($item['can']) || $user->can($item['can']))
            ->filter(fn (array $item) => $needle === '' || str_contains(mb_strtolower($item['title'] . ' ' . $item['meta']), $needle))
            ->map(fn (array $item) => collect($item)->except('can')->all())
            ->values()
            ->take(6)
            ->all();
    }
}
