<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Modules\TourBooking\App\Models\TransferRoute;

class TransferInquiryController extends Controller
{
    // Old fixed options; kept so a form opened before the update can still be sent.
    private const ROUTES = [
        'airport_naftalan' => 'Аэропорт Гейдар Алиев → Нафталан (49 ₼)',
        'airport_lankaran' => 'Аэропорт Гейдар Алиев → Ленкорань (49 ₼)',
        'airport_baku' => 'Аэропорт Гейдар Алиев → Баку (15 ₼)',
        'ganja_naftalan' => 'Аэропорт Гянджа → Нафталан (по запросу)',
    ];

    public function send(Request $request)
    {
        $routes = $this->routes();

        $data = $request->validate([
            'route' => 'required|in:' . implode(',', array_keys($routes)),
            'date' => 'required|date|after_or_equal:today',
            'transfer_time' => 'nullable|date_format:H:i',
            'flight_number' => 'nullable|string|max:50',
            'full_name' => 'required|string|max:255',
            'phone' => 'required|string|max:50',
            'email' => 'nullable|email|max:255',
            'special_requests' => 'nullable|string|max:1000',
            'passengers' => 'nullable|in:1,2,3,4,5,6,7+',
        ]);

        $body = "НОВАЯ ЗАЯВКА НА ТРАНСФЕР\n\n";
        $body .= 'Маршрут: ' . $routes[$data['route']] . "\n";
        $body .= 'Дата: ' . $data['date'] . "\n";
        $body .= 'Время прилёта: ' . ($data['transfer_time'] ?? '-') . "\n";
        $body .= 'Номер рейса: ' . ($data['flight_number'] ?? '-') . "\n";
        $body .= 'Пассажиров: ' . ($data['passengers'] ?? '-') . "\n";
        $body .= 'Имя: ' . $data['full_name'] . "\n";
        $body .= 'Телефон: ' . $data['phone'] . "\n";
        $body .= 'Email: ' . ($data['email'] ?? '-') . "\n";
        $body .= 'Пожелания: ' . ($data['special_requests'] ?? '-') . "\n";

        try {
            $toEmail = config('mail.from.address');
            Mail::raw($body, function ($mail) use ($toEmail, $data) {
                $mail->to($toEmail)
                    ->subject('Заявка на трансфер — ' . $data['full_name'])
                    ->replyTo($data['email'] ?? $toEmail, $data['full_name']);
            });
        } catch (\Exception $e) {
            Log::error('Transfer inquiry error: ' . $e->getMessage());
            return back()->withInput()->with('transfer_error', 'Не удалось отправить заявку. Попробуйте ещё раз или позвоните нам.');
        }

        return redirect(url()->previous() . '#transferBook')
            ->with('transfer_success', 'Спасибо! Ваша заявка принята, мы свяжемся с вами в течение 15 минут.');
    }

    /**
     * Route options the form may send: active routes from Admin → Трансферы ("r{id}", price in USD per car)
     * plus the old fixed keys.
     *
     * @return array<string, string>
     */
    private function routes(): array
    {
        $routes = [];

        if (Schema::hasTable('transfer_routes')) {
            foreach (TransferRoute::where('status', true)->orderBy('display_order')->orderBy('id')->get() as $r) {
                $price = (float) $r->base_price > 0 ? '$' . rtrim(rtrim(number_format((float) $r->base_price, 2, '.', ''), '0'), '.') : 'по запросу';
                $routes['r' . $r->id] = $r->from_location . ' → ' . $r->to_location . ' (' . $price . ')';
            }
        }

        return $routes + self::ROUTES;
    }
}
