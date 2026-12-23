<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

/**
 * «Лечебная база»: procedures that show the empty spa icon get a photo matching their name.
 *
 * Only items whose image is empty or whose file is gone are touched; items with a working photo are left as they are.
 * Photo source: the same procedure's photo already used on another sanatorium page, otherwise the bundled
 * photo in public/frontend/assets/img/treatments (Pixabay licence). The file is copied into uploads
 * (deleting an item in the admin deletes its file, so files are never shared between items).
 *
 * down() clears only the images this migration set.
 */
return new class extends Migration
{
    private const DIR = 'uploads/services/treatments';
    private const PREFIX = 'treatment-photo-261223-';
    private const BUNDLED = 'frontend/assets/img/treatments';

    /** normalized title => bundled photo */
    private const PHOTOS = [
        'питьевое лечение минеральной водой' => 'pitevoe-lechenie.jpg',
        'питьевое лечение' => 'pitevoe-lechenie.jpg',
        'гидротерапия' => 'gidroterapiya.jpg',
        'электротерапия' => 'elektroterapiya.jpg',
        'душ виши' => 'dush-vishi.jpg',
        'промывание желудка' => 'promyvanie-zheludka.jpg',
        'тюбаж' => 'tyubazh.jpg',
        'молочная ванна с лимоном' => 'molochnaya-vanna.jpg',
        'молочная ванна' => 'molochnaya-vanna.jpg',
        'сухой гидромассаж' => 'suhoy-gidromassazh.jpg',
        'дыхательная гимнастика' => 'dyhatelnaya-gimnastika.jpg',
    ];

    private function norm(?string $s): string
    {
        $s = mb_strtolower(trim((string) $s));
        $s = str_replace(['ё', '«', '»', '"'], ['е', '', '', ''], $s);
        $s = preg_replace('/^физиотерапия\s*[-–—]\s*/u', '', $s);

        return trim((string) preg_replace('/\s+/u', ' ', $s));
    }

    private function hasFile(?string $path): bool
    {
        return $path !== null && trim($path) !== '' && File::exists(public_path($path));
    }

    /** Photo of the same procedure on another page (exact name), or the bundled photo. */
    private function source(string $title, array $byTitle): ?string
    {
        $n = $this->norm($title);
        if (isset($byTitle[$n])) {
            return public_path($byTitle[$n]);
        }
        if (isset(self::PHOTOS[$n]) && File::exists(public_path(self::BUNDLED . '/' . self::PHOTOS[$n]))) {
            return public_path(self::BUNDLED . '/' . self::PHOTOS[$n]);
        }

        return null;
    }

    public function up(): void
    {
        if (!Schema::hasTable('service_treatment_items')) {
            return;
        }
        $rows = DB::table('service_treatment_items')->orderBy('id')->get(['id', 'title', 'image']);

        $byTitle = [];
        foreach ($rows as $row) {
            if ($this->hasFile($row->image)) {
                $byTitle[$this->norm($row->title)] ??= $row->image;
            }
        }

        File::ensureDirectoryExists(public_path(self::DIR));
        foreach ($rows as $row) {
            if ($this->hasFile($row->image)) {
                continue;
            }
            $src = $this->source((string) $row->title, $byTitle);
            if ($src === null) {
                continue;
            }
            $ext = strtolower(pathinfo($src, PATHINFO_EXTENSION)) ?: 'jpg';
            $new = self::DIR . '/' . self::PREFIX . $row->id . '.' . $ext;
            try {
                File::copy($src, public_path($new));
            } catch (\Throwable $e) {
                continue;
            }
            DB::table('service_treatment_items')->where('id', $row->id)->update([
                'image' => $new,
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('service_treatment_items')) {
            return;
        }
        foreach (DB::table('service_treatment_items')->where('image', 'like', '%' . self::PREFIX . '%')->get(['id', 'image']) as $row) {
            File::delete(public_path($row->image));
            DB::table('service_treatment_items')->where('id', $row->id)->update(['image' => null]);
        }
    }
};
