# Currency Exchange — Symfony 8.0

Symfony 8.0 · PHP 8.5 · MySQL 8.4 · Nginx 1.27 · Docker

Сервис импорта курсов валют и конвертации между парами валют с поддержкой двух источников данных: **ECB** (Европейский центральный банк) и **CBR** (Центральный банк России).

---

## Стек

| Сервис | Образ                | Назначение              |
|--------|----------------------|-------------------------|
| nginx  | `nginx:1.27-alpine`  | Веб-сервер (HTTP/HTTPS) |
| php    | `php:8.5-fpm-alpine` | PHP-FPM                 |
| db     | `mysql:8.4`          | База данных             |

---

## Требования

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) (Windows / macOS / Linux)
- **Windows:** PowerShell 5.1+

---

## Быстрый старт

### 1. Клонировать репозиторий

```bash
git clone <repo-url>
cd <папка-проекта>
```

### 2. Создать `.env`

```bash
cp .env.example .env
```

При необходимости отредактируйте пароли и `APP_SECRET` в `.env`.

### 3. Первый запуск

**Linux / macOS:**

```bash
make init
```

**Windows (PowerShell):**

```powershell
.\make init
```

Команда выполнит:
1. Сборку Docker-образов
2. Запуск контейнеров (MySQL поднимается через healthcheck — PHP и Nginx ждут готовности БД)
3. `composer install` — Symfony Flex применит рецепты и сгенерирует всю структуру проекта
4. Применение миграций базы данных

Приложение будет доступно по адресу **https://localhost**

> **Примечание о HTTPS:** используется самоподписанный сертификат.
> Браузер покажет предупреждение — нажмите «Принять риск» / «Advanced → Proceed».

---

## Импорт курсов валют

Доступны две консольные команды для загрузки курсов валют в базу данных:

```bash
# Импорт из Европейского центрального банка (ECB)
# Источник: https://www.ecb.europa.eu/stats/eurofxref/eurofxref-daily.xml
# Базовая валюта: EUR
php bin/console currency:import:ecb

# Импорт из Центрального банка России (CBR)
# Источник: https://www.cbr.ru/scripts/XML_daily.asp
# Базовая валюта: RUB
php bin/console currency:import:cbr
```

Через make:

```bash
make console CMD="currency:import:ecb"
make console CMD="currency:import:cbr"
```

---

## REST API

### POST `/api/v1/currency/exchange`

Конвертация суммы между любыми двумя валютами.

**Тело запроса (JSON):**

| Поле     | Тип    | Описание                                        |
|----------|--------|-------------------------------------------------|
| `from`   | string | Код валюты-источника (3 буквы, напр. `USD`)     |
| `to`     | string | Код целевой валюты (3 буквы, напр. `GBP`)       |
| `amount` | number | Сумма для конвертации (> 0)                     |
| `source` | string | Источник курсов: `ECB` или `CBR`                |

**Пример запроса:**

```bash
curl -X POST https://localhost/api/v1/currency/exchange \
  -H "Content-Type: application/json" \
  -d '{"from":"USD","to":"GBP","amount":100,"source":"ECB"}'
```

**Пример успешного ответа (200):**

```json
{
  "from": "USD",
  "to": "GBP",
  "amount": 100,
  "result": 75.3773,
  "source": "ECB"
}
```

**Пример ошибки валидации (422):**

```json
{
  "error": "source: Source must be either ECB or CBR."
}
```

**Пример ошибки (400) — валюта не найдена в БД:**

```json
{
  "error": "Currency \"XYZ\" not found for source \"ECB\". Please run import first."
}
```

### Примеры конвертаций

| Запрос           | Источник | Описание                          |
|------------------|----------|-----------------------------------|
| EUR → USD        | ECB      | Базовая валюта → небазовая        |
| USD → EUR        | ECB      | Небазовая → базовая               |
| USD → GBP        | ECB      | Небазовая → небазовая (кросс)     |
| USD → RUB        | CBR      | Небазовая → базовая               |
| EUR → USD        | CBR      | Небазовая → небазовая (кросс)     |

---

## Архитектура

### Слои приложения

```
Controller (Action)
    ↓
ExchangeCurrencyRequest  (валидация)
    ↓
CurrencyExchangeProcessor  (бизнес-логика)
    ↓
CurrencyRepository
    ↓
Database (MySQL)
```

### Структура `src/`

```
src/
├── Command/
│   ├── AbstractImportCommand.php         # Базовый класс консольной команды
│   ├── ImportEcbCurrencyCommand.php      # currency:import:ecb
│   └── ImportCbrCurrencyCommand.php      # currency:import:cbr
│
├── Controller/
│   └── Action/
│       └── CurrencyExchangeAction.php    # POST /api/v1/currency/exchange
│
├── DTO/
│   └── CreateCurrencyDto.php             # Передача данных из провайдера в сервис
│
├── Entity/
│   └── Currency.php                      # ORM-сущность с полями id, name, currency,
│                                         # type, nominal, rate, num_code, return_at,
│                                         # created_at, updated_at
│
├── Infrastructure/
│   ├── HttpClient/
│   │   ├── AbstractHttpClient.php        # Базовый HTTP-клиент (Symfony HttpClient)
│   │   ├── EcbHttpClient.php             # Запрос к ECB XML API
│   │   └── CbrHttpClient.php             # Запрос к CBR XML API
│   └── Provider/
│       ├── ProviderInterface.php         # Контракт: prepareData(): CreateCurrencyDto[]
│       ├── AbstractProvider.php          # Базовый парсер XML
│       ├── EcbProvider.php               # Парсинг ECB XML → DTO[]
│       └── CbrProvider.php               # Парсинг CBR XML → DTO[]
│
├── Repository/
│   └── CurrencyRepository.php            # Запросы к БД, метод upsert
│
├── Request/
│   ├── AbstractRequest.php               # Базовый класс запроса с валидацией
│   └── ExchangeCurrencyRequest.php       # Валидация from/to/amount/source
│
├── Resource/
│   └── ExchangeCurrencyResource.php      # JSON-ответ API
│
└── Service/
    ├── CurrencyImportService.php          # Оркестратор импорта (Provider → Entity → DB)
    └── CurrencyExchangeProcessor.php     # Логика конвертации (ECB и CBR конвенции)
```

### Логика конвертации

**ECB** (база = EUR): курс = сколько единиц иностранной валюты за 1 EUR
- Иностранная → EUR: `base = amount × nominal / rate`
- EUR → Иностранная: `result = base × rate / nominal`

**CBR** (база = RUB): курс = сколько RUB за `nominal` единиц иностранной валюты
- Иностранная → RUB: `base = amount × rate / nominal`
- RUB → Иностранная: `result = base × nominal / rate`

**Кросс-конвертация** (обе валюты небазовые): через базовую валюту источника.

---

## Тесты

```bash
# Запуск всех тестов
php bin/phpunit

# Только юнит-тесты
php bin/phpunit tests/Unit/
```

Через make:
```bash
make test
```

### Покрытие тестами (`CurrencyExchangeProcessorTest`)

| Тест | Описание |
|------|----------|
| `convertToBaseCurrencyEcb` | Конвертация иностранной → EUR (ECB формула) |
| `convertFromBaseCurrencyEcb` | Конвертация EUR → иностранная (ECB формула) |
| `convertToBaseCurrencyCbr` | Конвертация иностранной → RUB (CBR формула) |
| `convertFromBaseCurrencyCbr` | Конвертация RUB → иностранная (CBR формула) |
| `convertToBaseThrowsOnZeroRate` | Исключение при rate = 0 |
| `convertFromBaseThrowsOnZeroNominal` | Исключение при nominal = 0 |
| `runEurToUsdEcb` | EUR → USD через ECB |
| `runUsdToGbpCrossEcb` | USD → GBP (небазовая → небазовая) через ECB |
| `runUsdToRubCbr` | USD → RUB через CBR |
| `runUsdToEurCrossCbr` | USD → EUR (небазовая → небазовая) через CBR |
| `runWithNominalGreaterThanOne` | Корректность при nominal > 1 (JPY, CNY) |
| `runIdenticalCurrenciesReturnsOriginalAmount` | USD → USD возвращает исходную сумму |
| `runWithZeroAmountReturnsZero` | Нулевая сумма |
| `runThrowsWhenCurrencyNotFound` | Исключение при отсутствии валюты в БД |

---

## Все команды

### Linux / macOS (`make`)

```bash
make help                          # список всех команд

# Docker
make init                          # первый запуск: build + up + composer install + migrate
make up                            # запустить контейнеры
make down                          # остановить и удалить контейнеры
make stop                          # остановить контейнеры
make restart                       # перезапустить PHP-контейнер
make logs                          # следить за логами
make ps                            # статус контейнеров
make shell                         # открыть sh в PHP-контейнере

# Зависимости
make install                       # composer install
make update                        # composer update

# Symfony
make console CMD="cache:clear"     # bin/console <команда>
make cc                            # cache:clear

# База данных
make migrate                       # doctrine:migrations:migrate
make migration-diff                # создать миграцию по изменениям сущностей

# Тесты
make test                          # PHPUnit
```

### Windows PowerShell (`.\make`)

```powershell
.\make init
.\make up
.\make down
.\make console -CMD "currency:import:ecb"
.\make console -CMD "currency:import:cbr"
.\make migrate
.\make test
```

---

## Файлы окружения

```
testtask/
├── .env                   # Docker-переменные — НЕ в git (создайте из .env.example)
├── .env.example           # шаблон — в git

app/
├── .env                   # Symfony defaults — в git
└── .env.local             # переопределения для локальной разработки — НЕ в git
```

### Как `DATABASE_URL` попадает в приложение

`docker-compose.yml` собирает `DATABASE_URL` из переменных `.env` и пробрасывает в PHP-контейнер напрямую — никакого `app/.env.local` не требуется:

```
root/.env  →  MYSQL_USER, MYSQL_PASSWORD, MYSQL_DATABASE
    ↓ docker-compose.yml environment:
PHP-контейнер:  DATABASE_URL="mysql://user:pass@db:3306/app_db?serverVersion=8.4&charset=utf8mb4"
```
