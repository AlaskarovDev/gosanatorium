<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Helpers\FileUploadHelper;
use App\Http\Controllers\Controller;
use App\Support\GeorgiaHub;
use App\Support\GeorgiaTemplate;
use App\Support\PriceSegment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Modules\TourBooking\App\Models\Destination;
use Modules\TourBooking\App\Models\Service;
use Modules\TourBooking\App\Services\FromPrice;

/**
 * Admin «🇬🇪 Каталог Грузии»: price segment thresholds, a new Georgian sanatorium from the template,
 * a new Georgian resort page in one step, and the state of every Georgian sanatorium.
 */
final class GeorgiaCatalogController extends Controller
{
    public function index(): View
    {
        $destinations = Destination::query()->get()
            ->filter(fn ($d) => \App\Support\GeorgiaInfo::isGeorgianText(trim(($d->country ?? '') . ' ' . ($d->name ?? ''))))
            ->sortBy(fn ($d) => mb_strtolower((string) $d->name))
            ->values();

        $services = Service::query()
            ->whereIn('destination_id', $destinations->pluck('id'))
            ->with(['translation', 'destination'])
            ->orderByDesc('status')
            ->orderBy('title')
            ->get()
            ->map(function (Service $s) {
                $missing = GeorgiaTemplate::missing($s);

                return [
                    'service' => $s,
                    'title' => gs_display_title($s->translation?->title ?: $s->title),
                    'resort' => (new \Modules\TourBooking\App\Services\DestinationListing($s->destination))->city(),
                    'price' => PriceSegment::perPerson($s),
                    'auto' => PriceSegment::auto(PriceSegment::perPerson($s)),
                    'manual' => PriceSegment::manual($s),
                    'missing' => $missing,
                ];
            });

        return view('admin.georgia-catalog.index', [
            'thresholds' => PriceSegment::thresholds(),
            'destinations' => $destinations,
            'rows' => $services,
            'columnReady' => PriceSegment::columnReady(),
        ]);
    }

    public function segments(Request $request): RedirectResponse
    {
        $request->validate([
            'econom_max' => 'required|numeric|min:1|max:100000',
            'comfort_max' => 'required|numeric|gt:econom_max|max:100000',
        ], [], ['econom_max' => 'Эконом — до', 'comfort_max' => 'Комфорт — до']);

        PriceSegment::save($request->only(['econom_max', 'comfort_max']));

        return redirect()->route('admin.georgia-catalog.index')
            ->with(['message' => 'Пороги сегментов сохранены', 'alert-type' => 'success']);
    }

    /** «Создать по шаблону»: unpublished Georgian sanatorium → its edit page with the template checklist. */
    public function createSanatorium(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'destination_id' => 'required|integer|exists:destinations,id',
        ], [], ['title' => 'Название', 'destination_id' => 'Курорт']);

        $destination = Destination::findOrFail((int) $data['destination_id']);
        if (! GeorgiaTemplate::isGeorgianDestinationId($destination->id)) {
            return back()->withInput()->withErrors(['destination_id' => 'Выберите курорт в Грузии.']);
        }

        $service = GeorgiaTemplate::create(trim($data['title']), $destination, auth('admin')->id() ?? auth()->id());
        Cache::forget('gs_lead_form_services');

        return redirect()->route('admin.tourbooking.services.edit', ['service' => $service->id, 'lang_code' => 'ru'])
            ->with(['message' => 'Санаторий создан по шаблону как черновик. Заполните блоки из списка и включите Status.', 'alert-type' => 'success']);
    }

    /** New Georgian resort page /hotels/{resort}-gruziya (layout of the region pages). */
    public function createResort(Request $request): RedirectResponse
    {
        $request->merge(['slug_base' => Str::slug((string) $request->input('slug_base'), '-', 'en')]);
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'slug_base' => 'required|string|max:80|regex:/^[a-z0-9-]+$/',
            'image' => 'required|image|mimes:jpeg,png,jpg,webp|max:4096',
            'intro_text' => 'nullable|string|max:5000',
        ], [], ['name' => 'Название курорта', 'slug_base' => 'Адрес (латиницей)', 'image' => 'Фото']);

        $name = trim(preg_replace('/\s*[-|–—,]\s*(Грузия|Georgia)\s*$/iu', '', trim($data['name'])) ?? $data['name']);
        $slug = preg_replace('/-gruziya$/', '', trim($data['slug_base'], '-')) . '-gruziya';
        if (Destination::where('slug', $slug)->exists()) {
            return back()->withInput()->withErrors(['slug_base' => 'Курорт с адресом /hotels/' . $slug . ' уже есть.']);
        }

        $attrs = [
            'name' => $name . ' - Грузия',
            'slug' => $slug,
            'country' => 'Грузия',
            'city' => $name,
            'status' => true,
            'is_featured' => false,
            'show_on_homepage' => false,
            'user_id' => auth()->id() ?? auth('admin')->id(),
            'image' => FileUploadHelper::uploadImage($request->file('image'), 'destination'),
        ];
        if (\Illuminate\Support\Facades\Schema::hasColumn('destinations', 'intro_text') && filled($data['intro_text'] ?? null)) {
            $attrs['intro_text'] = '<p>' . nl2br(e(trim((string) $data['intro_text']))) . '</p>';
        }
        $destination = Destination::create($attrs);

        // Menu, Georgia page and search filter read the catalog: drop their caches
        foreach (['ru', 'en', 'az'] as $l) {
            Cache::forget('nav_sanatoriums_v3_' . $l);
        }
        Cache::forget('nav_ge_empty_resorts');
        FromPrice::flush();

        return redirect()->route('admin.georgia-catalog.index')
            ->with([
                'message' => 'Курорт «' . $name . '» создан: ' . localize_front_url('/hotels/' . $slug) . '. Тексты «Чем лечат / Как добраться / Когда ехать» — в редактировании курорта.',
                'alert-type' => 'success',
            ]);
    }
}
