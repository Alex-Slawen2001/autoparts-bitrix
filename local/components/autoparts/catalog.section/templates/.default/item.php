<?php if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();
$inStock = (int)($item['stock'] ?? 0) > 0;
?>
<article class="ap-card">
  <a href="<?= htmlspecialchars($item['url']) ?>" class="ap-card-img">
    <?php if (!empty($item['preview_src'])): ?>
      <img src="<?= htmlspecialchars($item['preview_src']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" loading="lazy" style="width:100%;height:100%;object-fit:cover;display:block">
    <?php else: ?>
      <div class="ap-no-img">
        <div class="ap-no-img-ico">🔧</div>
        <div class="ap-no-img-txt">Нет фото</div>
      </div>
    <?php endif; ?>
    <span class="ap-badge <?= $inStock ? 'ap-badge-in' : 'ap-badge-out' ?>"><?= $inStock ? 'В наличии' : 'Нет в наличии' ?></span>
  </a>
  <div class="ap-card-body">
    <?php if (!empty($item['brand'])): ?><div class="ap-brand"><?= htmlspecialchars($item['brand']) ?></div><?php endif; ?>
    <div class="ap-name"><a href="<?= htmlspecialchars($item['url']) ?>"><?= htmlspecialchars($item['name']) ?></a></div>
    <?php if (!empty($item['article'])): ?><div class="ap-art">Арт: <?= htmlspecialchars($item['article']) ?></div><?php endif; ?>
    <?php if (!empty($item['preview_text'])): ?><div class="ap-desc"><?= htmlspecialchars($item['preview_text']) ?></div><?php endif; ?>
    <div class="ap-stock <?= $inStock ? 'ap-stock-in' : 'ap-stock-out' ?>">
      <?= $inStock ? '✓ ' . (int)$item['stock'] . ' шт. в наличии' : '✗ Нет в наличии' ?>
    </div>
  </div>
  <div class="ap-card-foot">
    <?php if (!empty($item['price'])): ?>
      <span class="ap-price"><?= htmlspecialchars($item['price']) ?> ₽</span>
    <?php else: ?>
      <span class="ap-price-na">Уточняйте цену</span>
    <?php endif; ?>
    <a href="<?= htmlspecialchars($item['url']) ?>" class="ap-btn">Подробнее →</a>
  </div>
</article>
