<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Loader;
use Bitrix\Main\Data\Cache;

/**
 * Компонент: autoparts:catalog.element
 * Детальная страница товара: слайдер, характеристики, похожие товары.
 */

Loader::includeModule('iblock');
Loader::includeModule('catalog');

$iblockId    = (int)($arParams['IBLOCK_ID']   ?? AUTOPARTS_CATALOG_IBLOCK_ID ?? 0);
$elementCode = $arParams['ELEMENT_CODE']       ?? $GLOBALS['arCurrentValues']['ELEMENT_CODE'] ?? '';
$elementId   = (int)($arParams['ELEMENT_ID']  ?? 0);
$cacheTime   = (int)($arParams['CACHE_TIME']  ?? 3600);

if (!$iblockId) { ShowError('IBLOCK_ID не задан'); return; }

$elFilter = ['IBLOCK_ID' => $iblockId, 'ACTIVE' => 'Y'];
if ($elementId)   $elFilter['ID']   = $elementId;
elseif ($elementCode) $elFilter['CODE'] = $elementCode;
else { ShowError('Элемент не указан'); return; }


$cacheKey = 'autoparts_element_' . md5(serialize($elFilter));
$cacheDir = '/autoparts/element/';
$cache    = Cache::createInstance();

if (!$cache->initCache($cacheTime, $cacheKey, $cacheDir)) {

    $dbEl = \CIBlockElement::GetList(
        [], $elFilter, false, ['nTopCount' => 1],
        ['ID', 'NAME', 'DETAIL_TEXT', 'PREVIEW_TEXT', 'PREVIEW_PICTURE', 'IBLOCK_ID', 'DETAIL_PAGE_URL']
    );
    if (!$obEl = $dbEl->GetNextElement()) {
        ShowError('Товар не найден'); return;
    }
    $fields = $obEl->GetFields();
    $props  = $obEl->GetProperties();

    $elementId = (int)$fields['ID'];

    $priceRow = \CPrice::GetBasePrice($elementId);


    $gallery = [];
    if (!empty($fields['PREVIEW_PICTURE'])) {
        $pic = \CFile::GetFileArray($fields['PREVIEW_PICTURE']);
        if ($pic) $gallery[] = $pic['SRC'];
    }
    if (!empty($props['GALLERY']['VALUE'])) {
        foreach ((array)$props['GALLERY']['VALUE'] as $fid) {
            $pic = \CFile::GetFileArray($fid);
            if ($pic) $gallery[] = $pic['SRC'];
        }
    }
    $gallery = array_unique($gallery);


    $brandId   = (int)($props['BRAND']['VALUE']['ID'] ?? 0);
    $brandName = $props['BRAND']['VALUE']['NAME'] ?? '';


    $compat = [];
    if (!empty($props['COMPATIBILITY']['VALUE'])) {
        foreach ((array)$props['COMPATIBILITY']['VALUE'] as $secId) {
            $sec = \CIBlockSection::GetByID($secId)->Fetch();
            if ($sec) $compat[] = $sec['NAME'];
        }
    }


    $similar = [];
    if ($brandId) {
        $dbSim = \CIBlockElement::GetList(
            ['RAND' => 'ASC'],
            [
                'IBLOCK_ID'     => $iblockId,
                'ACTIVE'        => 'Y',
                'PROPERTY_BRAND'=> $brandId,
                '!ID'           => $elementId,
            ],
            false,
            ['nTopCount' => 6],
            ['ID', 'NAME', 'DETAIL_PAGE_URL', 'PREVIEW_PICTURE']
        );
        while ($simEl = $dbSim->GetNextElement()) {
            $sf = $simEl->GetFields();
            $sp = $simEl->GetProperties(['CODE' => ['STOCK']]);
            $pr = \CPrice::GetBasePrice($sf['ID']);
            $pic = [];
            if (!empty($sf['PREVIEW_PICTURE'])) $pic = \CFile::GetFileArray($sf['PREVIEW_PICTURE']);
            $similar[] = [
                'id'         => $sf['ID'],
                'name'       => $sf['NAME'],
                'url'        => $sf['DETAIL_PAGE_URL'],
                'preview_src'=> $pic['SRC'] ?? '',
                'brand'      => $brandName,
                'stock'      => (int)($sp['STOCK']['VALUE'] ?? 0),
                'price'      => $pr ? number_format((float)$pr['PRICE'], 0, '', ' ') : '',
                'article'    => '',
            ];
        }
    }

    $data = [
        'fields'    => $fields,
        'props'     => $props,
        'gallery'   => $gallery,
        'brandName' => $brandName,
        'compat'    => $compat,
        'similar'   => $similar,
        'price'     => $priceRow ? number_format((float)$priceRow['PRICE'], 0, '', ' ') : '',
        'stock'     => (int)($props['STOCK']['VALUE'] ?? 0),
        'article'   => $props['ARTICLE']['VALUE'] ?? '',
    ];

    $cache->startDataCache($cacheTime, $cacheKey, $cacheDir);
    $cache->endDataCache($data);
} else {
    $data = $cache->getVars();
}

$arResult = $data;
$this->addExternalCss($this->GetPath() . '/../../catalog.section/templates/.default/style.css');
$this->IncludeComponentTemplate();
