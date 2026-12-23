<?php

namespace App\Http\Controllers;

use App\Models\Enblog;
use App\Models\Esblog;
use App\Models\Estour;
use App\Models\Tour;
use Illuminate\Support\Facades\Cache;

class EnEnlacesController extends Controller
{
    private const TOUR_CARD_COLUMNS = ['id', 'nombre', 'slug', 'descripcionCorta', 'dias', 'imgThumb', 'created_at'];

    private const BLOG_CARD_COLUMNS = ['id', 'slug', 'nombre', 'imgThumb', 'created_at', 'updated_at'];

    public function index()
    {
        [$tours, $tours2, $blogs] = Cache::remember('public.home.en', now()->addMinutes(5), function () {
            $tours = Tour::select(self::TOUR_CARD_COLUMNS)->latest()->take(4)->get();
            $tours2 = Tour::select(self::TOUR_CARD_COLUMNS)->whereNotIn('id', $tours->pluck('id'))->latest()->get();
            $blogs = Enblog::select(self::BLOG_CARD_COLUMNS)->latest()->take(10)->get();

            return [$tours, $tours2, $blogs];
        });

        return view('index', compact('blogs', 'tours', 'tours2'));
    }

    public function around()
    {
        $tours = Cache::remember('public.around.en', now()->addMinutes(5), function () {
            return Tour::select(self::TOUR_CARD_COLUMNS)
                ->with('categorias:id,nombre,slug')
                ->whereHas('categorias', fn ($q) => $q->where('nombre', 'Around Perú'))
                ->get();
        });

        return view('around', compact('tours'));
    }

    public function experiences()
    {
        $tours = Cache::remember('public.experiences.en', now()->addMinutes(5), function () {
            return Tour::select(self::TOUR_CARD_COLUMNS)
                ->with('categorias:id,nombre,slug')
                ->whereHas('categorias', fn ($q) => $q->where('nombre', 'Exclusive Tours'))
                ->get();
        });

        return view('experiences', compact('tours'));
    }

    public function adventures()
    {
        $tours = Cache::remember('public.adventures.en', now()->addMinutes(5), function () {
            return Tour::select(self::TOUR_CARD_COLUMNS)
                ->with('categorias:id,nombre,slug')
                ->whereHas('categorias', fn ($q) => $q->where('nombre', 'Adventure tours'))
                ->get();
        });

        return view('adventures', compact('tours'));
    }

    public function blog()
    {
        $lastBlog = Enblog::latest('updated_at')->first();
        if (! $lastBlog) {
            return view('blog', ['lastBlog' => null, 'blogs' => collect()]);
        }

        $blogs = Enblog::where('updated_at', '<', $lastBlog->updated_at)
            ->latest('updated_at')
            ->get();

        return view('blog', compact('lastBlog', 'blogs'));
    }

    public function about()
    {
        return view('pages.about', ['locale' => 'en']);
    }

    public function testimonials()
    {
        return view('pages.testimonials', ['locale' => 'en']);
    }

    public function terms()
    {
        return view('pages.terms', ['locale' => 'en']);
    }

    public function faqs()
    {
        return view('pages.faqs', ['locale' => 'en']);
    }

    // Tours en español
    public function esIndex()
    {
        [$tours, $tours2, $blogs] = Cache::remember('public.home.es', now()->addMinutes(5), function () {
            $tours = Estour::select(self::TOUR_CARD_COLUMNS)->latest()->take(4)->get();
            $tours2 = Estour::select(self::TOUR_CARD_COLUMNS)->whereNotIn('id', $tours->pluck('id'))->latest()->get();
            $blogs = Esblog::select(self::BLOG_CARD_COLUMNS)->latest()->take(10)->get();

            return [$tours, $tours2, $blogs];
        });

        return view('index-castellano', compact('blogs', 'tours', 'tours2'));
    }

    public function experiencias()
    {
        $tours = Cache::remember('public.experiencias.es', now()->addMinutes(5), function () {
            $items = Estour::select(self::TOUR_CARD_COLUMNS)
                ->with('categorias:id,nombre,slug')
                ->whereHas('categorias', fn ($q) => $q->whereIn('nombre', ['Tours Exclusivos', 'Exclusive Tours', 'Exclusivos']))
                ->get();

            return $items->isEmpty()
                ? Estour::select(self::TOUR_CARD_COLUMNS)->with('categorias:id,nombre,slug')->latest()->get()
                : $items;
        });

        return view('experiencias', compact('tours'));
    }

    public function alrededor()
    {
        $tours = Cache::remember('public.alrededor.es', now()->addMinutes(5), function () {
            $items = Estour::select(self::TOUR_CARD_COLUMNS)
                ->with('categorias:id,nombre,slug')
                ->whereHas('categorias', fn ($q) => $q->whereIn('nombre', ['Tours en Perú', 'Around Perú', 'Alrededor de Perú', 'Alrededor Peru']))
                ->get();

            return $items->isEmpty()
                ? Estour::select(self::TOUR_CARD_COLUMNS)->with('categorias:id,nombre,slug')->latest()->get()
                : $items;
        });

        return view('alrededor-de-peru', compact('tours'));
    }

    public function caminatas()
    {
        $tours = Cache::remember('public.caminatas.es', now()->addMinutes(5), function () {
            $items = Estour::select(self::TOUR_CARD_COLUMNS)
                ->with('categorias:id,nombre,slug')
                ->whereHas('categorias', fn ($q) => $q->whereIn('nombre', ['Tours de Aventura', 'Aventuras', 'Adventure tours']))
                ->get();

            return $items->isEmpty()
                ? Estour::select(self::TOUR_CARD_COLUMNS)->with('categorias:id,nombre,slug')->latest()->get()
                : $items;
        });

        return view('caminatas-peru', compact('tours'));
    }

    public function bloges()
    {
        $lastBlog = Esblog::query()->latest('updated_at')->first();

        if (! $lastBlog) {
            return view('blog-castellano', [
                'lastBlog' => null,
                'blogs' => collect(),
            ]);
        }

        $blogs = Esblog::query()
            ->where('updated_at', '<', $lastBlog->updated_at)
            ->latest('updated_at')
            ->get();

        return view('blog-castellano', compact('lastBlog', 'blogs'));
    }

    public function preguntas()
    {
        return view('pages.faqs', ['locale' => 'es']);
    }

    public function nosotros()
    {
        return view('pages.about', ['locale' => 'es']);
    }

    public function testimonios()
    {
        return view('pages.testimonials', ['locale' => 'es']);
    }

    public function terminos()
    {
        return view('pages.terms', ['locale' => 'es']);
    }
}
