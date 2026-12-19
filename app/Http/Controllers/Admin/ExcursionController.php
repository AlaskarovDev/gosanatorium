<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Excursions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/** Admin «Экскурсии»: everything shown on /ekskursii, the home block and sanatorium pages. */
final class ExcursionController extends Controller
{
    private const UPLOAD_DIR = 'uploads/excursions';

    public function index(): View
    {
        return view('admin.excursions.index', ['excursions' => Excursions::stored()]);
    }

    public function create(): View
    {
        return view('admin.excursions.form', ['slug' => null, 'ex' => Excursions::normalize(['program' => []])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $items = Excursions::stored();
        [$slug, $ex] = $this->fromRequest($request, null, $items);
        $items[$slug] = $ex;
        Excursions::save($items);

        return redirect()->route('admin.excursions.index')
            ->with(['message' => __('translate.Created successfully'), 'alert-type' => 'success']);
    }

    public function edit(string $excursion): View
    {
        $ex = Excursions::stored()[$excursion] ?? abort(404);

        return view('admin.excursions.form', ['slug' => $excursion, 'ex' => $ex]);
    }

    public function update(Request $request, string $excursion): RedirectResponse
    {
        $items = Excursions::stored();
        abort_unless(isset($items[$excursion]), 404);

        [$slug, $ex] = $this->fromRequest($request, $excursion, $items);

        // Keep the position in the list; a changed slug replaces the old key in place.
        $new = [];
        foreach ($items as $k => $v) {
            $new[$k === $excursion ? $slug : $k] = $k === $excursion ? $ex : $v;
        }
        Excursions::save($new);

        return redirect()->route('admin.excursions.index')
            ->with(['message' => __('translate.Updated successfully'), 'alert-type' => 'success']);
    }

    public function destroy(string $excursion): RedirectResponse
    {
        $items = Excursions::stored();
        abort_unless(isset($items[$excursion]), 404);
        unset($items[$excursion]);
        Excursions::save($items);

        return redirect()->route('admin.excursions.index')
            ->with(['message' => __('translate.Deleted successfully'), 'alert-type' => 'success']);
    }

    public function toggle(string $excursion): RedirectResponse
    {
        $items = Excursions::stored();
        abort_unless(isset($items[$excursion]), 404);
        $items[$excursion]['active'] = ! $items[$excursion]['active'];
        Excursions::save($items);

        return back()->with(['message' => __('translate.Updated successfully'), 'alert-type' => 'success']);
    }

    /** Moves an excursion one place up or down in the list. */
    public function move(Request $request, string $excursion): RedirectResponse
    {
        $items = Excursions::stored();
        $keys = array_keys($items);
        $i = array_search($excursion, $keys, true);
        abort_if($i === false, 404);
        $j = $request->input('dir') === 'up' ? $i - 1 : $i + 1;
        if ($j >= 0 && $j < count($keys)) {
            [$keys[$i], $keys[$j]] = [$keys[$j], $keys[$i]];
            Excursions::save(array_combine($keys, array_map(fn ($k) => $items[$k], $keys)));
        }

        return back();
    }

    /**
     * @param array<string, array<string, mixed>> $items
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function fromRequest(Request $request, ?string $current, array $items): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:200',
            'slug' => 'nullable|string|max:100',
            'country' => 'required|in:' . implode(',', array_keys(Excursions::COUNTRIES)),
            'city' => 'required|string|max:100',
            'start' => 'required|string|max:100',
            'hours' => 'required|integer|min:1|max:240',
            'price' => 'nullable|string|max:100',
            'for' => 'nullable|string|max:300',
            'tagline' => 'nullable|string|max:300',
            'lead' => 'nullable|string|max:3000',
            'highlights' => 'nullable|string|max:5000',
            'tips' => 'nullable|string|max:5000',
            'credits' => 'nullable|string|max:3000',
            'match' => 'nullable|string|max:500',
            'program' => 'nullable|array|max:40',
            'program.*.h' => 'nullable|string|max:200',
            'program.*.t' => 'nullable|string|max:3000',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'gallery_new' => 'nullable|array|max:20',
            'gallery_new.*' => 'image|mimes:jpeg,png,jpg,webp|max:5120',
            'gallery_keep' => 'nullable|array',
            'gallery_keep.*' => 'string|max:255',
        ]);

        $slug = Str::slug(trim((string) ($data['slug'] ?? '')) ?: $data['title']);
        if ($slug === '') {
            $slug = 'ekskursiya';
        }
        $base = $slug;
        for ($n = 2; isset($items[$slug]) && $slug !== $current; $n++) {
            $slug = $base . '-' . $n;
        }

        $old = $current !== null ? $items[$current] : null;
        $lines = fn (?string $v) => array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $v)), fn ($x) => $x !== ''));

        $image = $old['image'] ?? '';
        if ($request->hasFile('image')) {
            $image = $this->upload($request->file('image'), $slug);
        }

        // Existing photos stay only if still ticked; new ones are added at the end.
        $oldGallery = $old['gallery'] ?? [];
        $keep = array_values(array_intersect($oldGallery, (array) ($data['gallery_keep'] ?? [])));
        foreach ((array) $request->file('gallery_new', []) as $file) {
            $keep[] = $this->upload($file, $slug);
        }

        $ex = Excursions::normalize([
            'country' => $data['country'],
            'title' => $data['title'],
            'city' => $data['city'],
            'hours' => (int) $data['hours'],
            'start' => $data['start'],
            'for' => $data['for'] ?? '',
            'price' => $data['price'] ?? null,
            'tagline' => $data['tagline'] ?? '',
            'lead' => $data['lead'] ?? '',
            'image' => $image,
            'gallery' => $keep,
            'highlights' => $lines($data['highlights'] ?? ''),
            'program' => array_values((array) ($data['program'] ?? [])),
            'tips' => $lines($data['tips'] ?? ''),
            'credits' => $lines($data['credits'] ?? ''),
            'match' => array_map('trim', explode(',', (string) ($data['match'] ?? ''))),
            'active' => $request->boolean('active'),
        ]);

        return [$slug, $ex];
    }

    private function upload(\Illuminate\Http\UploadedFile $file, string $slug): string
    {
        $dir = public_path(self::UPLOAD_DIR);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $name = $slug . '-' . Str::lower(Str::random(8)) . '.' . strtolower($file->extension());
        $file->move($dir, $name);

        return self::UPLOAD_DIR . '/' . $name;
    }
}
