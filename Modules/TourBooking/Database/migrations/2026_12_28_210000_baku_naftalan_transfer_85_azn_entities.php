<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Follow-up to 2026_12_28_200000: texts stored with «&mdash;» entities were missed
 * («Баку &mdash; платно», «трансфер до Нафталана &mdash; 100 AZN»). Same fix, entity-aware.
 *
 * Baku → Naftalan transfer is 85 AZN (= $50) per car (client, 2026-12-28).
 * Sanatorium pages showed different numbers (Naftalan Central «100 AZN», Sun City «110 AZN»,
 * Nafta «платно»), the transfer page had $49.
 *  - transfer_routes: Heydar Aliyev airport → Нафталан base_price = 50 (USD)
 *  - the 10 Naftalan sanatoriums (services, service_translations, tour_itineraries / FAQ, extra_charges):
 *    any AZN price next to «трансфер … Баку» becomes «85 AZN (~50$)»
 *  - blog: «до Нафталана — $49» → «$50»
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

    private const PRICE = '85 AZN (~50$)';

    private array $backup = [];

    public function up(): void
    {
        if (Schema::hasTable('transfer_routes')) {
            $this->backup['transfer_routes'] = DB::table('transfer_routes')
                ->where('from_location', 'Heydar Aliyev International Airport')
                ->where('to_location', 'Нафталан')->get();
        }

        $ids = Schema::hasTable('services')
            ? DB::table('services')->whereIn('slug', self::SLUGS)->pluck('id')->all()
            : [];

        $plan = [];
        if ($ids) {
            $plan['services'] = DB::table('services')->whereIn('id', $ids)->get();
            foreach (['service_translations', 'tour_itineraries', 'extra_charges'] as $table) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, 'service_id')) {
                    $plan[$table] = DB::table($table)->whereIn('service_id', $ids)->get();
                }
            }
        }
        $blogs = [];
        foreach (['blogs', 'blog_translations'] as $table) {
            if (Schema::hasTable($table)) {
                $blogs[$table] = DB::table($table)->get();
            }
        }

        $updates = [];
        foreach ($plan as $table => $rows) {
            foreach ($rows as $row) {
                $this->collect($updates, $table, $row, fn (string $s) => $this->fixTransfer($s));
            }
        }
        // Paid extra «Трансфер из Баку» (price is in the base currency, USD) → $50
        foreach ($plan['extra_charges'] ?? [] as $row) {
            $name = (string) ($row->name ?? '');
            if (preg_match('/трансфер|transfer/iu', $name) && preg_match('/Баку|Baku|Bakı/u', $name)
                && (float) $row->price > 0 && (float) $row->price != 50.0) {
                $this->backup['extra_charges_price'][] = ['id' => $row->id, 'price' => $row->price];
                $updates[] = ['extra_charges', $row->id, ['price' => 50]];
            }
        }
        foreach ($blogs as $table => $rows) {
            foreach ($rows as $row) {
                $this->collect($updates, $table, $row, fn (string $s) => str_replace('до Нафталана — $49', 'до Нафталана — $50', $s));
            }
        }

        $dir = storage_path('app/backups');
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($dir . '/baku_naftalan_transfer_85_entities_' . date('Ymd_His') . '.json',
            json_encode($this->backup, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

        if (Schema::hasTable('transfer_routes')) {
            DB::table('transfer_routes')
                ->where('from_location', 'Heydar Aliyev International Airport')
                ->where('to_location', 'Нафталан')
                ->update(['base_price' => 50, 'updated_at' => now()]);
        }
        foreach ($updates as [$table, $id, $data]) {
            DB::table($table)->where('id', $id)->update($data);
        }
    }

    /** Applies $fn to every string column (JSON lists decoded first) and queues changed columns. */
    private function collect(array &$updates, string $table, object $row, callable $fn): void
    {
        $data = [];
        foreach ((array) $row as $col => $val) {
            if ($col === 'id' || ! is_string($val) || $val === '') {
                continue;
            }
            $new = $this->apply($val, $fn);
            if ($new !== $val) {
                $data[$col] = $new;
            }
        }
        if ($data) {
            $this->backup[$table][] = ['id' => $row->id] + array_intersect_key((array) $row, $data);
            $updates[] = [$table, $row->id, $data];
        }
    }

    private function apply(string $val, callable $fn): string
    {
        $t = ltrim($val);
        if ($t !== '' && ($t[0] === '[' || $t[0] === '{')) {
            $decoded = json_decode($val, true);
            if (is_array($decoded)) {
                $changed = false;
                array_walk_recursive($decoded, function (&$v) use ($fn, &$changed) {
                    if (is_string($v)) {
                        $n = $fn($v);
                        if ($n !== $v) {
                            $v = $n;
                            $changed = true;
                        }
                    }
                });

                return $changed ? json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $val;
            }
        }

        return $fn($val);
    }

    /** Price next to a Baku transfer mention → 85 AZN (~50$). */
    public function fixTransfer(string $s): string
    {
        $tr = '(?:[Тт]рансфер\w*|[Tt]ransfer)';
        $baku = '(?:Баку|Baku|Bakı)';
        $gap = '[^.!?<>"\n]';
        $price = '\d{2,3}\s?(?:AZN|azn|манат|manat)(?:\s?\(~?\s?\d+(?:[.,]\d+)?\s?\$\))?';

        $s = preg_replace_callback(
            '/(' . $tr . $gap . '{0,60}?' . $baku . '[^.!?<>"\n\d]{0,40}?|' . $baku . $gap . '{0,60}?' . $tr . '[^.!?<>"\n\d]{0,30}?)' . $price . '/u',
            fn ($m) => $m[1] . self::PRICE,
            $s
        );

        return preg_replace('/(' . $tr . $gap . '{0,40}?' . $baku . '\s?(?:[—–-]|&mdash;|&ndash;)\s?)платно/u', '${1}' . self::PRICE, $s);
    }

    public function down(): void
    {
        // Data fix; previous values are in storage/app/backups/baku_naftalan_transfer_85_*.json
    }
};
