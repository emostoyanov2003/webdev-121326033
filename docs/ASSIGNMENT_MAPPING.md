# Съответствие с 30-те условия на курсовия проект

Матрицата проследява условията от предоставеното задание и уточнението на преподавателя. PHP с Laravel е одобреният избор. Предаването изисква публично GitHub хранилище и работещ HTTPS адрес. [Курсовият проект – ТУ София](https://webdev-course.tu-sofia.workers.dev/bg/guides/project/)

| № | Условие | Реализация / доказателство |
|---|---|---|
| 1 | Сървър, UI и релационна DB в публично GitHub repo | Laravel, Blade/JS, MariaDB, gitignore и CI; **публичното repo предстои**. |
| 2 | ≥3 обекта, M:N | Обекти и FK в database/migrations; english_kindergarten_teacher свързва учители и ДГ. |
| 3 | REST | routes/course_api.php, CourseApiController, course-api.js; AC-13, AC-21. |
| 4 | Номерирани миграции | 000000–000006, изпълнени върху MariaDB. |
| 5 | Публичен работещ адрес | Dockerfile, deploy/docker-entrypoint.sh, /health, course.json; **HTTPS deployment предстои**. |
| 6 | Без тайни в repo | .env.example с празни стойности, .gitignore, частни hosting variables. Няма качено публично repo за проверка. |
| 7 | Локален вход и хеш | EnglishAuthController, EnglishUser; AC-1, AC-2. |
| 8 | Социален вход | Google OAuth с PKCE и state; AC-12; реален Google client и redirect URI предстоят. |
| 9 | Една сесия / потвърден email | EnglishGoogleController, GoogleLoginService, guard english; AC-12. |
| 10 | Права в сервисния слой | AccessService, ChildService, EnrollmentService, VisitService, AttendanceService и останалите услуги; AC-3, AC-13, AC-16–18. |
| 11 | Функция с модел | FeeExplanationService, SPEC.md; AC-7. |
| 12 | Модел извън HTTP слоя | FeeExplanationService, извикван от общата услуга. |
| 13 | Timeout и fallback | 5 s connect / 13 s общ; стандартно обяснение при липса на ключ, 429 и грешка. AC-7. |
| 14 | Валидиране на резултата | Проверка на структурния JSON, фактите и шаблонните маркери; AC-7. |
| 15 | Fake model client | HTTP fake; AC-7, без истинска API заявка. |
| 16 | Данни към модела в SPEC | Раздел The model feature, DTO без имена, контакти и ID. |
| 17 | Собствен MCP от упр. 1 | mcp-server/server.js и два инструмента от учебния шаблон. **Принадлежността към личния код от Упражнение 1 предстои да се удостовери.** |
| 18 | Поне три допълнителни инструмента | Шест (общо осем); schema и описания; AC-15. |
| 19 | Общи сервизни функции | MCP → REST → CourseRecordsService / CourseLearningService; AC-13, AC-15. |
| 20 | Токен на нормален потребител | ApiSessionService и ApiSessionMiddleware; 120 мин., хеширан, отнемаем, read-only, без admin; AC-14. |
| 21 | Design tokens | resources/css/english_app.css, CSS custom properties. |
| 22 | 380, 768, 1280 px | docs/UI.md, реални browser проверки и test script. |
| 23 | Четири състояния и четима грешка | SSR empty/error/loader/success, REST state компоненти; AC-21 и docs/UI.md. |
| 24 | Клавиатура и видим фокус | Native controls, skip link, Escape за меню, видим focus outline; docs/UI.md. |
| 25 | Текстов контраст ≥4.5:1 | **Неизпълнен.** Оригиналният бял текст спрямо светлия край на синия градиент има контраст 1,40:1. Вижте docs/UI.md. |
| 26 | AI прогрес и отказ | resources/views/english/fees/index.blade.php, видим резервен режим; AC-7. |
| 27 | SPEC.md и AGENTS.md | Двата файла в корена, с необходимите раздели. |
| 28 | Номерирани AC и заглавия на тестове | AC-1 до AC-21; node checks/check-course.mjs. |
| 29 | ≥80% покритие с една команда | npm run coverage налага отделни прагове. Измерени 93,02% PHP и 99,60% JS/MCP по редове на 13.12.2026 г. |
| 30 | Обяснение при защита | docs/DEFENSE.md; студентът сам демонстрира и обяснява всяка технология и проверка. |

Платежната част на проекта е актуализирана съобразно последната заявка: само Stripe онлайн, а касови и физически ПОС плащания се въвеждат от администратора. Действителни ключове за Stripe, Google, AI, SMTP и публично разполагане не са част от архива.
