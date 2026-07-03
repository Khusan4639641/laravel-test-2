# URL Shortener

Laravel-приложение для создания коротких ссылок с личным кабинетом на FilamentPHP v3.

Пользователь может зарегистрироваться, войти в кабинет, создать короткую ссылку, удалить свои ссылки и смотреть статистику переходов: общее количество кликов, IP-адрес и дату каждого перехода.

## Требования

- PHP, совместимый с установленной версией Laravel. Локально используется PHP 8.5.
- Composer 2+
- Node.js и NPM
- MySQL или SQLite
- Настроенный локальный домен, например `http://symfony14.local`

## Установка

```bash
cd /var/www/project14

composer install
npm install
cp .env.example .env
php artisan key:generate
```

Пример базовых настроек `.env`:

```dotenv
APP_NAME="URL Shortener"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://symfony14.local

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=project14
DB_USERNAME=root
DB_PASSWORD=
```

Для SQLite можно использовать:

```bash
touch database/database.sqlite
```

```dotenv
DB_CONNECTION=sqlite
DB_DATABASE=/var/www/project14/database/database.sqlite
```

## Миграции

```bash
php artisan migrate
```

Для сборки фронтенд-ассетов:

```bash
npm run build
```

В режиме разработки можно запустить:

```bash
npm run dev
```

## Filament Кабинет

Личный кабинет доступен по адресу:

```text
http://symfony14.local/dashboard
```

Регистрация доступна через UI:

```text
http://symfony14.local/dashboard/register
```

Также можно создать пользователя через Filament-команду:

```bash
php artisan make:filament-user
```

После входа пользователь видит только свои ссылки и свою статистику переходов.

## Тесты

```bash
php artisan test
```

## Как Работают Короткие URL

При создании ссылки приложение сохраняет оригинальный URL и генерирует уникальный публичный код, например `abc123`.

Короткая ссылка строится из `APP_URL` и кода:

```text
http://symfony14.local/abc123
```

При открытии короткого URL приложение:

1. Ищет активную запись `short_links` по `short_code`.
2. Проверяет, что ссылка не удалена и не истекла.
3. Создаёт запись в `link_clicks` с IP-адресом, user agent, referer и временем перехода.
4. Увеличивает `clicks_count`.
5. Обновляет `last_clicked_at`.
6. Выполняет redirect на `original_url`.

Если код не найден, ссылка отключена, удалена или истекла, возвращается `404`.

## Пример

Original URL:

```text
https://example.com/page
```

Short URL:

```text
http://symfony14.local/abc123
```

Открытие `http://symfony14.local/abc123` перенаправит пользователя на `https://example.com/page` и сохранит переход в статистике.
