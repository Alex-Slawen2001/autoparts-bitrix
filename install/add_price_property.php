<?php
define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
$_SERVER['DOCUMENT_ROOT'] = '/var/www/html';
require '/var/www/html/bitrix/modules/main/include/prolog_before.php';
\Bitrix\Main\Loader::includeModule('iblock');

$iblockId = 6;

$existProp = \Bitrix\Iblock\PropertyTable::getList([
    'filter' => ['IBLOCK_ID' => $iblockId, 'CODE' => 'PRICE'],
    'select' => ['ID']
])->fetch();

if (!$existProp) {
    $prop = new CIBlockProperty();
    $pid = $prop->Add([
        'IBLOCK_ID'     => $iblockId,
        'NAME'          => 'Цена',
        'CODE'          => 'PRICE',
        'PROPERTY_TYPE' => 'N',
        'ACTIVE'        => 'Y',
        'MULTIPLE'      => 'N',
        'SORT'          => 100,
    ]);
    echo "Свойство PRICE создано (ID=$pid)\n";
} else {
    echo "Свойство PRICE уже есть\n";
}

$prices = [
    'fr7dcx'      => 350,
    'p7187'       => 580,
    's0097'       => 490,
    'bp1289'      => 1450,
    's560'        => 8900,
    'ik20'        => 420,
    'ffph220'     => 730,
    '1012118460'  => 15600,
    'dcp99516'    => 3400,
    'dox0519'     => 2200,
    '14979'       => 2800,
    '22975'       => 650,
    '19760'       => 1100,
    '12399'       => 1900,
    '15177'       => 3200,
    'febi-r2055'  => 6700,
    '48521'       => 2450,
    'fgr7dqp'     => 520,
];

$db = CIBlockElement::GetList([], ['IBLOCK_ID' => $iblockId], false, false, ['ID', 'CODE']);
while ($r = $db->Fetch()) {
    $code = strtolower($r['CODE']);
    if (isset($prices[$code])) {
        CIBlockElement::SetPropertyValuesEx($r['ID'], $iblockId, ['PRICE' => $prices[$code]]);
        echo "Товар {$r['CODE']} — цена {$prices[$code]} руб.\n";
    }
}

echo "\nГотово!\n";
