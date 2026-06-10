<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);

$_SERVER['DOCUMENT_ROOT'] = '/var/www/html';
require_once '/var/www/html/bitrix/modules/main/include/prolog_before.php';

use Bitrix\Main\Loader;
use Bitrix\Iblock\IblockTable;
use Bitrix\Iblock\SectionTable;

Loader::includeModule('iblock');
Loader::includeModule('catalog');

$siteId = 's1';

// ─── Тип инфоблоков ─────────────────────────────────────────────
$ibTypeId = 'autoparts';
$ibTypeObj = new CIBlockType();
$ibType = CIBlockType::GetByID($ibTypeId)->Fetch();
if (!$ibType) {
    $ibTypeObj->Add([
        'ID'       => $ibTypeId,
        'LANG'     => ['ru' => ['NAME' => 'АвтоЗапчасти', 'SECTION_NAME' => 'Разделы', 'ELEMENT_NAME' => 'Элементы']],
        'SECTIONS' => 'Y',
    ]);
    echo "Тип инфоблоков создан\n";
}

// ─── Инфоблок «Бренды» ──────────────────────────────────────────
$brandIblockId = null;
$res = IblockTable::getList(['filter' => ['CODE' => 'brands', 'IBLOCK_TYPE_ID' => $ibTypeId], 'select' => ['ID']]);
if ($row = $res->fetch()) {
    $brandIblockId = (int)$row['ID'];
    echo "Инфоблок «Бренды» уже существует (ID={$brandIblockId})\n";
} else {
    $ib = new CIBlock();
    $brandIblockId = $ib->Add([
        'ACTIVE'         => 'Y',
        'NAME'           => 'Бренды',
        'CODE'           => 'brands',
        'IBLOCK_TYPE_ID' => $ibTypeId,
        'SITE_ID'        => [$siteId],
        'VERSION'        => 2,
    ]);
    if (!$brandIblockId) die("Ошибка «Бренды»: " . $ib->LAST_ERROR . "\n");
    echo "Инфоблок «Бренды» создан (ID={$brandIblockId})\n";

    $prop = new CIBlockProperty();
    foreach ([
        ['NAME' => 'Логотип',              'CODE' => 'LOGO',    'PROPERTY_TYPE' => 'F'],
        ['NAME' => 'Страна производителя', 'CODE' => 'COUNTRY', 'PROPERTY_TYPE' => 'S'],
    ] as $p) {
        $p['IBLOCK_ID'] = $brandIblockId;
        $p['ACTIVE']    = 'Y';
        $p['MULTIPLE']  = 'N';
        $pid = $prop->Add($p);
        echo "  Свойство «{$p['NAME']}» (ID={$pid})\n";
    }
}

// ─── Инфоблок «Каталог» ─────────────────────────────────────────
$catalogIblockId = null;
$res = IblockTable::getList(['filter' => ['CODE' => 'autoparts_catalog', 'IBLOCK_TYPE_ID' => $ibTypeId], 'select' => ['ID']]);
if ($row = $res->fetch()) {
    $catalogIblockId = (int)$row['ID'];
    echo "Инфоблок «Каталог» уже существует (ID={$catalogIblockId})\n";
} else {
    $ib = new CIBlock();
    $catalogIblockId = $ib->Add([
        'ACTIVE'           => 'Y',
        'NAME'             => 'Каталог автозапчастей',
        'CODE'             => 'autoparts_catalog',
        'IBLOCK_TYPE_ID'   => $ibTypeId,
        'SITE_ID'          => [$siteId],
        'VERSION'          => 2,
        'INDEX_ELEMENT'    => 'Y',
        'INDEX_SECTION'    => 'Y',
        'DETAIL_PAGE_URL'  => '/catalog/#ELEMENT_CODE#/',
        'LIST_PAGE_URL'    => '/catalog/',
    ]);
    if (!$catalogIblockId) die("Ошибка «Каталог»: " . $ib->LAST_ERROR . "\n");
    echo "Инфоблок «Каталог» создан (ID={$catalogIblockId})\n";

    $prop = new CIBlockProperty();
    foreach ([
        ['NAME' => 'Бренд',              'CODE' => 'BRAND',         'PROPERTY_TYPE' => 'E', 'MULTIPLE' => 'N', 'LINK_IBLOCK_ID' => $brandIblockId],
        ['NAME' => 'Артикул',            'CODE' => 'ARTICLE',       'PROPERTY_TYPE' => 'S', 'MULTIPLE' => 'N'],
        ['NAME' => 'Совместимость',      'CODE' => 'COMPATIBILITY', 'PROPERTY_TYPE' => 'G', 'MULTIPLE' => 'Y', 'LINK_IBLOCK_ID' => $catalogIblockId],
        ['NAME' => 'Наличие на складе',  'CODE' => 'STOCK',         'PROPERTY_TYPE' => 'N', 'MULTIPLE' => 'N'],
        ['NAME' => 'Фотогалерея',        'CODE' => 'GALLERY',       'PROPERTY_TYPE' => 'F', 'MULTIPLE' => 'Y'],
    ] as $p) {
        $p['IBLOCK_ID'] = $catalogIblockId;
        $p['ACTIVE']    = 'Y';
        $pid = $prop->Add($p);
        echo "  Свойство «{$p['NAME']}» (ID={$pid})\n";
    }

    // Торговый каталог подключается через админку: Контент → Каталог → Настройки
    echo "  Инфоблок каталога создан\n";
}

// ─── Разделы «Модели авто» ───────────────────────────────────────
$carModels = ['Toyota Camry', 'Toyota Corolla', 'Hyundai Solaris', 'Kia Rio', 'Volkswagen Polo', 'Ford Focus'];
$sectionIds = [];
$sec = new CIBlockSection();
foreach ($carModels as $model) {
    $code = CUtil::translit($model, 'ru', ['replace_space' => '-', 'replace_other' => '-']);
    $existRes = SectionTable::getList(['filter' => ['IBLOCK_ID' => $catalogIblockId, 'CODE' => $code], 'select' => ['ID']]);
    if ($row = $existRes->fetch()) {
        $sectionIds[$model] = (int)$row['ID'];
    } else {
        $sid = $sec->Add(['IBLOCK_ID' => $catalogIblockId, 'NAME' => $model, 'CODE' => $code, 'ACTIVE' => 'Y', 'IBLOCK_SECTION_ID' => false]);
        $sectionIds[$model] = $sid;
        echo "  Раздел «{$model}» (ID={$sid})\n";
    }
}

// ─── Бренды ──────────────────────────────────────────────────────
$brandsDemo = [
    ['name' => 'Bosch', 'country' => 'Германия'],
    ['name' => 'Denso', 'country' => 'Япония'],
    ['name' => 'Febi',  'country' => 'Германия'],
];
$brandIds = [];
$el = new CIBlockElement();
foreach ($brandsDemo as $b) {
    $code = strtolower($b['name']);
    $existRes = CIBlockElement::GetList([], ['IBLOCK_ID' => $brandIblockId, 'CODE' => $code], false, false, ['ID']);
    if ($row = $existRes->Fetch()) {
        $brandIds[$b['name']] = (int)$row['ID'];
        echo "Бренд «{$b['name']}» уже существует\n";
        continue;
    }
    $bid = $el->Add(['IBLOCK_ID' => $brandIblockId, 'NAME' => $b['name'], 'CODE' => $code, 'ACTIVE' => 'Y',
        'PROPERTY_VALUES' => ['COUNTRY' => $b['country']]]);
    $brandIds[$b['name']] = $bid;
    echo "Бренд «{$b['name']}» создан (ID={$bid})\n";
}

// ─── 15 товаров ──────────────────────────────────────────────────
$products = [
    ['name' => 'Свеча зажигания Bosch FR7DCX',    'article' => 'FR7DCX',    'brand' => 'Bosch', 'price' => 350,   'stock' => 150, 'compat' => ['Toyota Camry','Toyota Corolla']],
    ['name' => 'Фильтр масляный Bosch P7187',      'article' => 'P7187',     'brand' => 'Bosch', 'price' => 580,   'stock' => 80,  'compat' => ['Hyundai Solaris','Kia Rio']],
    ['name' => 'Фильтр воздушный Bosch S0097',     'article' => 'S0097',     'brand' => 'Bosch', 'price' => 490,   'stock' => 60,  'compat' => ['Volkswagen Polo']],
    ['name' => 'Тормозные колодки Bosch BP1289',   'article' => 'BP1289',    'brand' => 'Bosch', 'price' => 1450,  'stock' => 40,  'compat' => ['Ford Focus','Toyota Corolla']],
    ['name' => 'Аккумулятор Bosch S5 60Ah',        'article' => 'S560',      'brand' => 'Bosch', 'price' => 8900,  'stock' => 15,  'compat' => ['Toyota Camry','Volkswagen Polo']],
    ['name' => 'Свеча зажигания Denso IK20',       'article' => 'IK20',      'brand' => 'Denso', 'price' => 420,   'stock' => 200, 'compat' => ['Toyota Camry','Toyota Corolla']],
    ['name' => 'Фильтр топливный Denso FFPH220',   'article' => 'FFPH220',   'brand' => 'Denso', 'price' => 730,   'stock' => 50,  'compat' => ['Toyota Camry']],
    ['name' => 'Генератор Denso 101211-8460',      'article' => '1012118460','brand' => 'Denso', 'price' => 15600, 'stock' => 5,   'compat' => ['Toyota Corolla']],
    ['name' => 'Насос охлаждения Denso DCP99516',  'article' => 'DCP99516',  'brand' => 'Denso', 'price' => 3400,  'stock' => 20,  'compat' => ['Toyota Camry','Hyundai Solaris']],
    ['name' => 'Датчик кислорода Denso DOX0519',   'article' => 'DOX0519',   'brand' => 'Denso', 'price' => 2200,  'stock' => 30,  'compat' => ['Kia Rio','Hyundai Solaris']],
    ['name' => 'Рычаг подвески Febi 14979',        'article' => '14979',     'brand' => 'Febi',  'price' => 2800,  'stock' => 25,  'compat' => ['Volkswagen Polo','Ford Focus']],
    ['name' => 'Стойка стабилизатора Febi 22975',  'article' => '22975',     'brand' => 'Febi',  'price' => 650,   'stock' => 90,  'compat' => ['Volkswagen Polo']],
    ['name' => 'Ремень ГРМ Febi 19760',            'article' => '19760',     'brand' => 'Febi',  'price' => 1100,  'stock' => 0,   'compat' => ['Ford Focus']],
    ['name' => 'Шаровая опора Febi 12399',         'article' => '12399',     'brand' => 'Febi',  'price' => 1900,  'stock' => 35,  'compat' => ['Ford Focus','Volkswagen Polo']],
    ['name' => 'Прокладка ГБЦ Febi 15177',         'article' => '15177',     'brand' => 'Febi',  'price' => 3200,  'stock' => 10,  'compat' => ['Kia Rio','Hyundai Solaris']],
];

foreach ($products as $p) {
    $code = strtolower(CUtil::translit($p['article'], 'en', ['replace_space' => '-', 'replace_other' => '-']));
    $existRes = CIBlockElement::GetList([], ['IBLOCK_ID' => $catalogIblockId, 'CODE' => $code], false, false, ['ID']);
    if ($row = $existRes->Fetch()) {
        echo "Товар «{$p['name']}» уже существует\n";
        continue;
    }
    $compatIds = [];
    foreach ($p['compat'] as $m) {
        if (!empty($sectionIds[$m])) $compatIds[] = ['VALUE' => $sectionIds[$m]];
    }
    $pid = $el->Add([
        'IBLOCK_ID'    => $catalogIblockId,
        'NAME'         => $p['name'],
        'CODE'         => $code,
        'XML_ID'       => $p['article'],
        'ACTIVE'       => 'Y',
        'PREVIEW_TEXT' => "Артикул: {$p['article']}. Запчасть {$p['brand']}.",
        'DETAIL_TEXT'  => "<p>Артикул: <b>{$p['article']}</b></p><p>Производитель: <b>{$p['brand']}</b></p>",
        'PROPERTY_VALUES' => [
            'BRAND'         => ['VALUE' => $brandIds[$p['brand']]],
            'ARTICLE'       => $p['article'],
            'STOCK'         => $p['stock'],
            'COMPATIBILITY' => $compatIds,
        ],
    ]);
    if ($pid) {
        // Цена устанавливается через админку (модуль catalog не подключён)
        echo "Товар «{$p['name']}» создан (ID={$pid})\n";
    } else {
        echo "ОШИБКА «{$p['name']}»: " . $el->LAST_ERROR . "\n";
    }
}

echo "\n=== Установка завершена ===\n";
echo "BRAND_IBLOCK_ID   = {$brandIblockId}\n";
echo "CATALOG_IBLOCK_ID = {$catalogIblockId}\n";
echo "\nЗапишите эти ID в /local/php_interface/init.php!\n";
