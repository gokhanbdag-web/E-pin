<?php
$faq=paykwik_page_faq($paykwikContent['faq']);
$items=[];foreach($products as $p){if(empty($p['paykwik_enabled']))continue;$items[]=['@type'=>'ListItem','position'=>count($items)+1,'item'=>['@type'=>'Product','name'=>$p['name'],'url'=>url('product/'.rawurlencode($p['slug'])),'offers'=>['@type'=>'Offer','price'=>number_format((float)$p['price'],0,'.',''),'priceCurrency'=>'TRY','url'=>url('product/'.rawurlencode($p['slug']))]]];}
$schema=['@context'=>'https://schema.org','@graph'=>[
 ['@type'=>'BreadcrumbList','itemListElement'=>[['@type'=>'ListItem','position'=>1,'name'=>'Ana sayfa','item'=>url()],['@type'=>'ListItem','position'=>2,'name'=>$paykwikContent['heading'],'item'=>category_url('paykwik-kodlari')]]],
 ['@type'=>'ItemList','itemListElement'=>$items],
 ['@type'=>'FAQPage','mainEntity'=>array_map(fn($q)=>['@type'=>'Question','name'=>$q[0],'acceptedAnswer'=>['@type'=>'Answer','text'=>$q[1]]],$faq)]
]];
?>
<script type="application/ld+json"><?= json_encode($schema,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
<article class="paykwik-editorial">
<header class="paykwik-section-heading"><div><span class="paykwik-kicker">PAYKWIK REHBERİ</span><h2>Satın almadan önce bilmeniz gerekenler</h2></div></header>
<div class="paykwik-guide-grid">
<?php foreach(['about'=>'01','guide'=>'02','pricing'=>'03','usage'=>'04'] as $key=>$number): ?><section class="paykwik-guide-panel"><span class="paykwik-guide-number" aria-hidden="true"><?= e($number) ?></span><h3><?= e(paykwik_content_fields()[$key][0]) ?></h3><p><?= nl2br(e($key==='guide'?'Listeden Euro paketlerini ve güncel TL fiyatlarını inceleyebilirsiniz. Satın alma işlemleri geçici olarak kapalıdır.':$paykwikContent[$key])) ?></p><?php if($key==='pricing'&&!empty($paykwikRate['rate_date'])): ?><small class="paykwik-rate-note">TCMB kur tarihi: <time datetime="<?= e($paykwikRate['rate_date']) ?>"><?= e($paykwikRate['rate_date']) ?></time></small><?php endif; ?></section><?php endforeach; ?>
</div>
<section class="paykwik-faq"><div><span class="paykwik-kicker">YARDIM &amp; BİLGİ</span><h2>Sıkça sorulan sorular</h2><p>Paykwik paketleri ve satın alma süreci hakkında merak edilenler.</p></div><div class="paykwik-faq-items"><?php foreach($faq as $q): ?><details><summary><?= e($q[0]) ?></summary><p><?= e($q[1]) ?></p></details><?php endforeach; ?></div></section>
</article>
