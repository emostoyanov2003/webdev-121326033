# Съпоставка с оригиналната визуална тема

Източник: предоставеният от автора архив app(2).zip. При сравнение с предишния app(1).zip всичките 54 релевантни визуални файла (CSS, System 1 Blade, изображения и build manifest/assets) съвпадат. SHA-256 на оригиналния resources/css/system1_app.css:

daedbe2598b223959e19e1b8d12db5ce51b22e7ede9cda164f922cd854553350

## Как е пренесена темата

- resources/css/legacy_system1.css съдържа оригиналните правила на еталона. Отстранени са само външните font imports (използваме локални еквиваленти) и липсващият във всички предоставени архиви файл за фон; дословните стойности на избрани декларации са изнесени в CSS токени, без промяна на размерите и цветовете.
- resources/css/english_app.css зарежда локалните Nunito и Comfortaa, Font Awesome 6.2.0, Font Awesome 4.7.0 и Material Icons, след това оригиналната тема и минималните допълнения.
- Оригиналните компонентни стилове за детски градини, заявления, справки и квитанция са взети от съответните оригинални изгледи. Бизнес променливите, правата, маршрутите и съществуващите действия са от учебния проект.
- Новите функционалности използват оригиналната визуална система: редове с долна линия, текстови детайли, оригинални заоблени полета и цветни градиентни бутони, вместо самостоятелен нов стил на табло.
- Логото и информационните надписи са неутрални за учебния проект. Не са копирани истински фирмени наименования, телефони, имейли, данни за търговец или настройки.

## Проверка на оригиналния стандартен изглед

| Елемент от оригинала | Стойност в пренесената тема |
|---|---|
| Header градиент | 135deg, #0577d9 0%, #08c8f0 50%, #11f2f5 100% |
| Заглавие в header | Comfortaa, 37 px на десктоп, бял текст |
| Лого | височина 90 px на десктоп; оригинален слот около 3:1 |
| Меню | бял фон, тъмен текст, оригинална форма и отстояния |
| Вход | max-width 900 px; padding 70 px на десктоп |
| Полета | 40 px височина, 2 px оригинална синя рамка |
| Бутони | оригинални сини, зелени, оранжеви, червени и сиви градиенти с бял текст |
| Списъци | оригиналната ширина на колоните, редове с долна линия и цветово обозначение |
| Footer | оригиналният градиент, бял текст и структура на съдържанието |

Браузърният тест сравнява измерените стойности на основните елементи с еталона. Контрастният режим и основният режим имат еднакви размери. Някои добавки са неизбежни: неутрална графична/текстова идентичност, допълнителни действия, видим keyboard focus, многострочни нови бутони и представяне на матрицата с редове на тесни екрани.

## Ново лого

Файл: public/images/english_icon.png, 2172 × 724 px, прозрачен фон; използван в header с оригиналната височина. Голямото лого не се променя. Малко лого и favicon: public/images/english_small_logo.png (256 × 256 px, RGBA), използвано и върху PDF квитанциите. Предходният файл english_favicon.png остава наличен за съвместимост.

Логото е ново генерирано изображение чрез вградената функция за изображения. Зададени са текстът ENGLISH, прозрачен фон, съотношение 3:1, ярки заоблени букви, книга и молив, четимост в 270 × 90 px и липса на реална фирмена идентичност.

Промпт за логото:
> Use case: logo-brand. Create one new original educational wordmark logo for a Bulgarian university web application for English lessons in kindergartens. Exact visible text: "ENGLISH" (letters E N G L I S H, spelled correctly; absolutely no additional words, no company name, no Ltd, no brand references, no watermark). Horizontal wide 3:1 visual composition, isolated on a genuinely transparent background. Friendly rounded bold letterforms, vivid blue, turquoise, green, yellow-orange, purple accents, gentle glossy dimensional highlights and dark-blue fine edging, a tiny integrated open-book/pencil motif for English learning. Harmonize with a bright azure-to-cyan gradient website header; prioritize legibility at 270 by 90 pixels. The design must be completely new, not a recreation of another company logo. Center the entire wordmark with minimal transparent margin, no solid rectangle, no surrounding background, no realistic scene.

### Малко лого — 27.11.2026

Новият квадратен знак е генериран с голямото лого като визуален еталон: синьо заоблено E, navy контур, отворена книга, жълт молив и розова гумичка. Оригиналното генерирано изображение е 1254 × 1254 px с прозрачност. За употреба като статичен уеб ресурс е подготвено копие 256 × 256 px, без промяна на композицията. Голямото лого, CSS, разположението и размерите на слотовете са запазени.

Промпт:
> Use case: logo-brand. Asset: a NEW compact square symbol for the same ENGLISH kindergarten language-learning web application, to serve as its small logo, browser favicon, and receipt mark. Input image 1 is the EXISTING large English wordmark, for stylistic inspiration only. Do not reproduce or alter that full wordmark. Design an unmistakable single large capital E, using the same friendly rounded bubble-letter silhouette as the first letter of the reference, bright glossy azure/cyan gradients, thick deep navy contours, clean highlights and subtle dimensional shading. Integrate a small, simplified open white-and-blue book along the E's lower edge, with a single bold warm-yellow pencil accent and small pink eraser, inspired by the reference. The E must dominate and remain instantly recognizable at 16–32px. Cohesive, cheerful, polished and professional for young children and parents. Square 1:1 composition, centered, fills about 88–90 percent of the square, generous clean silhouette, few large shapes, strong contrast on white or dark backgrounds. Truly transparent background, no colored square badge, no scene, no external shadows, no extra letters or wordmark, no slogans or watermarks. Only one icon.

## Достъпност и оригинален бял текст

Интерфейсът използва оригиналния бял текст върху синия градиент. Контрастът спрямо най-светлия край на градиента е 1,40:1. Вижте docs/UI.md за проверките на текущия изглед.
