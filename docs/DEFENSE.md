# Подготовка за защита

Това е пътеводител за разбиране на проекта, а не текст, който да се наизустява. Изпълнете лично сценария, отворете съответните файлове и проверете допусканията. При защита трябва да можете да обясните всяко решение, включително ограниченията.

## Демо в последователност

1. Покажете публичния GitHub repo, `SPEC.md`, `AGENTS.md`, миграциите и действителния HTTPS адрес. Отворете /health.
2. Влезте с локалния родител и покажете неговите деца. Същият проверен имейл през Google трябва да води до същия акаунт. Покажете, че профилът е с родителска роля и не вижда чужди деца.
3. Създайте заявление, сменете към администратора, одобрете го и изберете група. Покажете записаното дете в родителския вход.
4. Влезте като учител и покажете списък само за назначените детски градини. Отчетете стандартно и двойно посещение за подходящ незаключен период.
5. Покажете месечни такси и формула от реалния учебен запис. Например при 6 стандартни, 2 двойни, цена 5 € и отстъпка 10% единиците са 10, начислената сума е 45 €. Това е изчисление от сървъра, а не от AI.
6. Натиснете AI бутона. Покажете прогрес, проверен отговор с настроен модел и резервен текст при липса на модел (не променяйте публичната конфигурация без контролирана демонстрация).
7. Покажете Stripe в тестов режим, без реална карта. Покажете потвърдения резултат, историята и PDF квитанцията. Обяснете разликата между тестов Checkout и локална симулация.
8. Отворете „Такси“ или административен списък и покажете заглавието `X-Data-Transport: MCP` в Network. В „MCP демо“ покажете резултата от `monthly_fees`, JSON-RPC отговора и HTTP 401 след прекратяване на сесията. Външният клиент се настройва от секцията „Външен MCP клиент“ по `mcp-server/README.md`.
9. Изпълнете `npm test`, `npm run coverage` и check-course.mjs. Отворете конкретен тест, намерете AC номера в SPEC.md и обяснете какво твърдят assertion-ите.
10. На 380 px покажете същата основна операция с Tab, Enter и видим фокус.

## Карта: технология, принцип, файл

| Технология / принцип | Къде да отворите | Какво да можете да обясните |
|---|---|---|
| HTTP SSR, REST и статус кодове | routes/web.php; routes/course_api.php; app/Http/Controllers/CourseApiController.php | GET чете, POST създава, PUT редактира, DELETE отменя; 401/403/404/422; HTML срещу JSON. |
| JavaScript и асинхронност | resources/js/course-api.js | Fetch, Promise, timeout, четири визуални състояния, обработка на неуспешен отговор. |
| Eloquent / FK | app/Models; database/migrations/2026_01_01_000001* | Защо primary/foreign key; M:N чрез pivot; уникалност. |
| Роли и собственост | app/Services/AccessService.php; ChildService.php; EnrollmentService.php | Входът идентифицира потребителя, правилата позволяват или забраняват действие; сервизният слой е един. |
| Хеш и сесия | app/Http/Controllers/EnglishAuthController.php; config/auth.php | Паролата не е обратимо криптирана, сървърът сравнява хеша; cookie идентифицира сесията; регенерация след вход. |
| OAuth / OIDC | app/Services/GoogleLoginService.php; app/Http/Controllers/EnglishGoogleController.php | Authorization code обмен, state, PKCE, проверен email, стабилен subject и същия Laravel guard. |
| CSRF | bootstrap/app.php; Blade форми | Защо сесийната заявка за запис има token; Stripe webhook е отделен подписан вход. |
| Атомарност | app/Services/MonthlyFeeService.php; PaymentService.php | Цели евроцентове, уникален (дете, период), DB transaction и lockForUpdate при парични операции. |
| Stripe Checkout | app/Services/StripeGateway.php; EnglishPaymentController.php | Поръчка на сървъра, hosted UI, signed event, съпоставка на сума, валута, session и статус, идемпотентност. |
| Модел | app/Services/FeeExplanationService.php | Ограничен DTO, структурен формат, проверка, timeout, fallback и липса на права за промяна на данни. |
| MCP | mcp-server/server.js, mcp-server/laravel-read.js, app/Services/McpDataReader.php, app/Services/ApiSessionService.php | stdio, JSON-RPC, вътрешно зареждане на данни със сесийни права и временен достъп през REST за външен клиент. |
| Дизайн токени | resources/css/english_app.css | Семантични CSS custom properties, responsive breakpoints, focus-visible и контраст. |
| Покритие / тестове | phpunit.xml; scripts/coverage.php; tests/Feature; tests/frontend | Измерване на изпълнените редове, разлика между assertions и coverage, fake външен клиент. |
| Deployment | Dockerfile; deploy/docker-entrypoint.sh; .github/workflows/ci.yml; app/Http/Controllers/HealthController.php | Build/runtime, постоянна DB, secrets от environment, здравен endpoint и CI gate. |

## Основни връзки между данните

```mermaid
erDiagram
    ENGLISH_USERS ||--o{ ENGLISH_CHILDREN : "родител"
    ENGLISH_KINDERGARTENS ||--o{ ENGLISH_KINDERGARTEN_GROUPS : "групи"
    ENGLISH_KINDERGARTEN_GROUPS ||--o{ ENGLISH_CHILDREN : "записани"
    ENGLISH_USERS ||--o{ ENGLISH_KINDERGARTEN_TEACHER : "учител"
    ENGLISH_KINDERGARTENS ||--o{ ENGLISH_KINDERGARTEN_TEACHER : "назначение"
    ENGLISH_CHILDREN ||--o{ ENGLISH_VISITS : "посещения"
    ENGLISH_CHILDREN ||--o{ ENGLISH_MONTHLY_FEES : "начисления"
    ENGLISH_CHILDREN ||--o{ ENGLISH_PAYMENTS : "плащания"
```

Важно: полетата с идентификатор и FK са авторитетни. Имената на ДГ/група в child служат за съвместимост със старите филтри и се синхронизират. Възможно е едно плащане да покрие повече месечни такси – english_payment_allocations записва разпределението.

## Проверете сами

- Защо месечна такса не се преизчислява по новата цена след промяна на тарифа?
- Какво става при повторно получено Stripe събитие? Къде е транзакцията?
- Защо пренасочването от Stripe към сайта не доказва плащане?
- Какъв е резултатът, ако AI върне други числови стойности?
- Коя функция проверява, че детето принадлежи на настоящия родител, и достъпна ли е през MCP?
- Как ще установите, че записът е в постоянна MariaDB, а не в паметта?
- Какви външни интеграции са преди проверка с действителни настройки? Отворете READINESS.md и ги покажете честно.

Не е изпълнен публичен deployment и няма употреба на реални секрети в локалните доказателства. Вижте отчета за точно провереното.
