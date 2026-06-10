<?php
define('NO_KEEP_STATISTIC', true);
define('NOT_CHECK_PERMISSIONS', true);
$_SERVER['DOCUMENT_ROOT'] = realpath(__DIR__ . '/..');

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';


use Bitrix\Main\Loader;
Loader::includeModule('iblock');

$iblockId      = defined('AUTOPARTS_CATALOG_IBLOCK_ID') ? AUTOPARTS_CATALOG_IBLOCK_ID : 6;
$brandIblockId = defined('AUTOPARTS_BRAND_IBLOCK_ID')   ? AUTOPARTS_BRAND_IBLOCK_ID   : 5;


$elementCode = trim($_GET['CODE'] ?? '');
if (!$elementCode) {
    header('Location: /catalog/');
    exit;
}


$dbEl = CIBlockElement::GetList(
    [], ['IBLOCK_ID' => $iblockId, 'ACTIVE' => 'Y', 'CODE' => $elementCode],
    false, ['nTopCount' => 1],
    ['ID', 'NAME', 'DETAIL_TEXT', 'PREVIEW_TEXT', 'PREVIEW_PICTURE', 'CODE']
);
if (!$obEl = $dbEl->GetNextElement()) {
    header('HTTP/1.0 404 Not Found');
    echo '<h1>Товар не найден</h1><a href="/catalog/">← Вернуться в каталог</a>';
    exit;
}
$fields = $obEl->GetFields();
$elId   = (int)$fields['ID'];


$propIds = [];
$dbProp = \Bitrix\Iblock\PropertyTable::getList([
    'filter' => ['IBLOCK_ID' => $iblockId, 'CODE' => ['BRAND','ARTICLE','STOCK','PRICE','GALLERY','COMPATIBILITY']],
    'select' => ['ID','CODE'],
]);
while ($p = $dbProp->fetch()) $propIds[$p['CODE']] = (int)$p['ID'];

$pidBrand   = $propIds['BRAND']         ?? 0;
$pidArticle = $propIds['ARTICLE']       ?? 0;
$pidStock   = $propIds['STOCK']         ?? 0;
$pidPrice   = $propIds['PRICE']         ?? 0;
$pidGallery = $propIds['GALLERY']       ?? 0;
$pidCompat  = $propIds['COMPATIBILITY'] ?? 0;

$dbPV = CIBlockElement::GetPropertyValues($iblockId, ['ID' => $elId]);
$pv = $dbPV->Fetch() ?: [];


$brandId   = (int)($pv[$pidBrand] ?? 0);
$brandName = '';
if ($brandId) {
    $dbBrand = CIBlockElement::GetList([], ['IBLOCK_ID' => $brandIblockId, 'ID' => $brandId], false, false, ['ID','NAME']);
    if ($b = $dbBrand->Fetch()) $brandName = $b['NAME'];
}


$gallery = [];
if (!empty($fields['PREVIEW_PICTURE'])) {
    $pic = CFile::GetFileArray($fields['PREVIEW_PICTURE']);
    if ($pic) $gallery[] = $pic['SRC'];
}
if (!empty($pv[$pidGallery])) {
    foreach ((array)$pv[$pidGallery] as $fid) {
        $pic = CFile::GetFileArray($fid);
        if ($pic) $gallery[] = $pic['SRC'];
    }
}


$compat = [];
if (!empty($pv[$pidCompat])) {
    foreach ((array)$pv[$pidCompat] as $secId) {
        $sec = CIBlockSection::GetByID($secId)->Fetch();
        if ($sec) $compat[] = $sec['NAME'];
    }
}


$article = (string)($pv[$pidArticle] ?? '');
$price   = (float)($pv[$pidPrice]    ?? 0);
$stock   = (int)($pv[$pidStock]      ?? 0);


$similar = [];
if ($brandId) {
    $simIds  = [];
    $simData = [];
    $dbSim = CIBlockElement::GetList(
        ['RAND' => 'ASC'],
        ['IBLOCK_ID' => $iblockId, 'ACTIVE' => 'Y', 'PROPERTY_BRAND' => $brandId, '!ID' => $elId],
        false, ['nTopCount' => 6],
        ['ID', 'NAME', 'CODE', 'PREVIEW_PICTURE']
    );
    while ($row = $dbSim->Fetch()) {
        $sid = (int)$row['ID'];
        $simIds[]      = $sid;
        $simData[$sid] = $row;
    }
    if (!empty($simIds)) {
        $simPropValues = [];
        $dbSimPV = CIBlockElement::GetPropertyValues($iblockId, ['ID' => $simIds]);
        while ($spv = $dbSimPV->Fetch()) {
            $simPropValues[(int)$spv['IBLOCK_ELEMENT_ID']] = $spv;
        }
        foreach ($simIds as $sid) {
            $row  = $simData[$sid];
            $spv  = $simPropValues[$sid] ?? [];
            $spic = [];
            if (!empty($row['PREVIEW_PICTURE'])) $spic = CFile::GetFileArray($row['PREVIEW_PICTURE']);
            $simCode = $row['CODE'] ?: $row['ID'];
            $similar[] = [
                'name'        => $row['NAME'],
                'url'         => '/catalog/detail.php?CODE=' . urlencode($simCode),
                'preview_src' => $spic['SRC'] ?? '',
                'brand'       => $brandName,
                'article'     => (string)($spv[$pidArticle] ?? ''),
                'stock'       => (int)($spv[$pidStock]   ?? 0),
                'price'       => (float)($spv[$pidPrice]  ?? 0) > 0
                    ? number_format((float)($spv[$pidPrice] ?? 0), 0, '', ' ') . ' ₽'
                    : '',
            ];
        }
    }
}

$inStock = $stock > 0;
?>
<!DOCTYPE html>
<html lang="ru">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= htmlspecialchars($fields['NAME']) ?> — АвтоЗапчасти</title>
<style>
*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}
:root{--red:#e63946;--red2:#c1121f;--dark:#1a1a2e;--dark2:#16213e;--text:#1f2937;--muted:#6b7280;--border:#e5e7eb;--bg:#f3f4f6;--white:#fff;--green:#16a34a;--r:12px;--sh:0 2px 12px rgba(0,0,0,.07);--sh2:0 8px 32px rgba(0,0,0,.15)}
html,body{min-height:100vh;background:var(--bg);font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,sans-serif;color:var(--text);line-height:1.5}
a{text-decoration:none;color:inherit}
img{display:block;max-width:100%}


.hdr{background:linear-gradient(135deg,var(--dark),var(--dark2));color:#fff;padding:0 40px;height:68px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100;box-shadow:0 4px 24px rgba(0,0,0,.3)}
.logo{display:flex;align-items:center;gap:12px;font-size:1.35rem;font-weight:800}
.logo-box{width:38px;height:38px;background:var(--red);border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;box-shadow:0 4px 12px rgba(230,57,70,.4)}
.logo span{color:var(--red)}
.logo-sub{font-size:.7rem;opacity:.45;font-weight:400;display:block;margin-top:1px}


.bc{background:var(--white);border-bottom:1px solid var(--border)}
.bc-inner{max-width:1200px;margin:0 auto;padding:10px 40px;font-size:.8rem;color:var(--muted);display:flex;align-items:center;gap:6px;flex-wrap:wrap}
.bc-inner a{color:var(--red)}


.page{max-width:1200px;margin:0 auto;padding:32px 40px 60px}


.detail{display:grid;grid-template-columns:1fr 1fr;gap:48px;margin-bottom:48px}


.slider-wrap{position:relative;user-select:none}
.slider-main{aspect-ratio:4/3;border-radius:16px;overflow:hidden;background:linear-gradient(135deg,#1a1a2e,#16213e);margin-bottom:12px;box-shadow:var(--sh);position:relative}
.slider-main img{width:100%;height:100%;object-fit:contain}
.slide{display:none;width:100%;height:100%;position:absolute;inset:0;align-items:center;justify-content:center;flex-direction:column;gap:12px;padding:28px}
.slide.active{display:flex}
.slide-img{width:100%;height:100%;object-fit:contain;display:block}
.slide-noimg{width:100%;height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:16px;padding:28px}
.slide-icon{font-size:4rem;line-height:1;opacity:.6}
.slide-brand{font-size:.75rem;font-weight:800;color:var(--red);text-transform:uppercase;letter-spacing:.14em}
.slide-name{font-size:1.2rem;font-weight:700;color:#fff;text-align:center;line-height:1.4}
.slide-art{font-size:.8rem;color:rgba(255,255,255,.5);font-family:monospace;background:rgba(255,255,255,.08);padding:4px 10px;border-radius:6px}
.slide-compat{display:flex;flex-wrap:wrap;gap:6px;justify-content:center;margin-top:8px}
.slide-compat-tag{font-size:.7rem;background:rgba(255,255,255,.1);color:rgba(255,255,255,.7);padding:3px 10px;border-radius:20px;border:1px solid rgba(255,255,255,.15)}
.slide-specs{width:100%;max-width:320px;display:flex;flex-direction:column;gap:8px;margin-top:4px}
.slide-spec-row{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:8px 14px;background:rgba(255,255,255,.07);border-radius:8px;font-size:.85rem}
.slide-spec-row span:first-child{color:rgba(255,255,255,.55)}
.slide-spec-row span:last-child{color:#fff;font-weight:600;text-align:right}
.slider-arrow{position:absolute;top:50%;transform:translateY(-50%);width:36px;height:36px;background:rgba(255,255,255,.15);border:none;border-radius:50%;cursor:pointer;display:flex;align-items:center;justify-content:center;color:#fff;z-index:10;transition:background .2s;backdrop-filter:blur(4px)}
.slider-arrow:hover{background:rgba(230,57,70,.7)}
.slider-arrow--prev{left:10px}
.slider-arrow--next{right:10px}
.slider-dots{display:flex;justify-content:center;gap:6px;margin-bottom:12px}
.slider-dot{width:8px;height:8px;border-radius:50%;background:var(--border);cursor:pointer;transition:background .2s,transform .2s}
.slider-dot.active{background:var(--red);transform:scale(1.3)}
.slider-thumbs{display:flex;gap:8px;flex-wrap:wrap}
.slider-thumb{width:72px;height:72px;object-fit:cover;border-radius:8px;cursor:pointer;border:2px solid transparent;transition:border-color .2s;box-shadow:var(--sh)}
.slider-thumb:hover,.slider-thumb.active{border-color:var(--red)}


.info-brand{font-size:.75rem;font-weight:800;color:var(--red);text-transform:uppercase;letter-spacing:.12em;margin-bottom:8px}
.info-title{font-size:1.75rem;font-weight:800;line-height:1.3;margin-bottom:10px;color:var(--dark)}
.info-art{font-size:.85rem;color:var(--muted);margin-bottom:16px}
.info-art span{font-family:monospace;background:#f8fafc;padding:2px 8px;border-radius:4px;border:1px solid var(--border);color:var(--text)}
.info-stock{display:inline-flex;align-items:center;gap:6px;font-size:.88rem;font-weight:700;padding:6px 14px;border-radius:20px;margin-bottom:20px}
.stock-in{background:#f0fdf4;color:var(--green);border:1px solid #bbf7d0}
.stock-out{background:#f9fafb;color:var(--muted);border:1px solid var(--border)}
.info-price{font-size:2.2rem;font-weight:800;color:var(--dark);margin-bottom:20px}
.price-na{font-size:1rem;color:var(--muted);font-weight:500}
.buy-btn{width:100%;padding:.9em 1.5em;border:none;border-radius:12px;font-size:1rem;font-weight:700;background:linear-gradient(135deg,var(--red),var(--red2));color:#fff;cursor:pointer;transition:opacity .2s;font-family:inherit;margin-bottom:12px;box-shadow:0 4px 16px rgba(230,57,70,.35)}
.buy-btn:hover{opacity:.87}
.wish-btn{width:100%;padding:.7em 1.5em;border:1.5px solid var(--border);border-radius:12px;font-size:.9rem;font-weight:600;background:transparent;color:var(--muted);cursor:pointer;font-family:inherit;transition:all .2s}
.wish-btn:hover{border-color:var(--red);color:var(--red)}


.compat{margin-top:24px;padding-top:20px;border-top:1px solid var(--border)}
.compat-title{font-size:.8rem;font-weight:700;color:var(--muted);text-transform:uppercase;letter-spacing:.08em;margin-bottom:10px}
.compat-tags{display:flex;flex-wrap:wrap;gap:6px}
.compat-tag{font-size:.78rem;background:#f8fafc;border:1px solid var(--border);border-radius:20px;padding:4px 12px;color:var(--text)}


.desc-section{background:var(--white);border-radius:16px;padding:28px 32px;margin-bottom:40px;box-shadow:var(--sh)}
.section-title{font-size:1.15rem;font-weight:800;color:var(--dark);margin-bottom:16px;display:flex;align-items:center;gap:10px}
.section-title::after{content:'';flex:1;height:2px;background:linear-gradient(to right,var(--border),transparent)}
.desc-text{font-size:.9rem;line-height:1.7;color:#374151}


.similar-section{margin-top:0}
.similar-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px}


.card{background:var(--white);border-radius:var(--r);box-shadow:var(--sh);overflow:hidden;display:flex;flex-direction:column;transition:box-shadow .25s,transform .25s}
.card:hover{box-shadow:var(--sh2);transform:translateY(-4px)}
.card-media{position:relative;aspect-ratio:4/3;overflow:hidden;background:linear-gradient(135deg,#f8fafc,#eef0f4);display:block}
.card-media img{width:100%;height:100%;object-fit:cover;transition:transform .5s;display:block}
.card:hover .card-media img{transform:scale(1.07)}
.card-noimg{width:100%;height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px;color:#d1d5db}
.card-badge{position:absolute;top:10px;left:10px;font-size:.65rem;font-weight:800;padding:3px 9px;border-radius:20px;color:#fff;text-transform:uppercase;letter-spacing:.05em}
.badge-in{background:linear-gradient(135deg,#16a34a,#15803d)}
.badge-out{background:linear-gradient(135deg,#9ca3af,#6b7280)}
.card-body{padding:14px 16px;flex:1;display:flex;flex-direction:column;gap:5px}
.card-brand{font-size:.68rem;font-weight:800;color:var(--red);text-transform:uppercase;letter-spacing:.1em}
.card-name{font-size:.9rem;font-weight:700;line-height:1.4;color:var(--dark);display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.card-name a:hover{color:var(--red)}
.card-art{font-size:.72rem;color:#9ca3af;font-family:monospace}
.card-foot{padding:10px 16px 16px;border-top:1px solid #f3f4f6;display:flex;align-items:center;justify-content:space-between;gap:8px}
.card-price{font-size:1rem;font-weight:800;color:var(--dark)}
.price-none{font-size:.8rem;color:var(--muted)}
.card-btn{padding:.4em .9em;border:none;border-radius:8px;background:var(--red);color:#fff;font-size:.78rem;font-weight:700;cursor:pointer;white-space:nowrap;font-family:inherit}
.card-btn:hover{background:var(--red2)}


@media(max-width:900px){
  .detail{grid-template-columns:1fr;gap:28px}
  .info-title{font-size:1.4rem}
  .similar-grid{grid-template-columns:repeat(2,1fr)}
  .page{padding:20px 20px 40px}
  .bc-inner{padding:10px 20px}
  .hdr{padding:0 20px}
}
@media(max-width:500px){
  .similar-grid{grid-template-columns:repeat(2,1fr);gap:12px}
  .info-price{font-size:1.7rem}
}
</style>
</head>
<body>


<header class="hdr">
  <div class="logo">
    <div class="logo-box">
      <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="2.5"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.22 4.22l2.12 2.12M17.66 17.66l2.12 2.12M2 12h3M19 12h3M4.22 19.78l2.12-2.12M17.66 6.34l2.12-2.12"/></svg>
    </div>
    <div>
      Авто<span>Запчасти</span>
      <span class="logo-sub">Интернет-магазин автозапчастей</span>
    </div>
  </div>
</header>


<div class="bc">
  <div class="bc-inner">
    <a href="/">Главная</a> <span style="opacity:.4">›</span>
    <a href="/catalog/">Каталог</a> <span style="opacity:.4">›</span>
    <span><?= htmlspecialchars($fields['NAME']) ?></span>
  </div>
</div>

<div class="page">
  <div class="detail">


    <div class="slider-wrap">
      <div class="slider-main" id="slider-main">

        <?php if (!empty($gallery)): ?>
          <?php foreach ($gallery as $i => $src): ?>
          <div class="slide <?= $i === 0 ? 'active' : '' ?>">
            <img class="slide-img" src="<?= htmlspecialchars($src) ?>" alt="<?= htmlspecialchars($fields['NAME']) ?> — фото <?= $i+1 ?>">
          </div>
          <?php endforeach; ?>
        <?php endif; ?>


        <div class="slide <?= empty($gallery) ? 'active' : '' ?>">
          <div class="slide-noimg">
            <div class="slide-icon">🔧</div>
            <?php if ($brandName): ?><div class="slide-brand"><?= htmlspecialchars($brandName) ?></div><?php endif; ?>
            <div class="slide-name"><?= htmlspecialchars($fields['NAME']) ?></div>
            <?php if ($article): ?><div class="slide-art">Арт: <?= htmlspecialchars($article) ?></div><?php endif; ?>
          </div>
        </div>


        <?php if (!empty($compat)): ?>
        <div class="slide">
          <div class="slide-noimg">
            <div class="slide-icon">🚗</div>
            <div class="slide-brand">Совместимость</div>
            <div class="slide-compat">
              <?php foreach ($compat as $car): ?>
                <span class="slide-compat-tag"><?= htmlspecialchars($car) ?></span>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
        <?php endif; ?>


        <div class="slide">
          <div class="slide-noimg">
            <div class="slide-icon">📋</div>
            <div class="slide-brand">Характеристики</div>
            <div class="slide-specs">
              <?php if ($brandName): ?>
              <div class="slide-spec-row"><span>Производитель</span><span><?= htmlspecialchars($brandName) ?></span></div>
              <?php endif; ?>
              <?php if ($article): ?>
              <div class="slide-spec-row"><span>Артикул</span><span><?= htmlspecialchars($article) ?></span></div>
              <?php endif; ?>
              <div class="slide-spec-row">
                <span>Наличие</span>
                <span style="color:<?= $stock > 0 ? '#16a34a' : '#9ca3af' ?>"><?= $stock > 0 ? $stock . ' шт.' : 'Нет' ?></span>
              </div>
              <?php if ($price > 0): ?>
              <div class="slide-spec-row"><span>Цена</span><span style="color:#e63946;font-weight:800"><?= number_format($price, 0, '', ' ') ?> ₽</span></div>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <button class="slider-arrow slider-arrow--prev" id="sl-prev" aria-label="Назад">&#8592;</button>
        <button class="slider-arrow slider-arrow--next" id="sl-next" aria-label="Вперёд">&#8594;</button>
      </div>

      <div class="slider-dots" id="slider-dots"></div>

      <?php if (count($gallery) > 1): ?>
        <div class="slider-thumbs">
          <?php foreach ($gallery as $i => $src): ?>
            <img src="<?= htmlspecialchars($src) ?>"
                 class="slider-thumb <?= $i === 0 ? 'active' : '' ?>"
                 data-index="<?= $i ?>"
                 alt="Фото <?= $i+1 ?>">
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>


    <div>
      <?php if ($brandName): ?>
        <div class="info-brand"><?= htmlspecialchars($brandName) ?></div>
      <?php endif; ?>
      <h1 class="info-title"><?= htmlspecialchars($fields['NAME']) ?></h1>
      <?php if ($article): ?>
        <div class="info-art">Артикул: <span><?= htmlspecialchars($article) ?></span></div>
      <?php endif; ?>
      <div class="info-stock <?= $inStock ? 'stock-in' : 'stock-out' ?>">
        <?= $inStock ? '✓ В наличии: ' . $stock . ' шт.' : '✗ Нет в наличии' ?>
      </div>
      <div class="info-price">
        <?php if ($price > 0): ?>
          <?= number_format($price, 0, '', ' ') ?> ₽
        <?php else: ?>
          <span class="price-na">Уточняйте цену</span>
        <?php endif; ?>
      </div>
      <button class="buy-btn" onclick="alert('Функция в разработке')">🛒 Добавить в корзину</button>
      <button class="wish-btn">♡ В избранное</button>

      <?php if (!empty($compat)): ?>
        <div class="compat">
          <div class="compat-title">Совместимость с автомобилями</div>
          <div class="compat-tags">
            <?php foreach ($compat as $car): ?>
              <span class="compat-tag">🚗 <?= htmlspecialchars($car) ?></span>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>


  <?php $desc = strip_tags($fields['DETAIL_TEXT'] ?: $fields['PREVIEW_TEXT']); ?>
  <?php if ($desc): ?>
    <div class="desc-section">
      <div class="section-title">Описание товара</div>
      <div class="desc-text"><?= nl2br(htmlspecialchars(html_entity_decode($desc, ENT_QUOTES, 'UTF-8'))) ?></div>
    </div>
  <?php endif; ?>


  <?php if (!empty($similar)): ?>
    <div class="similar-section">
      <div class="section-title" style="font-size:1.2rem;font-weight:800;color:var(--dark);margin-bottom:20px;display:flex;align-items:center;gap:10px">
        Похожие товары
        <span style="flex:1;height:2px;background:linear-gradient(to right,var(--border),transparent)"></span>
      </div>
      <div class="similar-grid">
        <?php foreach ($similar as $sim): $inStk = $sim['stock'] > 0; ?>
          <article class="card">
            <a href="<?= htmlspecialchars($sim['url']) ?>" class="card-media">
              <?php if (!empty($sim['preview_src'])): ?>
                <img src="<?= htmlspecialchars($sim['preview_src']) ?>" alt="<?= htmlspecialchars($sim['name']) ?>" style="width:100%;height:100%;object-fit:cover;display:block">
              <?php else: ?>
                <div class="card-noimg">
                  <div style="font-size:2rem;opacity:.3">🔧</div>
                </div>
              <?php endif; ?>
              <span class="card-badge <?= $inStk ? 'badge-in' : 'badge-out' ?>"><?= $inStk ? 'В наличии' : 'Нет в наличии' ?></span>
            </a>
            <div class="card-body">
              <?php if ($sim['brand']): ?><div class="card-brand"><?= htmlspecialchars($sim['brand']) ?></div><?php endif; ?>
              <div class="card-name"><a href="<?= htmlspecialchars($sim['url']) ?>"><?= htmlspecialchars($sim['name']) ?></a></div>
              <?php if ($sim['article']): ?><div class="card-art">Арт: <?= htmlspecialchars($sim['article']) ?></div><?php endif; ?>
            </div>
            <div class="card-foot">
              <?php if (!empty($sim['price'])): ?>
                <span class="card-price"><?= htmlspecialchars($sim['price']) ?></span>
              <?php else: ?>
                <span class="price-none">Уточняйте цену</span>
              <?php endif; ?>
              <a href="<?= htmlspecialchars($sim['url']) ?>" class="card-btn">Подробнее →</a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>
</div>

<script>

(function(){
  var slides = document.querySelectorAll('.slide');
  var dots   = document.getElementById('slider-dots');
  var prev   = document.getElementById('sl-prev');
  var next   = document.getElementById('sl-next');
  var thumbs = document.querySelectorAll('.slider-thumb');
  var current = 0;

  if (!slides.length) return;

  // Создать точки
  slides.forEach(function(_, i) {
    var dot = document.createElement('button');
    dot.className = 'slider-dot' + (i === 0 ? ' active' : '');
    dot.setAttribute('aria-label', 'Слайд ' + (i+1));
    dot.addEventListener('click', function() { goTo(i); });
    dots.appendChild(dot);
  });

  function goTo(idx) {
    slides[current].classList.remove('active');
    dots.children[current].classList.remove('active');
    if (thumbs[current]) thumbs[current].classList.remove('active');
    current = (idx + slides.length) % slides.length;
    slides[current].classList.add('active');
    dots.children[current].classList.add('active');
    if (thumbs[current]) thumbs[current].classList.add('active');
  }

  if (prev) prev.addEventListener('click', function(){ goTo(current - 1); });
  if (next) next.addEventListener('click', function(){ goTo(current + 1); });

  // Свайп
  var startX = 0;
  var box = document.getElementById('slider-main');
  box.addEventListener('touchstart', function(e){ startX = e.touches[0].clientX; }, {passive:true});
  box.addEventListener('touchend', function(e){
    var dx = e.changedTouches[0].clientX - startX;
    if (Math.abs(dx) > 40) goTo(dx < 0 ? current + 1 : current - 1);
  });

  // Миниатюры
  thumbs.forEach(function(thumb, i){
    thumb.addEventListener('click', function(){ goTo(i); });
  });

  // Скрыть стрелки если один слайд
  if (slides.length <= 1) {
    if (prev) prev.style.display = 'none';
    if (next) next.style.display = 'none';
  }
})();
</script>
</body>
</html>
