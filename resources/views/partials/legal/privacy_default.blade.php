{{-- Audit 06.12.2026: shown instead of the template text that came with the purchased script
     («A Privacy Policy is a legal document…»). Based on what the site really collects:
     booking / consultation forms, Yandex Metrika (Webvisor), Google Tag Manager / Ads / Analytics,
     Facebook Pixel, cookies. Edit in Admin → Privacy Policy to replace it. --}}
@php
    $pvRu = app()->getLocale() !== 'en';
    $pvName = company_fact('legal_name');
    $pvEmail = company_fact('email');
    $pvPhone = company_fact('phone_main');
    $pvAddr = company_fact('office_address');
    $pvVoen = company_fact('voen');
@endphp
<div class="gs-legal">
@if ($pvRu)
    <h2>Политика конфиденциальности</h2>
    <p>Эта политика объясняет, какие данные собирает сайт gosanatorium.com, зачем они нужны и как с ними обращается {{ $pvName }}{{ $pvVoen !== '' ? ' (VÖEN ' . $pvVoen . ')' : '' }}, {{ $pvAddr }} (далее — «GoSanatorium», «мы»).</p>

    <h3>1. Какие данные мы получаем</h3>
    <ul>
        <li><strong>Данные из заявок и бронирований:</strong> имя и фамилия, телефон, e-mail, страна и город, даты заезда и выезда, число взрослых и детей, выбранный санаторий и номер, ваш комментарий.</li>
        <li><strong>Данные из формы консультации:</strong> имя, телефон, удобный способ связи, описание диагноза или вопроса, если вы его пишете. Медицинские сведения вы сообщаете добровольно и только в объёме, нужном для подбора санатория.</li>
        <li><strong>Переписка</strong> в WhatsApp, Telegram, по телефону и e-mail, если вы пишете нам туда.</li>
        <li><strong>Технические данные:</strong> IP-адрес, тип браузера и устройства, страницы, которые вы открывали, источник перехода, файлы cookie.</li>
    </ul>

    <h3>2. Зачем они нужны</h3>
    <ul>
        <li>чтобы подобрать санаторий, проверить наличие мест и оформить бронирование;</li>
        <li>чтобы связаться с вами и прислать подтверждение, условия оплаты и отмены;</li>
        <li>чтобы ответить на вопросы и помочь с трансфером;</li>
        <li>чтобы понимать, как работает сайт, и улучшать его (статистика посещений, эффективность рекламы).</li>
    </ul>

    <h3>3. Кому мы передаём данные</h3>
    <ul>
        <li><strong>Санаторию</strong>, который вы выбрали, — только данные, нужные для бронирования (ФИО, даты, состав гостей, контакты).</li>
        <li><strong>Перевозчику</strong>, если вы заказали трансфер, — имя, телефон, дата и место встречи.</li>
        <li><strong>Сервисам аналитики и рекламы:</strong> Яндекс Метрика (включая Вебвизор — запись действий на странице без ввода паролей и платёжных данных), Google Tag Manager, Google Analytics, Google Ads, Meta (Facebook) Pixel. Они получают технические данные и сведения о действиях на сайте, но не содержимое ваших заявок.</li>
    </ul>
    <p>Мы не продаём персональные данные и не передаём их третьим лицам для их собственной рекламы.</p>

    <h3>4. Cookie</h3>
    <p>Сайт использует cookie, чтобы запоминать язык и валюту, работать с формами и считать статистику. Вы можете запретить или удалить cookie в настройках браузера; часть функций сайта при этом может работать хуже.</p>

    <h3>5. Сколько мы храним данные</h3>
    <p>Данные заявок и бронирований храним столько, сколько нужно для оказания услуги и учёта, а также для ответа на ваши обращения после поездки. По вашему запросу удаляем их раньше, если закон не требует их хранить.</p>

    <h3>6. Ваши права</h3>
    <p>Вы можете узнать, какие ваши данные у нас есть, исправить их, отозвать согласие или попросить удалить их. Напишите на <a href="mailto:{{ $pvEmail }}">{{ $pvEmail }}</a> или позвоните {{ $pvPhone }}.</p>

    <h3>7. Защита данных</h3>
    <p>Сайт работает по защищённому протоколу HTTPS. Доступ к заявкам есть только у сотрудников, которые обрабатывают бронирования.</p>

    <h3>8. Изменения</h3>
    <p>Мы можем обновлять эту политику. Актуальная версия всегда находится на этой странице.</p>
    <p class="gs-legal__meta">Последнее обновление: 6 декабря 2026 г.</p>
@else
    <h2>Privacy Policy</h2>
    <p>This policy explains what data gosanatorium.com collects, why, and how {{ $pvName }}, {{ $pvAddr }} («GoSanatorium», «we») handles it.</p>
    <h3>1. Data we receive</h3>
    <ul>
        <li><strong>Booking and enquiry forms:</strong> first and last name, phone, e-mail, country and city, check-in and check-out dates, number of adults and children, the chosen sanatorium and room, your comment.</li>
        <li><strong>Consultation form:</strong> name, phone, preferred contact channel and, if you choose to write it, a description of your condition. Medical details are given voluntarily and only as needed to choose a sanatorium.</li>
        <li><strong>Messages</strong> you send us by WhatsApp, Telegram, phone or e-mail.</li>
        <li><strong>Technical data:</strong> IP address, browser and device, pages visited, referral source, cookies.</li>
    </ul>
    <h3>2. Why we use it</h3>
    <p>To choose a sanatorium, check availability and make the booking; to contact you and send the confirmation with payment and cancellation terms; to answer questions and arrange transfers; to measure and improve the website and our advertising.</p>
    <h3>3. Who receives it</h3>
    <p>The sanatorium you chose (only what the booking needs), the transfer driver if you ordered a transfer, and analytics and advertising services: Yandex Metrica (including Webvisor session replay, without passwords or payment data), Google Tag Manager, Google Analytics, Google Ads and Meta (Facebook) Pixel. We do not sell personal data.</p>
    <h3>4. Cookies</h3>
    <p>Cookies keep your language and currency, make forms work and count visits. You can block or delete them in your browser settings.</p>
    <h3>5. Retention and your rights</h3>
    <p>We keep booking data as long as needed to provide the service and keep records. You can ask to see, correct or delete your data at <a href="mailto:{{ $pvEmail }}">{{ $pvEmail }}</a> or {{ $pvPhone }}.</p>
    <p class="gs-legal__meta">Last updated: 6 December 2026.</p>
@endif
</div>
