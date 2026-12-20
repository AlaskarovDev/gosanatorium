<?php

namespace App\Http\Controllers;

use App\Models\Akcii;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class AkciiController extends Controller
{
    public function index(Request $request, $locale = null)
    {
        // ?country=ge|az — only that country's offers; without it all offers, Georgian first
        $country = in_array($request->query('country'), ['ge', 'az'], true) ? $request->query('country') : null;
        $visible = Akcii::visible()->with('service.thumbnail', 'service.translation', 'service.destination')->get();
        $countryCounts = $visible->countBy(fn ($a) => $a->country);
        $all = Akcii::forCountry($visible, $country);
        $perPage = 12;
        $page = max(1, (int) $request->query('page', 1));
        $akcii = new LengthAwarePaginator($all->forPage($page, $perPage)->values(), $all->count(), $perPage, $page, [
            'path' => $request->url(),
            'query' => array_filter(['country' => $country]),
        ]);
        $placeholders = !$country && $akcii->total() < 4 ? Akcii::withPlaceholders($akcii->getCollection(), 4) : null;

        return view('akcii.index', compact('akcii', 'placeholders', 'country', 'countryCounts'));
    }

    public function show($slug)
    {
        $akcia = Akcii::where('slug', $slug)->where('is_active', true)
            ->with('service.thumbnail', 'service.translation')->firstOrFail();

        return view('akcii.show', compact('akcia'));
    }
}
