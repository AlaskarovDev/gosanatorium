<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 17.12.2026 batch: five blog articles (request from the site owner, Telegram 17.12.2026):
 * rehabilitation after knee arthroscopy, rheumatoid arthritis, rehabilitation after spine surgery,
 * life after gallbladder removal, how to keep the sanatorium effect at home.
 * Images: Pixabay (free for commercial use), resized to 1280×800 webp in public/frontend/assets/img/blog/.
 * SEO title / SEO description / keywords are intentionally left empty — the post page falls back to the title
 * and the short description.
 * Run /migrate after deploy.
 * Idempotent: an article whose slug already exists is skipped, so posts edited in admin are never overwritten.
 */
return new class extends Migration
{
    private const SLUGS = [
        'reabilitatsiya-posle-artroskopii-kolena-v-sanatorii',
        'revmatoidnyy-artrit-lechenie-v-sanatorii',
        'reabilitatsiya-posle-operatsii-na-pozvonochnike-v-sanatorii',
        'posle-udaleniya-zhelchnogo-puzyrya-sanatoriy',
        'kak-sokhranit-effekt-posle-sanatoriya-doma',
    ];

    private function img(string $file, string $alt, string $caption): string
    {
        return '<figure><img src="/frontend/assets/img/blog/' . $file . '" alt="' . e($alt) . '" width="1280" height="800" loading="lazy" decoding="async">'
            . '<figcaption>' . e($caption) . '</figcaption></figure>';
    }

    private function articles(): array
    {
        return [
            // 1 ─ Knee arthroscopy rehabilitation
            [
                'slug' => self::SLUGS[0],
                'category' => 'Лечение и здоровье',
                'service' => 'chinar-hotel-spa-naftalan-2026',
                'image' => 'frontend/assets/img/blog/menisk-cover.webp',
                'popular' => false,
                'title' => 'Реабилитация после артроскопии колена: когда ехать в санаторий и что помогает',
                'short' => 'Артроскопия мениска или связок прошла, а колено отекает, плохо сгибается и устаёт от ходьбы. Когда после операции можно в санаторий, какие процедуры назначают и как вернуть уверенный шаг.',
                'tags' => ['артроскопия', 'мениск', 'колено', 'реабилитация', 'санаторий'],
                'body' => '<p>Артроскопия — операция через маленькие проколы: так убирают повреждённую часть мениска, восстанавливают связки, чистят сустав. Швы крошечные, домой отпускают быстро, и кажется, что всё уже позади. Но мышцы бедра за время болезни слабеют, колено отекает к вечеру, а сгибать его до конца страшно. Здесь и нужна реабилитация.</p>'
                    . '<h2>Когда ехать в санаторий</h2>'
                    . '<p>Обычно в санаторий едут, когда зажили проколы, сняты швы и хирург разрешил нагружать ногу. После простой резекции мениска это бывает раньше, после пластики связок — позже, иногда с ортезом. Точный срок назначает ваш ортопед. Возьмите выписку из стационара и протокол операции: врачу санатория важно знать, что именно делали в суставе.</p>'
                    . $this->img('menisk-cover.webp', 'Массаж колена', 'После артроскопии главное — вернуть силу мышц бедра и полную подвижность колена')
                    . '<h2>Что делают в санатории</h2>'
                    . '<ul><li><strong>ЛФК.</strong> Упражнения на сгибание и разгибание колена, укрепление четырёхглавой мышцы бедра, равновесие и правильный шаг. Нагрузку увеличивают постепенно.</li>'
                    . '<li><strong>Бассейн.</strong> В воде легче двигаться и меньше нагрузка на сустав.</li>'
                    . '<li><strong>Тепловые аппликации</strong> — нафталан, парафин, озокерит — когда зажили проколы и врач разрешил тепло. О нафталане — в статье <a href="/ru/blog/lechenie-sustavov-naftalanom">«Лечение суставов нафталаном»</a>.</li>'
                    . '<li><strong>Массаж бедра и голени</strong>, лимфодренаж при отёке.</li>'
                    . '<li><strong>Физиотерапия</strong> — магнит, электростимуляция мышц и другие процедуры по назначению врача.</li></ul>'
                    . '<p>Если названия процедур непонятны, посмотрите <a href="/ru/blog/protsedury-v-sanatorii-slovar-dlya-novichka">словарь для новичка</a>.</p>'
                    . $this->img('menisk-fizio.webp', 'Электростимуляция мышц ног', 'Физиопроцедуры и электростимуляция помогают быстрее вернуть тонус мышц')
                    . '<h2>Где лечиться</h2>'
                    . '<p>Разработку суставов и тепловые процедуры хорошо делают в <a href="/ru/hotels/naftalan-azerbaydzhan/sustavy">санаториях Нафталана с лечением суставов</a>: <a href="/ru/chinar-hotel-spa-naftalan-2026">Chinar</a>, <a href="/ru/nafta-sanatoriy-naftalan-2026">Нафта</a>, <a href="/ru/naftalan-central-wellness-resort-2026">Naftalan Central</a>. В Грузии подойдут радоновые ванны <a href="/ru/hotels/tskaltubo-gruziya">Цхалтубо</a>, например <a href="/ru/prometheus-tskaltubo-sanatoriy-2026">Prometheus</a>. Ограничения нафталанотерапии собраны на странице <a href="/ru/naftalan-protivopokazaniya">«Противопоказания нафталана»</a>.</p>'
                    . '<p>Если травма была спортивной, полезна статья <a href="/ru/blog/vosstanovlenie-posle-sportivnyh-travm-v-sanatorii">«Восстановление после спортивных травм»</a>. При артрозе колена — <a href="/ru/blog/lechenie-artroza-kolennogo-sustava-sanatoriy-naftalan-tskaltubo-2026">«Лечение артроза коленного сустава»</a>.</p>'
                    . '<h2>Когда сначала к врачу</h2>'
                    . '<p>Если колено резко опухло, стало горячим, поднялась температура или сустав «заклинивает», поездку нужно отложить и показаться хирургу.</p>'
                    . '<h2>Частые вопросы</h2>'
                    . '<h3>Сколько дней нужно на курс?</h3><p>Обычно 10–14 дней. Подробнее — в путеводителе <a href="/ru/putevoditel/na-skolko-dney-ehat">«На сколько дней ехать в санаторий»</a>.</p>'
                    . '<h3>Можно ли ехать с ортезом или тростью?</h3><p>Да. Скажите об этом при бронировании, а <a href="/ru/transfer">трансфер</a> встретит вас в аэропорту.</p>'
                    . '<h3>Нужна ли предоплата?</h3><p>Нет, бронирование <a href="/ru/bez-predoplaty">без предоплаты</a>, оплата при заселении.</p>',
            ],
            // 2 ─ Rheumatoid arthritis
            [
                'slug' => self::SLUGS[1],
                'category' => 'Лечение и здоровье',
                'service' => 'nafta-sanatoriy-naftalan-2026',
                'image' => 'frontend/assets/img/blog/revmatoid-cover.webp',
                'popular' => false,
                'title' => 'Ревматоидный артрит: санаторное лечение вне обострения',
                'short' => 'При ревматоидном артрите санаторий не заменяет лечение у ревматолога, но помогает уменьшить скованность и сохранить подвижность суставов. Когда можно ехать, какие процедуры назначают и что взять с собой.',
                'tags' => ['ревматоидный артрит', 'суставы', 'Нафталан', 'Цхалтубо', 'санаторий'],
                'body' => '<p>Утренняя скованность в кистях, которая долго не проходит, припухшие суставы пальцев, усталость — так живут многие люди с ревматоидным артритом. Это хроническое воспалительное заболевание, и основное лечение назначает ревматолог. Санаторий не заменяет эти препараты, но в спокойный период болезни помогает сохранить подвижность суставов и силу мышц.</p>'
                    . '<h2>Когда можно ехать</h2>'
                    . '<p>В санаторий едут вне обострения: когда воспаление под контролем, нет высокой температуры и резкого отёка суставов. Решение принимает ревматолог, лучше взять у него письменное заключение. Базовые препараты, которые вы принимаете, не отменяйте сами: возьмите их с собой на весь срок поездки и скажите о них врачу санатория.</p>'
                    . $this->img('revmatoid-cover.webp', 'Руки пожилого человека', 'Ревматоидный артрит часто начинается с мелких суставов кистей')
                    . '<h2>Что назначают в санатории</h2>'
                    . '<ul><li><strong>ЛФК для кистей и крупных суставов.</strong> Мягкие упражнения каждый день — главное средство против скованности.</li>'
                    . '<li><strong>Бассейн и лечебная гимнастика в воде</strong> — движения даются легче, нагрузка на суставы меньше.</li>'
                    . '<li><strong>Нафталановые процедуры.</strong> Воспалительные артриты вне обострения есть среди показаний нафталана, но назначают их только после осмотра. Ограничения — на странице <a href="/ru/naftalan-protivopokazaniya">«Противопоказания нафталана»</a>.</li>'
                    . '<li><strong>Радоновые ванны</strong> в Цхалтубо — по назначению врача. Подробнее — в статье <a href="/ru/blog/radenovye-vanny-lechenie-tskaltubo-2026">«Радоновые ванны Цхалтубо»</a>.</li>'
                    . '<li><strong>Массаж</strong> мышц вокруг суставов, но не самих воспалённых суставов.</li>'
                    . '<li><strong>Режим и питание.</strong> Сон и отдых при этой болезни значат не меньше процедур. О диетах — в статье <a href="/ru/blog/lechebnoe-pitanie-v-sanatorii-kak-kormyat-diety">«Лечебное питание в санатории»</a>.</li></ul>'
                    . $this->img('revmatoid-basseyn.webp', 'Вода в бассейне', 'Гимнастика в тёплой воде помогает двигаться без лишней нагрузки на суставы')
                    . '<h2>Где лечиться</h2>'
                    . '<p>Подойдут <a href="/ru/hotels/naftalan-azerbaydzhan/sustavy">санатории Нафталана с лечением суставов</a> — <a href="/ru/nafta-sanatoriy-naftalan-2026">Нафта</a>, <a href="/ru/chinar-hotel-spa-naftalan-2026">Chinar</a>, <a href="/ru/naftalan-central-wellness-resort-2026">Naftalan Central</a>, — и курорт <a href="/ru/hotels/tskaltubo-gruziya">Цхалтубо</a> с радоновыми ваннами. Если болят в основном кисти, прочитайте статью <a href="/ru/blog/artroz-kistey-i-paltsev-ruk-lechenie-v-sanatorii">«Артроз кистей и пальцев рук»</a>, при поражении кожи и суставов — <a href="/ru/blog/psoriaticheskiy-artrit-lechenie-v-sanatorii">«Псориатический артрит»</a>.</p>'
                    . '<p>Что брать из документов, описано в путеводителе <a href="/ru/putevoditel/dokumenty-v-sanatoriy">«Документы в санаторий»</a>. Если не знаете, какой курорт подойдёт, отправьте диагноз на <a href="/ru/konsultaciya-vracha">бесплатную консультацию врача</a>.</p>'
                    . '<h2>Частые вопросы</h2>'
                    . '<h3>Может ли после процедур стать хуже?</h3><p>В первые дни курса иногда бывает временное усиление болей — об этом в статье <a href="/ru/blog/balneologicheskaya-reaktsiya-obostrenie-v-sanatorii">«Бальнеологическая реакция»</a>. Скажите о нём врачу, он скорректирует процедуры.</p>'
                    . '<h3>Сколько дней нужно на курс?</h3><p>Обычно 12–14 дней.</p>'
                    . '<h3>Нужна ли предоплата?</h3><p>Нет, бронирование <a href="/ru/bez-predoplaty">без предоплаты</a>, оплата при заселении.</p>',
            ],
            // 3 ─ Spine surgery rehabilitation
            [
                'slug' => self::SLUGS[2],
                'category' => 'Лечение и здоровье',
                'service' => 'naftalan-central-wellness-resort-2026',
                'image' => 'frontend/assets/img/blog/pozvonochnik-cover.webp',
                'popular' => false,
                'title' => 'Реабилитация после операции на позвоночнике: удаление грыжи диска и санаторий',
                'short' => 'Боль в ноге после удаления грыжи ушла, но спина быстро устаёт, а сидеть долго нельзя. Когда после операции на позвоночнике можно в санаторий, какие процедуры разрешены и чего стоит избегать.',
                'tags' => ['грыжа диска', 'операция на позвоночнике', 'реабилитация', 'спина', 'санаторий'],
                'body' => '<p>Операция по удалению грыжи межпозвонкового диска часто сразу снимает боль, которая отдавала в ногу. Но позвоночнику и мышцам спины нужно время, чтобы привыкнуть к нагрузке. Без реабилитации многие боятся двигаться, мышцы слабеют, и спина снова начинает болеть. Курс в санатории помогает вернуться к обычной жизни под контролем врача.</p>'
                    . '<h2>Когда ехать</h2>'
                    . '<p>Срок назначает нейрохирург: он зависит от вида операции и того, как идёт заживление. Обычно едут после заживления раны, когда врач разрешил сидеть, ходить и заниматься ЛФК. Возьмите выписку, протокол операции и снимки МРТ до и после.</p>'
                    . $this->img('pozvonochnik-cover.webp', 'Боль в пояснице', 'После операции важно постепенно вернуть мышцам спины силу и выносливость')
                    . '<h2>Что делают в санатории</h2>'
                    . '<ul><li><strong>ЛФК для спины</strong> — сначала упражнения лёжа, потом на укрепление мышц корпуса. Инструктор подбирает их по срокам после операции.</li>'
                    . '<li><strong>Бассейн</strong> — плавание и гимнастика в воде.</li>'
                    . '<li><strong>Массаж</strong> мышц спины и ног — мягкий, без воздействия на зону операции в первые месяцы.</li>'
                    . '<li><strong>Нафталановые ванны и аппликации</strong> — когда врач санатория считает их уместными. Подробнее — в статье <a href="/ru/blog/naftalanovye-vanny-v-azerbaydzhane-polza-lechenie-i-luchshie-sanatorii-v-2026-godu">«Нафталановые ванны»</a>.</li>'
                    . '<li><strong>Физиотерапия</strong> — по назначению. Если в позвоночнике стоит металлоконструкция, часть процедур заменяют другими.</li></ul>'
                    . '<p>Обычно на время реабилитации избегают подъёма тяжестей, резких скручиваний и мануальной терапии на прооперированном отделе. Конкретные ограничения назовёт ваш хирург.</p>'
                    . $this->img('pozvonochnik-massazh.webp', 'Массаж спины', 'Массаж расслабляет напряжённые мышцы спины, но зону операции не трогают')
                    . '<h2>Где лечиться</h2>'
                    . '<p>Подойдут санатории Нафталана — <a href="/ru/naftalan-central-wellness-resort-2026">Naftalan Central</a>, <a href="/ru/chinar-hotel-spa-naftalan-2026">Chinar</a>, <a href="/ru/nafta-sanatoriy-naftalan-2026">Нафта</a> — и <a href="/ru/hotels/naftalan-azerbaydzhan/nevrologiya">санатории с лечением неврологии</a>. В Грузии — курорт <a href="/ru/hotels/tskaltubo-gruziya">Цхалтубо</a>. Если операции не было и вы лечите грыжу без неё, прочитайте статью <a href="/ru/blog/lechenie-gryzhi-pozvonochnika-sustavov-naftalan">«Лечение грыжи позвоночника в Нафталане»</a>.</p>'
                    . '<h2>Когда сначала к врачу</h2>'
                    . '<p>Если вернулась боль в ноге, появились онемение, слабость в стопе или проблемы с мочеиспусканием, поездку откладывают и срочно идут к нейрохирургу.</p>'
                    . '<h2>Частые вопросы</h2>'
                    . '<h3>Можно ли лететь самолётом?</h3><p>Обычно да, если хирург разрешил долго сидеть. В дороге вставайте и ходите. <a href="/ru/transfer">Трансфер</a> из аэропорта избавит от поисков такси.</p>'
                    . '<h3>Сколько дней нужно на курс?</h3><p>Обычно 12–14 дней. Подробнее — в путеводителе <a href="/ru/putevoditel/na-skolko-dney-ehat">«На сколько дней ехать в санаторий»</a>.</p>'
                    . '<h3>Нужна ли предоплата?</h3><p>Нет, бронирование <a href="/ru/bez-predoplaty">без предоплаты</a>, оплата при заселении.</p>',
            ],
            // 4 ─ After gallbladder removal
            [
                'slug' => self::SLUGS[3],
                'category' => 'Лечение и здоровье',
                'service' => 'borjomi-palace-sanatoriy-2026',
                'image' => 'frontend/assets/img/blog/zhelchnyy-cover.webp',
                'popular' => false,
                'title' => 'После удаления желчного пузыря: питание, минеральная вода и санаторий',
                'short' => 'После удаления желчного пузыря у многих остаются тяжесть, горечь во рту и проблемы с пищеварением. Как помогает санаторий, когда можно ехать, как пьют минеральную воду и какие курорты выбрать.',
                'tags' => ['желчный пузырь', 'холецистэктомия', 'ЖКТ', 'Боржоми', 'минеральная вода'],
                'body' => '<p>Удаление желчного пузыря — одна из самых частых операций. После неё камни больше не беспокоят, но пищеварение перестраивается: желчь теперь поступает в кишечник постоянно, а не порциями. У части людей появляются тяжесть после еды, горечь во рту, вздутие, неустойчивый стул. Санаторий помогает наладить режим питания и пищеварение.</p>'
                    . '<h2>Когда ехать</h2>'
                    . '<p>Обычно в санаторий едут, когда зажили раны и прошёл ранний послеоперационный период. Срок назначает хирург или гастроэнтеролог. Возьмите выписку, результаты УЗИ органов брюшной полости и биохимии крови — список документов есть в путеводителе <a href="/ru/putevoditel/dokumenty-v-sanatoriy">«Документы в санаторий»</a>.</p>'
                    . $this->img('zhelchnyy-cover.webp', 'Рыба на пару с овощами', 'После операции лучше есть часто и понемногу, отдавая предпочтение отварным и паровым блюдам')
                    . '<h2>Что помогает в санатории</h2>'
                    . '<ul><li><strong>Питьевой курс минеральной воды.</strong> Её пьют тёплой, без газа, по схеме врача: сколько, когда и какой температуры. Бутылочная вода «на глаз» может навредить.</li>'
                    . '<li><strong>Лечебное питание.</strong> Дробно, 5–6 раз в день, без жирного, жареного и острого. Как кормят в санаториях — в статье <a href="/ru/blog/lechebnoe-pitanie-v-sanatorii-kak-kormyat-diety">«Лечебное питание в санатории»</a>.</li>'
                    . '<li><strong>ЛФК и ходьба</strong> — движение помогает работе кишечника.</li>'
                    . '<li><strong>Ванны и физиотерапия</strong> — по назначению врача.</li>'
                    . '<li><strong>Консультации гастроэнтеролога и диетолога</strong> — чтобы составить меню, которое вы будете соблюдать дома.</li></ul>'
                    . $this->img('zhelchnyy-chay.webp', 'Чашка тёплого чая', 'Тёплое питьё небольшими порциями переносится легче холодного')
                    . '<h2>Где лечиться</h2>'
                    . '<p>Главный курорт для лечения пищеварения — <a href="/ru/hotels/borjomi-gruziya">Боржоми</a> с питьевыми минеральными водами: <a href="/ru/borjomi-palace-sanatoriy-2026">Borjomi Palace</a> и <a href="/ru/borjomi-likani-health-spa-centre">Borjomi Likani</a>. В Азербайджане — <a href="/ru/hotels/baku-azerbaydzhan/zhkt">санатории Баку с лечением ЖКТ</a>. Все варианты — на странице <a href="/ru/bolezni/zhkt">«Лечение ЖКТ»</a>. О соседних диагнозах — в статьях <a href="/ru/blog/lechenie-pecheni-i-zhelchnogo-puzyrya-v-sanatorii-2026">«Лечение печени и желчного пузыря»</a> и <a href="/ru/blog/lechenie-hronicheskogo-pankreatita-v-sanatorii">«Хронический панкреатит»</a>.</p>'
                    . '<h2>Когда сначала к врачу</h2>'
                    . '<p>Если появились сильная боль в правом боку, желтизна кожи или глаз, температура, тёмная моча — это повод срочно обследоваться, а не ехать в санаторий.</p>'
                    . '<h2>Частые вопросы</h2>'
                    . '<h3>Сколько дней нужно на курс?</h3><p>Обычно 12–21 день: питьевой курс действует не сразу.</p>'
                    . '<h3>Не знаю, какой санаторий выбрать</h3><p>Отправьте диагноз на <a href="/ru/konsultaciya-vracha">бесплатную консультацию врача</a> — подскажем.</p>'
                    . '<h3>Нужна ли предоплата?</h3><p>Нет, бронирование <a href="/ru/bez-predoplaty">без предоплаты</a>, оплата при заселении.</p>',
            ],
            // 5 ─ Keeping the effect at home
            [
                'slug' => self::SLUGS[4],
                'category' => 'Лечение и здоровье',
                'service' => 'park-naftalan-sanatoriy-2026',
                'image' => 'frontend/assets/img/blog/effekt-cover.webp',
                'popular' => false,
                'title' => 'Как сохранить эффект после санатория: 8 привычек на дом',
                'short' => 'Курс закончился, вы отдохнули и чувствуете себя лучше. Как не растерять результат за пару недель дома: упражнения, ходьба, питание, сон и когда планировать следующий курс.',
                'tags' => ['после санатория', 'советы', 'ЛФК', 'здоровый образ жизни', 'санаторий'],
                'body' => '<p>Последние дни в санатории обычно самые приятные: меньше болит, лучше спится, появились силы. Дома всё быстро возвращается на круги своя — работа, сидение за столом, перекусы на бегу. Эффект курса во многом зависит от того, что вы будете делать после него. Вот простые привычки, которые помогают его сохранить.</p>'
                    . '<h2>8 привычек после санатория</h2>'
                    . '<ol><li><strong>Заберите выписку и рекомендации.</strong> Перед отъездом попросите врача санатория записать, что продолжать дома и чего избегать. Покажите выписку своему врачу.</li>'
                    . '<li><strong>Продолжайте ЛФК.</strong> 15–20 минут упражнений, которым вас научили, каждый день дают больше, чем час раз в неделю. Сфотографируйте или запишите комплекс на телефон ещё в санатории.</li>'
                    . '<li><strong>Ходите пешком каждый день.</strong> Темп и расстояние — те же, что вы освоили на курорте.</li>'
                    . '<li><strong>Не бросайтесь в нагрузки в первые дни.</strong> После курса организм ещё перестраивается: тяжёлую работу, спорт и баню лучше вводить постепенно.</li>'
                    . '<li><strong>Сохраните режим питания.</strong> Если вам назначали диету, держите её хотя бы несколько недель. О диетах — в статье <a href="/ru/blog/lechebnoe-pitanie-v-sanatorii-kak-kormyat-diety">«Лечебное питание в санатории»</a>.</li>'
                    . '<li><strong>Спите в одно и то же время.</strong> Режим дня в санатории — часть лечения, о нём — в статье <a href="/ru/blog/rezhim-dnya-v-sanatorii-kak-prohodit-den">«Режим дня в санатории»</a>.</li>'
                    . '<li><strong>Следите за самочувствием.</strong> Если после курса временно усилились боли, это может быть отсроченная реакция на процедуры — подробнее в статье <a href="/ru/blog/balneologicheskaya-reaktsiya-obostrenie-v-sanatorii">«Бальнеологическая реакция»</a>. Если она не проходит, обратитесь к врачу.</li>'
                    . '<li><strong>Запланируйте следующий курс.</strong> Как часто ездить, рассказано в статье <a href="/ru/blog/kak-chasto-ezdit-v-sanatoriy-povtornyy-kurs">«Повторный курс»</a>.</li></ol>'
                    . $this->img('effekt-cover.webp', 'Утренняя прогулка', 'Ежедневная ходьба — самый простой способ продлить эффект курса')
                    . '<h2>Если лечились нафталаном</h2>'
                    . '<p>Многие спрашивают, можно ли продолжать нафталан дома. В аптеках и магазинах продают кремы и мази с нафталаном, но это не то же самое, что ванны и аппликации в санатории. Подробнее — в статьях <a href="/ru/blog/produktsiya-naftalana-kremy-mazi-mylo-naftalanovaya-neft">«Продукция Нафталана»</a> и <a href="/ru/blog/naftalanovaya-maz-maslo-instruktsiya-pokazaniya-i-lechenie-v-sanatorii">«Нафталановая мазь и масло»</a>. Применять их лучше по совету врача.</p>'
                    . $this->img('effekt-zaryadka.webp', 'Утренняя зарядка дома', 'Комплекс ЛФК из санатория можно делать дома на обычном коврике')
                    . '<h2>Частые вопросы</h2>'
                    . '<h3>Когда виден результат курса?</h3><p>У части процедур эффект накапливается и проявляется не сразу, а через несколько недель после возвращения.</p>'
                    . '<h3>Можно ли забронировать следующий курс заранее?</h3><p>Да. Следите за <a href="/ru/akcii">акциями</a>, бронирование <a href="/ru/bez-predoplaty">без предоплаты</a>.</p>'
                    . '<h3>Остались вопросы о лечении?</h3><p>Задайте их на <a href="/ru/konsultaciya-vracha">бесплатной консультации врача</a>.</p>',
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
