@php
    // «Готовые подборки»: ready-made catalog filters (idea from zabota.travel «подборки»).
    // Each card is a link to /sanatoriyi with real filters, so the list is always current.
    $gsLoc = app()->getLocale();
    $gsT = [
        'ru' => [
            'label' => 'Готовые подборки',
            'title' => 'Подберите санаторий за один клик',
            'lead' => 'Самые частые запросы наших гостей. Нажмите на подборку, и вы увидите подходящие санатории с актуальными ценами.',
            'more' => 'Смотреть',
            'all' => 'Все санатории и фильтры',
            'items' => [
                ['econom', 'fa-wallet', 'Недорогие санатории', 'Сегмент «Эконом»: лечение по доступной цене'],
                ['premium', 'fa-gem', 'Премиум-отдых', 'Лучшие номера, сервис и инфраструктура'],
                ['stars', 'fa-star', 'Санатории 5★', 'Высшая категория звёздности'],
                ['rating', 'fa-thumbs-up', 'Рейтинг 4.5+', 'Самые высокие оценки в отзывах гостей'],
                ['transfer', 'fa-shuttle-van', 'С бесплатным трансфером', 'Встреча в аэропорту уже включена'],
                ['pool', 'fa-swimming-pool', 'С бассейном', 'Крытый или открытый бассейн на территории'],
                ['georgia', 'fa-mountain', 'Санатории Грузии', 'Саирме, Боржоми, Цхалтубо: минеральные воды'],
                ['azerbaijan', 'fa-spa', 'Санатории Азербайджана', 'Нафталан, Баку и Ленкорань'],
            ],
        ],
        'az' => [
            'label' => 'Hazır seçimlər',
            'title' => 'Sanatoriyanı bir kliklə seçin',
            'lead' => 'Qonaqlarımızın ən çox axtardıqları. Seçimə toxunun, uyğun sanatoriyaları aktual qiymətlərlə görəcəksiniz.',
            'more' => 'Bax',
            'all' => 'Bütün sanatoriyalar və filtrlər',
            'items' => [
                ['econom', 'fa-wallet', 'Sərfəli sanatoriyalar', '«Ekonom» seqmenti: əlçatan qiymətə müalicə'],
                ['premium', 'fa-gem', 'Premium istirahət', 'Ən yaxşı otaqlar, xidmət və infrastruktur'],
                ['stars', 'fa-star', '5★ sanatoriyalar', 'Ən yüksək ulduz kateqoriyası'],
                ['rating', 'fa-thumbs-up', 'Reytinq 4.5+', 'Qonaq rəylərində ən yüksək qiymət'],
                ['transfer', 'fa-shuttle-van', 'Pulsuz transferlə', 'Hava limanında qarşılanma daxildir'],
                ['pool', 'fa-swimming-pool', 'Hovuzlu', 'Ərazidə qapalı və ya açıq hovuz'],
                ['georgia', 'fa-mountain', 'Gürcüstan sanatoriyaları', 'Sairme, Borjomi, Tsxaltubo: mineral sular'],
                ['azerbaijan', 'fa-spa', 'Azərbaycan sanatoriyaları', 'Naftalan, Bakı və Lənkəran'],
            ],
        ],
        'en' => [
            'label' => 'Quick picks',
            'title' => 'Find a sanatorium in one click',
            'lead' => 'The most common requests from our guests. Tap a collection to see matching sanatoriums with current prices.',
            'more' => 'View',
            'all' => 'All sanatoriums and filters',
            'items' => [
                ['econom', 'fa-wallet', 'Budget sanatoriums', 'Economy segment: treatment at an affordable price'],
                ['premium', 'fa-gem', 'Premium stays', 'The best rooms, service and facilities'],
                ['stars', 'fa-star', '5★ sanatoriums', 'The highest star category'],
                ['rating', 'fa-thumbs-up', 'Rated 4.5+', 'Top scores in guest reviews'],
                ['transfer', 'fa-shuttle-van', 'Free transfer', 'Airport pick-up already included'],
                ['pool', 'fa-swimming-pool', 'With a pool', 'Indoor or outdoor pool on site'],
                ['georgia', 'fa-mountain', 'Sanatoriums in Georgia', 'Sairme, Borjomi, Tskaltubo: mineral waters'],
                ['azerbaijan', 'fa-spa', 'Sanatoriums in Azerbaijan', 'Naftalan, Baku and Lankaran'],
            ],
        ],
    ];
    $gsT = $gsT[$gsLoc] ?? $gsT['ru'];
    $gsQuery = [
        'econom' => '/sanatoriyi?segment=econom',
        'premium' => '/sanatoriyi?segment=premium',
        'stars' => '/sanatoriyi?stars=5',
        'rating' => '/sanatoriyi?rating=4.5',
        'transfer' => '/sanatoriyi?transfer=1',
        'pool' => '/sanatoriyi?pool=1',
        'georgia' => '/hotels/gruziya',
        'azerbaijan' => '/sanatoriyi?country=' . rawurlencode('Азербайджан'),
    ];
@endphp
<section class="gscoll-section" id="section-collections" aria-labelledby="gscoll-title">
<style>
.gscoll-section{display:block;background:#fff;color:#1a2540;padding:72px 0;width:100%;font-family:'Poppins',sans-serif}
.gscoll-section *,.gscoll-section *:before,.gscoll-section *:after{box-sizing:border-box}
.gscoll-grid>li{margin:0;padding:0}
.gscoll-container{max-width:1140px;margin:0 auto;padding:0 20px}
.gscoll-label{display:block;font-size:13px;text-transform:uppercase;letter-spacing:3px;color:#1a9e87;font-weight:700;margin:0 0 12px}
.gscoll-title{font-family:'Poppins',sans-serif;font-size:34px;font-weight:800;color:#1a2540;margin:0 0 12px;line-height:1.2}
.gscoll-lead{font-size:16px;line-height:1.6;color:#64748b;margin:0 0 36px;max-width:640px}
.gscoll-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:20px;list-style:none;margin:0;padding:0}
.gscoll-card{display:flex;flex-direction:column;height:100%;background:#f5faf9;border:1px solid #dbeeea;border-radius:14px;padding:22px 20px;text-decoration:none;color:inherit;transition:transform .2s,box-shadow .2s,border-color .2s}
.gscoll-card:hover{color:inherit;transform:translateY(-3px);border-color:#1a9e87;box-shadow:0 8px 22px rgba(15,95,84,.12)}
.gscoll-card:focus-visible{outline:2px solid #0f5f54;outline-offset:2px}
.gscoll-icon{display:flex;align-items:center;justify-content:center;width:44px;height:44px;border-radius:12px;background:#0f5f54;color:#fff;font-size:18px;margin:0 0 16px;flex-shrink:0}
.gscoll-name{font-size:17px;font-weight:700;color:#1a2540;margin:0 0 6px;line-height:1.3}
.gscoll-text{font-size:14px;line-height:1.5;color:#64748b;margin:0 0 14px}
.gscoll-more{margin-top:auto;font-size:14px;font-weight:600;color:#0f5f54;display:inline-flex;align-items:center;gap:6px}
.gscoll-more i{transition:transform .2s}
.gscoll-card:hover .gscoll-more i{transform:translateX(3px)}
.gscoll-actions{margin-top:28px}
.gscoll-all{display:inline-flex;align-items:center;gap:8px;padding:13px 28px;border-radius:8px;font-weight:600;font-size:15px;text-decoration:none;background:#fff;color:#0f5f54;border:1px solid #0f5f54}
.gscoll-all:hover{color:#0f5f54;background:#e6f4f1}
@media(max-width:991px){.gscoll-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:575px){.gscoll-section{padding:52px 0}.gscoll-title{font-size:26px}.gscoll-lead{margin-bottom:24px}.gscoll-grid{grid-template-columns:1fr;gap:10px}.gscoll-card{display:grid;grid-template-columns:40px 1fr auto;column-gap:14px;align-items:center;align-content:center;padding:14px 16px}.gscoll-icon{width:40px;height:40px;font-size:16px;margin:0;grid-row:span 2}.gscoll-name{font-size:15.5px;margin:0 0 2px}.gscoll-text{font-size:13px;margin:0;grid-column:2}.gscoll-more{grid-column:3;grid-row:1/span 2;margin:0;font-size:0}.gscoll-more i{font-size:14px}.gscoll-all{display:flex;justify-content:center}}
@media (prefers-reduced-motion:reduce){.gscoll-card,.gscoll-more i{transition:none}.gscoll-card:hover{transform:none}.gscoll-card:hover .gscoll-more i{transform:none}}
</style>
  <div class="gscoll-container">
    <span class="gscoll-label">{{ $gsT['label'] }}</span>
    <h2 class="gscoll-title" id="gscoll-title">{{ $gsT['title'] }}</h2>
    <p class="gscoll-lead">{{ $gsT['lead'] }}</p>
    <ul class="gscoll-grid">
      @foreach ($gsT['items'] as [$gsKey, $gsIcon, $gsName, $gsText])
        <li>
          <a class="gscoll-card" href="{{ localize_front_url($gsQuery[$gsKey]) }}">
            <span class="gscoll-icon" aria-hidden="true"><i class="fas {{ $gsIcon }}"></i></span>
            <h3 class="gscoll-name">{{ $gsName }}</h3>
            <p class="gscoll-text">{{ $gsText }}</p>
            <span class="gscoll-more">{{ $gsT['more'] }} <i class="fas fa-arrow-right" aria-hidden="true"></i></span>
          </a>
        </li>
      @endforeach
    </ul>
    <div class="gscoll-actions">
      <a class="gscoll-all" href="{{ localize_front_url('/sanatoriyi') }}">{{ $gsT['all'] }} <i class="fas fa-arrow-right" aria-hidden="true"></i></a>
    </div>
  </div>
</section>
