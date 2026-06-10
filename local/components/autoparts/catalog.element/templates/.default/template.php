<?php if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die(); ?>

<div class="product-detail">

    <nav class="product-detail__breadcrumb" aria-label="Навигация">
        <a href="/">Главная</a> /
        <a href="<?= AUTOPARTS_CATALOG_URL ?>">Каталог</a> /
        <span><?= htmlspecialchars($arResult['fields']['NAME']) ?></span>
    </nav>

    <div class="product-detail__layout">

        <div class="product-slider" id="product-slider">
            <div class="product-slider__main">
                <?php $firstImg = $arResult['gallery'][0] ?? ''; ?>
                <?php if ($firstImg): ?>
                    <img id="slider-main-img"
                         src="<?= htmlspecialchars($firstImg) ?>"
                         alt="<?= htmlspecialchars($arResult['fields']['NAME']) ?>">
                <?php else: ?>
                    <div class="product-card__no-image" style="height:100%">
                        <svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1">
                            <rect x="3" y="3" width="18" height="18" rx="2"/>
                            <circle cx="8.5" cy="8.5" r="1.5"/>
                            <polyline points="21,15 16,10 5,21"/>
                        </svg>
                    </div>
                <?php endif; ?>
            </div>

            <?php if (count($arResult['gallery']) > 1): ?>
                <div class="product-slider__thumbs">
                    <?php foreach ($arResult['gallery'] as $i => $src): ?>
                        <img src="<?= htmlspecialchars($src) ?>"
                             alt="Фото <?= $i + 1 ?>"
                             class="product-slider__thumb <?= $i === 0 ? 'is-active' : '' ?>"
                             data-src="<?= htmlspecialchars($src) ?>"
                             loading="lazy">
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>


        <div class="product-detail__info">
            <?php if ($arResult['brandName']): ?>
                <p class="product-detail__brand"><?= htmlspecialchars($arResult['brandName']) ?></p>
            <?php endif; ?>
            <h1 class="product-detail__title"><?= htmlspecialchars($arResult['fields']['NAME']) ?></h1>
            <?php if ($arResult['article']): ?>
                <p class="product-detail__article">Артикул: <b><?= htmlspecialchars($arResult['article']) ?></b></p>
            <?php endif; ?>

            <?php if ($arResult['price']): ?>
                <p class="product-detail__price"><?= $arResult['price'] ?> ₽</p>
            <?php endif; ?>

            <p class="product-detail__stock <?= $arResult['stock'] > 0 ? 'product-detail__stock--in' : 'product-detail__stock--out' ?>">
                <?= $arResult['stock'] > 0
                    ? "✓ В наличии: {$arResult['stock']} шт."
                    : "✗ Нет в наличии" ?>
            </p>

            <button class="btn btn--primary product-detail__btn" id="add-to-cart" type="button">
                🛒 В корзину
            </button>

            <?php if (!empty($arResult['compat'])): ?>
                <div class="product-detail__compat">
                    <p class="product-detail__compat-title">Совместимость с автомобилями:</p>
                    <div class="product-detail__compat-list">
                        <?php foreach ($arResult['compat'] as $car): ?>
                            <span class="product-detail__compat-tag"><?= htmlspecialchars($car) ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>


    <?php if (!empty($arResult['fields']['DETAIL_TEXT'])): ?>
        <div class="product-detail__description">
            <h2 style="font-size:1.2rem;font-weight:700;margin-bottom:12px;">Описание</h2>
            <?= $arResult['fields']['DETAIL_TEXT'] ?>
        </div>
    <?php endif; ?>


    <?php if (!empty($arResult['similar'])): ?>
        <div class="similar-products">
            <h2 class="similar-products__title">Похожие товары</h2>
            <div class="similar-products__grid">
                <?php foreach ($arResult['similar'] as $item): ?>
                    <?php include dirname(__DIR__) . '/../../catalog.section/templates/.default/item.php'; ?>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>

(function () {
    const mainImg = document.getElementById('slider-main-img');
    if (!mainImg) return;
    document.querySelectorAll('.product-slider__thumb').forEach(function (thumb) {
        thumb.addEventListener('click', function () {
            mainImg.src = this.dataset.src;
            document.querySelectorAll('.product-slider__thumb').forEach(t => t.classList.remove('is-active'));
            this.classList.add('is-active');
        });
    });


    const cartBtn = document.getElementById('add-to-cart');
    if (cartBtn) {
        cartBtn.addEventListener('click', function () {
            const productId = <?= (int)($arResult['fields']['ID'] ?? 0) ?>;
            if (typeof BX !== 'undefined' && BX.Sale && BX.Sale.BasketComponent) {
                BX.Sale.BasketComponent.addProduct({ productId: productId, quantity: 1 });
            } else {
                window.location.href = '/basket/?action=ADD2BASKET&id=' + productId;
            }
        });
    }
})();
</script>
