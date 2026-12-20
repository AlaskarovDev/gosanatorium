<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\GeorgiaHub;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Admin «Страница Грузии»: texts, resort one-liners, FAQ and lead form heading of /hotels/gruziya. */
final class GeorgiaHubController extends Controller
{
    public function edit(): View
    {
        return view('admin.georgia-hub.edit', ['hub' => GeorgiaHub::get()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'h1' => 'required|string|max:200',
            'subtitle' => 'required|string|max:300',
            'intro' => 'nullable|string|max:20000',
            'travel' => 'nullable|string|max:20000',
            'text_title' => 'required|string|max:200',
            'text' => 'nullable|string|max:50000',
            'profiles' => 'array',
            'profiles.*' => 'nullable|string|max:200',
            'faq' => 'array|max:20',
            'faq.*.q' => 'nullable|string|max:300',
            'faq.*.a' => 'nullable|string|max:3000',
            'lead_title' => 'required|string|max:200',
            'lead_sub' => 'nullable|string|max:500',
        ]);

        GeorgiaHub::save($request->only(['h1', 'subtitle', 'intro', 'travel', 'text_title', 'text', 'profiles', 'faq', 'lead_title', 'lead_sub']));

        return redirect()->route('admin.georgia-hub.edit')
            ->with(['message' => __('translate.Updated successfully'), 'alert-type' => 'success']);
    }
}
