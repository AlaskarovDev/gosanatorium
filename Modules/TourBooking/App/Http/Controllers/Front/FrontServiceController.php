<?php

declare(strict_types=1);

namespace Modules\TourBooking\App\Http\Controllers\Front;

use App\Enums\Language;
use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;
use Illuminate\View\View as ViewResponse;
use Modules\GlobalSetting\App\Models\GlobalSetting;
use Modules\TourBooking\App\Models\Amenity;
use Modules\TourBooking\App\Models\AmenityTranslation;
use Modules\TourBooking\App\Models\Booking;
use Modules\TourBooking\App\Models\Destination;
use Modules\TourBooking\App\Models\Review;
use Modules\TourBooking\App\Models\Service;
use Modules\TourBooking\App\Models\ServiceReview;
use Modules\TourBooking\App\Models\ServiceRoom;
use Modules\TourBooking\App\Models\ServiceSlugHistory;
use Modules\TourBooking\App\Models\ServiceType;
use Modules\TourBooking\App\Repositories\ServiceRepository;
use Modules\TourBooking\App\Repositories\ServiceTypeRepository;
use Modules\TourBooking\App\Services\RoomPricing;

final class FrontServiceController extends Controller
{
    use \App\Traits\UsesSeoMeta;

    public function __construct(
        private ServiceRepository $serviceRepository,
        private ServiceTypeRepository $serviceTypeRepository,
    ) {}

    /**
     * Display the home page of the tour booking module.
     */
    public function index(): RedirectResponse
    {
        return redirect('/');
    }
    
    public function roomSelection(Request $request, string $slug)
    {
        $service = Service::where('slug', $slug)
            ->where('status', true)
            ->with(['translation', 'rooms' => function($query) {
                $query->where('status', true)->orderBy('display_order');
            }, 'rooms.media', 'rooms.thumbnail', 'rooms.activeExtras'])
            ->firstOrFail();
        
        if (!$service->rooms || $service->rooms->isEmpty()) {
            return redirect()->route('front.tourbooking.guest-booking-form', $slug);
        }

        $allRooms = $service->rooms;
        $allRooms->load(RoomPricing::eagerLoads());

        $minStay = max(1, (int) ($service->min_stay_nights ?? 1));
        [$search, $searchError] = $this->parseRoomSearch($request, $minStay);

        $rooms = $allRooms;
        $quotes = [];
        $tierGaps = [];
        $cheaperHints = [];
        if ($search) {
            $rooms = $allRooms->filter(fn ($room) => ((int) ($room->max_guests ?: 2)) >= $search['guests'])->values();
            if ($search['min_stay_ok']) {
                $pricing = new RoomPricing();
                foreach ($rooms as $room) {
                    $q = $pricing->quote($room, $search['checkin'], $search['checkout'], $search['adults'], $search['children'], $search['ages']);
                    $quotes[$room->id] = $q;
                    if (! $q && isset($pricing->tierGaps[$room->id])) {
                        $tierGaps[$room->id] = $pricing->tierGaps[$room->id]; // Bug 4: «Для N ночей цену уточнит менеджер»
                    } elseif ($q && ! empty($q['tier_price']) && $search['nights'] < 88) {
                        // Bug 4: «11 ночей выйдут дешевле: …»
                        $hint = $pricing->cheaperLonger($room, $search['checkin'], $search['nights'], $search['adults'], $search['children'], (float) $q['total'], 2, $search['ages']);
                        if ($hint) {
                            $cheaperHints[$room->id] = $hint + ['url' => request()->fullUrlWithQuery(['checkout' => $search['checkin']->copy()->addDays($hint['nights'])->toDateString()])];
                        }
                    }
                }
            }
        }

        $nights = $search['nights'] ?? 1;

        // Task 42: stop-sales and «rooms left» for the searched dates
        $stopSales = $search
            ? \Modules\TourBooking\App\Services\StopSales::forStay($rooms->pluck('id')->map(fn ($i) => (int) $i)->all(), $search['checkin'], $search['checkout'])
            : [];

        return view('tourbooking::front.rooms.room-selection', compact(
            'service', 'rooms', 'allRooms', 'nights', 'search', 'searchError', 'quotes', 'minStay', 'stopSales', 'tierGaps', 'cheaperHints'
        ));
    }

    /**
     * Price of a stay for the room selection modal: same calculation as the room page and the booking form
     * (season grid by number of adults, room discount, date and stay discounts, free-night offers).
     * on_request = no price in the grid for these dates/guests (the manager quotes it, no guessing).
     */
    public function roomQuote(Request $request, int $room): JsonResponse
    {
        $date = ['required', 'date_format:Y-m-d'];
        $v = $request->validate([
            'checkin' => $date,
            'checkout' => $date,
            'adults' => ['required', 'integer', 'min:1', 'max:6'],
            'children' => ['nullable', 'integer', 'min:0', 'max:6'],
            'ages' => ['nullable', 'string', 'max:40'],
        ]);
        $checkIn = Carbon::createFromFormat('!Y-m-d', $v['checkin']);
        $checkOut = Carbon::createFromFormat('!Y-m-d', $v['checkout']);
        $nights = (int) $checkIn->diffInDays($checkOut, false);
        if ($nights < 1 || $nights > 60) {
            return response()->json(['ok' => false, 'on_request' => true, 'nights' => max(0, $nights)]);
        }

        $model = ServiceRoom::query()->where('id', $room)->where('status', true)
            ->whereHas('service', fn ($q) => $q->where('status', true))
            ->with(RoomPricing::eagerLoads())->firstOrFail();
        $adults = (int) $v['adults'];
        if ($adults > (int) ($model->max_guests ?: 2)) {
            return response()->json(['ok' => false, 'on_request' => true, 'nights' => $nights]);
        }

        $q = (new RoomPricing())->quote($model, $checkIn, $checkOut, $adults, (int) ($v['children'] ?? 0), explode(',', (string) ($v['ages'] ?? '')));
        if (! $q) {
            return response()->json(['ok' => false, 'on_request' => true, 'nights' => $nights]);
        }

        return response()->json([
            'ok' => true,
            'on_request' => false,
            'nights' => $q['nights'],
            'per_night' => $q['per_night'],
            'total' => $q['total'],
            'list_total' => $q['list_total'] ?? $q['total'],
            'has_discount' => (bool) ($q['has_discount'] ?? false),
            'discount_percent' => (int) ($q['discount_percent'] ?? 0),
        ]);
    }

    /**
     * Read ?checkin=Y-m-d&checkout=Y-m-d&adults=2&children=0&ages=5,10 from the URL.
     *
     * @return array{0: array|null, 1: string|null} [search, error message]
     */
    private function parseRoomSearch(Request $request, int $minStay): array
    {
        if (! $request->filled('checkin') && ! $request->filled('checkout')) {
            return [null, null];
        }

        $parse = function ($v) {
            if (! is_string($v) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
                return null;
            }
            try {
                $d = Carbon::createFromFormat('!Y-m-d', $v);
            } catch (\Throwable) {
                return null;
            }
            return ($d && $d->format('Y-m-d') === $v) ? $d : null;
        };

        $checkin = $parse($request->query('checkin'));
        $checkout = $parse($request->query('checkout'));
        if (! $checkin || ! $checkout) {
            return [null, 'Укажите даты приезда и отъезда.'];
        }
        if ($checkin->lt(Carbon::today())) {
            return [null, 'Дата приезда не может быть в прошлом. Выберите другие даты.'];
        }
        if ($checkout->lte($checkin)) {
            return [null, 'Дата отъезда должна быть позже даты приезда (минимум 1 ночь).'];
        }
        $nights = (int) $checkin->diffInDays($checkout);
        if ($nights > 90) {
            return [null, 'Максимальный срок онлайн-бронирования — 90 ночей. Для длительного проживания свяжитесь с нами.'];
        }

        $adults = min(4, max(1, (int) $request->query('adults', 2)));
        $children = min(3, max(0, (int) $request->query('children', 0)));
        $ages = [];
        $rawAges = $request->query('ages');
        if (is_string($rawAges) && $rawAges !== '') {
            foreach (explode(',', $rawAges) as $a) {
                if (is_numeric(trim($a))) {
                    $ages[] = min(17, max(0, (int) trim($a)));
                }
            }
        }
        $ages = array_slice($ages, 0, $children);

        return [[
            'checkin'     => $checkin,
            'checkout'    => $checkout,
            'nights'      => $nights,
            'adults'      => $adults,
            'children'    => $children,
            'ages'        => $ages,
            'guests'      => $adults + $children,
            'min_stay_ok' => $nights >= $minStay,
        ], null];
    }

    public function filterRooms(Request $request, string $slug)
    {
        // Filter kodu
    }

    /**
     * Search for services.
     */
    public function search(Request $request): ViewResponse
    {
        $query = Service::where('status', true)
            ->with(['thumbnail', 'serviceType', 'reviews']);

        if ($request->filled('keyword')) {
            $keyword = $request->input('keyword');
            $query->where(function ($q) use ($keyword) {
                $q->where('title', 'like', "%{$keyword}%")
                    ->orWhere('description', 'like', "%{$keyword}%")
                    ->orWhere('location', 'like', "%{$keyword}%");
            });
        }

        if ($request->filled('service_type')) {
            $query->where('service_type_id', $request->input('service_type'));
        }

        if ($request->filled('location')) {
            $query->where('location', 'like', "%" . $request->input('location') . "%");
        }

        if ($request->filled('min_price')) {
            $query->where(function ($q) use ($request) {
                $q->where('full_price', '>=', $request->input('min_price'))
                    ->orWhere('discount_price', '>=', $request->input('min_price'))
                    ->orWhere('price_per_person', '>=', $request->input('min_price'));
            });
        }

        if ($request->filled('max_price')) {
            $query->where(function ($q) use ($request) {
                $q->where('full_price', '<=', $request->input('max_price'))
                    ->orWhere('discount_price', '<=', $request->input('max_price'))
                    ->orWhere('price_per_person', '<=', $request->input('max_price'));
            });
        }

        $sort = $request->input('sort', 'newest');

        switch ($sort) {
            case 'price_low':
                $query->orderBy('discount_price', 'asc');
                break;
            case 'price_high':
                $query->orderBy('discount_price', 'desc');
                break;
            case 'rating':
                $query->withAvg('reviews', 'rating')
                    ->orderByDesc('reviews_avg_rating');
                break;
            case 'oldest':
                $query->oldest();
                break;
            case 'newest':
            default:
                $query->latest();
                break;
        }

        $services = $query->paginate(12)->withQueryString();
        $serviceTypes = ServiceType::where('status', true)->get();
        $destinations = Destination::where('status', true)->get();
        $amenities = Amenity::where('status', true)->with('translation')->get();
        $languages = Language::cases();

        return view('tourbooking::front.services', compact('services', 'serviceTypes', 'destinations', 'amenities', 'languages'));
    }


    public function autocompleteSearch(Request $request)
    {
        $search = $request->input('q', '');
        
        if (empty($search) || strlen($search) < 2) {
            
            $destinations = Destination::select('id', 'name', 'country')
                ->where('status', true)
                ->orderBy('name', 'asc')
                ->limit(5)
                ->get();
            
            $services = Service::select('id', 'slug', 'location', 'destination_id')
                ->where('status', true)
                ->with([
                    'translation:id,service_id,title',
                    'destination:id,name'
                ])
                ->orderBy('is_featured', 'desc')
                ->orderBy('is_popular', 'desc')
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get()
                ->map(function($service) {
                    return [
                        'id' => $service->id,
                        'title' => $service->translation?->title ?? 'N/A',
                        'location' => $service->destination?->name ?? $service->location,
                        'url' => route('front.tourbooking.services.show', $service->slug)
                    ];
                });
            
            return response()->json([
                'destinations' => $destinations,
                'services' => $services
            ]);
        }
        
        $destinations = Destination::select('id', 'name', 'country')
            ->where('status', true)
            ->where(function($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                      ->orWhere('country', 'like', "%{$search}%");
            })
            ->orderBy('name')
            ->limit(5)
            ->get();
        
        $services = Service::select('id', 'slug', 'location', 'destination_id')
            ->where('status', true)
            ->with([
                'translation:id,service_id,title',
                'destination:id,name'
            ])
            ->where(function($query) use ($search) {
                $query->whereHas('translation', function($q) use ($search) {
                    $q->where('title', 'like', "%{$search}%");
                })
                ->orWhere('location', 'like', "%{$search}%");
            })
            ->orderBy('is_featured', 'desc')
            ->orderBy('is_popular', 'desc')
            ->limit(15)
            ->get()
            ->map(function($service) {
                return [
                    'id' => $service->id,
                    'title' => $service->translation?->title ?? 'N/A',
                    'location' => $service->destination?->name ?? $service->location,
                    'url' => route('front.tourbooking.services.show', $service->slug)
                ];
            });
        
        return response()->json([
            'destinations' => $destinations,
            'services' => $services
        ]);
    }

    /**
     * Display all services.
     */
    public function allServices(Request $request): ViewResponse
    {
        $query = Service::where('status', true)
            ->with(['thumbnail', 'serviceType', 'translation']);

        if ($request->filled('type')) {
            $query->where('service_type_id', $request->input('type'));
        }

        if ($request->filled('destination')) {
            $query->where('destination_id', $request->input('destination'));
        }

        $services = $query->latest()->paginate(12)->withQueryString();

        // «Трансферы» is a service, not a type of accommodation (Task 4).
        $serviceTypes = ServiceType::where('status', true)->get()
            ->reject(fn ($t) => mb_stripos((string) $t->name, 'трансфер') !== false || stripos((string) $t->name, 'transfer') !== false)
            ->values();
        $destinations = Destination::where('status', true)->get();

        // Dropdown üçün bütün sanatoriyaların siyahısı
        $allServicesList = Service::where('status', true)
            ->with('translation:id,service_id,title')
            ->select('id', 'slug', 'destination_id')
            ->orderBy('created_at', 'desc')
            ->get();

        // Amenities: one checkbox per name; duplicates are merged (value = all their ids).
        $amenities = $this->uniqueAmenities();

        // Dil siyahısı
        $languages = collect();
        try {
            $languages = collect(Language::cases())->map(function ($lang) {
                return (object) [
                    'name' => $lang->value,
                    'value' => $lang->name,
                ];
            });
        } catch (\Throwable $e) {
            $languages = collect();
        }

        return view('tourbooking::front.services', compact(
            'services',
            'serviceTypes',
            'destinations',
            'amenities',
            'languages',
            'allServicesList'
        ));
    }


    /**
     * Load services via AJAX — HTML qaytarır (response.view).
     * Bütün filtrləri tətbiq edir: selected_service_id, search, service_type_ids,
     * amenity_ids, ratings, languages, min_price, max_price, sort_by, destination_id
     */
    public function loadServicesAjax(Request $request)
    {
        $query = Service::where('status', true)
            ->with([
                'thumbnail',
                'translation',
                'serviceType',
            ])
            ->withCount('activeReviews')
            ->withAvg('activeReviews', 'rating')
            ->withExists('myWishlist');

        // ── Konkret sanatoriya seçimi (dropdown-dan) ──
        if ($request->filled('selected_service_id')) {
            $query->where('id', $request->input('selected_service_id'));
        }

        // ── Text search ──
        if ($request->filled('search')) {
            $keyword = $request->input('search');
            $query->where(function ($q) use ($keyword) {
                $q->whereHas('translation', function ($t) use ($keyword) {
                    $t->where('title', 'like', "%{$keyword}%")
                      ->orWhere('short_description', 'like', "%{$keyword}%");
                })
                ->orWhere('location', 'like', "%{$keyword}%");
            });
        }

        // ── Destination filter (yalnız selected_service_id yoxdursa) ──
        if ($request->filled('destination_id') && !$request->filled('selected_service_id')) {
            $query->where('destination_id', $request->input('destination_id'));
        }

        // ── Service type filter ──
        if ($request->filled('service_type_ids')) {
            $typeIds = $request->input('service_type_ids');
            if (is_array($typeIds) && count($typeIds) > 0) {
                $query->whereIn('service_type_id', $typeIds);
            }
        }

        // Əski `type` parametri ilə uyumluluk
        if ($request->filled('type') && !$request->filled('service_type_ids')) {
            $query->where('service_type_id', $request->input('type'));
        }

        // ── Price filter ──
        if ($request->filled('min_price')) {
            $minPrice = $request->input('min_price');
            $query->where(function ($q) use ($minPrice) {
                $q->where('full_price', '>=', $minPrice)
                  ->orWhere('discount_price', '>=', $minPrice)
                  ->orWhere('price_per_person', '>=', $minPrice);
            });
        }

        if ($request->filled('max_price')) {
            $maxPrice = $request->input('max_price');
            $query->where(function ($q) use ($maxPrice) {
                $q->where(function ($inner) use ($maxPrice) {
                    $inner->where('discount_price', '>', 0)
                          ->where('discount_price', '<=', $maxPrice);
                })
                ->orWhere(function ($inner) use ($maxPrice) {
                    $inner->where(function ($check) {
                        $check->whereNull('discount_price')
                              ->orWhere('discount_price', 0);
                    })
                    ->where('full_price', '<=', $maxPrice);
                })
                ->orWhere('price_per_person', '<=', $maxPrice);
            });
        }

        // ── Amenity filter ── (a value may hold several ids of one merged amenity: "93,104")
        if ($request->filled('amenity_ids')) {
            $amenityIds = $request->input('amenity_ids');
            if (is_array($amenityIds) && count($amenityIds) > 0) {
                foreach ($amenityIds as $amenityId) {
                    $ids = array_values(array_filter(array_map('trim', explode(',', (string) $amenityId)), 'strlen'));
                    $query->where(function ($q) use ($ids) {
                        foreach ($ids as $id) {
                            $q->orWhereJsonContains('amenities', $id);
                            if (ctype_digit($id)) {
                                $q->orWhereJsonContains('amenities', (int) $id);
                            }
                        }
                    });
                }
            }
        }

        // ── Rating filter ──
        if ($request->filled('ratings')) {
            $ratings = $request->input('ratings');
            if (is_array($ratings) && count($ratings) > 0) {
                $intRatings = array_map('intval', $ratings);
                $placeholders = implode(',', array_fill(0, count($intRatings), '?'));
                $query->whereRaw(
                    "ROUND(COALESCE((SELECT AVG(rating) FROM reviews WHERE reviews.service_id = services.id AND reviews.status = 1), 0)) IN ({$placeholders})",
                    $intRatings
                );
            }
        }

        // ── Language filter ──
        if ($request->filled('languages')) {
            $languages = $request->input('languages');
            if (is_array($languages) && count($languages) > 0) {
                foreach ($languages as $lang) {
                    $query->whereJsonContains('languages', $lang);
                }
            }
        }

        // ── Sort ──
        $sortBy = $request->input('sort_by', 'default');
        switch ($sortBy) {
            case 'latest':
                $query->latest();
                break;
            case 'oldest':
                $query->oldest();
                break;
            case 'price_low':
                $query->orderByRaw('COALESCE(discount_price, full_price, price_per_person) ASC');
                break;
            case 'price_high':
                $query->orderByRaw('COALESCE(discount_price, full_price, price_per_person) DESC');
                break;
            case 'trending':
            case 'popular':
                $query->orderByDesc('active_reviews_avg_rating');
                break;
            case 'location_asc':
                $query->orderBy('location', 'asc');
                break;
            case 'location_desc':
                $query->orderBy('location', 'desc');
                break;
            default:
                $query->latest();
                break;
        }

        // ── Paginate ──
        $allServices = $query->paginate(12);

        $isListView = $request->input('isListView', 'false');
        $style = $request->input('style', 'style1');

        // ── HTML view render ──
        $view = view('tourbooking::front.services.services-item', compact('allServices', 'isListView'))->render();

        // Pagination count
        $from = $allServices->firstItem() ?? 0;
        $to = $allServices->lastItem() ?? 0;
        $total = $allServices->total();
        $customPaginationCount = "<strong>{$from}-{$to}</strong> из <strong>{$total}</strong> результатов";

        return response()->json([
            'view' => $view,
            'customPaginationCount' => $customPaginationCount,
        ]);
    }

    /**
     * Display service details.
     */
    public function serviceDetail(string $slug): ViewResponse|RedirectResponse
    {
        $service = Service::where('slug', $slug)
            ->where('status', true)
            ->first();

        // Köhnə slug-dur? Tarixçəyə bax, varsa 301 redirect ver.
        if (!$service) {
            $history = ServiceSlugHistory::where('slug', $slug)
                ->with('service')
                ->first();

            if ($history && $history->service && $history->service->status) {
                return redirect()->route(
                    'front.tourbooking.services.show',
                    ['slug' => $history->service->slug],
                    301
                );
            }

            // Köhnə/sınıq slug-lar (əvvəl-sonda artıq defis, məs. "-lankaran-springs-wellness-resort-").
            // Defisləri təmizləyib oxşar slug-lu servisi tap və düzgün URL-ə 301 yönləndir.
            $clean = trim($slug, '-');
            if (strlen($clean) >= 3 && $clean !== $slug) {
                $alt = Service::where('status', true)
                    ->where(function ($q) use ($clean) {
                        $q->where('slug', $clean)
                          ->orWhere('slug', 'like', $clean . '-%')   // suffiksli: ...-2026
                          ->orWhere('slug', 'like', '%-' . $clean)   // prefiksli
                          ->orWhere('slug', 'like', '%' . $clean . '%');
                    })
                    ->orderByRaw('CHAR_LENGTH(slug) asc')
                    ->first();

                if ($alt) {
                    return redirect()->route(
                        'front.tourbooking.services.show',
                        ['slug' => $alt->slug],
                        301
                    );
                }
            }

            abort(404);
        }
        
        $serviceTypeSlug = $service?->serviceType?->slug;
        
        $serviceView = match ($serviceTypeSlug) {
            'hotels', 'sanatoriums' => 'tourbooking::front.service-detail2',
            default => 'tourbooking::front.service-detail',
        };

        $service = Service::where('slug', $slug)
            ->where('status', true)
            ->with([
                'media',
                'thumbnail',
                'itineraries',
                'extraCharges',
                'serviceType',
                'availabilities',
                'destination',
                'translation',
                    'treatmentItems',
                'priceLists',
            ])
            ->withCount('activeReviews')
            ->withAvg('activeReviews', 'rating')
            ->withExists('myWishlist')
            ->firstOrFail();

        if (!request()->isMethod('GET') || !preg_match('/bot|crawl|spider|slurp|preview|curl|wget/i', (string) request()->userAgent()) ) {
            $service->recordView();
        }

        $amenities = [];
        if (is_array($service->amenities) && $service->amenities) {
            $amenities = AmenityTranslation::select('id', 'name')->whereIn('id', $service->amenities ?? [])->get();
        }

        $reviews = Review::select('id', 'service_id', 'rating_attributes')
            ->where('service_id', $service->id)
            ->where('status', true)
            ->get();

        $avgRating = Review::where('service_id', $service->id)
            ->where('status', true)
            ->avg('rating');

        $categories = [];

        foreach ($reviews as $review) {
            $attributes = $review->rating_attributes;

            if (!is_array($attributes)) continue;

            foreach ($attributes as $attr) {
                $category = $attr['category'] ?? null;
                $rating = floatval($attr['rating'] ?? 0);
                // Only sub-scores that were actually entered for the review
                if (!$category || $rating <= 0) continue;

                if (!isset($categories[$category])) {
                    $categories[$category] = ['total' => 0, 'count' => 0];
                }

                $categories[$category]['total'] += $rating;
                $categories[$category]['count']++;
            }
        }

        $averageRatings = collect($categories)->map(function ($data, $category) {
            $avg = $data['total'] / $data['count'];
            return [
                'category' => Review::subScoreLabel((string) $category),
                'average' => round($avg, 1),
                'percent' => round(($avg / 5) * 100),
            ];
        })->values()->toArray();

        $paginatedReviews = Review::where('service_id', $service->id)
            ->where('status', true)
            ->with('user')
            ->latest()
            ->paginate(100);

        // "Похожие санатории": same resort first, then the same country, topped up with popular ones.
        $popularServices = $this->similarServices($service);

        return view($serviceView, compact('service', 'paginatedReviews', 'averageRatings', 'reviews', 'avgRating', 'popularServices', 'amenities'));
    }

    /**
     * Services similar to the given one: same destination (resort) first, then the same country,
     * then popular services — the current service excluded, at most $limit items.
     */
    public function similarServices(Service $service, int $limit = 6)
    {
        $base = fn () => Service::select('id', 'service_type_id', 'destination_id', 'price_per_person', 'slug', 'location', 'is_featured', 'badges', 'full_price', 'discount_price', 'is_new', 'duration', 'group_size')
            ->where('status', true)
            ->where('id', '!=', $service->id)
            ->withExists('myWishlist')
            ->with([
                'thumbnail:id,service_id,caption,file_path',
                'translation:id,service_id,locale,title,short_description',
            ])
            ->withCount('activeReviews')
            ->withAvg('activeReviews', 'rating');

        $items = collect();

        if ($service->destination_id) {
            $items = $base()
                ->where('destination_id', $service->destination_id)
                ->when($service->service_type_id, fn ($q) => $q->where('service_type_id', $service->service_type_id))
                ->orderByDesc('is_popular')
                ->latest()
                ->take($limit)
                ->get();
        }

        // Same country: destinations.country is spelled differently across resorts («Грузия», «Боржоми - Грузия», empty),
        // so compare the normalized country of every destination (Georgian sanatoriums show other Georgian ones first).
        $dest = $service->destination;
        $country = $dest ? \App\Services\CompanyFacts::countryName((string) ($dest->country ?: $dest->name)) : '';
        $isGe = \App\Support\GeorgiaInfo::isGeorgianService($service);
        $countryDestIds = $country === '' && ! $isGe ? [] : Destination::query()->get(['id', 'name', 'country'])
            ->filter(fn ($d) => $isGe
                ? \App\Support\GeorgiaInfo::isGeorgianText(trim(($d->country ?? '') . ' ' . ($d->name ?? '')))
                : \App\Services\CompanyFacts::countryName((string) ($d->country ?: $d->name)) === $country)
            ->pluck('id')->all();
        if ($items->count() < $limit && $countryDestIds) {
            $items = $items->concat(
                $base()
                    ->whereNotIn('id', $items->pluck('id'))
                    ->whereIn('destination_id', $countryDestIds)
                    ->when($service->service_type_id, fn ($q) => $q->where('service_type_id', $service->service_type_id))
                    ->orderByDesc('is_popular')
                    ->latest()
                    ->take($limit - $items->count())
                    ->get()
            );
        }

        if ($items->count() < $limit) {
            $items = $items->concat(
                $base()
                    ->whereNotIn('id', $items->pluck('id'))
                    ->where('is_popular', true)
                    ->latest()
                    ->take($limit - $items->count())
                    ->get()
            );
        }

        return $items->values();
    }

    public function popularServices()
    {
        return Service::select('id', 'service_type_id', 'price_per_person', 'slug', 'location', 'is_featured', 'badges', 'full_price', 'discount_price', 'is_new', 'duration', 'group_size')
            ->where('is_popular', true)
            ->withExists('myWishlist')
            ->where('status', true)
            ->with([
                'thumbnail:id,service_id,caption,file_path',
                'translation:id,service_id,locale,title,short_description'
            ])
            ->withCount('activeReviews')
            ->withAvg('activeReviews', 'rating')
            ->latest()
            ->take(6)
            ->get();
    }

    /**
     * Filter services by category (tours, hotels, etc.).
     */
    private function getServicesByType(string $type): ViewResponse
    {
        $serviceType = ServiceType::where('slug', $type)->firstOrFail();

        $services = Service::where('service_type_id', $serviceType->id)
            ->where('status', true)
            ->with(['thumbnail', 'reviews'])
            ->latest()
            ->paginate(12);

        $title = ucfirst($type);

        return view('tourbooking::front.services-by-type', compact('services', 'serviceType', 'title'));
    }

    /**
     * Display all tours.
     */
    public function tours(): ViewResponse
    {
        return $this->getServicesByType('tours');
    }

    /**
     * Display all hotels.
     */
    public function hotels(): ViewResponse
    {
        return $this->getServicesByType('hotels');
    }

    /**
     * Display all restaurants.
     */
    public function restaurants(): ViewResponse
    {
        return $this->getServicesByType('restaurants');
    }

    /**
     * Display all rentals.
     */
    public function rentals(): ViewResponse
    {
        return $this->getServicesByType('rentals');
    }

    /**
     * Display all activities.
     */
    public function activities(): ViewResponse
    {
        return $this->getServicesByType('activities');
    }

    /**
     * Display all destinations.
     */
    public function destinations(): ViewResponse
    {
        $destinations = Destination::where('status', true)
            ->paginate(12);

        return view('tourbooking::front.destinations', compact('destinations'));
    }

    /**
     * Display a specific destination with related services.
     */
    public function destinationDetail(string $slug): ViewResponse
    {
        $destination = Destination::where('slug', $slug)
            ->where('status', true)
            ->firstOrFail();

        $services = Service::where('status', true)
            ->where('location', 'like', "%{$destination->name}%")
            ->with(['thumbnail', 'serviceType', 'reviews'])
            ->paginate(12);

        return view('tourbooking::front.destination-detail', compact('destination', 'services'));
    }

    /**
     * Active amenities with one entry per (case-insensitive) name.
     * The checkbox value of a merged entry lists all ids: "93,104".
     */
    private function uniqueAmenities()
    {
        return Amenity::where('status', true)
            ->with('translation')
            ->get()
            ->filter(fn ($a) => $a->translation)
            ->groupBy(fn ($a) => mb_strtolower(trim((string) $a->translation->name)))
            ->map(function ($group) {
                $first = $group->first();
                $first->translation->setAttribute('filter_value', $group->pluck('translation.id')->implode(','));

                return $first;
            })
            ->values();
    }

    /**
     * Təmiz SEO URL: /hotels/{slug}
     *
     * Destination slug-una görə həmin bölgənin sanatoriya/otellərini adi servis
     * listing görünüşündə göstərir. Köhnə texniki URL-in
     * (/tour-booking/services?destination_id=..&destination=..) təmiz qarşılığıdır.
     */
    public function hotelsByDestination(Request $request, string $slug): ViewResponse
    {
        $destination = Destination::where('slug', $slug)
            ->where('status', true)
            ->firstOrFail();

        // Task 4: server-side cards (visible in the HTML for search engines), real filters and sorting.
        $listing = new \Modules\TourBooking\App\Services\DestinationListing($destination);
        $result = $listing->paginate($request);
        $seo = $listing->seo($result['all']);

        return view('tourbooking::front.destination-hotels', [
            'destination' => $destination,
            'listing' => $listing,
            'services' => $result['items'],
            'filters' => $result['filters'],
            'filtersActive' => $result['active'],
            'totalCount' => $result['all']->count(),
            'allServices' => $result['all'],
            'seo' => $seo,
            'faqItems' => method_exists($destination, 'faqItems') ? $destination->faqItems() : [],
            'sorts' => \Modules\TourBooking\App\Services\DestinationListing::sortsFor($destination),
            'facetLinks' => (function () use ($listing, $destination, $result) {
                try {
                    $facets = new \Modules\TourBooking\App\Services\DestinationFacets($listing, $destination);

                    return $facets->available($result['all'])->map(fn ($f) => $f + ['url' => $facets->url($f['slug'])]);
                } catch (\Throwable $e) {
                    report($e);

                    return collect();
                }
            })(),
        ]);
    }

    /**
     * SEO landing «resort × facet»: /hotels/{slug}/{facet} (treatment direction, stars, «с детьми», «с бассейном»).
     * Unknown or too small facets → 301 to the resort page.
     */
    public function hotelsByDestinationFacet(Request $request, string $slug, string $facet): ViewResponse|\Illuminate\Http\RedirectResponse
    {
        $destination = Destination::where('slug', $slug)
            ->where('status', true)
            ->firstOrFail();

        $listing = new \Modules\TourBooking\App\Services\DestinationListing($destination);
        $facets = new \Modules\TourBooking\App\Services\DestinationFacets($listing, $destination);
        $all = $listing->all();
        $current = $facets->find($facet, $all);
        if ($current === null) {
            return redirect(localize_front_url('/hotels/' . $destination->slug), 301);
        }

        $result = $listing->paginate($request, $facets->matcher($current), $all);
        $texts = $facets->texts($current, $result['all']);

        $this->applySeo(\Modules\TourBooking\App\Services\DestinationFacets::pageKey($destination, $facet), [
            'title' => $texts['title'],
            'description' => $texts['description'],
            'image' => $destination->hero_image ?: $destination->image,
        ]);

        return view('tourbooking::front.destination-hotels', [
            'destination' => $destination,
            'listing' => $listing,
            'services' => $result['items'],
            'filters' => $result['filters'],
            'filtersActive' => $result['active'],
            'totalCount' => $result['all']->count(),
            'allServices' => $all,
            'seo' => ['title' => $texts['title'], 'description' => $texts['description'], 'h1' => $texts['h1']],
            'faqItems' => $texts['faq'],
            'sorts' => \Modules\TourBooking\App\Services\DestinationListing::sortsFor($destination),
            'facet' => $current,
            'facetTexts' => $texts,
            'facetLinks' => $facets->available($all)->map(fn ($f) => $f + ['url' => $facets->url($f['slug'])]),
            'facetIds' => $result['all']->pluck('id')->map(fn ($i) => (int) $i)->all(),
        ]);
    }

    /**
     * Display service types.
     */
    public function serviceTypes(): ViewResponse
    {
        $serviceTypes = ServiceType::where('status', true)
            ->withCount('services')
            ->get();

        return view('tourbooking::front.service-types', compact('serviceTypes'));
    }

    /**
     * Display a specific service type with its services.
     */
    public function serviceTypeDetail(string $slug): ViewResponse
    {
        $serviceType = ServiceType::where('slug', $slug)
            ->where('status', true)
            ->firstOrFail();

        $services = Service::where('service_type_id', $serviceType->id)
            ->where('status', true)
            ->with(['thumbnail', 'reviews', 'translation'])
            ->latest()
            ->paginate(12);

        return view('tourbooking::front.service-type-detail', compact('serviceType', 'services'));
    }

    /**
     * Store a new review for a service.
     */
    public function storeReview(Request $request)
    {

        if (!Auth::check()) {
            return response()->json(
                [
                    'success' => false,
                    'message' => 'You must be logged in to submit a review.',
                ]
            );
        }

        $existingBooking = Booking::where('service_id', $request->service_id)
            ->where('user_id', Auth::id())
            ->where('booking_status', 'confirmed')
            ->first();

        if (!$existingBooking) {
            return response()->json(
                [
                    'success' => false,
                    'message' => 'You must have a completed booking to submit a review.',
                ]
            );
        }

        if (Review::where('service_id', $request->service_id)->where('user_id', Auth::id())->exists()) {
            return response()->json(
                [
                    'success' => false,
                    'message' => 'You have already submitted a review for this service.',
                ]
            );
        }

        if (count($request->ratings) != 5) {
            return response()->json(
                [
                    'success' => false,
                    'message' => 'You must rate all categories.',
                ]
            );
        }

        $request->validate([
            'message' => 'required|string',
            'ratings' => 'required|array',
            'ratings.*.category' => 'required|string',
            'ratings.*.rating' => 'required|numeric|min:0|max:5'
        ]);

        $allRating = 0.0;
        foreach ($request->ratings as $rating) {
            $allRating += $rating['rating'];
        }

        Review::create([
            'service_id' => $request->service_id,
            'user_id' => Auth::id(),
            'booking_id' => null,
            'review' => $request->message,
            'rating' => $allRating / 5,
            'rating_attributes' => $request->ratings,
            'status' => false,
        ]);

        return response()->json(
            [
                'success' => true,
                'message' => 'Your review has been submitted and is pending approval.',
            ]
        );
    }
}