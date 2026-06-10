# АвтоЗапчасти — тестовое задание на 1С-Битрикс

Каталог автозапчастей с AJAX-фильтром и импортом из 1С (CommerceML 2).

## Стек

- 1С-Битрикс Управление сайтом (Старт/Стандарт), версия 26+
- PHP 8.1+
- MySQL 8.0 / MariaDB 10.4+
- Docker + nginx

## Структура репозитория

```
├── catalog/                        # Страницы каталога
│   ├── index.php                   # Листинг товаров с AJAX-фильтром
│   ├── detail.php                  # Детальная страница товара
│   └── .section.php                # Привязка шаблона autoparts
├── cron/
│   └── import_1c.php               # Скрипт импорта CommerceML 2
├── local/
│   ├── components/autoparts/
│   │   └── catalog.section/        # Компонент каталога
│   │       ├── component.php
│   │       └── templates/.default/
│   │           ├── template.php
│   │           ├── item.php
│   │           └── style.css
│   └── php_interface/
│       └── init.php                # Константы и обработчики событий
├── install/
│   └── setup_iblocks.php           # Создание инфоблоков и демо-данных
├── upload/1c_import/
│   └── import.xml                  # Тестовый XML (15 товаров)
├── bitrix/templates/autoparts/     # Минимальный шаблон сайта
└── docker/                         # Docker-окружение
    ├── docker-compose.yml
    ├── php/Dockerfile
    ├── nginx/default.conf
    └── mysql/my.cnf
```

## Быстрый старт с Docker

### 1. Клонировать репозиторий

```bash
git clone https://github.com/YOUR_USERNAME/autoparts-bitrix.git
cd autoparts-bitrix
```

### 2. Скачать дистрибутив Битрикс

Бесплатный trial (30 дней) — «Малый бизнес»:
👉 https://www.1c-bitrix.ru/download/cms.php

```bash
mkdir docker/www
tar -xzf bitrix_*.tar.gz -C docker/www
```

### 3. Поднять Docker

```bash
cd docker
docker-compose up -d --build
```

### 4. Установить Битрикс

Открыть **http://localhost:8080** и пройти мастер установки.

| Параметр | Значение |
|---|---|
| Сервер MySQL | `mysql` |
| База данных | `bitrix` |
| Пользователь | `bitrix` |
| Пароль | `bitrix` |

Выбрать шаблон **«Пустой сайт»**.

### 5. Скопировать файлы проекта

```bash
cp -r catalog/          docker/www/catalog/
cp -r local/            docker/www/local/
cp -r cron/             docker/www/cron/
cp -r install/          docker/www/install_autoparts/
cp -r upload/           docker/www/upload/
cp -r bitrix/templates/ docker/www/bitrix/templates/
```

### 6. Создать инфоблоки и демо-данные

```bash
docker-compose exec php bash -c "cd /var/www/html && php install_autoparts/setup_iblocks.php"
```

Скрипт выведет ID инфоблоков:
```
BRAND_IBLOCK_ID   = 5
CATALOG_IBLOCK_ID = 6
```

### 7. Записать ID в init.php

Открыть `local/php_interface/init.php` и заменить:

```php
define('AUTOPARTS_BRAND_IBLOCK_ID',   5);  // ваш ID
define('AUTOPARTS_CATALOG_IBLOCK_ID', 6);  // ваш ID
```

### 8. Привязать шаблон к каталогу

```bash
docker-compose exec php bash -c "cd /var/www/html && php install_autoparts/setup_template.php"
```

### 9. Открыть каталог

**http://localhost:8080/catalog/**

---

## Задание 1 — Каталог товаров

### Инфоблоки

**«Бренды»** (`CODE: brands`):
- Логотип (файл)
- Страна производителя (строка)

**«Каталог автозапчастей»** (`CODE: autoparts_catalog`):

| Свойство | Код | Тип |
|---|---|---|
| Бренд | `BRAND` | Элемент ИБ → Бренды |
| Артикул | `ARTICLE` | Строка |
| Совместимость | `COMPATIBILITY` | Раздел ИБ (множественное) |
| Наличие на складе | `STOCK` | Число |
| Цена | `PRICE` | Число |
| Фотогалерея | `GALLERY` | Файл (множественное) |

Разделы инфоблока используются как «Модели авто».

### AJAX-фильтр

Фильтр по бренду, наличию и диапазону цены работает без перезагрузки страницы:

1. JavaScript отправляет GET-запрос с параметром `ajax=1`
2. `catalog/index.php` определяет AJAX и возвращает чистый JSON
3. JS рендерит карточки в `#ap-grid`
4. URL обновляется через `history.replaceState`

### Кэширование

Кэш реализован через `Bitrix\Main\Data\Cache` в `component.php`.

**Ключ кэша** формируется из параметров фильтра:
```php
$cacheKey = 'ap_cat_v7_' . md5(serialize($arFilter));
```

**Время жизни:** 3600 секунд (1 час).

**Сброс кэша** происходит автоматически через обработчики событий в `init.php`:

| Событие | Действие |
|---|---|
| `OnAfterIBlockElementAdd` | `BXClearCache('/autoparts/catalog/')` |
| `OnAfterIBlockElementUpdate` | `BXClearCache('/autoparts/catalog/')` + `BXClearCache('/autoparts/element/')` |
| `OnAfterIBlockElementDelete` | Оба кэша |

AJAX-запросы намеренно обходят кэш — всегда обращаются к БД.

---

## Задание 2 — Импорт из 1С (CommerceML 2)

### Запуск

```bash
# Вручную
docker-compose exec php bash -c "cd /var/www/html && php cron/import_1c.php"

# Cron (каждые 2 часа)
0 */2 * * * php /var/www/html/cron/import_1c.php
```

### Алгоритм

```
Парсинг XML через XMLReader (потоковый, поддержка 5000+ записей)
    ↓
Загрузка всех XML_ID из БД одним запросом (D7 API)
    ↓
Обработка пакетами по 50 записей
    ├── Новый товар → CIBlockElement::Add()
    └── Существующий → сравнить поля → обновить изменившиеся
    ↓
Деактивировать отсутствующие в выгрузке (не удалять)
    ↓
Записать лог в /upload/1c_import/logs/
```

### Пример лога

```
=== Начало импорта: 2026-06-10 10:00:00 ===
Товаров в файле: 15
Товаров в каталоге: 14
Пакетов: 1 (по 50 шт.)
Обработка пакета 1/1...
Деактивировано: 1

=== ИТОГ ===
Создано:        1
Обновлено:      13
Пропущено:      0
Деактивировано: 1
Ошибок:         0
Время:          1.46 сек.
```

### Обработка ошибок

Каждый товар обрабатывается в `try/catch(Throwable)` — одна плохая запись не останавливает импорт. Все ошибки попадают в лог.

---

## Демо-данные

**3 бренда:** Bosch (Германия), Denso (Япония), Febi (Германия)

**15 товаров:** свечи зажигания, фильтры, тормозные колодки, аккумуляторы, генераторы, датчики, рычаги подвески и др.
