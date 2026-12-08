<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Content fixes (no SEO fields touched):
 * - Prometheus (Tskaltubo): radon baths are taken at Spring №6, a few minutes' walk from the hotel,
 *   not in the hotel building. Blog post title, intro paragraph and card text; catalog page description.
 * - Bilgya blog post: the title promised guest reviews that the post does not have.
 * Only exact old phrases are replaced, so other admin edits stay. down() puts the old phrases back.
 */
return new class extends Migration
{
    private const PROMETEY_BLOG = 'sanatoriy-prometey-tskaltubo-tseny-lechenie-2026';
    private const PROMETEY_SERVICE = 'prometheus-tskaltubo-sanatoriy-2026';
    private const BILGYA_BLOG = 'sanatoriy-bilgya-baku-tseny-lechenie-2026';

    private const RADON = 'Радоновые ванны — в источнике №6, в нескольких минутах ходьбы от отеля.';

    /** [blog slug, column, old, new] */
    private function blogEdits(): array
    {
        return [
            [self::PROMETEY_BLOG, 'title',
                'Санаторий Прометей в Цхалтубо: радоновые ванны в здании, цены 2026 и лечебные пакеты',
                'Санаторий Прометей в Цхалтубо: радоновые ванны, цены и лечебные пакеты'],
            [self::PROMETEY_BLOG, 'description',
                '<strong>Санаторий Прометей 4★</strong> устроен иначе: бальнеоцентр находится прямо в здании, поэтому процедуры проходят без поездок и ожидания транспорта.',
                'Гостям <strong>Санатория Прометей 4★</strong> ехать не нужно. ' . self::RADON],
            [self::PROMETEY_BLOG, 'short_description',
                'собственный бальнеоцентр,',
                'радоновые ванны в источнике №6 в нескольких минутах ходьбы,'],
            [self::BILGYA_BLOG, 'title',
                'Санаторий Бильгя (Bilgeh) в Баку 2026: кардиология у Каспийского моря, цены и отзывы гостей',
                'Санаторий Бильгя (Bilgeh) в Баку: кардиология у Каспийского моря, лечение и цены'],
        ];
    }

    /** [old, new] in the catalog page description (the admin editor stores &nbsp;). */
    private function serviceEdits(): array
    {
        return [
            ['единственный&nbsp;отель Цхалтубо с собственным&nbsp;бальнеоцентром прямо в здании.',
                'отель в центре Цхалтубо. ' . self::RADON],
            ['единственный отель Цхалтубо с собственным бальнеоцентром прямо в здании.',
                'отель в центре Цхалтубо. ' . self::RADON],
        ];
    }

    public function up(): void
    {
        $this->apply(false);
    }

    public function down(): void
    {
        $this->apply(true);
    }

    private function apply(bool $reverse): void
    {
        if (Schema::hasTable('blogs') && Schema::hasTable('blog_translations')) {
            foreach ($this->blogEdits() as [$slug, $col, $old, $new]) {
                if (! Schema::hasColumn('blog_translations', $col)) {
                    continue;
                }
                [$from, $to] = $reverse ? [$new, $old] : [$old, $new];
                $blogId = DB::table('blogs')->where('slug', $slug)->value('id');
                if (! $blogId) {
                    continue;
                }
                foreach (DB::table('blog_translations')->where('blog_id', $blogId)->get(['id', $col]) as $row) {
                    $value = (string) ($row->{$col} ?? '');
                    if ($value !== '' && str_contains($value, $from)) {
                        DB::table('blog_translations')->where('id', $row->id)
                            ->update([$col => str_replace($from, $to, $value), 'updated_at' => now()]);
                    }
                }
            }
        }

        if (Schema::hasTable('services') && Schema::hasTable('service_translations')) {
            $serviceId = DB::table('services')->where('slug', self::PROMETEY_SERVICE)->value('id');
            if ($serviceId) {
                foreach (['description', 'short_description'] as $col) {
                    if (! Schema::hasColumn('service_translations', $col)) {
                        continue;
                    }
                    foreach (DB::table('service_translations')->where('service_id', $serviceId)->get(['id', $col]) as $row) {
                        $value = (string) ($row->{$col} ?? '');
                        $changed = $value;
                        foreach ($this->serviceEdits() as [$old, $new]) {
                            [$from, $to] = $reverse ? [$new, $old] : [$old, $new];
                            $changed = str_replace($from, $to, $changed);
                        }
                        if ($changed !== $value) {
                            DB::table('service_translations')->where('id', $row->id)
                                ->update([$col => $changed, 'updated_at' => now()]);
                        }
                    }
                }
            }
        }
    }
};
