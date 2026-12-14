<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 14.12.2026 batch: five blog articles (request from the site owner, Telegram 14.12.2026):
 * recovery after pneumonia, rehabilitation after an ankle fracture, going to a sanatorium alone,
 * Borjomi park excursion, how to choose a sanatorium by diagnosis.
 * Excursion facts come from app/Support/Excursions.php (/ru/ekskursii/borjomi).
 * Images: Pixabay (free for commercial use), resized to 1280×800 webp in public/frontend/assets/img/blog/.
 * SEO title / SEO description / keywords are intentionally left empty — the post page falls back to the title
 * and the short description.
 * Run /migrate after deploy.
 * Idempotent: an article whose slug already exists is skipped, so posts edited in admin are never overwritten.
 */
return new class extends Migration
{
    private const SLUGS = [
        'vosstanovlenie-posle-pnevmonii-v-sanatorii',
        'reabilitatsiya-posle-pereloma-lodyzhki-v-sanatorii',
        'odin-v-sanatoriy-poezdka-bez-kompanii',
        'park-borzhomi-ekskursiya-istochnik-kanatnaya-doroga',
        'kak-vybrat-sanatoriy-po-diagnozu',
    ];

    private function img(string $file, string $alt, string $caption): string
    {
        return '<figure><img src="/frontend/assets/img/blog/' . $file . '" alt="' . e($alt) . '" width="1280" height="800" loading="lazy" decoding="async">'
            . '<figcaption>' . e($caption) . '</figcaption></figure>';
    }

    private function articles(): array
    {
        return [
            // 1 ─ After pneumonia
            [
                'slug' => self::SLUGS[0],
                'category' => 'Лечение и здоровье',
                'service' => 'sanatoriy-bilgya-baku-lechenie-2026',
                'image' => 'frontend/assets/img/blog/pnevmoniya-cover.webp',
                'popular' => false,
                'title' => 'Восстановление после пневмонии в санатории: когда ехать и что помогает',
                'short' => 'После пневмонии ещё долго держатся слабость, одышка и кашель. Рассказываем, когда можно ехать в санаторий, какие процедуры помогают лёгким восстановиться и какой климат выбрать.',
                'tags' => ['пневмония', 'реабилитация', 'лёгкие', 'дыхательная гимнастика', 'санаторий'],
                'body' => '<p>Температура спала, контрольный снимок чистый, а сил всё нет: подъём по лестнице даётся с одышкой, по утрам мучает кашель, к вечеру накатывает усталость. Так бывает у многих после пневмонии, особенно если болезнь была тяжёлой или лечение шло в больнице. Лёгким и всему организму нужно время, и курс в санатории помогает пройти этот период быстрее и спокойнее.</p>'
                    . '<h2>Когда можно ехать</h2>'
                    . '<p>В санаторий едут уже после выздоровления, а не во время болезни. Обычно ждут, пока нормализуется температура, а анализы и контрольный снимок покажут, что воспаление прошло. Точный срок определяет лечащий врач: кому-то хватает нескольких недель, кому-то нужно больше. Возьмите с собой выписку, результаты последних анализов и снимка — список документов есть в путеводителе <a href="/ru/putevoditel/dokumenty-v-sanatoriy">«Документы в санаторий»</a>.</p>'
                    . $this->img('pnevmoniya-cover.webp', 'Лесная тропа', 'Неспешные прогулки на свежем воздухе — основа восстановления после болезни лёгких')
                    . '<h2>Что помогает в санатории</h2>'
                    . '<ul><li><strong>Дыхательная гимнастика.</strong> Упражнения на глубокий вдох и долгий выдох помогают лёгким полностью расправляться и лучше откашливать мокроту. Инструктор научит, а дальше можно заниматься самостоятельно.</li>'
                    . '<li><strong>Ингаляции</strong> с минеральной водой или травами — по назначению врача, если остаётся кашель.</li>'
                    . '<li><strong>Галотерапия</strong> (соляная комната или пещера) есть во многих санаториях. О соляной терапии — в статье <a href="/ru/blog/duzdag-terapiya-solyanaya-peshchera-lechenie-baku-2026">«Дуздаг-терапия»</a>.</li>'
                    . '<li><strong>ЛФК, бассейн и ходьба.</strong> Нагрузку увеличивают постепенно, чтобы вернуть выносливость без перегрузки сердца.</li>'
                    . '<li><strong>Массаж грудной клетки</strong> улучшает отхождение мокроты и снимает напряжение мышц.</li>'
                    . '<li><strong>Режим и питание.</strong> Сон, регулярная еда и отсутствие спешки после болезни значат не меньше процедур. О питании — в статье <a href="/ru/blog/lechebnoe-pitanie-v-sanatorii-kak-kormyat-diety">«Лечебное питание в санатории»</a>.</li></ul>'
                    . $this->img('pnevmoniya-dyhanie.webp', 'Дыхательное упражнение', 'Дыхательные упражнения, которым научат в санатории, стоит продолжать и дома')
                    . '<h2>Какой климат выбрать</h2>'
                    . '<p>После болезни лёгких хорошо подходит чистый воздух без резких перепадов. Один вариант — горы и хвойный лес: <a href="/ru/hotels/borjomi-gruziya">Боржоми</a> (например, <a href="/ru/borjomi-likani-health-spa-centre">Borjomi Likani</a> или <a href="/ru/borjomi-palace-sanatoriy-2026">Borjomi Palace</a>) и <a href="/ru/hotels/sairme-gruziya">Саирме</a>. Другой — морской воздух в санаториях Баку: <a href="/ru/sanatoriy-bilgya-baku-lechenie-2026">Бильгя</a> и <a href="/ru/shikhovo-sanatoriy-baku-lechenie-2026">Шихово</a>. Все курорты по направлению «дыхание» собраны на странице <a href="/ru/bolezni/dyhanie">«Заболевания органов дыхания»</a>.</p>'
                    . '<p>Если после болезни остались частые бронхиты или астма, почитайте статью <a href="/ru/blog/sanatoriy-dlya-lecheniya-astmy-i-bronhita-2026">«Санаторий при астме и бронхите»</a>. После коронавирусной пневмонии полезна статья <a href="/ru/blog/sanatoriy-posle-covid-vosstanovlenie-azerbaydzhan-gruziya-2026">«Восстановление после COVID»</a>.</p>'
                    . '<h2>Когда сначала к врачу</h2>'
                    . '<p>Если снова поднялась температура, усилились одышка или кашель, появилась боль в груди, поездку нужно отложить и обследоваться. Санаторий помогает восстановиться, но не лечит само воспаление. Если сомневаетесь, задайте вопрос на <a href="/ru/konsultaciya-vracha">бесплатной консультации врача</a>.</p>'
                    . '<h2>Частые вопросы</h2>'
                    . '<h3>Сколько дней нужно на курс?</h3><p>Обычно 10–14 дней. Подробнее — в путеводителе <a href="/ru/putevoditel/na-skolko-dney-ehat">«На сколько дней ехать в санаторий»</a>.</p>'
                    . '<h3>Можно ли купаться в бассейне?</h3><p>Обычно да, когда вы уже окрепли. Врач санатория скажет, с какого дня начинать.</p>'
                    . '<h3>Нужна ли предоплата?</h3><p>Нет, бронирование <a href="/ru/bez-predoplaty">без предоплаты</a>, оплата при заселении.</p>',
            ],
            // 2 ─ Ankle fracture rehabilitation
            [
                'slug' => self::SLUGS[1],
                'category' => 'Лечение и здоровье',
                'service' => 'chinar-hotel-spa-naftalan-2026',
                'image' => 'frontend/assets/img/blog/lodyzhka-cover.webp',
                'popular' => false,
                'title' => 'Перелом лодыжки: реабилитация в санатории после гипса и операции',
                'short' => 'Гипс сняли, а нога отекает, болит и плохо сгибается. Когда после перелома лодыжки можно ехать в санаторий, какие процедуры помогают и что нужно знать, если стоит металлическая пластина.',
                'tags' => ['перелом лодыжки', 'реабилитация', 'голеностоп', 'Нафталан', 'санаторий'],
                'body' => '<p>Перелом лодыжки — одна из самых частых травм: подвернули ногу на ступеньке, поскользнулись зимой, неудачно приземлились на тренировке. После гипса или операции многие ждут, что всё пройдёт само. Но голеностоп долго остаётся отёчным, тугоподвижным, а походка — осторожной. Правильная реабилитация помогает быстрее вернуть нормальную ходьбу.</p>'
                    . '<h2>Когда ехать в санаторий</h2>'
                    . '<p>Обычно в санаторий едут после того, как сняли гипс или ортез и травматолог разрешил нагружать ногу. Если была операция, ждут, пока заживёт рана. Точный срок назначает ваш травматолог. Возьмите с собой выписку и последние снимки: врачу санатория важно видеть, как срослась кость.</p>'
                    . $this->img('lodyzhka-cover.webp', 'Нога в гипсе и костыли', 'После снятия гипса начинается главный этап — возвращение подвижности и нормальной ходьбы')
                    . '<h2>Что делают в санатории</h2>'
                    . '<ul><li><strong>ЛФК для голеностопа</strong> — упражнения на сгибание, разгибание и вращение стопы, потом на равновесие и правильный шаг.</li>'
                    . '<li><strong>Тепловые аппликации</strong> (нафталан, парафин, озокерит) размягчают ткани и уменьшают скованность. О нафталане — в статье <a href="/ru/blog/lechenie-sustavov-naftalanom">«Лечение суставов нафталаном»</a>.</li>'
                    . '<li><strong>Ванны</strong> — нафталановые, радоновые, минеральные — по назначению врача.</li>'
                    . '<li><strong>Массаж</strong> голени и стопы, лимфодренаж при отёке.</li>'
                    . '<li><strong>Физиотерапия</strong> и бассейн: в воде легче разрабатывать сустав, потому что нагрузка на ногу меньше.</li></ul>'
                    . '<p>Названия процедур бывают непонятными — смотрите <a href="/ru/blog/protsedury-v-sanatorii-slovar-dlya-novichka">словарь для новичка</a>.</p>'
                    . $this->img('lodyzhka-fizio.webp', 'Физиотерапия ноги', 'Процедуры подбирают с учётом того, как срослась кость и есть ли металл')
                    . '<h2>Если стоит пластина или винты</h2>'
                    . '<p>Металлоконструкция не мешает реабилитации, но о ней обязательно нужно сказать врачу на первом приёме. Часть физиопроцедур в зоне металла не назначают, их заменяют другими. ЛФК, массаж, бассейн и большинство ванн при этом обычно доступны.</p>'
                    . '<h2>Где лечиться</h2>'
                    . '<p>Тепловые процедуры и разработку суставов хорошо делают в <a href="/ru/hotels/naftalan-azerbaydzhan/sustavy">санаториях Нафталана с лечением суставов</a>: <a href="/ru/chinar-hotel-spa-naftalan-2026">Chinar</a>, <a href="/ru/nafta-sanatoriy-naftalan-2026">Нафта</a>, <a href="/ru/naftalan-central-wellness-resort-2026">Naftalan Central</a>. В Грузии подойдут радоновые ванны <a href="/ru/hotels/tskaltubo-gruziya">Цхалтубо</a>, например в <a href="/ru/prometheus-tskaltubo-sanatoriy-2026">Prometheus</a> — подробнее в статье <a href="/ru/blog/radenovye-vanny-lechenie-tskaltubo-2026">«Радоновые ванны Цхалтубо»</a>. Об общих принципах — в статьях <a href="/ru/blog/vosstanovlenie-posle-sportivnyh-travm-v-sanatorii">«Восстановление после спортивных травм»</a> и <a href="/ru/blog/reabilitatsiya-posle-travm-i-operatsiy-v-naftalane">«Реабилитация после травм и операций в Нафталане»</a>.</p>'
                    . '<h2>Частые вопросы</h2>'
                    . '<h3>Можно ли ехать с костылями?</h3><p>Да. При бронировании скажите об этом, чтобы подобрать удобный номер, а <a href="/ru/transfer">трансфер</a> встретит вас в аэропорту.</p>'
                    . '<h3>Сколько дней нужно на курс?</h3><p>Обычно 12–14 дней. После курса важно продолжить упражнения дома.</p>'
                    . '<h3>Нужна ли предоплата?</h3><p>Нет, бронирование <a href="/ru/bez-predoplaty">без предоплаты</a>, оплата при заселении.</p>',
            ],
            // 3 ─ Going alone
            [
                'slug' => self::SLUGS[2],
                'category' => 'Лечение и здоровье',
                'service' => 'park-naftalan-sanatoriy-2026',
                'image' => 'frontend/assets/img/blog/odin-cover.webp',
                'popular' => false,
                'title' => 'Один в санаторий: как поехать без компании и не заскучать',
                'short' => 'Не с кем поехать — не повод откладывать лечение. Как выбрать номер и санаторий, если едете один, чем заняться в свободное время и как организовать дорогу без лишних хлопот.',
                'tags' => ['санаторий', 'поездка одному', 'советы', 'экскурсии', 'трансфер'],
                'body' => '<p>Супруг не может взять отпуск, друзья заняты, дети далеко — и поездка в санаторий откладывается из года в год. Хотя ехать в санаторий одному удобно: процедуры и питание идут по расписанию, вокруг люди с похожими целями. Многие гости едут именно так и потом говорят, что впервые за долгое время по-настоящему отдохнули.</p>'
                    . '<h2>Плюсы поездки в одиночку</h2>'
                    . '<ul><li>Вы сами выбираете курорт и даты под свой диагноз, а не под планы компании.</li>'
                    . '<li>Можно полностью сосредоточиться на лечении: процедуры, сон, прогулки.</li>'
                    . '<li>Тишина и свой ритм — то, чего часто не хватает дома.</li></ul>'
                    . $this->img('odin-cover.webp', 'Чтение книги в парке', 'Свободное время между процедурами — для книги, прогулки или просто тишины')
                    . '<h2>Номер для одного</h2>'
                    . '<p>Одноместное размещение в санаториях часто стоит дороже в пересчёте на человека, чем место в двухместном номере. Цены зависят от санатория и сезона, поэтому напишите нам — подскажем выгодный вариант. О типах номеров — в статье <a href="/ru/blog/kak-vybrat-nomer-v-sanatorii">«Как выбрать номер в санатории»</a>.</p>'
                    . '<h2>Как организовать дорогу</h2>'
                    . '<p>Больше всего в одиночной поездке пугает дорога. Её проще решить заранее: закажите <a href="/ru/transfer">трансфер</a> из аэропорта прямо до санатория. Маршруты до Нафталана описаны в статье <a href="/ru/blog/kak-dobratsa-do-naftalana-2026-marshruty-iz-baku-moskvy-ganzhi">«Как добраться до Нафталана»</a>, а список вещей — в статье <a href="/ru/blog/chto-vzyat-s-soboy-v-sanatoriy-2026">«Что взять с собой в санаторий»</a>.</p>'
                    . $this->img('odin-progulka.webp', 'Прогулка по лесной аллее', 'Прогулки, бассейн и экскурсии помогают не скучать вечерами')
                    . '<h2>Чем заняться в свободное время</h2>'
                    . '<ul><li><strong>Экскурсии.</strong> Групповые поездки — лёгкий способ познакомиться с людьми. Из Нафталана можно съездить в <a href="/ru/ekskursii/gyandzha-geygel">Гянджу и к озеру Гёйгёль</a> или в <a href="/ru/ekskursii/sheki">Шеки</a>, из Боржоми — по <a href="/ru/ekskursii/borjomi">парку минеральных вод</a>. Все варианты — на странице <a href="/ru/ekskursii">«Экскурсии»</a>.</li>'
                    . '<li><strong>Бассейн, ЛФК, скандинавская ходьба</strong> — на групповых занятиях тоже легко познакомиться.</li>'
                    . '<li><strong>Книги и прогулки.</strong> Как проходит обычный день — в статье <a href="/ru/blog/rezhim-dnya-v-sanatorii-kak-prohodit-den">«Режим дня в санатории»</a>.</li></ul>'
                    . '<h2>Если вы едете в первый раз</h2>'
                    . '<p>Прочитайте <a href="/ru/blog/pervyy-raz-v-sanatoriy-gid-dlya-novichkov-2026">гид для новичков</a>: там по шагам описано, как выбрать санаторий, что взять и как проходит первый день. Если родители пожилые и едут одни, полезна статья <a href="/ru/blog/sanatoriy-dlya-pozhilykh-roditeley">«Санаторий для пожилых родителей»</a>.</p>'
                    . '<h2>Частые вопросы</h2>'
                    . '<h3>Не будет ли скучно?</h3><p>Обычно нет: днём процедуры, а вечером прогулки, бассейн или экскурсии.</p>'
                    . '<h3>Можно ли выбрать санаторий с хорошей кухней и бассейном?</h3><p>Да, напишите нам свои пожелания и диагноз, подберём несколько вариантов.</p>'
                    . '<h3>Нужна ли предоплата?</h3><p>Нет, бронирование <a href="/ru/bez-predoplaty">без предоплаты</a>, оплата при заселении.</p>',
            ],
            // 4 ─ Borjomi park excursion
            [
                'slug' => self::SLUGS[3],
                'category' => 'Грузия',
                'service' => 'borjomi-likani-health-spa-centre',
                'image' => 'frontend/assets/img/blog/borzhomi-park-cover.webp',
                'popular' => false,
                'title' => 'Парк Боржоми: источник, канатная дорога и серные бассейны — экскурсия для гостей санаториев',
                'short' => 'Знаменитый курортный парк в ущелье реки Боржомула: попробовать воду из источника, подняться по канатной дороге, искупаться в тёплых серных бассейнах и увидеть дворец Романовых в Ликани.',
                'tags' => ['Боржоми', 'экскурсия', 'Грузия', 'минеральная вода', 'Ликани'],
                'body' => '<p>Если вы лечитесь в Боржоми, Ликани или Саирме, прогулка по курортному парку Боржоми — то, что стоит сделать в первые же свободные полдня. Здесь можно попробовать ту самую воду прямо из источника, подняться над городом и окунуться в тёплые серные бассейны в лесу. Экскурсия занимает около 4 часов и начинается в Боржоми.</p>'
                    . $this->img('borzhomi-park-cover.webp', 'Река Боржомула в Боржоми', 'Курортный парк расположен в ущелье реки Боржомула')
                    . '<h2>Что входит в маршрут</h2>'
                    . '<h3>Центральный парк и источник</h3><p>Старинный курортный парк с беседками, аллеями и павильоном над источником минеральной воды. Воду можно попробовать прямо из источника. Если вы проходите курс питьевого лечения, количество воды лучше согласовать с врачом санатория. О самой воде — в статье <a href="/ru/blog/borzhomi-mineralnaya-voda-istoriya-lechenie-2026">«Минеральная вода Боржоми»</a>.</p>'
                    . '<h3>Канатная дорога</h3><p>Из парка канатная дорога поднимается на плато с колесом обозрения. Сверху хорошо видно ущелье и город.</p>'
                    . $this->img('borzhomi-park-istochnik.webp', 'Аллея курортного парка Боржоми', 'Аллеи, скульптуры и павильоны парка удобно смотреть в неспешном темпе')
                    . '<h3>Серные бассейны</h3><p>Прогулка вдоль реки ведёт к открытым бассейнам с тёплой серной водой. Возьмите купальник и полотенце. Если у вас идёт курс процедур, спросите врача, можно ли в этот день купаться.</p>'
                    . '<h3>Ликани</h3><p>Бывшая летняя резиденция Романовых в боржомском лесу — её осматривают снаружи.</p>'
                    . '<h2>Кому подойдёт</h2>'
                    . '<p>Гостям санаториев <a href="/ru/hotels/borjomi-gruziya">Боржоми</a> — <a href="/ru/borjomi-likani-health-spa-centre">Borjomi Likani</a> и <a href="/ru/borjomi-palace-sanatoriy-2026">Borjomi Palace</a> — и курорта <a href="/ru/hotels/sairme-gruziya">Саирме</a>. Маршрут спокойный, но ходить придётся много, так что нужна удобная обувь.</p>'
                    . '<h2>Как совместить с лечением</h2>'
                    . '<p>Лучше выбрать день, когда процедур меньше, или поехать после обеда. Как планировать поездки во время курса — в статье <a href="/ru/blog/ekskursii-vo-vremya-lecheniya-v-sanatorii">«Экскурсии во время лечения»</a>. Описание и запись — на странице экскурсии <a href="/ru/ekskursii/borjomi">«Боржоми: парк минеральных вод»</a>. Если вы живёте в Цхалтубо, посмотрите также <a href="/ru/ekskursii/kutaisi">Кутаиси</a> и <a href="/ru/ekskursii/batumi">Батуми</a>.</p>'
                    . '<h2>Частые вопросы</h2>'
                    . '<h3>Сколько длится экскурсия?</h3><p>Около 4 часов.</p>'
                    . '<h3>Что взять с собой?</h3><p>Удобную обувь, купальник и полотенце для бассейнов, бутылку для воды из источника.</p>'
                    . '<h3>Нужна ли страховка для поездки в Грузию?</h3><p>Да, подробнее — в статье <a href="/ru/blog/obiazatelnaia-straxovka-dlia-vieezda-v-gruziiu-v-2026-godu-vse-cto-nuzno-znat-turistam-iz-rossii-i-sng">о страховке для въезда в Грузию</a>.</p>',
            ],
            // 5 ─ Choosing a sanatorium by diagnosis
            [
                'slug' => self::SLUGS[4],
                'category' => 'Лечение и здоровье',
                'service' => 'naftalan-central-wellness-resort-2026',
                'image' => 'frontend/assets/img/blog/diagnoz-cover.webp',
                'popular' => false,
                'title' => 'Как выбрать санаторий по диагнозу: суставы, кожа, желудок, нервы, давление',
                'short' => 'Короткая шпаргалка: какой курорт Азербайджана и Грузии подходит при болезнях суставов и позвоночника, кожи, ЖКТ, нервной системы, в гинекологии, при проблемах с давлением и после болезней лёгких.',
                'tags' => ['выбор санатория', 'Нафталан', 'Боржоми', 'Цхалтубо', 'лечение'],
                'body' => '<p>Санаторий выбирают в первую очередь по главному лечебному фактору: нафталан, радоновые ванны, питьевая минеральная вода, морской или горный воздух. Комфорт номера и бассейн важны, но если курорт не подходит под ваш диагноз, эффекта будет меньше. Ниже — простая шпаргалка по основным направлениям.</p>'
                    . $this->img('diagnoz-cover.webp', 'Осмотр у врача', 'Начните с диагноза и анализов, а потом выбирайте курорт')
                    . '<h2>Суставы и позвоночник</h2>'
                    . '<p>Артроз, артрит, остеохондроз, грыжи, последствия травм. Основные варианты — <a href="/ru/hotels/naftalan-azerbaydzhan/sustavy">Нафталан</a> с нафталановыми ваннами и аппликациями и <a href="/ru/hotels/tskaltubo-gruziya">Цхалтубо</a> с радоновыми ваннами. Все санатории по направлению — на странице <a href="/ru/bolezni/sustavy">«Заболевания суставов»</a>. Подробнее — в статье <a href="/ru/blog/lechenie-sustavov-naftalanom">«Лечение суставов нафталаном»</a>.</p>'
                    . '<h2>Кожа</h2>'
                    . '<p>Псориаз, экзема, нейродермит — профиль <a href="/ru/hotels/naftalan-azerbaydzhan">Нафталана</a>. Подборка — на странице <a href="/ru/bolezni/kozha">«Кожные заболевания»</a>, о лечении — в статье <a href="/ru/blog/lechenie-psoriaza-v-naftalane">«Лечение псориаза в Нафталане»</a>.</p>'
                    . '<h2>Желудок, кишечник, печень</h2>'
                    . '<p>Здесь главное — питьевые минеральные воды. Подходят <a href="/ru/hotels/borjomi-gruziya">Боржоми</a> и <a href="/ru/hotels/sairme-gruziya">Саирме</a>. Смотрите страницу <a href="/ru/bolezni/zhkt">«Заболевания ЖКТ»</a> и статью <a href="/ru/blog/gastroenterologicheskiy-sanatoriy-v-borzhomi">«Гастроэнтерологический санаторий в Боржоми»</a>.</p>'
                    . $this->img('diagnoz-massazh.webp', 'Лечебный массаж спины', 'Массаж и ЛФК назначают почти при любом диагнозе, а основной фактор зависит от курорта')
                    . '<h2>Нервная система</h2>'
                    . '<p>Невралгии, радикулит, последствия инсульта, стресс и бессонница. Подходят Нафталан и Цхалтубо — страница <a href="/ru/bolezni/nevrologiya">«Неврологические заболевания»</a>. При стрессе и усталости смотрите также статью <a href="/ru/blog/sanatoriy-ot-stressa-i-bessonnitsy-2026">«Санаторий от стресса и бессонницы»</a>.</p>'
                    . '<h2>Гинекология</h2>'
                    . '<p>Хронические воспаления, спаечный процесс, бесплодие — одно из направлений Нафталана. Смотрите страницу <a href="/ru/bolezni/ginekologiya">«Гинекологические заболевания»</a>.</p>'
                    . '<h2>Давление и сердце</h2>'
                    . '<p>При гипертонии и гипотонии чаще выбирают мягкий климат и водолечение: Боржоми, <a href="/ru/hotels/lankaran-azerbaydzhan">Лянкяран</a>, санатории Баку. Подробнее — в статьях <a href="/ru/blog/lechenie-gipertonii-sanatoriy-borjomi-lankaran-bilgya-2026">«Лечение гипертонии в санатории»</a> и <a href="/ru/blog/gipotoniya-nizkoe-davlenie-lechenie-v-sanatorii">«Низкое давление»</a>.</p>'
                    . '<h2>Лёгкие и дыхание</h2>'
                    . '<p>После пневмонии, при бронхите и астме — морской воздух <a href="/ru/hotels/baku-azerbaydzhan">Баку</a> или горы Боржоми. Страница — <a href="/ru/bolezni/dyhanie">«Заболевания органов дыхания»</a>, статья — <a href="/ru/blog/vosstanovlenie-posle-pnevmonii-v-sanatorii">«Восстановление после пневмонии»</a>.</p>'
                    . '<h2>Если диагнозов несколько</h2>'
                    . '<p>Так бывает чаще всего: например, артроз и гипертония или псориаз и больной желудок. Тогда выбирают курорт по главной проблеме, а остальное учитывает врач санатория. Обязательно проверьте <a href="/ru/naftalan-protivopokazaniya">противопоказания</a> и возьмите <a href="/ru/blog/analizy-i-sanatorno-kurortnaya-karta-pered-poezdkoy">анализы и санаторно-курортную карту</a>. Если не уверены, задайте вопрос на <a href="/ru/konsultaciya-vracha">бесплатной консультации врача</a> — подскажем, куда ехать.</p>'
                    . '<h2>Частые вопросы</h2>'
                    . '<h3>Можно ли лечить два направления за один курс?</h3><p>Да, обычно врач составляет программу сразу под несколько диагнозов.</p>'
                    . '<h3>Где посмотреть все санатории?</h3><p>На странице <a href="/ru/sanatoriyi">«Санатории»</a>.</p>'
                    . '<h3>Нужна ли предоплата?</h3><p>Нет, бронирование <a href="/ru/bez-predoplaty">без предоплаты</a>, оплата при заселении.</p>',
            ],
        ];
    }

    public function up(): void
    {
        if (!Schema::hasTable('blogs') || !Schema::hasTable('blog_translations')) {
            return;
        }

        $now = now();
        $adminId = (int) (DB::table('admins')->orderBy('id')->value('id') ?? 0);
        $authorId = Schema::hasTable('blog_authors')
            ? DB::table('blog_authors')->where('status', 1)->orderByDesc('is_default')->orderBy('id')->value('id')
            : null;

        foreach ($this->articles() as $i => $a) {
            if (DB::table('blogs')->where('slug', $a['slug'])->exists()) {
                continue;
            }

            $row = [
                'slug' => $a['slug'],
                'image' => is_file(public_path($a['image'])) ? $a['image'] : '',
                'admin_id' => $adminId,
                'blog_category_id' => $this->categoryId($a['category']),
                'views' => 0,
                'status' => 1,
                'show_homepage' => 'no',
                'is_popular' => $a['popular'] ? 1 : 0,
                'tags' => json_encode(array_map(fn ($t) => ['value' => $t], $a['tags']), JSON_UNESCAPED_UNICODE),
                // a few minutes apart, so the order in the list is stable (first article newest)
                'created_at' => $now->copy()->subMinutes($i),
                'updated_at' => $now->copy()->subMinutes($i),
            ];
            if (Schema::hasColumn('blogs', 'author_id')) {
                $row['author_id'] = $authorId;
            }
            if (Schema::hasColumn('blogs', 'service_id')) {
                $row['service_id'] = Schema::hasTable('services')
                    ? DB::table('services')->where('slug', $a['service'])->value('id')
                    : null;
            }
            $blogId = DB::table('blogs')->insertGetId($row);

            $words = preg_match_all('/[\p{L}\p{N}]+/u', html_entity_decode(strip_tags($a['body']), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            foreach ($this->langCodes() as $code) {
                $trans = [
                    'blog_id' => $blogId,
                    'lang_code' => $code,
                    'title' => $a['title'],
                    'description' => $a['body'],
                    // left empty on purpose: the page falls back to the title / short description
                    'seo_title' => '',
                    'seo_description' => '',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                if (Schema::hasColumn('blog_translations', 'short_description')) {
                    $trans['short_description'] = $a['short'];
                }
                if (Schema::hasColumn('blog_translations', 'reading_time')) {
                    $trans['reading_time'] = (string) max(1, (int) ceil($words / 180));
                }
                DB::table('blog_translations')->insert($trans);
            }
        }
    }

    /** Category by name (e.g. «Нафталан»), falling back to «Лечение и здоровье», then the first active category. */
    private function categoryId(string $name): ?int
    {
        if (Schema::hasTable('blog_category_translations')) {
            foreach ([$name, 'Лечение и здоровье'] as $n) {
                $id = DB::table('blog_category_translations')->where('name', $n)->value('blog_category_id');
                if ($id) {
                    return (int) $id;
                }
            }
        }

        return DB::table('blog_categories')->where('status', 1)->orderBy('id')->value('id');
    }

    private function langCodes(): array
    {
        $codes = Schema::hasTable('languages') ? DB::table('languages')->pluck('lang_code')->all() : [];

        return $codes ?: ['ru', 'en'];
    }

    public function down(): void
    {
        $ids = DB::table('blogs')->whereIn('slug', self::SLUGS)->pluck('id');
        DB::table('blog_translations')->whereIn('blog_id', $ids)->delete();
        DB::table('blogs')->whereIn('id', $ids)->delete();
    }
};
