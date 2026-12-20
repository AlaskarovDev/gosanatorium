<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Akcii;
use App\Support\GeorgiaHub;
use Illuminate\View\View;

/** Georgia page /hotels/gruziya («Санатории Грузии»): everything is built from the catalog + texts from Admin → «🇬🇪 Страница Грузии». */
class GeorgiaHubController extends Controller
{
    public function show(): View
    {
        $catalog = GeorgiaHub::catalog();
        $services = $catalog['services'];

        $promos = collect();
        try {
            $promos = Akcii::forCountry(
                Akcii::visible()->with('service.thumbnail', 'service.translation', 'service.destination')->get(),
                'ge'
            )->reject(fn ($a) => ! empty($a->is_placeholder))->take(6)->values();
        } catch (\Throwable $e) {
            report($e);
        }

        return view('georgia-hub', [
            'hub' => GeorgiaHub::get(),
            'regions' => $catalog['regions'],
            'services' => $services,
            'promos' => $promos,
            'reviews' => GeorgiaHub::reviews($services),
        ]);
    }
}
