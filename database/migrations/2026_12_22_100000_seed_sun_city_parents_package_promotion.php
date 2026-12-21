<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Sun City Hotel & Spa Naftalan — «Родительский пакет» (05.01–28.02.2027).
 * valid_from is left empty on purpose: the promotion is shown right away so guests can book in advance;
 * the period is stated in the title and text.
 */
return new class extends Migration
{
    private const SLUG = 'sun-city-roditelskiy-paket-180-azn';

    public function up(): void
    {
        if (! Schema::hasTable('akcii') || DB::table('akcii')->where('slug', self::SLUG)->exists()) {
            return;
        }

        $desc = "С 5 января по 28 февраля 2027 года в Sun City Hotel & Spa Naftalan действует «Родительский пакет»: "
            . "180 AZN за ночь для двух человек в стандартном номере (Standard Room). "
            . "Для супружеских пар, двух женщин или двух мужчин, проживающих вместе. "
            . "При одноместном размещении и в других категориях номеров акция не действует.";

        $exam = [
            ['Осмотр врача', 1, 2], ['Гинеколог', 1, 1], ['Уролог', 1, 1], ['Косметолог', 1, 1],
            ['Дерматолог', 1, 1], ['Терапевт', 1, 1], ['Кардиолог', 1, 1], ['ЭКГ', 1, 1],
            ['УЗИ (брюшная полость)', 1, 1], ['Общий анализ крови', 1, 1], ['АЛТ, АСТ, Креатин', 1, 1],
            ['Сахар в крови', 1, 1], ['Общий анализ мочи', 1, 1], ['Анализ мочи по Нечипоренко', 1, 1],
        ];
        $treat = [
            ['Нафталановые ванны', 5, 8], ['Физиопроцедуры', 24, 36], ['Фито ванна', 1, 2], ['Массаж', 2, 2],
            ['Парафин', 3, 4], ['Лечебная физкультура', 6, 9], ['Соляная комната (в подарок)', 2, 3],
        ];
        $table = function (string $head, array $rows): string {
            $html = '<table class="table table-sm table-bordered"><thead><tr><th>' . e($head) . '</th><th>7 дней</th><th>10 дней</th></tr></thead><tbody>';
            foreach ($rows as [$name, $d7, $d10]) {
                $html .= '<tr><td>' . e($name) . '</td><td>' . $d7 . '</td><td>' . $d10 . '</td></tr>';
            }

            return $html . '</tbody></table>';
        };

        $content = '<p><strong>«Родительский пакет» в Sun City Hotel & Spa Naftalan — 180 AZN за ночь для двух человек.</strong> '
            . 'Акция действует с 5 января по 28 февраля 2027 года.</p>'
            . '<h3>Условия акции</h3><ul>'
            . '<li>180 AZN — стоимость одной ночи проживания для двух человек в стандартном номере (Standard Room).</li>'
            . '<li>Акция распространяется исключительно на размещение двух человек.</li>'
            . '<li>Предложение для супружеских пар, двух женщин или двух мужчин, проживающих вместе.</li>'
            . '<li>При одноместном размещении акция не действует.</li>'
            . '<li>Другие категории номеров в акцию не входят.</li>'
            . '</ul>'
            . '<h3>Программа обследований</h3>' . $table('Обследование', $exam)
            . '<h3>Программа лечения</h3>' . $table('Процедура', $treat)
            . '<p>Все процедуры в пакете выполняются только по назначению врача-лечебника или врачей соответствующих специальностей.</p>'
            . '<p>Более 3 процедур в день выполняются только по назначению врача-лечебника или врачей соответствующих специальностей и являются платными.</p>';

        $serviceId = null;
        if (Schema::hasTable('services')) {
            foreach (['sun-city', 'suncity', 'sun city'] as $k) {
                $serviceId = DB::table('services')->where('slug', 'like', '%' . $k . '%')->value('id');
                if (! $serviceId && Schema::hasTable('service_translations')) {
                    $serviceId = DB::table('service_translations')->where('title', 'like', '%' . $k . '%')->value('service_id');
                }
                if ($serviceId) {
                    break;
                }
            }
        }

        $now = now();
        DB::table('akcii')->insert([
            'title' => 'Sun City — «Родительский пакет»: 180 AZN за ночь для двоих',
            'slug' => self::SLUG,
            'description' => $desc,
            'content' => $content,
            'discount_percent' => null,
            'badge_text' => '180 AZN / ночь',
            'valid_from' => null,
            'valid_until' => '2027-02-28',
            'sanatorium_name' => 'Sun City Naftalan (Sun City Hotel and Spa Naftalan)',
            'service_id' => $serviceId,
            'is_hot' => false,
            'is_active' => true,
            'sort_order' => 105,
            'lang' => 'ru',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        DB::table('akcii')->where('slug', self::SLUG)->delete();
    }
};
