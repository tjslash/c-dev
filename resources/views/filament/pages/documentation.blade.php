<x-filament-panels::page>
    <style>
    :root {
        --bg: #ffffff;
        --fg: #1f2328;
        --muted: #57606a;
        --border: #d0d7de;
        --accent: #0969da;
        --code-bg: #f6f8fa;
        --table-head: #f6f8fa;
        --table-stripe: #fafbfc;
        --warn-bg: #fff8c5;
        --warn-border: #d4a72c;
        --info-bg: #ddf4ff;
        --info-border: #54aeff;
    }
    h2 {
        font-size: 1.5em;
        border-bottom: 1px solid var(--border);
        padding-bottom: 0.3em;
        margin-top: 2.2em;
    }
    h3 { font-size: 1.2em; margin-top: 1.8em; }
    h4 { font-size: 1em; margin-top: 1.4em; }
    a { color: var(--accent); text-decoration: none; }
    code {
        background: var(--code-bg);
        padding: 0.15em 0.4em;
        border-radius: 4px;
        font-family: ui-monospace, SFMono-Regular, "SF Mono", Menlo, Consolas, monospace;
        font-size: 0.9em;
    }
    pre {
        background: var(--code-bg);
        padding: 14px 16px;
        border-radius: 6px;
        overflow-x: auto;
        border: 1px solid var(--border);
    }
    pre code { background: transparent; padding: 0; }
    table {
        border-collapse: collapse;
        width: 100%;
        font-size: 0.95em;
        display: block;
        overflow-x: auto;
    }
    th, td {
        border: 1px solid var(--border);
        padding: 8px 12px;
        text-align: left;
        vertical-align: top;
    }
    th { background: var(--table-head); font-weight: 600; }
    tr:nth-child(even) td { background: var(--table-stripe); }
    blockquote {
        border-left: 4px solid var(--border);
        color: var(--muted);
        padding: 0.2em 1em;
        margin-left: 0;
        background: var(--code-bg);
        border-radius: 4px;
    }
    .toc {
        background: var(--code-bg);
        border: 1px solid var(--border);
        border-radius: 6px;
        padding: 16px 24px;
        margin-bottom: 32px;
    }
    .toc ul { list-style: none; padding-left: 0; }
    .toc > ul > li { margin: 4px 0; font-weight: 600; }
    .toc ul ul { padding-left: 1.2em; font-weight: 400; margin: 2px 0 8px; }
    .toc ul ul ul { padding-left: 1.2em; font-weight: 400; }
    hr {
        border: 0;
        height: 1px;
        background: var(--border);
        margin: 32px 0;
    }
    </style>
    
    <small style="font-weight:400;font-size:0.6em;color:var(--muted)">catalog.itblag.ru — сервис управления каталогом товаров</small>

    <div class="toc">
    <strong>Содержание</strong>
    <ul>
    <li><a href="#intro">1. Введение и цели</a></li>
    <li><a href="#scope">2. Объём работ и границы</a></li>
    <li><a href="#arch">3. Архитектура</a>
        <ul>
        <li>3.1. Стек</li>
        <li>3.2. Компоненты</li>
        <li>3.3. Взаимодействие с CRM и Manticore</li>
        </ul>
    </li>
    <li><a href="#roles">4. Роли и права</a>
        <ul>
        <li>4.1. Матрица доступа</li>
        <li>4.2. Filament Shield / policies</li>
        </ul>
    </li>
    <li><a href="#data">5. Модель данных</a>
        <ul>
        <li>5.1. Основные таблицы</li>
        <li>5.2. Связи и инварианты</li>
        <li>5.3. Отличия от «старого» ТЗ</li>
        </ul>
    </li>
    <li><a href="#admin">6. Админка (Filament)</a>
        <ul>
        <li>6.1. Навигация и разделы</li>
        <li>6.2. Dashboard и аналитика</li>
        <li>6.3. Формы и сценарии редактора</li>
        </ul>
    </li>
    <li><a href="#bp">7. Бизнес-процессы</a>
        <ul>
        <li>7.1. Категории</li>
        <li>7.2. Бренды и синонимы</li>
        <li>7.3. Модели и комплектации</li>
        <li>7.4. Характеристики и значения</li>
        <li>7.5. Расценки</li>
        <li>7.6. Документы и фото</li>
        <li>7.7. Теги и подборки</li>
        <li>7.8. Запросы сотрудников</li>
        <li>7.9. Публикация</li>
        <li>7.10. Импорт legacy</li>
        </ul>
    </li>
    <li><a href="#search">8. Поиск и Manticore</a></li>
    <li><a href="#api-public">9. REST API для сайта</a></li>
    <li><a href="#api-crm">10. REST API для CRM</a></li>
    <li><a href="#sso">11. SSO с CRM</a></li>
    <li><a href="#dash">12. Dashboard: метрики и графики</a></li>
    <li><a href="#nf">13. Нефункциональные требования</a></li>
    <li><a href="#qa">14. QA и критерии приёмки</a></li>
    <li><a href="#delivery">15. Поставка</a></li>
    <li><a href="#appendix">16. Приложения</a></li>
    </ul>
    </div>

    <h2 id="intro">1. Введение и цели</h2>

    <p><strong>Назначение.</strong> <code>catalog.itblag.ru</code> — внутренний сервис управления каталогом техники (и запчастей) для компании СТМ-ДВ. Сервис:</p>
    <ul>
    <li>ведёт <strong>модели техники</strong>, <strong>комплектации</strong>, <strong>характеристики</strong>, <strong>расценки</strong>, <strong>фото/документы</strong>;</li>
    <li>готовит данные для <strong>публичного сайта</strong> (REST API + полнотекстовый поиск);</li>
    <li>интегрируется с <strong>CRM itblag.ru</strong> (SSO, справочники, КП, запросы сотрудников).</li>
    </ul>

    <p><strong>Цели MVP.</strong></p>
    <ol>
    <li>Админка на Laravel 13 + Filament 5 для категорий, брендов, моделей, комплектаций, характеристик, расценок, документов и фото.</li>
    <li>Manticore Search — индекс <code>products</code> и <code>variants</code>, фасеты по категориям/брендам/характеристикам.</li>
    <li>REST API для фронта: категории, листинги, карточки, фильтры/фасеты.</li>
    <li>SSO через CRM itblag.ru (OAuth2/OIDC), синхронизация справочников.</li>
    <li>Роли: администраторы, СЕО, контент-менеджеры, экономисты.</li>
    <li>Dashboard: актуальная статистика и графики.</li>
    </ol>

    <h2 id="scope">2. Объём работ и границы</h2>

    <table>
    <thead><tr><th>В объёме MVP</th><th>Вне объёма MVP (Phase 2)</th></tr></thead>
    <tbody>
    <tr><td>
    <ul>
    <li>Админка по схеме БД (категории, бренды и псевдонимы, шасси, установки, модели, комплектации).</li>
    <li>EAV-характеристики и значения (модель + комплектация).</li>
    <li>Расценки комплектаций, «цена от» по модели.</li>
    <li>Документы и фото (S3-совместимое хранилище).</li>
    <li>Теги (rule-based).</li>
    <li>SSO с CRM + синхронизация справочников городов/пользователей.</li>
    <li>Manticore (полная и инкрементальная индексация, фасеты).</li>
    <li>Публичный API: категории, список товаров, карточка, фасеты.</li>
    <li>API для CRM: модели/комплектации/цены/КП, поиск, создание запросов.</li>
    <li>Dashboard.</li>
    <li>Импорт legacy-записей (CSV/Excel) с маппингом.</li>
    </ul>
    </td><td>
    <ul>
    <li>Публичный сайт (только API).</li>
    <li>Запчасти (part_categories, карточки запчастей) — API и админка заложены, UI — Phase 2.</li>
    <li>Мультивалютность и сложные схемы НДС.</li>
    <li>Наличие в нескольких городах на одной комплектации.</li>
    <li>Сравнение моделей на сайте (админка хранит состав — API отдаёт).</li>
    <li>Полная аналитика (BI).</li>
    </ul>
    </td></tr>
    </tbody>
    </table>

    <h2 id="arch">3. Архитектура</h2>

    <h3>3.1. Стек</h3>
    <table>
    <thead><tr><th>Слой</th><th>Технологии</th></tr></thead>
    <tbody>
    <tr><td>Backend</td><td>Laravel 13, PHP 8.5, MySQL 8.4, Redis (кэш, очереди, сессии)</td></tr>
    <tr><td>Админка</td><td>Filament 5</td></tr>
    <tr><td>Поиск</td><td>Manticore Search (RT-индексы + plain для полной переиндексации)</td></tr>
    <tr><td>Файлы</td><td>S3-совместимое хранилище</td></tr>
    <tr><td>Очереди</td><td>Redis + Laravel Queue (воркеры: индексация, скачивание изображений, импорт)</td></tr>
    <tr><td>Аутентификация</td><td>SSO с CRM</td></tr>
    <tr><td>Инфраструктура</td><td>Docker Compose (Laravel Sail) локально; CI GitHub Actions;</td></tr>
    </tbody>
    </table>

    <h3>3.2. Компоненты</h3>
    <pre><code>┌────────────────────┐       ┌─────────────────────┐       ┌──────────────────┐
    │  CRM itblag.ru     │◄─────►│  catalog.itblag.ru  │◄─────►│  Публичный сайт  │
    │  (SSO, справочники)│  API  │  (Laravel + Filament)│  API  │  (фронт)         │
    └────────────────────┘       └─────────┬───────────┘       └──────────────────┘
                                        │
                                ┌─────────┴───────────┐
                                │  MySQL / Redis      │
                                │  S3 (файлы)         │
                                │  Manticore          │
                                └─────────────────────┘</code></pre>

    <h3>3.3. Взаимодействие с CRM и Manticore</h3>
    <ul>
    <li><strong>CRM → catalog</strong>: SSO-вход сотрудника;</li>
    <li><strong>catalog → CRM</strong>: выбор комплектации/расценки для КП; передача актуальной цены и характеристик; создание <code>catalog_request</code> из CRM.</li>
    <li><strong>catalog → Manticore</strong>: outbox + воркер (upsert/delete), полная переиндексация по cron.</li>
    <li><strong>catalog → сайт</strong>: REST API с токеном/публичными эндпоинтами + кэш ответов (Redis, TTL 60–300 с).</li>
    </ul>

    <h2 id="roles">4. Роли и права</h2>

    <h3>4.1. Матрица доступа</h3>
    <table>
    <thead>
    <tr>
    <th>Действие</th>
    <th>Администратор</th>
    <th>СЕО</th>
    <th>Контент-менеджер</th>
    <th>Экономист</th>
    </tr>
    </thead>
    <tbody>
    <tr><td>Просмотр всех разделов</td><td>✓</td><td>✓</td><td>✓</td><td>✓</td></tr>
    <tr><td>Управление категориями / брендами</td><td>✓</td><td>✓</td><td>✓</td><td>—</td></tr>
    <tr><td>Создание/редактирование моделей</td><td>✓</td><td>✓</td><td>✓</td><td>—</td></tr>
    <tr><td>Создание/редактирование комплектаций</td><td>✓</td><td>✓</td><td>✓</td><td>✓ (без публикации)</td></tr>
    <tr><td>Управление характеристиками и связями с категориями</td><td>✓</td><td>✓</td><td>✓</td><td>—</td></tr>
    <tr><td>Заполнение характеристик модели/комплектации</td><td>✓</td><td>✓</td><td>✓</td><td>✓</td></tr>
    <tr><td>Управление расценками</td><td>✓</td><td>—</td><td>—</td><td>✓</td></tr>
    <tr><td>Загрузка документов / фото</td><td>✓</td><td>—</td><td>✓</td><td>✓ (только к своим расценкам/комплектациям)</td></tr>
    <tr><td>Публикация модели / комплектации</td><td>✓</td><td>✓</td><td>✓</td><td>—</td></tr>
    <tr><td>Архивирование (soft delete)</td><td>✓</td><td>✓</td><td>—</td><td>—</td></tr>
    <tr><td>Восстановление из архива</td><td>✓</td><td>✓</td><td>—</td><td>—</td></tr>
    <tr><td>Управление пользователями и ролями</td><td>✓</td><td>—</td><td>—</td><td>—</td></tr>
    <tr><td>Управление тегами (правила)</td><td>✓</td><td>✓</td><td>✓</td><td>—</td></tr>
    <tr><td>Импорт legacy</td><td>✓</td><td>—</td><td>✓</td><td>—</td></tr>
    <tr><td>Просмотр дашборда</td><td>✓</td><td>✓</td><td>✓</td><td>✓</td></tr>
    </tbody>
    </table>

    <h2 id="data">5. Модель данных</h2>

    <h3>5.1. Основные таблицы</h3>

    <table>
    <thead><tr><th>Таблица / Eloquent</th><th>Назначение и ключевые поля</th></tr></thead>
    <tbody>
    <tr><td><code>categories</code> / <code>Category</code></td><td>Дерево техники. <code>parent_id → categories</code>, <code>path</code>, <code>depth</code>, <code>title</code>, <code>slug</code> (unique), <code>description</code>, <code>image</code>, <code>is_active</code>, <code>sort_order</code>, <code>deleted_at</code>.</td></tr>
    <tr><td><code>manufacturers</code> / <code>Manufacturer</code></td><td>Бренды. <code>title</code>, <code>slug</code> (unique), <code>description</code>, <code>logo</code>, <code>is_active</code>, <code>deleted_at</code>.</td></tr>
    <tr><td><code>manufacturer_aliases</code> / <code>ManufacturerAlias</code></td><td>Синонимы бренда для поиска. <code>manufacturer_id</code>, <code>alias</code>, <code>normalized_alias</code>. Unique по (brand, normalized).</td></tr>
    <tr><td><code>products</code> / <code>Product</code></td><td><strong>Модель техники.</strong> <code>category_id</code>, <code>manufacturer_id</code>, <code>title</code>, <code>slug</code> (unique), <code>sku</code> (factory_code), <code>chassis_model_id</code> (опц.), <code>attachment_type_id</code> (опц.), <code>attachment_manufacturer_id</code> (опц.), <code>identity_key</code> (unique, nullable), <code>owner_id → users</code>, <code>description</code>, <code>status</code> (draft/published/archived), <code>is_featured</code>, <code>is_active</code>, <code>view_count</code>, <code>meta_*</code>, <code>deleted_at</code>.</td></tr>
    <tr><td><code>product_variants</code> / <code>ProductVariant</code></td><td><strong>Комплектация.</strong> <code>product_id</code>, <code>title</code>, <code>slug</code> (unique), <code>code</code> (unique), <code>price</code>/<code>old_price</code> (кэш актуальной цены — источник в <code>variant_prices</code>), <code>currency_id</code> (обязательная связь с <code>currencies</code>), <code>stock_status</code> (in_stock/on_order/out_of_stock), <code>city_id</code> (обязателен при in_stock), <code>factory_variant_code</code> (опц.), <code>attachment_model_id</code> (опц.), <code>identity_key</code> (unique по product), <code>is_active</code>, <code>publication_status</code>, <code>sort_order</code>, <code>deleted_at</code>.</td></tr>
    <tr><td><code>units</code></td><td>Единицы измерения.</td></tr>
    <tr><td><code>characteristics</code> / <code>Characteristic</code></td><td>Справочник характеристик. <code>code</code> (nullable, unique), <code>title</code>, <code>type</code> (int/decimal/string/list/bool), <code>unit_id</code>, <code>is_multiple</code>, <code>is_active</code>, <code>sort_order</code>, <code>deleted_at</code>.</td></tr>
    <tr><td><code>characteristic_options</code> / <code>CharacteristicOption</code></td><td>Опции для type=list. <code>characteristic_id</code>, <code>value</code>, <code>sort_order</code>, <code>deleted_at</code>. Unique по (char, value).</td></tr>
    <tr><td><code>category_characteristics</code> / <code>CategoryCharacteristic</code></td><td>Связь категории и характеристики. <code>is_required</code>, <code>is_variant</code> (участвует в комплектациях), <code>is_filterable</code>, <code>is_short</code> (показывать в карточке списка), <code>sort_order</code>.</td></tr>
    <tr><td><code>product_characteristic_values</code></td><td>EAV значений. <code>product_id</code>, <code>product_variant_id</code> (NULL = значение модели), <code>characteristic_id</code>, типизированные колонки: <code>value_int</code>, <code>value_decimal</code>, <code>value_string</code>, <code>value_bool</code>, <code>value_option_id</code>. CHECK «ровно одно значение».</td></tr>
    <tr><td><code>product_images</code> / <code>ProductImage</code></td><td>Фото модели/комплектации. <code>product_id</code>, <code>product_variant_id</code> (опц.), <code>file_path</code>, <code>alt</code>, <code>is_main</code>, <code>sort_order</code>, <code>deleted_at</code>. Не более одной обложки на владельца — валидация.</td></tr>
    <tr><td><code>product_documents</code> / <code>ProductDocument</code></td><td>Документы. <code>product_id</code>, <code>product_variant_id</code> (опц.), <code>title</code>, <code>file_path</code>, <code>file_type</code>, <code>file_size</code>, <code>document_date</code> (опц.), <code>supersedes_id</code> (опц.), <code>visibility</code>, <code>uploaded_by_id</code>, <code>deleted_at</code>.</td></tr>
    <tr><td><code>variant_prices</code> / <code>VariantPrice</code></td><td>Расценки комплектации. <code>product_variant_id</code>, <code>calculated_at</code>, <code>valid_from</code>, <code>valid_until</code> (опц.), <code>currency</code>, <code>cost_amount</code> (опц.), <code>sale_amount</code>, <code>vat_mode</code>, <code>vat_rate</code>, <code>terms</code>, <code>created_by_id</code>, <code>status</code> (draft/approved/revoked), <code>is_catalog_price</code>, <code>is_public</code>. Суммы <code>DECIMAL(18,2)</code>.</td></tr>
    <tr><td><code>tags</code> / <code>Tag</code></td><td>Подборки по правилам. <code>title</code>, <code>slug</code> (unique), <code>description</code>, <code>image</code>, <code>rules_json</code> (NOT NULL), <code>is_active</code>, <code>sort_order</code>, <code>deleted_at</code>.</td></tr>
    <tr><td><code>settings</code></td><td>key/value настройки.</td></tr>
    <tr><td><code>users</code> (из CRM)</td><td>Синхронизированная запись сотрудника. <code>external_id</code> (CRM), <code>email</code>, <code>name</code>, <code>role</code>, timestamps. <code>deleted_at</code> — не удаляем, а помечаем неактивным (не блокирует FK).</td></tr>
    </tbody>
    </table>

    <h3>5.2. Связи и инварианты</h3>
    <ul>
    <li><strong>Деревья категорий</strong> — <code>path</code> + <code>parent_id</code>, <code>depth</code>, без циклов (валидация в сервисе).</li>
    <li><strong>Модель → одна категория</strong>. <code>category_id</code> NOT NULL.</li>
    <li><strong>Комплектация → одна модель</strong>. Бренд и функция установки комплектации должны соответствовать родительской модели (проверка в сервисе + constraint-чек на уровне сервиса).</li>
    <li><strong>Характеристики категории</strong> — единственный источник правил: обязательность, область (model/variant/both), фильтруемость, короткая карточка, участие в ключе идентичности.</li>
    <li><strong>Значения</strong> — на модели или на комплектации.</li>
    <li><strong>Расценки</strong>: пересечение периодов для <code>is_catalog_price = true</code> запрещено (транзакция + блокировка строки комплектации).</li>
    <li><strong>Файлы</strong>: ровно один FK на владельца (модель или комплектация) для фото; для документов — модель/комплектация/расценка.</li>
    <li><strong>Архивирование</strong>: все самостоятельные сущности — <code>deleted_at</code> (soft delete). Физическое удаление запрещено; FK от рабочих записей — <code>RESTRICT</code>.</li>
    <li><strong>Уникальность slug/code</strong> — на уровне БД, с учётом soft delete — ответственность приложения (валидация + переиспользование через смену slug при архивировании).</li>
    </ul>

    <h2 id="admin">6. Админка (Filament)</h2>

    <h3>6.1. Навигация и разделы</h3>
    <ul>
    <li><strong>Каталог</strong>: Категории, Производители, Товары, Комплектации.</li>
    <li><strong>Характеристики</strong>: Справочник характеристик, Опции, Единицы измерения</li>
    <li><strong>Цены</strong>: Расценки (с фильтром по статусу и комплектации).</li>
    <li><strong>Подборки</strong>: Теги.</li>
    <li><strong>Администрирование</strong>: Пользователи, Роли и права, Настройки.</li>
    <li><strong>Аналитика</strong>: Dashboard.</li>
    </ul>

    <h3>6.2. Dashboard и аналитика</h3>
    <p>См. <a href="#dash">§12</a>. Реализуется через <code>Filament\Widgets</code> (StatsOverview + ChartWidgets).</p>

    <h3>6.3. Формы и сценарии редактора</h3>

    <h4>Товары</h4>
    <ol>
    <li>Первые поля формы: <strong>категория</strong>, <strong>производитель</strong>.</li>
    <li>Далее: <strong>алиас</strong>, <strong>описание</strong>.</li>
    <li>Блок <strong>«Характеристики»</strong> — поля генерируются из <code>category_characteristics</code> (для <code>scope in (model, both)</code>). Обязательность, фильтруемость, короткая карточка — из настроек категории.</li>
    <li>Блок <strong>«Комплектации»</strong> — Relation Manager со списком вариантов и переходом к форме.</li>
    <li>Блок <strong>«Изображения»</strong>.</li>
    <li>Блок <strong>«Документы»</strong>.</li>
    <li>Блок <strong>«SEO»</strong>.</li>
    <li>Кнопки: <em>Сохранить черновик</em>, <em>Опубликовать</em> (проверка обязательных характеристик), <em>Архивировать</em>.</li>
    <li>При сохранении: пересчёт <code>identity_key</code> по правилам категории, проверка уникальности, при конфликте — ссылка на существующую запись.</li>
    </ol>

    <h4>Комплектация</h4>
    <ol>
    <li>Родительская модель (breadcrumb).</li>
    <li>Заголовок, внутренний код (auto-generated, editable), заводской код (опц.).</li>
    <li><strong>Наличие</strong>: in_stock/on_order/out_of_stock; при in_stock — <strong>город обязателен</strong> (из справочника CRM).</li>
    <li>Точная модель установки (опц.) — валидация бренда и функции против родительской модели.</li>
    <li>Расценки (Relation Manager).</li>
    <li>Кнопки: <em>Черновик</em>, <em>Опубликовать</em>, <em>Архивировать</em>.</li>
    </ol>

    <h2 id="bp">7. Бизнес-процессы</h2>

    <h3>7.1. Категории</h3>
    <pre><code>Создать → указать родителя → slug (auto, editable) → фото → описание → активность
        → (опц.) настройка характеристик (category_characteristics)
        → публикация</code></pre>
    <ul>
    <li>Перемещение узла: обновляется <code>path</code>/<code>depth</code> у всего поддерева в одной транзакции.</li>
    <li>Архивирование: проверка «нет активных моделей и подкатегорий» либо каскадный soft delete поддерева (выбор в настройках).</li>
    </ul>

    <h3>7.2. Бренды и синонимы</h3>
    <ul>
    <li>Создание бренда → <code>slug</code> (auto) → логотип → описание → активность.</li>
    <li>Добавление синонимов (Relation Manager) — нормализация (<code>mb_strtolower</code>, trim, транслит-стабильно) и unique по (brand, normalized).</li>
    <li>Синонимы участвуют в поиске Manticore (поле <code>manufacturer_aliases</code>) и в проверке дублей модели (см. §7.3).</li>
    </ul>

    <h3>7.3. Товары и комплектации</h3>
    <ol>
    <li>Менеджер/контент-менеджер создаёт товар: категория, бренд → заголовок → описание.</li>
    <li>Заполняет характеристики уровня модели.</li>
    <li>Создаёт одну или несколько комплектаций.</li>
    <li>Экономист добавляет расценки.</li>
    <li>После заполнения обязательных полей — публикация.</li>
    </ol>

    <h3>7.4. Характеристики и значения</h3>
    <ul>
    <li>Администратор/контент-менеджер заводит характеристики в справочнике (title, type, unit, is_multiple).</li>
    <li>Для type=list — опции.</li>
    <li>Для категории — включение характеристик с флагами <code>is_required</code>, <code>is_variant</code>, <code>is_filterable</code>, <code>is_short</code>, <code>sort_order</code>.</li>
    <li>Значения вводятся в формах модели/комплектации; валидация по типу и принадлежности опций нужной характеристике.</li>
    </ul>

    <h3>7.5. Расценки</h3>

    <h3>7.6. Документы и фото</h3>
    <ul>
    <li>Загрузка — S3-совместимое хранилище. Файл адресуется по <code>storage_key</code>.</li>
    <li><strong>Фото</strong>: ровно один владелец (модель или комплектация), не более одной обложки, сортировка, публичность.</li>
    <li><strong>Документы</strong>: ровно один владелец из (модель / комплектация / расценка), тип, дата, версия через <code>supersedes_id</code>, видимость.</li>
    <li>Физическое удаление запрещено — только архивирование (soft delete).</li>
    </ul>

    <h3>7.7. Теги и подборки</h3>
    <ul>
    <li>Тег создаётся правилом (<code>rules_json</code>): категории, бренды, диапазоны характеристик, опции.</li>
    <li>Воркер <code>TagRulesBuilder</code> по cron и при изменениях собирает <code>product_tag_cache</code>.</li>
    <li>Manticore читает <code>tag_ids</code> из кэша — фильтр по тегу в листинге.</li>
    <li>Публичный API: <code>GET /api/v1/tags</code>, <code>GET /api/v1/products?tag={slug}</code>.</li>
    </ul>

    <h2 id="search">8. Поиск и Manticore</h2>

    <h3>8.1. Индексы</h3>
    <ul>
    <li><code>products</code> — модель: title, description, категория (включая предков), бренд, шасси, установка, tag_ids, агрегаты по вариантам (price_min/max, variants_count, stock_rank), атрибуты характеристик <code>attr_&lt;code&gt;</code> для <code>is_filterable</code>.</li>
    <li><code>variants</code> — комплектация: цена, наличие, город, атрибуты варианта.</li>
    <li><code>categories</code>, <code>manufacturers</code>, <code>tags</code> — справочные индексы для подсказок/автокомплита.</li>
    </ul>

    <h3>8.2. Синхронизация</h3>
    <ul>
    <li>Outbox-таблица + воркер (<code>REPLACE INTO</code> / <code>DELETE</code>).</li>
    <li>Триггеры на <code>products</code>, <code>product_variants</code>, <code>product_characteristic_values</code>, <code>product_images</code>, <code>variant_prices</code>, <code>categories</code>, <code>manufacturers</code>.</li>
    <li>Полная переиндексация — <code>indexer --all --rotate</code> по ночному cron.</li>
    </ul>

    <h3>8.3. Фасеты</h3>
    <ul>
    <li>По категориям (включая подкатегории — через <code>category_ids</code>), брендам, тегам.</li>
    <li>По характеристикам с <code>is_filterable=1</code>: range (int/decimal), in (list, bool).</li>
    <li>Счётчики в фасетах — через <code>FACET</code> Manticore.</li>
    </ul>

    <h3>8.4. Кэш</h3>
    <ul>
    <li>Ответы API листинга — Redis, TTL 60–300 с, ключ = хэш параметров.</li>
    <li>Инвалидация — по outbox-событиям на тег/категорию.</li>
    </ul>

    <h2 id="api-public">9. REST API для сайта</h2>

    <p><strong>База</strong>: <code>/api/v1</code>. Аутентификация: публичные эндпоинты — без токена; для превью и служебных — Sanctum-токен.</p>

    <table>
    <thead><tr><th>Метод</th><th>Путь</th><th>Назначение</th></tr></thead>
    <tbody>
    <tr><td>GET</td><td><code>/categories</code></td><td>Дерево категорий (с опциональным <code>?flat=1</code>)</td></tr>
    <tr><td>GET</td><td><code>/categories/{slug}</code></td><td>Категория + доступные фильтры (фасеты)</td></tr>
    <tr><td>GET</td><td><code>/manufacturers</code></td><td>Бренды</td></tr>
    <tr><td>GET</td><td><code>/manufacturers/{slug}</code></td><td>Карточка бренда</td></tr>
    <tr><td>GET</td><td><code>/products</code></td><td>Листинг: <code>category</code>, <code>manufacturer</code>, <code>tag</code>, <code>attrs[code]=…</code>, <code>sort</code>, <code>page</code>, <code>per_page</code></td></tr>
    <tr><td>GET</td><td><code>/products/{slug}</code></td><td>Карточка модели: описание, характеристики, варианты, медиа</td></tr>
    <tr><td>GET</td><td><code>/products/{slug}/variants</code></td><td>Комплектации модели</td></tr>
    <tr><td>GET</td><td><code>/facets</code></td><td>Фасеты по параметрам листинга</td></tr>
    <tr><td>GET</td><td><code>/tags</code></td><td>Список тегов</td></tr>
    <tr><td>GET</td><td><code>/search/suggest</code></td><td>Автокомплит</td></tr>
    <tr><td>GET</td><td><code>/comparison/{slug}</code></td><td>Состав столбцов сравнения + значения вариантов</td></tr>
    </tbody>
    </table>

    <h3>9.1. Пример ответа <code>GET /api/v1/products?category=avtovyshki&amp;sort=price_asc</code></h3>
    <pre><code>{
    "data": [
        {
        "id": 123,
        "slug": "avtovyshka-mtz-28",
        "title": "Автовышка на шасси ISUZU 28 м",
        "category": { "id": 5, "slug": "avtovyshki", "title": "Автовышки" },
        "manufacturer": { "id": 7, "slug": "isuzu", "title": "ISUZU" },
        "price_from": 4500000,
        "currency": "RUB",
        "stock_rank": 1,
        "variants_count": 2,
        "cover_image": "https://cdn.itblag.ru/products/123/cover.jpg",
        "short_attributes": [
            { "code": "working_height", "title": "Рабочая высота", "value": "28", "unit": "м" },
            { "code": "chassis_model", "title": "Шасси", "value": "ISUZU NQR 71" }
        ],
        "tags": ["popular"]
        }
    ],
    "meta": { "page": 1, "per_page": 20, "total": 57 },
    "facets": {
        "manufacturer": [ { "id": 7, "value": "ISUZU", "count": 12 } ],
        "attr:working_height": { "min": 18, "max": 45 },
        "attr:drive_type": [ { "id": 2, "value": "4×4", "count": 30 } ]
    }
    }</code></pre>

    <h3>9.2. Требования к API</h3>
    <ul>
    <li>Версионирование <code>/v1</code>.</li>
    <li>Пагинация: <code>page</code>/<code>per_page</code> (max 100).</li>
    <li>Кэш ETag/Last-Modified для карточек.</li>
    <li>OpenAPI/Swagger — генерируется (l5-swagger или Scribe).</li>
    </ul>

    <h2 id="api-crm">10. REST API для CRM</h2>

    <p><strong>База</strong>: <code>/api/crm/v1</code>. Аутентификация: OAuth2 client credentials или сервисный токен с HMAC-подписью. Права — по scope.</p>

    <table>
    <thead><tr><th>Метод</th><th>Путь</th><th>Назначение</th></tr></thead>
    <tbody>
    <tr><td>GET</td><td><code>/products</code></td><td>Поиск моделей (q, category, brand, identity_key)</td></tr>
    <tr><td>GET</td><td><code>/products/{id}</code></td><td>Карточка модели</td></tr>
    <tr><td>GET</td><td><code>/products/{id}/variants</code></td><td>Комплектации с актуальной ценой</td></tr>
    <tr><td>GET</td><td><code>/variants/{id}</code></td><td>Комплектация с характеристиками и ценой</td></tr>
    <tr><td>POST</td><td><code>/sso/exchange</code></td><td>Обмен кода SSO на сессионный токен (см. §11)</td></tr>
    </tbody>
    </table>

    <h3>10.1. Пример: выбор комплектации для КП</h3>
    <pre><code>GET /api/crm/v1/variants/456
    {
    "id": 456,
    "product_id": 123,
    "code": "AVT-28-COMFORT",
    "title": "Комфорт",
    "price": { "sale_amount": 4500000, "currency": "RUB", "vat_mode": "included", "vat_rate": 20.00 },
    "stock_status": "in_stock",
    "city": { "id": 77, "name": "Москва" },
    "attributes": [
        { "code": "working_height", "title": "Рабочая высота", "type": "decimal", "value": 28.0, "unit": "м" },
        { "code": "has_conditioner", "title": "Кондиционер", "type": "bool", "value": true },
        { "code": "has_sleeping_place", "title": "Спальное место", "type": "bool", "value": null, "unknown": true }
    ],
    "documents": [ { "id": 9, "title": "Паспорт", "url": "…" } ]
    }</code></pre>

    <h2 id="sso">11. SSO с CRM itblag.ru</h2>

    <ul>
    <li><strong>Протокол</strong>: OIDC поверх OAuth2 (Authorization Code + PKCE).</li>
    <li><strong>Роли</strong>: CRM отдаёт <code>sub</code>, <code>email</code>, <code>name</code>, <code>roles[]</code>. Маппинг ролей в локальные (admin/ceo/content-manager/economist) — в конфиге.</li>
    <li><strong>Пользователь</strong>: при первом входе создаётся локальная запись <code>users</code> с <code>external_id</code>; при изменении ролей в CRM — синхронизация по cron/webhook.</li>
    <li><strong>Сессия</strong>: Laravel session + Sanctum-токен для API. Refresh-токен хранится в зашифрованном виде.</li>
    <li><strong>Выход</strong>: RP-initiated logout через CRM.</li>
    <li><strong>Сервисный доступ</strong> (catalog → CRM): client credentials, отдельный client_id/secret.</li>
    <li><strong>Логирование</strong>: все входы/выходы в <code>audit_log</code>.</li>
    </ul>

    <h2 id="dash">12. Dashboard: метрики и графики</h2>

    <h3>12.1. Виджеты StatsOverview (верхний ряд)</h3>
    <table>
    <thead><tr><th>Метрика</th><th>Логика</th></tr></thead>
    <tbody>
    <tr><td>Модели (активные / черновики / архив)</td><td>COUNT по статусам</td></tr>
    <tr><td>Комплектации (опубликованные)</td><td>COUNT</td></tr>
    <tr><td>Расценки</td></tr>
    <tr><td>Просмотры товаров за 7/30 дней</td><td>SUM <code>view_count</code> (счётчик API)</td></tr>
    </tbody>
    </table>

    <h3>12.2. Графики</h3>
    <ul>
    <li><strong>Публикации по неделям</strong> (модели и комплектации) — line/bar, 12 недель.</li>
    <li><strong>Топ-10 категорий по числу товаров</strong> — horizontal bar.</li>
    <li><strong>Топ-10 брендов по числу товаров</strong> — horizontal bar.</li>
    <li><strong>Распределение статусов</strong> — donut.</li>
    <li><strong>Динамика средних цен по топ-категориям</strong> — line (медиана <code>sale_amount</code> по действующим каталожным расценкам).</li>
    </ul>

    <h3>12.3. Права на данные дашборда</h3>
    <ul>
    <li>Метрики публикаций и запросов — все роли.</li>
    <li>Метрики цен — только администраторы, экономисты.</li>
    </ul>

    <h3>12.4. Реализация</h3>
    <ul>
    <li><code>Filament\Widgets\StatsOverviewWidget</code> — с кэшем 60 с.</li>
    <li><code>ChartWidget</code> — Chart.js через Filament, данные из сервисов с кэшем 5–15 мин.</li>
    </ul>

    <h2 id="nf">13. Нефункциональные требования</h2>
    <ul>
    <li><strong>Производительность API</strong>: p95 ≤ 300 мс на листинге (при кэше), ≤ 500 мс на карточке.</li>
    <li><strong>Производительность индексера</strong>: полная переиндексация ≤ 5 мин на 50k товаров.</li>
    <li><strong>Доступность</strong>: 99.5% в рабочее время.</li>
    <li><strong>Резервное копирование</strong>: MySQL — ежедневно, S3 — версионирование.</li>
    <li><strong>Безопасность</strong>: HTTPS, CSRF, rate limiting (Laravel), валидация загрузок (MIME, размер).</li>
    <li><strong>Логи и мониторинг</strong>: Sentry, structured logs, метрики Prometheus/Grafana.</li>
    <li><strong>Локализация</strong>: интерфейс — русский; API — ru/en (поле <code>Accept-Language</code>, но контент MVP — только ru).</li>
    <li><strong>Тесты</strong>: покрытие сервисов ≥ 90%; feature-тесты для API и Filament-ресурсов.</li>
    </ul>

    <h2 id="qa">14. QA и критерии приёмки</h2>
    <ul>
    <li>Все CRUD-операции в админке проходят smoke-тесты.</li>
    <li>Публичный API отвечает по OpenAPI, коды ошибок стандартизованы.</li>
    <li>SSO работает end-to-end с тестовым клиентом CRM.</li>
    <li>Manticore: фасеты по категориям/брендам/характеристикам корректны; инкремент синхронизируется за ≤ 30 с.</li>
    <li>Dashboard отдаёт метрики за указанный период.</li>
    <li>Soft delete блокирует физическое удаление связанных записей (RESTRICT).</li>
    <li>Права: экономист не может публиковать модели; контент-менеджер не видит cost_amount.</li>
    </ul>

    <h2 id="delivery">15. Поставка</h2>
    <ul>
    <li>Репозиторий: <code>catalog.itblag.ru</code> (Laravel + Filament).</li>
    <li>Docker Compose (Sail) для локальной разработки; <code>Makefile</code> с командами <code>up</code>/<code>down</code>/<code>fresh</code>/<code>reindex</code>.</li>
    <li>CI (GitHub Actions): lint, static analysis (PHPStan/Larastan), tests, сборка образа.</li>
    <li>Миграции + сиды (демо-данные).</li>
    <li>OpenAPI-спека + Postman-коллекция.</li>
    <li>Инструкция для администратора и контент-менеджера.</li>
    <li>Скрипты индексации Manticore + cron.</li>
    </ul>

    <h2 id="appendix">16. Приложения</h2>

    <h3>16.1. Ключевые сущности ↔ роли</h3>
    <table>
    <thead><tr><th>Сущность</th><th>Кто создаёт</th><th>Кто редактирует</th><th>Кто публикует</th></tr></thead>
    <tbody>
    <tr><td>Category</td><td>admin / content-manager</td><td>admin / content-manager</td><td>admin</td></tr>
    <tr><td>Manufacturer</td><td>admin / content-manager</td><td>admin / content-manager</td><td>admin</td></tr>
    <tr><td>Product (модель)</td><td>content-manager / economist</td><td>content-manager</td><td>admin / ceo</td></tr>
    <tr><td>ProductVariant</td><td>content-manager / economist</td><td>content-manager / economist</td><td>admin / ceo</td></tr>
    <tr><td>Characteristic</td><td>admin</td><td>admin</td><td>admin</td></tr>
    <tr><td>VariantPrice</td><td>economist</td><td>economist (draft)</td><td>admin / ceo (approved)</td></tr>
    <tr><td>Documents/Photos</td><td>content-manager / economist</td><td>content-manager</td><td>—</td></tr>
    <tr><td>Tag</td><td>admin / content-manager</td><td>admin / content-manager</td><td>admin</td></tr>
    <tr><td>CatalogRequest</td><td>любой сотрудник (из CRM)</td><td>assignee</td><td>assignee (resolved)</td></tr>
    </tbody>
    </table>

    <p style="color:var(--muted);font-size:0.9em">
    Документ — рабочая версия ТЗ. Изменения согласуются с заказчиком; приложения (OpenAPI, ER-диаграмма, мокапы) поставляются отдельно.
    </p>
</x-filament-panels::page>
