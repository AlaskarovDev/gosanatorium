<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Excursions;
use Illuminate\View\View;

/** «Экскурсии»: /ekskursii and /ekskursii/{slug}. Content lives in App\Support\Excursions. */
final class ExcursionController extends Controller
{
    public function index(): View
    {
        return view('pages.excursions.index', ['excursions' => Excursions::all()]);
    }

    public function show(string $slug): View
    {
        $ex = Excursions::find($slug);
        abort_if($ex === null, 404);

        $others = collect(Excursions::all())->except($slug)
            ->sortBy(fn (array $e) => $e['country'] === $ex['country'] ? 0 : 1)
            ->take(3)->all();

        return view('pages.excursions.show', compact('ex', 'slug', 'others'));
    }
}
