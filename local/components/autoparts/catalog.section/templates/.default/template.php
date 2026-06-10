<?php if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die(); ?>

<div id="ap-loader" class="ap-loader"><div class="ap-spin"></div></div>
<div id="ap-ovl" class="ap-ovl"></div>

<div class="ap-wrap">
<div class="ap-inner">

  <aside class="ap-sidebar" id="ap-sidebar">
    <div class="ap-sb-hdr">
      <div class="ap-sb-title">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="22,3 2,3 10,12.46 10,19 14,21 14,12.46"/></svg>
        Фильтр
      </div>
      <span class="ap-sb-reset" id="ap-reset">Сбросить</span>
    </div>
    <div class="ap-sb-body">
      <form id="ap-form" novalidate>
        <div class="ap-fg">
          <span class="ap-fl">Производитель</span>
          <?php foreach ($arResult['BRANDS'] as $brand): ?>
          <label class="ap-fc">
            <input type="checkbox" name="brand[]" value="<?= (int)$brand['ID'] ?>"
              <?= in_array((string)$brand['ID'], array_map('strval',(array)($arResult['FILTER']['brand']??[]))) ? 'checked':'' ?>>
            <span><?= htmlspecialchars($brand['NAME']) ?></span>
          </label>
          <?php endforeach; ?>
        </div>
        <div class="ap-dv"></div>
        <div class="ap-fg">
          <span class="ap-fl">Наличие</span>
          <label class="ap-fc">
            <input type="checkbox" name="in_stock" value="1" <?= !empty($arResult['FILTER']['in_stock'])?'checked':'' ?>>
            <span>Только в наличии</span>
          </label>
        </div>
        <div class="ap-dv"></div>
        <div class="ap-fg">
          <span class="ap-fl">Цена, ₽</span>
          <div class="ap-pr">
            <input type="number" name="price_from" placeholder="от" min="0" class="ap-pi" value="<?= (int)($arResult['FILTER']['price_from']??0) ?>">
            <span class="ap-ps">—</span>
            <input type="number" name="price_to" placeholder="до" min="0" class="ap-pi" value="<?= (int)($arResult['FILTER']['price_to']??0) ?>">
          </div>
          <?php if ($arResult['PRICE_MIN'] || $arResult['PRICE_MAX']): ?>
          <div class="ap-ph"><?= number_format($arResult['PRICE_MIN'],0,'','') ?> — <?= number_format($arResult['PRICE_MAX'],0,'','') ?> ₽</div>
          <?php endif; ?>
        </div>
        <div class="ap-dv"></div>
        <button type="submit" class="ap-ab">Применить фильтр</button>
      </form>
    </div>
  </aside>

  <div class="ap-main">
    <div class="ap-tb">
      <div class="ap-tbl">
        <button class="ap-mb" id="ap-mob">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
          Фильтр
        </button>
        <span class="ap-found">Найдено: <strong id="ap-cnt"><?= count($arResult['ITEMS']) ?></strong> товаров</span>
      </div>
    </div>

    <div class="ap-grid" id="ap-grid">
      <?php if (empty($arResult['ITEMS'])): ?>
        <div class="ap-empty"><div class="ap-empty-ico">🔍</div><h3>Ничего не найдено</h3><p>Попробуйте изменить параметры фильтра</p></div>
      <?php else: ?>
        <?php foreach ($arResult['ITEMS'] as $item): include __DIR__ . '/item.php'; endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

</div>
</div>

<script>
(function(){
  var form=document.getElementById('ap-form'),
      grid=document.getElementById('ap-grid'),
      cnt=document.getElementById('ap-cnt'),
      loader=document.getElementById('ap-loader'),
      sidebar=document.getElementById('ap-sidebar'),
      overlay=document.getElementById('ap-ovl'),
      mob=document.getElementById('ap-mob'),
      reset=document.getElementById('ap-reset');

  function open(){sidebar.classList.add('on');overlay.classList.add('on');}
  function close(){sidebar.classList.remove('on');overlay.classList.remove('on');}
  if(mob) mob.addEventListener('click',open);
  if(overlay) overlay.addEventListener('click',close);
  if(reset) reset.addEventListener('click',function(){form.reset();run();close();});

  function deb(fn,ms){var t;return function(){clearTimeout(t);t=setTimeout(fn,ms);};}

  function run(){
    var p=new URLSearchParams();
    for(var pair of new FormData(form).entries()) p.append(pair[0],pair[1]);
    p.set('ajax','1');
    loader.classList.add('on');
    fetch(location.pathname+'?'+p,{headers:{'X-Requested-With':'XMLHttpRequest'}})
      .then(function(r){return r.json();})
      .then(function(j){
        render(j.items||[]);
        if(cnt) cnt.textContent=j.total||0;
        var cp=new URLSearchParams(p);cp.delete('ajax');
        history.replaceState(null,'',location.pathname+(cp.toString()?'?'+cp:''));
        close();
      })
      .catch(function(e){console.error(e);})
      .finally(function(){loader.classList.remove('on');});
  }

  function esc(s){var d=document.createElement('div');d.textContent=String(s||'');return d.innerHTML;}

  function mkCard(it){
    var ok=parseInt(it.stock||0)>0;
    var img=it.preview_src
      ?'<img src="'+esc(it.preview_src)+'" alt="'+esc(it.name)+'" loading="lazy" style="width:100%;height:100%;object-fit:cover;display:block">'
      :'<div class="ap-no-img"><div class="ap-no-img-ico">🔧</div><div class="ap-no-img-txt">Нет фото</div></div>';
    return '<article class="ap-card">'
      +'<a href="'+esc(it.url)+'" class="ap-card-img">'+img
      +'<span class="ap-badge '+(ok?'ap-badge-in':'ap-badge-out')+'">'+(ok?'В наличии':'Нет в наличии')+'</span></a>'
      +'<div class="ap-card-body">'
      +(it.brand?'<div class="ap-brand">'+esc(it.brand)+'</div>':'')
      +'<div class="ap-name"><a href="'+esc(it.url)+'">'+esc(it.name)+'</a></div>'
      +(it.article?'<div class="ap-art">Арт: '+esc(it.article)+'</div>':'')
      +(it.preview_text?'<div class="ap-desc">'+esc(it.preview_text)+'</div>':'')
      +'<div class="ap-stock '+(ok?'ap-stock-in':'ap-stock-out')+'">'+(ok?'✓ '+esc(it.stock)+' шт. в наличии':'✗ Нет в наличии')+'</div>'
      +'</div>'
      +'<div class="ap-card-foot">'
      +(it.price?'<span class="ap-price">'+esc(it.price)+' ₽</span>':'<span class="ap-price-na">Уточняйте</span>')
      +'<a href="'+esc(it.url)+'" class="ap-btn">Подробнее →</a>'
      +'</div></article>';
  }

  function render(items){
    if(!items.length){
      grid.innerHTML='<div class="ap-empty"><div class="ap-empty-ico">🔍</div><h3>Ничего не найдено</h3><p>Попробуйте изменить параметры фильтра</p></div>';
      return;
    }
    grid.innerHTML=items.map(mkCard).join('');
  }

  if(form){
    form.addEventListener('submit',function(e){e.preventDefault();run();});
    form.querySelectorAll('input[type=checkbox]').forEach(function(c){c.addEventListener('change',run);});
    form.querySelectorAll('input[type=number]').forEach(function(i){i.addEventListener('input',deb(run,500));});
  }
})();
</script>
