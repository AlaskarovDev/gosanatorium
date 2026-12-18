<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Follow-up to 2026_12_18_160000: lists are stored as JSON with \uXXXX escapes, so the first pass
 * did not see existing Ganja transfer lines. For the 10 Naftalan sanatoriums («Что включено» / «Не включено»):
 *  - removes paid Ganja transfer lines (Nur Naftalan «Групповой трансфер из Гянджи — 20 AZN»)
 *  - removes the line added by the first pass when the list already had a free Ganja transfer line
 *  - otherwise moves it above the «За дополнительную плату» part of the list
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

    private const LINE = '✔ Трансфер из аэропорта Гянджа — бесплатно';
    private const LINE_HTML = 'Трансфер из аэропорта Гянджа — бесплатно';

    public function up(): void
    {
        if (! Schema::hasTable('services')) {
            return;
        }
        $services = DB::table('services')->whereIn('slug', self::SLUGS)->get(['id', 'included', 'excluded']);
        if ($services->isEmpty()) {
            return;
        }
        $hasTr = Schema::hasTable('service_translations');
        $ids = $services->pluck('id')->all();
        $translations = $hasTr ? DB::table('service_translations')->whereIn('service_id', $ids)
            ->get(['id', 'service_id', 'locale', 'included', 'excluded']) : collect();

        $dir = storage_path('app/backups');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($dir . '/naftalan_ganja_transfer_fix_' . date('Ymd_His') . '.json',
            json_encode(['services' => $services, 'translations' => $translations], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        foreach ($services as $s) {
            if ($u = $this->lists($s->included, $s->excluded)) {
                DB::table('services')->where('id', $s->id)->update($u);
            }
        }
        foreach ($translations as $t) {
            if ($u = $this->lists($t->included, $t->excluded)) {
                DB::table('service_translations')->where('id', $t->id)->update($u);
            }
        }
    }

    private function lists($included, $excluded): array
    {
        $out = [];
        if (is_string($included) && trim($included) !== '') {
            $new = $this->fixIncluded($included);
            if ($new !== $included) {
                $out['included'] = $new;
            }
        }
        if (is_string($excluded) && trim($excluded) !== '') {
            $new = $this->dropPaid($excluded);
            if ($new !== $excluded) {
                $out['excluded'] = $new;
            }
        }

        return $out;
    }

    private function text($item): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $item), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    private function isGanjaTransfer(string $t): bool
    {
        return (bool) preg_match('/трансфер|transfer/iu', $t) && (bool) preg_match('/гянд|ganja|gəncə|gence/iu', $t);
    }

    private function isPaid(string $t): bool
    {
        return (bool) preg_match('/\d\s*(azn|usd|\$|ман)|\$\s*\d|платн|по тарифу/iu', $t) && ! preg_match('/бесплатн/iu', $t);
    }

    private function isOurs(string $t): bool
    {
        return trim(ltrim($t, '✔ ')) === self::LINE_HTML;
    }

    private function isPaidHeader(string $t): bool
    {
        return (bool) preg_match('/^[-\s💳]*(за\s+)?дополнительн\w*\s+плат/iu', $t);
    }

    private function fixIncluded(string $value): string
    {
        $arr = json_decode($value, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($arr)) {
            $kept = [];
            $free = false;
            foreach ($arr as $item) {
                $t = $this->text($item);
                if (is_string($item) && $this->isOurs($t)) {
                    continue;
                }
                if (is_string($item) && $this->isGanjaTransfer($t) && $this->isPaid($t)) {
                    continue;
                }
                if ($this->isGanjaTransfer($t)) {
                    $free = true;
                }
                $kept[] = $item;
            }
            if (! $free) {
                $at = count($kept);
                foreach ($kept as $i => $item) {
                    if ($this->isPaidHeader($this->text($item))) {
                        $at = $i;
                        break;
                    }
                }
                array_splice($kept, $at, 0, [self::LINE]);
            }
            $new = json_encode(array_values($kept), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            return $kept === array_values($arr) ? $value : $new;
        }

        // HTML list
        $free = false;
        $html = preg_replace_callback('/<li\b[^>]*>.*?<\/li>/isu', function ($m) use (&$free) {
            $t = $this->text($m[0]);
            if ($this->isOurs($t) || ($this->isGanjaTransfer($t) && $this->isPaid($t))) {
                return '';
            }
            if ($this->isGanjaTransfer($t)) {
                $free = true;
            }

            return $m[0];
        }, $value);
        if (! $free) {
            $li = '<li>' . self::LINE_HTML . '</li>';
            $pos = stripos($html, '</ul>');
            $html = $pos !== false ? substr_replace($html, $li, $pos, 0) : $html . '<ul>' . $li . '</ul>';
        }

        return $html;
    }

    private function dropPaid(string $value): string
    {
        $arr = json_decode($value, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($arr)) {
            $kept = array_values(array_filter($arr, function ($i) {
                $t = $this->text($i);

                return ! (is_string($i) && $this->isGanjaTransfer($t) && $this->isPaid($t));
            }));

            return count($kept) === count($arr) ? $value
                : json_encode($kept, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return preg_replace_callback('/<li\b[^>]*>.*?<\/li>/isu', function ($m) {
            $t = $this->text($m[0]);

            return $this->isGanjaTransfer($t) && $this->isPaid($t) ? '' : $m[0];
        }, $value);
    }

    public function down(): void
    {
        // Content update; previous values are in storage/app/backups/naftalan_ganja_transfer_fix_*.json.
    }
};
