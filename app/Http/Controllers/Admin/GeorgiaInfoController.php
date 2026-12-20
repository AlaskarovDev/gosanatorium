<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\GeorgiaInfo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Modules\TourBooking\App\Models\Service;

/** Admin «Поездка в Грузию»: the info block on every Georgian page + payment methods of each Georgian sanatorium. */
final class GeorgiaInfoController extends Controller
{
    public function edit(): View
    {
        return view('admin.georgia-info.edit', [
            'info' => GeorgiaInfo::get(),
            'services' => $this->georgianServices(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'title' => 'required|string|max:200',
            'items' => 'array|max:20',
            'items.*.icon' => 'nullable|string|max:16',
            'items.*.lead' => 'nullable|string|max:200',
            'items.*.text' => 'nullable|string|max:2000',
            'price_note' => 'required|string|max:300',
            'price_note_link' => 'required|string|max:60',
            'faq_title' => 'required|string|max:100',
            'faq' => 'array|max:10',
            'faq.*.q' => 'nullable|string|max:300',
            'faq.*.items' => 'nullable|string|max:50',
            'payment' => 'array',
            'payment.*' => 'nullable|string|max:500',
        ]);

        $faq = [];
        foreach ((array) $request->input('faq', []) as $f) {
            // «1, 2» (numbers of the points above, from 1) → [0, 1]
            $nums = array_filter(array_map('intval', preg_split('/[^0-9]+/', (string) ($f['items'] ?? '')) ?: []), fn ($n) => $n > 0);
            $faq[] = ['q' => (string) ($f['q'] ?? ''), 'items' => array_values(array_map(fn ($n) => $n - 1, $nums))];
        }

        $slugs = $this->georgianServices()->pluck('slug')->all();
        $payment = GeorgiaInfo::get()['payment'];
        foreach ((array) $request->input('payment', []) as $slug => $text) {
            if (in_array($slug, $slugs, true)) {
                $payment[$slug] = (string) $text;
            }
        }

        GeorgiaInfo::save([
            'title' => $request->input('title'),
            'items' => array_values((array) $request->input('items', [])),
            'price_note' => $request->input('price_note'),
            'price_note_link' => $request->input('price_note_link'),
            'faq_title' => $request->input('faq_title'),
            'faq' => $faq,
            'payment' => $payment,
        ]);

        return redirect()->route('admin.georgia-info.edit')
            ->with(['message' => __('translate.Updated successfully'), 'alert-type' => 'success']);
    }

    /** Active sanatoriums whose resort is in Georgia. */
    private function georgianServices()
    {
        return Service::query()
            ->where('status', true)
            ->with(['destination', 'translation'])
            ->get()
            ->filter(fn ($s) => GeorgiaInfo::isGeorgianService($s))
            ->sortBy(fn ($s) => (string) ($s->translation->title ?? $s->title ?? $s->slug))
            ->values();
    }
}
