<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Loader;
use Bitrix\Main\Application;
use Bitrix\Main\Data\Cache;
use Bitrix\Iblock\PropertyTable;

Loader::includeModule('iblock');

$iblockId      = (int)($arParams['IBLOCK_ID']      ?? AUTOPARTS_CATALOG_IBLOCK_ID ?? 0);
$brandIblockId = (int)($arParams['BRAND_IBLOCK_ID'] ?? AUTOPARTS_BRAND_IBLOCK_ID  ?? 0);
$cacheTime     = (int)($arParams['CACHE_TIME']      ?? 3600);

if (!$iblockId) { ShowError('IBLOCK_ID не задан'); return; }

$request     = Application::getInstance()->getContext()->getRequest();
$isAjax      = $request->isAjaxRequest() || $request->get('ajax') === '1';

$filterBrands    = array_filter(array_map('intval', (array)$request->get('brand')));
$filterInStock   = (bool)$request->get('in_stock');
$filterPriceFrom = max(0, (int)$request->get('price_from'));
$filterPriceTo   = max(0, (int)$request->get('price_to'));

$arFilter = [];
if (!empty($filterBrands))  $arFilter['brand']      = $filterBrands;
if ($filterInStock)          $arFilter['in_stock']   = 1;
if ($filterPriceFrom)        $arFilter['price_from'] = $filterPriceFrom;
if ($filterPriceTo)          $arFilter['price_to']   = $filterPriceTo;

$cacheKey = 'ap_cat_v7_' . md5(serialize($arFilter));
$cacheDir = '/autoparts/catalog/';
$cache    = Cache::createInstance();

if ($isAjax || !$cache->initCache($cacheTime, $cacheKey, $cacheDir)) {

    // Получить ID свойств по кодам
    $propIds = [];
    $dbProp = PropertyTable::getList([
        'filter' => ['IBLOCK_ID' => $iblockId, 'CODE' => ['BRAND','ARTICLE','STOCK','PRICE']],
        'select' => ['ID','CODE'],
    ]);
    while ($p = $dbProp->fetch()) $propIds[$p['CODE']] = (int)$p['ID'];

    $pidBrand   = $propIds['BRAND']   ?? 0;
    $pidArticle = $propIds['ARTICLE'] ?? 0;
    $pidStock   = $propIds['STOCK']   ?? 0;
    $pidPrice   = $propIds['PRICE']   ?? 0;

    // Бренды
    $brandNames = [];
    $dbB = \CIBlockElement::GetList([], ['IBLOCK_ID' => $brandIblockId, 'ACTIVE' => 'Y'], false, false, ['ID','NAME']);
    while ($b = $dbB->Fetch()) $brandNames[(int)$b['ID']] = $b['NAME'];

    // Фильтр
    $ibFilter = ['IBLOCK_ID' => $iblockId, 'ACTIVE' => 'Y'];
    if (!empty($filterBrands)) $ibFilter['PROPERTY_BRAND']   = $filterBrands;
    if ($filterInStock)        $ibFilter['>PROPERTY_STOCK']  = 0;
    if ($filterPriceFrom)      $ibFilter['>=PROPERTY_PRICE'] = $filterPriceFrom;
    if ($filterPriceTo)        $ibFilter['<=PROPERTY_PRICE'] = $filterPriceTo;

    // Выбрать элементы
    $elementIds  = [];
    $elementData = [];
    $dbItems = \CIBlockElement::GetList(['NAME' => 'ASC'], $ibFilter, false, false,
        ['ID', 'NAME', 'CODE', 'PREVIEW_PICTURE', 'PREVIEW_TEXT']);
    while ($row = $dbItems->Fetch()) {
        $id = (int)$row['ID'];
        $elementIds[]     = $id;
        $elementData[$id] = $row;
    }


    $propValues = [];
    if (!empty($elementIds)) {
        $dbPV = \CIBlockElement::GetPropertyValues($iblockId, ['ID' => $elementIds]);
        while ($pv = $dbPV->Fetch()) {
            $propValues[(int)$pv['IBLOCK_ELEMENT_ID']] = $pv;
        }
    }


    $items = [];
    foreach ($elementIds as $elId) {
        $row   = $elementData[$elId];
        $pv    = $propValues[$elId] ?? [];

        $brandId = (int)($pv[$pidBrand]   ?? 0);
        $price   = (float)($pv[$pidPrice]  ?? 0);
        $stock   = (int)($pv[$pidStock]    ?? 0);
        $article = (string)($pv[$pidArticle] ?? '');
        $code    = $row['CODE'] ?: $row['ID'];

        $previewSrc = '';
        if (!empty($row['PREVIEW_PICTURE'])) {
            $pic = \CFile::GetFileArray($row['PREVIEW_PICTURE']);
            $previewSrc = $pic['SRC'] ?? '';
        }

        $items[] = [
            'id'           => $elId,
            'name'         => (string)$row['NAME'],
            'url'          => '/catalog/detail.php?CODE=' . urlencode($code),
            'preview_src'  => $previewSrc,
            'preview_text' => strip_tags((string)($row['PREVIEW_TEXT'] ?? '')),
            'brand'        => $brandNames[$brandId] ?? '',
            'article'      => $article,
            'stock'        => $stock,
            'price'        => $price > 0 ? number_format($price, 0, '', ' ') : '',
            'price_raw'    => $price,
        ];
    }

    $brands = [];
    foreach ($brandNames as $id => $name) $brands[] = ['ID' => $id, 'NAME' => $name];
    usort($brands, fn($a,$b) => strcmp($a['NAME'], $b['NAME']));

    $prices   = array_filter(array_column($items, 'price_raw'));
    $priceMin = $prices ? (int)min($prices) : 0;
    $priceMax = $prices ? (int)max($prices) : 0;

    $data = compact('items', 'brands', 'priceMin', 'priceMax');

    if ($isAjax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['total' => count($items), 'items' => $items], JSON_UNESCAPED_UNICODE);
        die();
    }

    $cache->startDataCache($cacheTime, $cacheKey, $cacheDir);
    $cache->endDataCache($data);

} else {
    $data = $cache->getVars();
}

$arResult['ITEMS']     = $data['items'];
$arResult['BRANDS']    = $data['brands'];
$arResult['PRICE_MIN'] = $data['priceMin'];
$arResult['PRICE_MAX'] = $data['priceMax'];
$arResult['FILTER']    = $arFilter;

$this->IncludeComponentTemplate();
