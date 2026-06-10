<?php
if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || isset($_GET['ajax'])) {
    define('NO_KEEP_STATISTIC', true);
    define('NOT_CHECK_PERMISSIONS', true);
    define('BX_AJAX_INCLUDE', true);
    $_SERVER['DOCUMENT_ROOT'] = realpath(__DIR__ . '/..');
    require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';
} else {
    require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php';
    $APPLICATION->SetTitle('Каталог автозапчастей');
    echo '<link rel="stylesheet" href="/local/components/autoparts/catalog.section/templates/.default/style.css">';
}
$APPLICATION->IncludeComponent(
    'autoparts:catalog.section', '',
    [
        'IBLOCK_ID'       => AUTOPARTS_CATALOG_IBLOCK_ID,
        'BRAND_IBLOCK_ID' => AUTOPARTS_BRAND_IBLOCK_ID,
        'CACHE_TYPE'      => 'A',
        'CACHE_TIME'      => 3600,
    ],
    false
);
if (empty($_SERVER['HTTP_X_REQUESTED_WITH']) && !isset($_GET['ajax'])) {
    require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php';
}
