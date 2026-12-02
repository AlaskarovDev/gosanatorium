<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Borjomi Palace & Spa — the 2027 price table in the description shows full board (F/B + treatment) only:
 * the «Завтрак» (B/B) columns and the breakfast prices of the extra bed are removed.
 * Only the part from «Цена за номер за ночь…» to the extra-bed list is replaced; the heading and the rest stay.
 * The old HTML is saved to storage/app/backups/.
 */
return new class extends Migration
{
    private const PRICES = [
        ['Одноместный Эконом',            90, 110],
        ['Одноместный Стандарт',          105, 125],
        ['Двухместный Эконом',            165, 185],
        ['Двухместный Стандарт',          170, 210],
        ['Двухместный с балконом',        180, 220],
        ['Двухместный Улучшенный',        190, 230],
        ['Трехместный',                   220, 260],
        ['Семейный',                      190, 230],
        ['Люкс / Представительский Люкс', 230, 270],
        ['Люкс «Романова»',               240, 280],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('services') || ! Schema::hasTable('service_translations')) {
            return;
        }
        $ids = DB::table('services')->where('slug', 'like', '%borjomi-palace%')->where('slug', 'not like', '%skidka%')->pluck('id');
        foreach (DB::table('service_translations')->whereIn('service_id', $ids)->get(['id', 'locale', 'description']) as $tr) {
            $html = (string) $tr->description;
            $heading = strpos($html, 'Цены 2027 — Borjomi Palace');
            if ($heading === false) {
                continue;
            }
            $start = strpos($html, '<p>Цена за номер за ночь', $heading);
            $table = $start === false ? false : strpos($html, '</table>', $start);
            if ($start === false || $start - $heading > 400 || $table === false
                || ! str_contains(substr($html, $start, $table - $start), 'Завтрак')) {
                continue;
            }
            $end = $table + strlen('</table>');
            if (substr($html, $end, 6) === '</div>') {
                $end += 6;
            }
            // The extra-bed list right after the table carries breakfast prices too.
            $ul = strpos($html, '<ul>', $end);
            if ($ul !== false && $ul - $end < 300 && str_contains(substr($html, $end, $ul - $end), 'Дополнительная кровать')) {
                $ulEnd = strpos($html, '</ul>', $ul);
                if ($ulEnd !== false) {
                    $end = $ulEnd + strlen('</ul>');
                }
            }
            Storage::disk('local')->put('backups/borjomi-palace-description-' . $tr->locale . '-' . date('Ymd-His') . '-before-no-bb.html', $html);
            DB::table('service_translations')->where('id', $tr->id)
                ->update(['description' => substr($html, 0, $start) . self::bodyHtml() . substr($html, $end)]);
        }
    }

    public function down(): void
    {
        // The previous HTML is in storage/app/backups/.
    }

    public static function bodyHtml(): string
    {
        $td = 'style="text-align:center;padding:6px 10px;white-space:nowrap"';
        $tl = 'style="text-align:left;padding:6px 10px"';
        $h = '<p>Цена за номер за ночь, минимум 7 ночей. Полный пансион (F/B) с лечебным пакетом в подарок. НДС включён.</p>'
            . '<div style="overflow-x:auto"><table class="gs-price-table" style="width:100%;border-collapse:collapse">'
            . '<tr><th ' . $tl . '>Категория номера</th>'
            . '<th ' . $td . '>Низкий сезон<br><small>5 янв – 31 мая, 1 окт – 25 дек 2027</small></th>'
            . '<th ' . $td . '>Высокий сезон<br><small>1 июн – 30 сен 2027</small></th></tr>';
        foreach (self::PRICES as [$name, $low, $high]) {
            $h .= '<tr><td ' . $tl . '>' . e($name) . '</td><td ' . $td . '>$' . $low . '</td><td ' . $td . '>$' . $high . '</td></tr>';
        }

        return $h . '</table></div>'
            . '<p><strong>Дополнительная кровать (за ночь, низкий / высокий сезон):</strong></p><ul>'
            . '<li>Взрослый: $50 / $60</li>'
            . '<li>Дети 6–12 лет: $25 / $30</li>'
            . '<li>Дети до 6 лет: первый ребёнок бесплатно, второй — $10 / $20</li>'
            . '<li>Обед или ужин отдельно: $20</li>'
            . '</ul>';
    }
};
