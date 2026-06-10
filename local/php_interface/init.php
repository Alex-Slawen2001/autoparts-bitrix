<?php
define('AUTOPARTS_BRAND_IBLOCK_ID',   5);
define('AUTOPARTS_CATALOG_IBLOCK_ID', 6);
define('AUTOPARTS_CATALOG_URL',    '/catalog/');
define('AUTOPARTS_IMPORT_FILE',    $_SERVER['DOCUMENT_ROOT'] . '/upload/1c_import/import.xml');
define('AUTOPARTS_IMPORT_BATCH',   50);
define('AUTOPARTS_IMPORT_LOG_DIR', $_SERVER['DOCUMENT_ROOT'] . '/upload/1c_import/logs/');

// Сброс кэша при изменении товаров
\Bitrix\Main\EventManager::getInstance()->addEventHandler('iblock', 'OnAfterIBlockElementAdd',
    static function (array &$arFields): void {
        if ((int)($arFields['IBLOCK_ID'] ?? 0) === AUTOPARTS_CATALOG_IBLOCK_ID) {
            BXClearCache(true, '/autoparts/catalog/');
        }
    }
);
\Bitrix\Main\EventManager::getInstance()->addEventHandler('iblock', 'OnAfterIBlockElementUpdate',
    static function (array &$arFields): void {
        if ((int)($arFields['IBLOCK_ID'] ?? 0) === AUTOPARTS_CATALOG_IBLOCK_ID) {
            BXClearCache(true, '/autoparts/catalog/');
            BXClearCache(true, '/autoparts/element/');
        }
    }
);
\Bitrix\Main\EventManager::getInstance()->addEventHandler('iblock', 'OnAfterIBlockElementDelete',
    static function (): void {
        BXClearCache(true, '/autoparts/catalog/');
        BXClearCache(true, '/autoparts/element/');
    }
);
