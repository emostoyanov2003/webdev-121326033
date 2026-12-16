# Stripe Checkout — истинска тестова среда

Целта е да се използва хостваната платежна страница на Stripe, а не
локалната симулация. Поръчките се създават чрез вече инсталирания Stripe PHP
SDK, в отделен Stripe Sandbox. Няма движение на реални пари; потвърдените
тестови плащания обаче се записват в учебната MariaDB и погасяват съответното
учебно задължение. Използвайте само фиктивни профили и данни на деца.

## 1. Инсталиране на последния пач

Разархивирайте съдържанието му директно в съществуващата папка
C:\xampp\htdocs\all\PI - kursov proekt. Потвърдете замяната на файловете.
Не заменяйте файла .env, базата или други настройки. Не са нужни
миграции, composer install или npm run build за тази корекция.

Ако PHP/Vite вече работят, спрете ги с Ctrl+C, когато приключите
конфигурацията.

## 2. Създаване на Sandbox в Stripe

1. Влезте в https://dashboard.stripe.com/.
2. От избор на акаунт отворете Switch to sandbox > Create sandbox.
   Можете да използвате и вече създадена отделна тестова среда.
3. Име на новата среда: English Fees Test.
4. За чист учебен sandbox изключете Copy live account to sandbox,
   за да не копирате фирмената идентичност и настройки от други системи.
5. Влезте в създадения sandbox и проверете, че сте в тестовата среда;
   не използвайте Live mode.

Не е необходимо да създавате продукт, цена, Payment Link, абонамент
или отделен продукт за всяко дете. Приложението само изпраща
price_data: "Месечни такси за английски език", валута EUR и дължимата
сума в евроцентове. За test се изключва Adaptive Pricing, за да остане
точно зададената сума в EUR.

По желание настройте визуалната идентичност на Checkout в Branding
на избрания sandbox:
- Display name: ENGLISH (ако полето е налично);
- Icon: public/images/english_small_logo.png;
- Logo: public/images/english_icon.png;
- Основен цвят на бутона: #0577d9; светъл фон.
Не изменяйте брандинга на реалния акаунт. Не въвеждайте измислени
официални фирмени данни в полетата за идентификация или KYC.

## 3. Тестовите API ключове

Докато сте в същия Sandbox, отворете
https://dashboard.stripe.com/apikeys (API keys).
Копирайте Publishable key (pk_test_...) и Secret key (sk_test_...).
При желание използвайте ограничен тестов ключ rk_test_... с необходимите
Checkout Sessions Read/Write права. Не използвайте live ключове.

Не изпращайте secret key в чатове и не го публикувайте в GitHub.
Публичният ключ е незадължителен за съществуващия hosted Checkout,
но поддържаме STRIPE_KEY за съвместимост с инфраструктурата.

## 4. Локален webhook чрез Stripe CLI

При localhost Stripe не може да извика публично този адрес. CLI приема
събитията от Stripe и ги препраща към Laravel на вашата машина.
Не е необходим тунел или публичен webhook в Dashboard за локалния тест.

В CMD (отделен прозорец) инсталирайте официалния CLI с npm:

    npm install -g @stripe/cli

Отворете нов CMD и проверете:

    stripe --version

Ако предпочитате, официалният Windows WinGet вариант е
winget install Stripe.StripeCLI. Не са необходими и двата начина.

Влезте в Stripe:

    stripe login

Потвърдете показания код в браузъра. При необходимост разрешението
за CLI се управлява от администратора на конкретния sandbox в
Settings > Team and security > MCP and CLI access.
Изберете същата тестова среда като тази на API ключовете:

    stripe switch

В интерактивния избор посочете English Fees Test (или вашия sandbox).
Не избирайте live. След това изпълнете тази единствена команда:

    stripe listen --events checkout.session.completed,checkout.session.async_payment_succeeded,checkout.session.async_payment_failed,checkout.session.expired --forward-to http://127.0.0.1:8000/english/stripe/webhook

Ще се появи съобщение Ready! и webhook signing secret с префикс whsec_.
Копирайте този конкретен secret в .env. Не използвайте signing secret
от друг Dashboard endpoint или друга среда. Оставете прозореца отворен
през целия тест. Не добавяйте --live или --skip-verify.

Тези четири събития вече се обработват от приложения сървър.
Не използвайте stripe trigger checkout.session.completed като
доказателство за плащане по дете: генерираната обща Stripe fixture няма
реалните метаданни на съответната поръчка.

## 5. Настройки в .env

Отворете съществуващия файл .env в корена на проекта и редактирайте
съществуващите редове. Не дублирайте променливи и не заменяйте целия файл.

    APP_ENV=local
    APP_URL=http://127.0.0.1:8000
    APP_DEMO=true
    SESSION_SECURE_COOKIE=false

    STRIPE_MODE=test
    STRIPE_KEY=pk_test_ВАШИЯТ_ПУБЛИЧЕН_КЛЮЧ
    STRIPE_SECRET=sk_test_ВАШИЯТ_СЕКРЕТЕН_КЛЮЧ
    STRIPE_WEBHOOK_SECRET=whsec_КЛЮЧЪТ_ОТ_STRIPE_LISTEN

Плейсхолдърите се заменят с целите реални тестови стойности (включително
префикса, само веднъж). STRIPE_MODE=test активира действителния test API
и изключва симулираните бутони. APP_DEMO=true може да остане, за да се
поддържа локалната учебна среда и да се предотврати случайно преминаване
към истински плащания. Не сменяйте APP_KEY, DB_* или Google/OpenAI ключовете.
Старите имена STRIPE_*_SYSTEM1 са aliases; използвайте непразните основни
имена по-горе, за да има еднозначна конфигурация.

## 6. Проверка и стартиране

Спрете стария PHP/Vite процес, ако още работи. В CMD изпълнете на един ред:

    cd /d "C:\xampp\htdocs\all\PI - kursov proekt" && php artisan config:clear && php artisan view:clear && php artisan stripe:check

Проверката stripe:check прави само една read-only GET заявка за списък
Checkout Sessions (limit=1), без да създава поръчка или плащане.
Нито един ключ или получен запис не се показва. При успех:

    STRIPE_MODE: test
    HTTP: 200
    Диагностика: verified
    OK: Stripe Test API е достъпен.

Това потвърждава връзката и правото за четене; правилното webhook
подписване и Checkout създаване се проверяват чрез реалния sandbox тест
по-долу. За проверка само на конфигурацията, без външна заявка:

    php artisan stripe:check --config-only

Стартирайте XAMPP MySQL/MariaDB, ако не работи. Стартирайте съществуващите
PHP и Vite процеси от папката на проекта:

    npx concurrently "php artisan serve --host=127.0.0.1 --port=8000" "npm run dev"

Отворете http://127.0.0.1:8000/english/login.
Не отваряйте интерфейса на Vite port 5173 за плащане. Използвайте
127.0.0.1:8000 последователно за APP_URL, браузър и webhook listener.

## 7. Реален тест през приложението

Влезте като родител с фиктивно дете, което има непогасена такса.
Например при 45,00 EUR натиснете "Плати с Stripe" / "Продължи към Stripe".
Ще бъдете пренасочени към https://checkout.stripe.com/..., а не към
вградените локални approve/decline бутони. В sandbox използвайте
единствено следните тестови стойности:

| Поле | Успешен тест |
|---|---|
| Card number | 4242 4242 4242 4242 |
| Expiry | 12/34 (или друга бъдеща дата) |
| CVC | 123 |
| Имейл, ако се изисква | test@example.com |
| Име, ако се изисква | Test Parent |
| Postal code, ако се изисква | 1000 |

За отказ използвайте 4000 0000 0000 0002. Тествайте първо отказ,
после успешния сценарий в същата отворена сесия, ако Stripe позволява
продължение. Не въвеждайте номера на действителни карти или реални
лични данни.

При отказ таксата не се променя. При връщане без завършване
на плащането поръчката остава за проверка; бутонът "Към текущото
плащане" позволява да продължите същата сесия. Стара незавършена чисто
локална demo поръчка за това дете се маркира failed/demo_to_test само
когато родителят започне test Checkout; не се изтриват записи, не се
отписват задължения и не се засягат test/live или платени поръчки.

При успех:
1. CLI показва checkout.session.completed и успешен HTTP отговор (2xx)
   от локалния webhook.
2. Приложението показва успешно тестово плащане, актуализира
   задължението и предоставя PDF квитанция.
3. В Sandbox Dashboard > Payments се вижда съответната test транзакция.
4. Опресняване на страницата или повторно доставен webhook не създават
   второ плащане за същата Stripe сесия.

Ако webhook не е доставен, връщането към приложението извиква
сървърна проверка на създадената Checkout Session. Администраторът
може да използва "Чакащи плащания" > "Провери статус в Stripe".
Не маркирайте ръчно непотвърдената Stripe операция като платена.

Ако детето вече няма задължение след предишно тестово/демо плащане,
използвайте друго фиктивно дете с активна начислена такса. Не
нулирайте съществуващи плащания или финансова история.

## 8. При проблем

- configuration_invalid: проверете префиксите на ключовете, test режима,
  whsec_ от CLI и наличието на PHP cURL.
- invalid_key / HTTP 401: копирайте правилния тестов secret.
- access_denied / HTTP 403: проверете sandbox и правата на ключа.
- tls_error: проверете CA конфигурацията на PHP curl.cainfo и
  openssl.cafile; не изключвайте SSL/TLS проверката.
- network_error: проверете интернет връзката към Stripe API.
- Webhook 400: проверете signing secret от конкретния listener.
- Webhook 503: проверете Laravel логовете и съответствието
  на sandbox/поръчката/валутата. Не изключвайте подписа.
- Непотвърден статус: проверете текущата поръчка или администраторската
  справка. Не сменяйте sandbox или режим по средата на плащане.

Изпращайте само резултата от stripe:check, без secret key, webhook
secret, пълни URL-и на Checkout сесии или лични данни.

Публичен хостинг (по-късно): същият test режим и отделна учебна база,
действителен APP_URL=https://вашия-домейн, публичен HTTPS endpoint
/english/stripe/webhook и същите четири събития в Stripe Dashboard.
Използвайте signing secret от публичния endpoint, не от локалния CLI.
Не регистрирайте едновременно /english/stripe/webhook и legacy маршрута.
Настоящият пач не публикува системата и не активира live.

Официални източници:
- https://docs.stripe.com/sandboxes/dashboard/manage
- https://docs.stripe.com/keys
- https://github.com/stripe/stripe-cli#installation
- https://docs.stripe.com/cli/login
- https://docs.stripe.com/cli/switch
- https://docs.stripe.com/cli/listen
- https://docs.stripe.com/checkout/fulfillment
- https://docs.stripe.com/testing
- https://docs.stripe.com/payments/checkout/customization/appearance

Локална проверка на пача: 58 PHP теста / 805 assertions в SQLite и MariaDB,
8 JS/MCP теста, PHP line coverage 93,02%. Реалният Stripe SDK е тестван
с изолирани provider отговори и локални подписи; не са използвани реални
потребителски ключове. Реалният Stripe Sandbox Checkout се потвърждава
след вашата конфигурация и плащане с тестова карта.
