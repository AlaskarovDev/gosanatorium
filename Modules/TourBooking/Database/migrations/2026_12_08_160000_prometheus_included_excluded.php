<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Prometheus Tskaltubo: «Что включено» block.
 * Included = only what the treatment package price covers.
 * Paid extras (procedures with GEL prices, other services) move to «Не включено»,
 * so they no longer show with a green check mark.
 * Previous values are saved to storage/app/backups before the update.
 */
return new class extends Migration
{
    private const SLUG = 'prometheus-tskaltubo-sanatoriy-2026';

    private function included(): array
    {
        return [
            '<strong>✅ Входит в стоимость лечебного пакета</strong>',
            '<strong>Минимальный срок — 7 ночей, рекомендуемый курс — 14 дней</strong>',
            '<strong>Проживание и питание:</strong>',
            '✔ Проживание в номере выбранной категории',
            '✔ 3-разовое питание (шведский стол) — завтрак, обед, ужин',
            '✔ Диетическое питание по назначению врача',
            '✔ В номере: кондиционер и отопление, телевизор, холодильник, чайник с чаем и кофе, фен, полотенца',
            '✔ Ежедневная уборка номера',
            '<strong>Лечение — каждый день курса:</strong>',
            '✔ Консультация врача и индивидуальный план процедур',
            '✔ Радоново-минеральная ванна в бальнеолечебнице (по назначению врача)',
            '✔ Классический лечебный массаж — 10 мин',
            '✔ Сухой гидромассаж — 5–7 мин',
            '✔ Одна физиотерапевтическая процедура (электролечение или другая аппаратная методика)',
            '✔ Скидка 10% на дополнительные процедуры, назначенные врачом',
            '<strong>Пакет для органов дыхания (отдельный вариант):</strong>',
            '✔ Радоново-минеральная ванна и сухой гидромассаж',
            '✔ Спелеотерапия в пещере (трансфер до пещеры входит)',
            '✔ Кислородная ингаляция',
            '<strong>Инфраструктура:</strong>',
            '✔ Крытый термальный бассейн',
            '✔ Открытый термальный бассейн',
            '✔ Wi-Fi — бесплатно',
            '✔ Охраняемая парковка — бесплатно',
        ];
    }

    private function excluded(): array
    {
        return [
            '<strong>💳 За дополнительную плату (оплата на месте, в лари)</strong>',
            '<strong>Скидка 10% от этих цен для гостей лечебного пакета. Цены 2026 года, могут меняться.</strong>',
            '<strong>Ванны, души, вытяжение:</strong>',
            'Минеральная ванна (20 мин) — 12 GEL',
            'Углекислая ванна (20 мин) — 15 GEL',
            'Подводный душ-массаж (45 мин) — 15 GEL',
            'Подводное горизонтальное вытяжение позвоночника, 1 зона (50 мин) — 25 GEL',
            'Подводное комплексное вытяжение (50 мин) — 30 GEL',
            'Растяжки под водой (50 мин) — 25 GEL',
            'Растяжки под водой, комплекс (50 мин) — 40 GEL',
            'Циркулярный душ (15 мин) — 8 GEL',
            'Восходящий душ (15 мин) — 8 GEL',
            'Душ Шарко (15 мин) — 15 GEL',
            'Гидроколонотерапия (30 мин) — 85 GEL',
            'Гинекологическое орошение (15 мин) — 8 GEL',
            '<strong>ЛФК:</strong>',
            'ЛФК в воде, группа (30 мин) — 12 GEL',
            'ЛФК в воде, индивидуально (30 мин) — 15 GEL',
            'ЛФК в зале самостоятельно (40 мин) — 10 GEL',
            'ЛФК в зале с методистом (40 мин) — 15 GEL',
            'Терренкур (30 мин) — 5 GEL',
            '<strong>Физиотерапия (сверх одной процедуры в пакете):</strong>',
            'УВЧ (10 мин) — 10 GEL',
            'Электрофорез (20 мин) — 10 GEL',
            'Электрофорез с карипазимом (20 мин) — 17 GEL',
            'Амплипульстерапия (20 мин) — 10 GEL',
            'Ультразвук, фонофорез (20 мин) — 13 GEL',
            'Магнитотерапия (25 мин) — 10 GEL',
            'Ингаляция (20 мин) — 10 GEL',
            'Кварц (5 мин) — 10 GEL',
            'Парафинотерапия (20 мин) — 10 GEL',
            'Дарсонвализация (20 мин) — 10 GEL',
            '<strong>Массаж (сверх 10 минут в пакете):</strong>',
            'Общий массаж (30 мин) — 32 GEL',
            'Шейно-воротниковая зона (10 мин) — 8 GEL',
            'Пояснично-крестцовая зона (10 мин) — 8 GEL',
            'Верхние конечности (15 мин) — 16 GEL',
            'Нижние конечности (15 мин) — 16 GEL',
            'Живот (10 мин) — 8 GEL',
            'Точечный массаж спины (15 мин) — 16 GEL',
            'Комплексное лечение сколиоза: массаж + упражнения (35 мин) — 25 GEL',
            '<strong>Грязевые аппликации (15 мин, общая — 20 мин):</strong>',
            'Общая аппликация — 40 GEL',
            'Позвоночник — 12 GEL',
            'Коленные, плечевые или локтевые суставы — 8 GEL',
            'Поясничный отдел — 8 GEL',
            'Воротниковая зона — 8 GEL',
            '«Брюки» — 20 GEL',
            '«Трусы» (тазовая зона) — 15 GEL',
            '«Перчатки» — 8 GEL, длинные «перчатки» — 15 GEL',
            '«Носки» — 8 GEL, высокие «носки» до колен — 15 GEL',
            '<strong>Прочее:</strong>',
            'Трансфер из аэропорта Кутаиси, Батуми или Тбилиси — цену подтвердим при бронировании',
            'Медицинская страховка на поездку (обязательна для въезда в Грузию)',
            'Экскурсии (пещера Прометея, Кутаиси, Гелати, каньоны Мартвили и Окаце)',
            'Прачечная и глажение одежды',
            'Прокат велосипедов',
        ];
    }

    public function up(): void
    {
        if (!Schema::hasTable('services')) {
            return;
        }
        $id = DB::table('services')->where('slug', self::SLUG)->value('id');
        if (!$id) {
            return;
        }

        $backup = [
            'service' => DB::table('services')->where('id', $id)->first(['id', 'included', 'excluded']),
            'translations' => Schema::hasTable('service_translations')
                ? DB::table('service_translations')->where('service_id', $id)->get(['id', 'locale', 'included', 'excluded'])
                : [],
        ];
        $dir = storage_path('app/backups');
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($dir . '/prometheus_included_' . date('Ymd_His') . '.json',
            json_encode($backup, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        $data = [
            'included' => json_encode($this->included(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'excluded' => json_encode($this->excluded(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ];

        DB::table('services')->where('id', $id)->update($data);
        if (Schema::hasTable('service_translations')) {
            DB::table('service_translations')->where('service_id', $id)->update($data);
        }
    }

    public function down(): void
    {
        // Content update; previous values are in storage/app/backups/prometheus_included_*.json.
    }
};
