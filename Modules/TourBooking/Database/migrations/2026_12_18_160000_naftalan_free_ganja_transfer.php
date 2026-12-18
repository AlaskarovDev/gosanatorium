<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Owner request (18.12.2026): every Naftalan sanatorium shows free transfer from Ganja airport.
 *  - services.free_transfer = 1, services.transfer_info filled if empty (note on the page + catalog card)
 *  - «Что включено»: adds «Трансфер из аэропорта Гянджа — бесплатно» when no Ganja transfer line exists
 *  - «Не включено»: removes paid Ganja transfer lines (e.g. Nur Naftalan «Групповой трансфер из Гянджи — 20 AZN»)
 *  - badges: adds «🚐 Бесплатный трансфер из Гянджи» when there is no transfer badge
 * Previous values are saved to storage/app/backups before the update.
 */
return new class extends Migration
{
    private const SLUGS = [
        'chinar-hotel-spa-naftalan-2026',
        'garabagh-resort-spa-naftalan-2026',
        'gashalti-health-hotel-naftalan-2026',
        'gold-naftalan-hotel-spa-2026',
        'karvan-hotel-naftalan-2026',
        'nafta-sanatoriy-naftalan-2026',
        'naftalan-central-wellness-resort-2026',
        'nur-naftalan-sanatoriy-2026',
        'park-naftalan-sanatoriy-2026',
        'sun-city-hotel-spa-naftalan-lechenie-2026',
    ];

    private const INFO = 'из аэропорта Гянджа (GNJ) до санатория — бесплатно';
    private const LINE = '✔ Трансфер из аэропорта Гянджа — бесплатно';
    private const BADGE = '🚐 Бесплатный трансфер из Гянджи';

    public function up(): void
    {
        if (! Schema::hasTable('services')) {
            return;
        }
        $services = DB::table('services')->whereIn('slug', self::SLUGS)->get();
        if ($services->isEmpty()) {
            return;
        }
        $hasTr = Schema::hasTable('service_translations');
        $ids = $services->pluck('id')->all();

        $dir = storage_path('app/backups');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($dir . '/naftalan_ganja_transfer_' . date('Ymd_His') . '.json', json_encode([
            'services' => $services,
            'translations' => $hasTr ? DB::table('service_translations')->whereIn('service_id', $ids)
                ->get(['id', 'service_id', 'locale', 'included', 'excluded']) : [],
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        foreach ($services as $s) {
            $update = [];
            if (Schema::hasColumn('services', 'free_transfer')) {
                $update['free_transfer'] = 1;
            }
            if (Schema::hasColumn('services', 'transfer_info') && trim((string) $s->transfer_info) === '') {
                $update['transfer_info'] = self::INFO;
            }
            if (Schema::hasColumn('services', 'badges')) {
                $badges = json_decode($s->badges ?? '[]', true);
                $badges = is_array($badges) ? $badges : [];
                $text = implode(' | ', array_map(fn ($b) => is_array($b) ? ($b['text'] ?? '') : (string) $b, $badges));
                if (! preg_match('/трансфер|transfer/iu', $text)) {
                    $badges[] = ['text' => self::BADGE, 'color' => ''];
                    $update['badges'] = json_encode($badges, JSON_UNESCAPED_UNICODE);
                }
            }
            $update += $this->lists($s->included, $s->excluded);
            if ($update) {
                DB::table('services')->where('id', $s->id)->update($update);
            }

            if ($hasTr) {
                foreach (DB::table('service_translations')->where('service_id', $s->id)->get() as $t) {
                    $tu = $this->lists($t->included, $t->excluded);
                    if ($tu) {
                        DB::table('service_translations')->where('id', $t->id)->update($tu);
                    }
                }
            }
        }
    }

    /** Changed included/excluded values only. */
    private function lists($included, $excluded): array
    {
        $out = [];
        if ($included !== null && trim((string) $included) !== '') {
            $new = $this->addIncluded((string) $included);
            if ($new !== $included) {
                $out['included'] = $new;
            }
        }
        if ($excluded !== null && trim((string) $excluded) !== '') {
            $new = $this->dropPaidGanja((string) $excluded);
            if ($new !== $excluded) {
                $out['excluded'] = $new;
            }
        }

        return $out;
    }

    private function isGanjaTransfer(string $s): bool
    {
        return (bool) preg_match('/трансфер|transfer/iu', $s) && (bool) preg_match('/гянд|ganja|gəncə|gence/iu', $s);
    }

    private function addIncluded(string $value): string
    {
        foreach (preg_split('/<\/li>|<br\s*\/?>|<\/p>|\R|\\\\n|","/iu', $value) as $part) {
            if ($this->isGanjaTransfer(html_entity_decode(strip_tags($part)))) {
                return $value;
            }
        }
        $arr = json_decode($value, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($arr)) {
            $arr[] = self::LINE;

            return json_encode(array_values($arr), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        $li = '<li>' . ltrim(self::LINE, '✔ ') . '</li>';
        $pos = strripos($value, '</ul>');

        return $pos !== false ? substr_replace($value, $li, $pos, 0) : $value . '<ul>' . $li . '</ul>';
    }

    private function dropPaidGanja(string $value): string
    {
        $arr = json_decode($value, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($arr)) {
            $kept = array_values(array_filter($arr, fn ($i) => ! (is_string($i) && $this->isGanjaTransfer(strip_tags($i)))));

            return count($kept) === count($arr) ? $value
                : json_encode($kept, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return preg_replace_callback('/<li\b[^>]*>.*?<\/li>/isu',
            fn ($m) => $this->isGanjaTransfer(strip_tags($m[0])) ? '' : $m[0], $value);
    }

    public function down(): void
    {
        // Content update; previous values are in storage/app/backups/naftalan_ganja_transfer_*.json.
    }
};
