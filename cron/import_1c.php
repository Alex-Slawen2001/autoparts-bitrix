<?php
// Импорт товаров из CommerceML 2 (1С)
// Запуск: php /var/www/html/cron/import_1c.php
// Cron каждые 2 часа: 0 SLASH2 * * * php /var/www/html/cron/import_1c.php

// ─── Bootstrap Битрикс ──────────────────────────────────────────
$_SERVER['DOCUMENT_ROOT'] = '/var/www/html';
define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
define('BX_CRONTAB', true);
define('BX_CRONTAB_SUPPORT', true);

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

use Bitrix\Main\Loader;
use Bitrix\Main\Application;
use Bitrix\Iblock\ElementTable;

Loader::includeModule('iblock');
Loader::includeModule('catalog');

// ─── Конфиг ─────────────────────────────────────────────────────
$importFile   = defined('AUTOPARTS_IMPORT_FILE')
    ? AUTOPARTS_IMPORT_FILE
    : $_SERVER['DOCUMENT_ROOT'] . '/upload/1c_import/import.xml';

$logDir = defined('AUTOPARTS_IMPORT_LOG_DIR')
    ? AUTOPARTS_IMPORT_LOG_DIR
    : $_SERVER['DOCUMENT_ROOT'] . '/upload/1c_import/logs/';

$iblockId = defined('AUTOPARTS_CATALOG_IBLOCK_ID') ? AUTOPARTS_CATALOG_IBLOCK_ID : 0;
$batchSize = defined('AUTOPARTS_IMPORT_BATCH')      ? AUTOPARTS_IMPORT_BATCH      : 50;

if (!$iblockId) {
    die("Ошибка: AUTOPARTS_CATALOG_IBLOCK_ID не задан в init.php\n");
}

// ─── Класс импортёра ────────────────────────────────────────────
class AutoPartsImporter
{
    private int    $iblockId;
    private int    $batchSize;
    private string $importFile;
    private string $logDir;

    // Счётчики
    private int    $cntCreated     = 0;
    private int    $cntUpdated     = 0;
    private int    $cntDeactivated = 0;
    private int    $cntSkipped     = 0;
    private array  $errors         = [];
    private float  $startTime;

    public function __construct(int $iblockId, int $batchSize, string $importFile, string $logDir)
    {
        $this->iblockId   = $iblockId;
        $this->batchSize  = $batchSize;
        $this->importFile = $importFile;
        $this->logDir     = $logDir;
    }

    // ── Точка входа ─────────────────────────────────────────────
    public function run(): void
    {
        $this->startTime = microtime(true);
        $this->log("=== Начало импорта: " . date('Y-m-d H:i:s') . " ===");
        $this->log("Файл: {$this->importFile}");

        if (!file_exists($this->importFile)) {
            $this->addError("Файл импорта не найден: {$this->importFile}");
            $this->finish();
            return;
        }

        // ── Разобрать XML ──────────────────────────────────────
        try {
            $products = $this->parseXml($this->importFile);
        } catch (Throwable $e) {
            $this->addError("Ошибка парсинга XML: " . $e->getMessage());
            $this->finish();
            return;
        }

        $this->log("Товаров в файле: " . count($products));

        // ── Получить все существующие XML_ID из БД ─────────────
        $existing = $this->getExistingProducts();
        $this->log("Товаров в каталоге: " . count($existing));

        // ── Обработать пакетами ────────────────────────────────
        $batches = array_chunk($products, $this->batchSize);
        $this->log("Пакетов: " . count($batches) . " (по {$this->batchSize} шт.)");

        $xmlIdsInFile = [];
        foreach ($batches as $i => $batch) {
            $this->log("Обработка пакета " . ($i + 1) . "/" . count($batches) . "...");
            foreach ($batch as $product) {
                try {
                    $this->processProduct($product, $existing);
                    $xmlIdsInFile[$product['xml_id']] = true;
                } catch (Throwable $e) {
                    $this->addError("Ошибка товара [{$product['xml_id']}] {$product['name']}: " . $e->getMessage());
                }
            }
            // Небольшая пауза между пакетами чтобы не перегружать БД
            if ($i < count($batches) - 1) usleep(100000); // 0.1s
        }

        // ── Деактивировать отсутствующие ──────────────────────
        $this->deactivateMissing($existing, $xmlIdsInFile);

        $this->finish();
    }

    // ── Парсинг CommerceML 2 ────────────────────────────────────
    private function parseXml(string $file): array
    {
        // Потоковый парсинг через XMLReader для поддержки больших файлов (5000+)
        $reader = new XMLReader();
        if (!$reader->open($file)) {
            throw new RuntimeException("Не удалось открыть XML-файл");
        }

        $products = [];
        $inCatalog = false;
        $inProduct = false;
        $currentProduct = null;
        $currentPath = [];

        // Карта XPath-подобных путей → поле
        // КоммерческаяИнформация/Каталог/Товары/Товар/...
        while ($reader->read()) {
            $name = $reader->localName;

            if ($reader->nodeType === XMLReader::ELEMENT) {
                $currentPath[] = $name;
                $pathStr = implode('/', $currentPath);

                if ($name === 'Каталог') $inCatalog = true;

                if ($inCatalog && $name === 'Товар') {
                    $inProduct      = true;
                    $currentProduct = $this->emptyProduct();
                }

                if ($inProduct) {
                    $this->handleElement($reader, $currentPath, $currentProduct);
                }
            }

            if ($reader->nodeType === XMLReader::END_ELEMENT) {
                $closedName = $reader->localName;

                if ($closedName === 'Товар' && $inProduct) {
                    if (!empty($currentProduct['xml_id'])) {
                        $products[] = $currentProduct;
                    }
                    $inProduct      = false;
                    $currentProduct = null;
                }
                if ($closedName === 'Каталог') $inCatalog = false;

                array_pop($currentPath);
            }
        }
        $reader->close();
        return $products;
    }

    private function emptyProduct(): array
    {
        return [
            'xml_id'  => '',
            'name'    => '',
            'article' => '',
            'price'   => 0.0,
            'stock'   => 0,
            'brand'   => '',
            'desc'    => '',
            'active'  => 'Y',
        ];
    }

    private function handleElement(XMLReader $reader, array $path, array &$product): void
    {
        $depth = count($path);
        $name  = $reader->localName;

        // Читаем текст только для нужных тегов
        static $textFields = ['Ид', 'Артикул', 'Наименование', 'Описание',
                               'Цена', 'Количество', 'Производитель', 'Статус'];

        if (!in_array($name, $textFields, true)) return;
        if ($reader->isEmptyElement) return;

        $reader->read();
        if ($reader->nodeType !== XMLReader::TEXT) return;
        $text = trim($reader->value);

        $parentName = $path[$depth - 2] ?? '';

        $text = is_array($text) ? implode(' ', $text) : (string)$text;
        match ($name) {
            'Ид'           => $product['xml_id']  = trim($text),
            'Артикул'      => $product['article']  = trim($text),
            'Наименование' => $product['name']     = trim($text),
            'Описание'     => $product['desc']     = trim($text),
            'Производитель'=> $product['brand']    = trim($text),
            'Количество'   => $product['stock']    = (int)trim($text),
            'Цена'         => ($parentName === 'ЦеноваяГруппа' || $parentName === 'Цена')
                                ? $product['price'] = (float)str_replace(',', '.', trim($text)) : null,
            'Статус'       => $product['active']   = (mb_strtolower(trim($text)) !== 'удален') ? 'Y' : 'N',
            default        => null,
        };
    }

    // ── Существующие товары из БД ───────────────────────────────
    private function getExistingProducts(): array
    {
        $result = [];
        $dbRes  = ElementTable::getList([
            'filter' => ['IBLOCK_ID' => $this->iblockId],
            'select' => ['ID', 'XML_ID', 'ACTIVE'],
        ]);
        while ($row = $dbRes->fetch()) {
            if (!empty($row['XML_ID'])) {
                $result[$row['XML_ID']] = [
                    'ID'     => (int)$row['ID'],
                    'ACTIVE' => $row['ACTIVE'],
                ];
            }
        }
        return $result;
    }

    // ── Создать или обновить товар ──────────────────────────────
    private function processProduct(array $product, array &$existing): void
    {
        if (empty($product['xml_id']) || empty($product['name'])) {
            $this->addError("Пропуск: отсутствует Ид или Наименование у записи: " . json_encode($product, JSON_UNESCAPED_UNICODE));
            $this->cntSkipped++;
            return;
        }

        $xmlId     = $product['xml_id'];
        $el        = new \CIBlockElement();
        $fields    = $this->buildFields($product);
        $props     = $this->buildProps($product);

        if (isset($existing[$xmlId])) {
            // ── Обновление ──────────────────────────────────────
            $elementId = $existing[$xmlId]['ID'];

            // Обновляем только изменившиеся поля
            $changed = $this->getChangedFields($elementId, $fields, $props);
            if (empty($changed['fields']) && empty($changed['props'])) {
                $this->cntSkipped++;
                return;
            }

            if (!empty($changed['fields'])) {
                // Sanitize all field values
                foreach ($changed['fields'] as $k => $v) {
                    if (is_array($v)) $changed['fields'][$k] = implode(' ', $v);
                }
                $ok = $el->Update($elementId, $changed['fields']);
                if (!$ok) throw new RuntimeException($el->LAST_ERROR);
            }
            if (!empty($changed['props'])) {
                // Sanitize props
                foreach ($changed['props'] as $k => $v) {
                    if (is_array($v)) $changed['props'][$k] = implode(' ', $v);
                }
                \CIBlockElement::SetPropertyValuesEx($elementId, $this->iblockId, $changed['props']);
            }
            // Цена: модуль catalog не установлен, пропускаем

            $this->cntUpdated++;
        } else {
            // ── Создание ────────────────────────────────────────
            $fields['PROPERTY_VALUES'] = $props;
            // Sanitize all values before Add
            foreach ($fields as $k => $v) {
                if (is_array($v) && $k !== 'PROPERTY_VALUES' && $k !== 'SITE_ID') {
                    $fields[$k] = implode(' ', $v);
                }
            }
            foreach ($props as $k => $v) {
                if (is_array($v)) $props[$k] = implode(' ', $v);
            }
            $newId = $el->Add($fields);
            if (!$newId) throw new RuntimeException($el->LAST_ERROR);

            // Цена: модуль catalog не установлен, пропускаем

            // Добавить в кеш существующих
            $existing[$xmlId] = ['ID' => $newId, 'ACTIVE' => 'Y'];
            $this->cntCreated++;
        }
    }

    private function buildFields(array $p): array
    {
        $code = \CUtil::translit($p['article'] ?: $p['name'], 'en', [
            'replace_space' => '-', 'replace_other' => '-',
        ]);
        $name   = is_array($p['name'])   ? implode(' ', $p['name'])   : (string)($p['name']   ?? '');
        $xmlId  = is_array($p['xml_id']) ? implode(' ', $p['xml_id']) : (string)($p['xml_id'] ?? '');
        return [
            'IBLOCK_ID'    => $this->iblockId,
            'NAME'         => $name,
            'XML_ID'       => $xmlId,
            'CODE'         => strtolower($code),
            'ACTIVE'       => $p['active'],
            'DETAIL_TEXT'  => is_array($p['desc']) ? implode(' ', $p['desc']) : (string)($p['desc'] ?? ''),
            'PREVIEW_TEXT' => is_array($p['desc']) ? implode(' ', $p['desc']) : (string)($p['desc'] ?? ''),
        ];
    }

    private function buildProps(array $p): array
    {
        $props = [];
        if (!empty($p['article'])) {
            $props['ARTICLE'] = $p['article'];
        }
        if ($p['stock'] >= 0) {
            $props['STOCK'] = $p['stock'];
        }
        return $props;
    }

    // Всегда обновляем поля (упрощённая версия без сравнения)
    private function getChangedFields(int $elementId, array $newFields, array $newProps): array
    {
        // Sanitize fields
        $changedFields = [];
        foreach (['NAME', 'ACTIVE', 'DETAIL_TEXT'] as $k) {
            if (isset($newFields[$k])) {
                $changedFields[$k] = is_array($newFields[$k])
                    ? implode(' ', $newFields[$k])
                    : (string)$newFields[$k];
            }
        }

        // Sanitize props
        $changedProps = [];
        foreach ($newProps as $code => $val) {
            $changedProps[$code] = is_array($val) ? implode(' ', $val) : (string)$val;
        }

        return ['fields' => $changedFields, 'props' => $changedProps];
    }

    // ── Деактивировать отсутствующие в выгрузке ────────────────
    private function deactivateMissing(array $existing, array $xmlIdsInFile): void
    {
        $el = new \CIBlockElement();
        foreach ($existing as $xmlId => $data) {
            if (!isset($xmlIdsInFile[$xmlId]) && $data['ACTIVE'] === 'Y') {
                $ok = $el->Update($data['ID'], ['ACTIVE' => 'N']);
                if ($ok) {
                    $this->cntDeactivated++;
                } else {
                    $this->addError("Не удалось деактивировать ID={$data['ID']}: " . $el->LAST_ERROR);
                }
            }
        }
        if ($this->cntDeactivated > 0) {
            $this->log("Деактивировано: {$this->cntDeactivated}");
        }
    }

    // ── Завершение и запись лога ────────────────────────────────
    private function finish(): void
    {
        $elapsed = round(microtime(true) - $this->startTime, 2);

        $summary = implode("\n", [
            "",
            "=== ИТОГ ===",
            "Создано:      {$this->cntCreated}",
            "Обновлено:    {$this->cntUpdated}",
            "Пропущено:    {$this->cntSkipped}",
            "Деактивировано: {$this->cntDeactivated}",
            "Ошибок:       " . count($this->errors),
            "Время:        {$elapsed} сек.",
            "=== Конец импорта: " . date('Y-m-d H:i:s') . " ===",
            "",
        ]);

        $this->log($summary);

        if (!empty($this->errors)) {
            $this->log("ОШИБКИ:\n" . implode("\n", $this->errors));
        }

        $this->writeLog();
    }

    private array  $logBuffer = [];

    private function log(string $msg): void
    {
        $line = "[" . date('H:i:s') . "] " . $msg;
        echo $line . "\n";
        $this->logBuffer[] = $line;
    }

    private function addError(string $msg): void
    {
        $this->errors[] = $msg;
        $this->log("ERROR: " . $msg);
    }

    private function writeLog(): void
    {
        if (!is_dir($this->logDir)) {
            mkdir($this->logDir, 0755, true);
        }
        $logFile = $this->logDir . 'import_' . date('Y-m-d_H-i-s') . '.log';
        file_put_contents($logFile, implode("\n", $this->logBuffer));

        // Ротация: оставляем последние 30 логов
        $logs = glob($this->logDir . 'import_*.log');
        if (count($logs) > 30) {
            sort($logs);
            foreach (array_slice($logs, 0, count($logs) - 30) as $old) {
                unlink($old);
            }
        }
    }
}

// ─── Запуск ─────────────────────────────────────────────────────
$importer = new AutoPartsImporter($iblockId, $batchSize, $importFile, $logDir);
$importer->run();
