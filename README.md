<div align="center">
  <img src="resources/static/img/logo.png" width="84" alt="Library">
  <h1>Library</h1>
  <p><strong>Электронная библиотека и сообщество читателей</strong></p>
  <p>Каталог · Чтение · Коллекции · Обсуждения · Личный кабинет</p>
  <img alt="Laravel" src="https://img.shields.io/badge/Laravel-8-FF2D20?logo=laravel&logoColor=white">
  <img alt="Vue" src="https://img.shields.io/badge/Vue-3-42B883?logo=vuedotjs&logoColor=white">
  <img alt="Docker" src="https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white">
  <img alt="MariaDB" src="https://img.shields.io/badge/MariaDB-SQL-003545?logo=mariadb&logoColor=white">
</div>

Library — русскоязычное веб-приложение для организации книжного каталога. Серверное API и SPA работают в одном приложении: книгу можно искать, сохранять, обсуждать и читать.

## Скриншоты

Реальный интерфейс из [успешной Docker CI-сборки](https://github.com/uia-zyx/library/actions/runs/53113271254), с демонстрационным каталогом и аккаунтом.

[![Главная страница Library](docs/screenshots/desktop-home.webp)](docs/screenshots/desktop-home.webp)

| Каталог | Карточка книги |
| --- | --- |
| [![Каталог](docs/screenshots/desktop-catalogue.webp)](docs/screenshots/desktop-catalogue.webp) | [![Карточка книги](docs/screenshots/desktop-detail.webp)](docs/screenshots/desktop-detail.webp) |
| **Профиль** | **Страница 404 с вращающейся ракетой** |
| [![Профиль](docs/screenshots/desktop-profile.webp)](docs/screenshots/desktop-profile.webp) | [![404](docs/screenshots/desktop-404.webp)](docs/screenshots/desktop-404.webp) |

<p align="center"><a href="docs/screenshots/mobile-home.webp"><img src="docs/screenshots/mobile-home.webp" width="26%" alt="Главная на телефоне"></a> <a href="docs/screenshots/mobile-profile.webp"><img src="docs/screenshots/mobile-profile.webp" width="26%" alt="Профиль на телефоне"></a> <a href="docs/screenshots/mobile-404.webp"><img src="docs/screenshots/mobile-404.webp" width="26%" alt="404 на телефоне"></a></p>

**[Все 20 скриншотов: поиск, вход, регистрация, сеансы, коллекции, профиль, парсер и мобильные страницы →](docs/screenshots/README.md)**

## Возможности

| Читатель | Администратор |
| --- | --- |
| Каталог, жанры, поиск, подборки новинок и популярных книг | Управление книжным каталогом, жанрами и статусами |
| Карточки книг, чтение и скачивание разрешённых файлов | Редактирование карточек, обложек и метаданных |
| Избранное, личные коллекции и профиль | Управление событиями и модерация комментариев |
| Комментарии, реакции, чат по книге | Контроль доступа к административным разделам |
| Достижения и рейтинг читателей | Импорт метаданных из Open Library и Project Gutenberg |

## Быстрый запуск

Понадобятся Git, Docker Engine или Docker Desktop с Docker Compose v2.

```bash
git clone https://github.com/uia-zyx/library.git
cd library
docker compose up -d --build
docker compose ps
```

Откройте **http://127.0.0.1:8080**. При первом запуске контейнер приложения подготавливает файловое хранилище, применяет миграции БД и добавляет демонстрационные данные. Данные БД, файлы и ключ приложения сохраняются в именованных томах.

При необходимости создайте в корне `.env` перед запуском. Например:

```dotenv
LIBRARY_PORT=8080
LIBRARY_DEMO=1
LIBRARY_ADMIN_EMAIL=admin@example.test
```

| Переменная | Описание |
| --- | --- |
| `LIBRARY_PORT` | Локальный HTTP-порт, по умолчанию 8080 |
| `LIBRARY_DEMO` | `1` для демонстрационного каталога (по умолчанию), `0` для новой пустой базы |
| `LIBRARY_ADMIN_EMAIL` | Email администратора, по умолчанию не задан. Укажите свой адрес до регистрации. |
| `LIBRARY_DB_PASSWORD` | Пароль отдельного пользователя MariaDB. Для любого неэкспериментального использования задайте собственный. |

Регистрация и вход используют одноразовую ссылку из письма. В локальном режиме письма пишутся в отдельный закрытый файл внутри контейнера, а не отправляются через внешний SMTP. После регистрации или входа найдите свою ссылку:

```bash
docker compose exec app tail -n 100 storage/logs/library-mail.log
```

Администратор получает роль только после подтверждения заранее указанного email. Не копируйте ссылки входа из журнала третьим лицам.

Остановка без удаления данных:

```bash
docker compose down
```

`docker compose down -v` удаляет данные томов: используйте только для осознанного полного сброса. По умолчанию порт доступен только на локальном компьютере; эта конфигурация предназначена для демонстрации и разработки, не открытого интернет-развёртывания.

## Импорт книг

Администратор может искать метаданные по названию, автору и ISBN, выбирать Open Library или Gutendex (Project Gutenberg), переносить данные в форму и загружать разрешённые файлы вручную. Произвольные URL и автоматическое скачивание текстов отключены. [Подробности и настройки](docs/metadata-import.md).

## Архитектура

```mermaid
flowchart LR
    Browser[Браузер / Vue SPA] -->|HTTP / JSON| App[Laravel API]
    App -->|SQL| DB[(MariaDB)]
    App --> Store[Файловое хранилище]
```

- **Сервер:** PHP, Laravel 8, контроллеры, модели Eloquent, миграции, API-авторизация.
- **Интерфейс:** Vue 3, Vue Router 4, Vuex 4, Bootstrap 5, Sass, Laravel Mix и Webpack.
- **Хранилище:** SQL-таблицы книг, жанров, пользователей, коллекций, комментариев и достижений; файлы в Laravel Storage.

```text
app/                 контроллеры, модели, ресурсы API
routes/              серверные маршруты
resources/js/        Vue-компоненты и страницы
resources/sass/      стили интерфейса
database/migrations/ схема базы данных
public/              точка входа и собранные веб-ресурсы
storage/             файлы приложения и журналы
tests/               тесты
```

## Разработка и диагностика

В контейнере можно проверять маршруты и состояние миграций:

```bash
docker compose exec app php artisan route:list
docker compose exec app php artisan migrate:status
docker compose logs -f app
```

Миграции уже применяются автоматически при запуске. Для ручного применения новых миграций: `docker compose exec app php artisan migrate --force`.

## История и ограничения

Проект основан на стеке 2022 года. Описание исходных 14 коммитов и их изменений приведено в [истории проекта](docs/history.md).

Перед внешним production-развёртыванием необходимы обновление устаревших зависимостей (PHP 7.4/Laravel 8), настройка HTTPS, резервных копий и почты, проверка политик доступа. Публичные устаревшие маршруты веб-парсинга и генерации фиктивных действий отключены; для демонстрации используется собственный набор вымышленных книг. Загружайте только собственные произведения, общественное достояние или материалы с разрешением правообладателя. Репозиторий не заявляет права на сторонние книги и изображения.

---

[История проекта](docs/history.md) · [Коммиты](https://github.com/uia-zyx/library/commits/master) · [Ошибки и предложения](https://github.com/uia-zyx/library/issues)
