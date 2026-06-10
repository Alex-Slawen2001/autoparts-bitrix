
(function () {
    'use strict';

    const form     = document.getElementById('filter-form');
    const grid     = document.getElementById('catalog-grid');
    const counter  = document.getElementById('items-count');
    const loader   = document.getElementById('catalog-loader');
    const toggle   = document.getElementById('filter-toggle');
    const sidebar  = document.getElementById('catalog-filter');

    if (!form || !grid) return;


    if (toggle && sidebar) {
        toggle.addEventListener('click', () => {
            const isOpen = sidebar.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', String(isOpen));
        });

        document.addEventListener('click', (e) => {
            if (!sidebar.contains(e.target) && !toggle.contains(e.target)) {
                sidebar.classList.remove('is-open');
                toggle.setAttribute('aria-expanded', 'false');
            }
        });
    }


    function debounce(fn, ms) {
        let timer;
        return function (...args) { clearTimeout(timer); timer = setTimeout(() => fn.apply(this, args), ms); };
    }


    async function applyFilter() {
        const data   = new FormData(form);
        const params = new URLSearchParams();


        for (const [k, v] of data.entries()) {
            params.append(k, v);
        }
        params.set('ajax', '1');
        params.set('ts',   Date.now());

        loader && loader.classList.add('is-loading');

        try {
            const url  = window.location.pathname + '?' + params.toString();
            const resp = await fetch(url, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!resp.ok) throw new Error('HTTP ' + resp.status);
            const json = await resp.json();

            renderGrid(json.items || []);
            if (counter) {
                counter.innerHTML = 'Найдено: <strong>' + (json.total || 0) + '</strong> товаров';
            }


            history.replaceState(null, '', url.replace(/&?ts=\d+/, '').replace(/&?ajax=1/, ''));
        } catch (err) {
            console.error('Filter AJAX error:', err);
        } finally {
            loader && loader.classList.remove('is-loading');
        }
    }

    function renderGrid(items) {
        if (!items.length) {
            grid.innerHTML = '<p class="catalog-empty">По вашему запросу ничего не найдено. Попробуйте изменить фильтр.</p>';
            return;
        }
        grid.innerHTML = items.map(renderCard).join('');
    }

    function renderCard(item) {
        const imgTag = item.preview_src
            ? `<img src="${esc(item.preview_src)}" alt="${esc(item.name)}" class="product-card__image" loading="lazy">`
            : `<div class="product-card__no-image"><svg width="60" height="60" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21,15 16,10 5,21"/></svg></div>`;

        const badge = item.stock > 0
            ? `<span class="product-card__badge product-card__badge--instock">В наличии</span>`
            : `<span class="product-card__badge product-card__badge--outstock">Нет в наличии</span>`;

        const brandTag = item.brand ? `<p class="product-card__brand">${esc(item.brand)}</p>` : '';
        const articleTag = item.article ? `<p class="product-card__article">Арт: ${esc(item.article)}</p>` : '';
        const priceTag = item.price
            ? `<span class="product-card__price-val">${esc(item.price)} ₽</span>`
            : `<span class="product-card__price-val product-card__price-val--none">Уточняйте</span>`;

        return `
<article class="product-card" data-id="${item.id}">
  <a href="${esc(item.url)}" class="product-card__image-wrap">
    ${imgTag}${badge}
  </a>
  <div class="product-card__body">
    ${brandTag}
    <h3 class="product-card__name"><a href="${esc(item.url)}">${esc(item.name)}</a></h3>
    ${articleTag}
  </div>
  <div class="product-card__footer">
    <div class="product-card__price">${priceTag}</div>
    <a href="${esc(item.url)}" class="btn btn--primary btn--sm product-card__btn">Подробнее</a>
  </div>
</article>`;
    }

    function esc(str) {
        const d = document.createElement('div');
        d.textContent = String(str ?? '');
        return d.innerHTML;
    }


    const debouncedFilter = debounce(applyFilter, 400);

    form.addEventListener('submit', (e) => {
        e.preventDefault();
        applyFilter();
    });


    form.querySelectorAll('input[type="checkbox"]').forEach(cb => {
        cb.addEventListener('change', applyFilter);
    });


    form.querySelectorAll('input[type="number"]').forEach(inp => {
        inp.addEventListener('input', debouncedFilter);
    });
})();
