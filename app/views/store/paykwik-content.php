<?php
$faq=paykwik_page_faq($paykwikContent['faq']);
$items=[];foreach($products as $p){if(empty($p['paykwik_enabled']))continue;$items[]=['@type'=>'ListItem','position'=>count($items)+1,'item'=>['@type'=>'Product','name'=>$p['name'],'url'=>url('product/'.rawurlencode($p['slug'])),'offers'=>['@type'=>'Offer','price'=>number_format((float)$p['price'],2,'.',''),'priceCurrency'=>'TRY','url'=>url('product/'.rawurlencode($p['slug']))]]];}
$schema=['@context'=>'https://schema.org','@graph'=>[
 ['@type'=>'BreadcrumbList','itemListElement'=>[['@type'=>'ListItem','position'=>1,'name'=>'Ana sayfa','item'=>url()],['@type'=>'ListItem','position'=>2,'name'=>$paykwikContent['heading'],'item'=>category_url('paykwik-kodlari')]]],
 ['@type'=>'ItemList','itemListElement'=>$items],
 ['@type'=>'FAQPage','mainEntity'=>array_map(fn($q)=>['@type'=>'Question','name'=>$q[0],'acceptedAnswer'=>['@type'=>'Answer','text'=>$q[1]]],$faq)]
]];
?>
<script type="application/ld+json"><?= json_encode($schema,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<article class="paykwik-editorial">
<?php if(!empty($paykwikRate['rate_date'])): ?><p>Fiyatlandırmada kullanılan TCMB kur tarihi: <time datetime="<?= e($paykwikRate['rate_date']) ?>"><?= e($paykwikRate['rate_date']) ?></time></p><?php endif; ?>
<img class="paykwik-guide-image" src="<?= e(paykwik_page_image($paykwikContent['image'])) ?>" alt="<?= e($paykwikContent['image_alt']) ?>" width="800" height="320" loading="lazy">
<?php foreach(['about','guide','pricing','usage'] as $key): ?><section><h2><?= e(paykwik_content_fields()[$key][0]) ?></h2><p><?= nl2br(e($paykwikContent[$key])) ?></p></section><?php endforeach; ?>
<section><h2>Sıkça sorulan sorular</h2><?php foreach($faq as $q): ?><details><summary><?= e($q[0]) ?></summary><p><?= e($q[1]) ?></p></details><?php endforeach; ?></section>
</article>