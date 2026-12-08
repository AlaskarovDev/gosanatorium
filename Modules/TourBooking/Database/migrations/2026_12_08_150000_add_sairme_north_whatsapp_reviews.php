<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Ensana Sairme North: 18 guest reviews sent to GoSanatorium via WhatsApp (request from the site owner, Telegram 08.12.2026).
 * Texts are kept as written; only obvious typos / keyboard noise were cleaned and one sentence naming another
 * booking site was removed. Guests did not give names or scores: name «Гость», rating 5 (4 where the guest
 * mentions a drawback). Idempotent: skipped when the technical guest e-mail already exists.
 */
return new class extends Migration
{
    private const SLUG = 'ensana-sairme-north-5-sanatoriy-sairme-gruziya-2026';

    private const PREFIX = 'guest-review-wa-sairme-north-';

    private function reviews(): array
    {
        return [
            [5, 'Мы приезжали в это место раньше, но набегом, на денёк — попить водички, разово взять некоторые СПА-процедуры или просто поплескаться в бассейнах с тёплой минералкой. Вот, наконец, взяли полноценный санаторный отдых с лечением под врачебным контролем. И не в последний раз! Отпуск в горном санатории Саирме с термальными источниками — это сродни путёвке в рай. Шикарная локация, красивая природа, зимой — как в снежной сказке. Уютный отель, внимательный персонал, вкуснейшая еда с разнообразным меню. Номер с видом на реку небольшой, но со всем необходимым, и с ежедневной полной уборкой. Квалифицированный персонал поликлиники и СПА-центра, всё быстро, аккуратно, деликатно. Бесплатный автобус до СПА и обратно. При поликлинике есть аптека. После санаторного лечения самочувствие великолепное, лёгкое!'],
            [5, 'Всё понравилось. Отлично с плюсом. Благодарю. Питание супер, персонал замечательный.'],
            [5, 'Минеральная вода, воздух, обращение врачей, лечение, питание.'],
            [5, 'Всё отлично!! Отлично, отлично, отлично!'],
            [4, 'Нормально, хорошо.'],
            [5, 'Прекрасная природа, отличная лечебная минеральная вода, профессиональные врачи и персонал! Очень рекомендую!'],
            [5, 'Суперское место: тихо, природа, а самое главное — лечебная вода из 4 разных источников, которую нужно употреблять после консультации. Я был там с семьёй, всем понравилось — и нам, и детям.'],
            [4, 'Очень красивое место, питание немного подводит, но красота природы всё затмевает.'],
            [5, 'Санаторий расположен в красивом ущелье. Минеральная вода 4 составов. Персонал очень обходителен с отдыхающими. Еда только местная, из натуральных продуктов. Готовят вкусно.'],
            [5, 'Мы в восторге, очень понравилось всей семье.'],
            [5, 'Отдыхали с семьёй. Наша поездка вторая. Отдых удался на славу. Курорт укомплектован грамотными, интеллигентными, вежливыми специалистами, которые отлично знают правила этики и эстетики. Отличное питание, полноценное лечение. Дети были в восторге во второй раз. Не пожалели, что вновь вернулись в этот райский уголок Республики Грузия.'],
            [4, 'Расположение отеля замечательное. Горы, река, тишина и умиротворение. Питание было вполне приличным, не сказать, что было очень вкусно, но выбрать было из чего. Персонал доброжелательный. Природа очень красивая! Вода лечебная! Рядом с отелем есть термальный бассейн под открытым небом! Бассейн супер!'],
            [5, 'Понравилось отношение, отзывчивость персонала. Чистота в номерах, порядок. Много разнообразной еды. Отдельное спасибо программисту (наверное, так называется его должность) — очень отзывчивый молодой человек, очень выручил меня со связью. Советую людям, которым без интернета никак в силу работы и т. д., покупать флешку Магти (это местная связь Грузии) — и проблем не будет. В целом всё отлично!'],
            [5, 'Шум реки и чистый горный воздух очень благоприятно влияли на сон))) Завтрак выше всех похвал, разнообразный и всё вкусное.'],
            [5, 'Само место волшебное, всё новое, чистое, воздух волшебный!'],
            [5, 'Чисто, уютно, умиротворённо.'],
            [5, 'Природа вокруг отличная, полная гармония. Кормят… ну как могут кормить в Грузии?)) На ресепшене решали все наши проблемы, относились как к родным.'],
            [5, 'Первое, чем берёт отель, — это расположение в горах. Красивейшая природа, горный воздух, река. Персонал исполнительный и приветливый. Хорошая инфраструктура. Очень вкусная грузинская кухня. Неподалёку находятся минеральные источники.'],
        ];
    }

    public function up(): void
    {
        if (!Schema::hasTable('reviews') || !Schema::hasTable('services')) {
            return;
        }

        $serviceId = DB::table('services')->where('slug', self::SLUG)->value('id')
            ?: DB::table('services')->where('slug', 'like', '%sairme-north%')->where('slug', 'not like', '%skidka%')->value('id');
        if (!$serviceId) {
            return;
        }

        $hasLanguage = Schema::hasColumn('reviews', 'language');

        foreach ($this->reviews() as $i => [$rating, $text]) {
            $email = self::PREFIX . ($i + 1) . '@gosanatorium.invalid';
            if (DB::table('users')->where('email', $email)->exists()) {
                continue;
            }

            $user = [
                'name' => 'Гость',
                'email' => $email,
                'password' => Hash::make(Str::random(40)),
                'created_at' => now(),
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('users', 'email_verified_at')) {
                $user['email_verified_at'] = now();
            }
            $userId = DB::table('users')->insertGetId($user);

            $row = [
                'service_id' => $serviceId,
                'user_id' => $userId,
                'review' => $text,
                'rating' => $rating,
                'status' => 1,
                // newest first in the list keeps the owner's order
                'created_at' => now()->subMinutes($i),
                'updated_at' => now(),
            ];
            if ($hasLanguage) {
                $row['language'] = 'ru';
            }
            DB::table('reviews')->insert($row);
        }
    }

    public function down(): void
    {
        $emails = [];
        for ($i = 1; $i <= count($this->reviews()); $i++) {
            $emails[] = self::PREFIX . $i . '@gosanatorium.invalid';
        }
        $ids = DB::table('users')->whereIn('email', $emails)->pluck('id');
        DB::table('reviews')->whereIn('user_id', $ids)->delete();
        DB::table('users')->whereIn('id', $ids)->delete();
    }
};
