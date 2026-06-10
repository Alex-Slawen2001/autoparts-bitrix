<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

$arComponentParameters = [
    'GROUPS' => [
        'DATA_SOURCE' => ['NAME' => 'Источник данных'],
        'CACHE'       => ['NAME' => 'Кэширование'],
    ],
    'PARAMETERS' => [
        'IBLOCK_ID' => [
            'PARENT'  => 'DATA_SOURCE',
            'NAME'    => 'ID инфоблока каталога',
            'TYPE'    => 'STRING',
            'DEFAULT' => '',
        ],
        'BRAND_IBLOCK_ID' => [
            'PARENT'  => 'DATA_SOURCE',
            'NAME'    => 'ID инфоблока брендов',
            'TYPE'    => 'STRING',
            'DEFAULT' => '',
        ],
        'PAGE_SIZE' => [
            'PARENT'  => 'DATA_SOURCE',
            'NAME'    => 'Товаров на странице',
            'TYPE'    => 'STRING',
            'DEFAULT' => '18',
        ],
        'CACHE_TIME' => [
            'PARENT'  => 'CACHE',
            'NAME'    => 'Время кэша (сек)',
            'TYPE'    => 'STRING',
            'DEFAULT' => '3600',
        ],
    ],
];
