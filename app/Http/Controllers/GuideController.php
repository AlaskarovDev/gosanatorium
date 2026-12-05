<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Guides;
use App\Traits\UsesSeoMeta;
use Illuminate\View\View;

/** «Путеводитель туриста»: /putevoditel and /putevoditel/{slug}. Meta can be overridden in Admin → SEO (guide.{slug}). */
final class GuideController extends Controller
{
    use UsesSeoMeta;

    public function index(): View
    {
        $this->applySeo('guides', [
            'title' => 'Путеводитель туриста: как подготовиться к поездке в санаторий | GoSanatorium',
            'description' => 'Практические советы перед поездкой в санаторий Нафталана, Баку или Грузии: документы, срок, вещи, поездка с ребёнком, выбор санатория.',
        ]);

        return view('pages.guides.index', ['guides' => Guides::all()]);
    }

    public function show(string $slug): View
    {
        $guide = Guides::find($slug);
        abort_if($guide === null, 404);

        $this->applySeo('guide.' . $slug, [
            'title' => $guide['title'],
            'description' => $guide['description'],
        ]);

        $others = collect(Guides::all())->except($slug);

        return view('pages.guides.show', compact('guide', 'slug', 'others'));
    }
}
