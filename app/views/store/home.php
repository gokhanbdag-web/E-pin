<?php
require_once APP_ROOT.'/app/home-category-visual.php';
$decodedSliderSlides=json_decode((string)($settings['slider_slides_json']??'[]'),true);if(!is_array($decodedSliderSlides))$decodedSliderSlides=[];
$customSliderSlides=array_values(array_filter($decodedSliderSlides,static fn($s)=>is_array($s)&&!empty($s['active'])&&!empty($s['title'])));
$sliderProducts=array_slice($products??[],0,5);
$useCustomSlider=count($customSliderSlides)>0;
$sliderItems=$useCustomSlider?$customSliderSlides:$sliderProducts;
$sliderCount=count($sliderItems);
?>
<?php if($sliderCount>0): ?>
<section class="game-showcase" aria-label="<?= e($settings['slider_aria_label']??'Öne çıkan oyunlar') ?>" data-game-slider data-autoplay="<?= e($settings['slider_autoplay']??'1') ?>" data-interval="<?= e((int)($settings['slider_interval']??6500)) ?>">
 <div class="game-showcase-track">
 <?php foreach($sliderItems as $i=>$slide): $slideTitle=$useCustomSlider?(string)$slide['title']:(string)$slide['name'];$slideDescription=$useCustomSlider?(string)($slide['description']??''):(string)($slide['short_description']??'');$slideImage=(string)($slide['image']??'');$slideLink=$useCustomSlider?(string)($slide['link']??'#'):'product/'.rawurlencode((string)$slide['slug']);$slideButton=$useCustomSlider?(string)($slide['button']??'HEMEN KEŞFET'):($settings['slider_button_text']??'HEMEN KEŞFET');$focusX=max(0,min(100,(int)($slide['position_x']??50)));$focusY=max(0,min(100,(int)($slide['position_y']??50)));$slideEffect=in_array(($slide['effect']??'fade'),['fade','zoom','slide'],true)?($slide['effect']??'fade'):'fade'; ?>
  <article class="game-slide<?= $i===0?' is-active':'' ?>" data-slide="<?= $i ?>" data-effect="<?= e($slideEffect) ?>" aria-hidden="<?= $i===0?'false':'true' ?>">
   <?php if($slideImage!==''): ?><img class="game-slide-image" style="object-position:<?= $focusX ?>% <?= $focusY ?>%" src="<?= e(preg_match('~^https?://~i',$slideImage)?$slideImage:url($slideImage)) ?>" alt="" <?= $i===0?'fetchpriority="high"':'loading="lazy"' ?>><?php endif; ?>
   <div class="game-slide-shade"></div><div class="game-slide-content">
    <span class="game-slide-kicker"><i></i><?= e($settings['slider_kicker']??'VİTRİNDE ÖNE ÇIKANLAR') ?></span>
    <span class="game-slide-index"><?= sprintf('%02d',$i+1) ?> <span>/ <?= sprintf('%02d',$sliderCount) ?></span></span>
    <h2><?= e($slideTitle) ?></h2>
    <?php if($slideDescription!==''): ?><p><?= e($slideDescription) ?></p><?php endif; ?>
    <div class="game-slide-actions"><a class="game-slide-cta" href="<?= e(preg_match('~^https?://~i',$slideLink)?$slideLink:($slideLink==='#'?'#':url(ltrim($slideLink,'/')))) ?>" <?= preg_match('~^https?://~i',$slideLink)?'target="_blank" rel="noopener"':'' ?>><?= e($slideButton) ?><span aria-hidden="true">↗</span></a>
     <?php if(!$useCustomSlider&&isset($slide['price'])): ?><strong><?= number_format((float)$slide['price'],2,',','.') ?> <small>₺</small></strong><?php endif; ?>
    </div></div><div class="game-slide-watermark" aria-hidden="true">PLAY<span>.</span></div>
  </article>
 <?php endforeach; ?>
 </div>
 <?php if($sliderCount>1): ?><div class="game-slider-controls"><div class="game-slider-dots" role="group" aria-label="<?= e($settings['slider_controls_label']??'Slider sayfaları') ?>">
 <?php foreach($sliderItems as $i=>$slide): ?><button type="button" class="game-slider-dot<?= $i===0?' is-active':'' ?>" data-go-to="<?= $i ?>" aria-label="<?= e(($settings['slider_slide_label']??'Slayt').' '.($i+1)) ?>" aria-current="<?= $i===0?'true':'false' ?>"></button><?php endforeach; ?>
 </div><div class="game-slider-arrows"><button type="button" data-slider-prev aria-label="<?= e($settings['slider_previous_label']??'Önceki') ?>">←</button><button type="button" data-slider-next aria-label="<?= e($settings['slider_next_label']??'Sonraki') ?>">→</button></div></div><div class="game-slider-progress" aria-hidden="true"><span></span></div><?php endif; ?>
</section>
<?php else: ?><section class="game-showcase game-showcase-empty"><div class="game-slide-shade"></div><div class="game-slide-content"><span class="game-slide-kicker"><i></i><?= e($settings['slider_kicker']??'OYUN DÜNYASINA HOŞ GELDİN') ?></span><h2><?= e($settings['home_heading']??($settings['site_title']??'')) ?></h2><p><?= e($settings['home_description']??'') ?></p></div><div class="game-slide-watermark" aria-hidden="true">PLAY<span>.</span></div></section><?php endif; ?>

<section class="store-benefit-strip" aria-label="Mağaza özellikleri">
 <article><span>01</span><div><strong>PC, konsol ve mobil</strong><small>Farklı oyun platformları tek mağazada</small></div></article>
 <article><span>02</span><div><strong>Dijital ürün kataloğu</strong><small>Bakiyeler, hediye kartları ve üyelikler</small></div></article>
 <article><span>03</span><div><strong>Destek ve yardım</strong><small>Sipariş ve mağaza bilgileri için kolay erişim</small></div></article>
</section>
<?php if($categories): ?><section class="home-categories"><div class="home-section-heading"><div><span class="home-section-kicker"><?= e($settings['category_kicker']??'PLATFORMUNU SEÇ') ?></span><h2><?= e($settings['category_heading']??'Favori oyun dünyanı keşfet') ?></h2></div></div><div class="chips"><?php foreach($categories as $c): ?><a class="chip" href="<?= e(url(rawurlencode($c['slug']))) ?>"><?= e($c['name']) ?><span aria-hidden="true">↗</span></a><?php endforeach; ?></div></section><?php endif; ?>
<section class="home-featured home-product-carousel">
 <div class="home-section-heading"><div><span class="home-section-kicker"><?= e($settings['featured_kicker']??'OYUNCULARIN SEÇİMİ') ?></span><h2><?= e($settings['featured_heading']??'Öne çıkan dijital ürünler') ?></h2></div><div class="product-slider-controls"><button type="button" data-product-prev aria-label="Önceki ürünler">←</button><button type="button" data-product-next aria-label="Sonraki ürünler">→</button></div></div>
 <?php if(!$products): ?><div class="empty">Henüz yayında ürün bulunmuyor.</div><?php else: ?>
 <div class="product-slider-viewport" data-product-slider><div class="product-slider-track">
 <?php foreach($products as $p): ?><article class="product product-slide"><a class="product-link" href="<?= e(url('product/'.rawurlencode($p['slug']))) ?>"><div class="product-image"><?php if($p['image']): ?><img src="<?= e(preg_match('~^https?://~i',(string)$p['image'])?(string)$p['image']:url((string)$p['image'])) ?>" alt="<?= e($p['name']) ?>" loading="lazy"><?php else: ?><span>GAME</span><?php endif; ?><span class="product-image-label">DİJİTAL ÜRÜN</span></div><h3><?= e($p['name']) ?></h3><p><?= e($p['short_description']) ?></p><strong><?= number_format((float)$p['price'],2,',','.') ?> ₺</strong></a><a class="product-buy-link" href="<?= e(url('product/'.rawurlencode($p['slug']))) ?>">ŞİMDİ SATIN AL <span aria-hidden="true">↗</span></a></article><?php endforeach; ?>
 </div></div><?php endif; ?>
</section>
<section class="home-editorial"><header><span class="home-section-kicker">DİJİTAL ALIŞVERİŞ REHBERİ</span><h1>E-pin ve dijital oyun kodları</h1><p>E-pin mağazasında oyun, bakiye ve dijital kod seçeneklerini inceleyebilir; platformunuza ve bütçenize uygun ürünü seçebilirsiniz. Satın almadan önce ürünün bölge, kullanım ve teslimat koşullarını kontrol edin.</p></header>
<?php if($categories): ?>
<section class="home-category-directory" aria-labelledby="home-category-title">
 <header><span class="home-section-kicker">KATEGORİLERİ KEŞFET</span><h2 id="home-category-title">Kategorilere göre alışveriş</h2><p>Platformunuza ve ihtiyacınıza uygun dijital ürünleri keşfedin.</p></header>
 <div class="home-category-grid">
 <?php foreach($categories as $c): ?>
  <?php $visual=home_category_visual((string)$c['slug']); ?>
  <article class="home-category-tile">
   <a class="home-category-card home-category-card--<?= e($visual['tone']) ?>" href="<?= e(category_url($c['slug'])) ?>">
    <span class="home-category-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><?= $visual['svg'] ?></svg></span>
    <h3><?= e($c['name']) ?></h3>
    <p><?= e(trim((string)($c['description']??'')) ?: $c['name'].' ürünlerini, paket seçeneklerini ve fiyatlarını inceleyin.') ?></p>
    <span class="home-category-action">Ürünleri incele <span class="home-category-arrow" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></span></span>
   </a>
  </article>
 <?php endforeach; ?>
 </div>
</section>
<?php endif; ?>
<section><h2>Dijital kod nasıl satın alınır?</h2><div class="home-editorial-grid"><article><h3>01 · Ürünü seçin</h3><p>Hesabınızın platformuna, bölgesine ve ihtiyacınız olan paket tutarına uygun ürünü bulun.</p></article><article><h3>02 · Satın alma koşullarını inceleyin</h3><p>Ürün sayfasındaki fiyatı, varsa ürün seçeneklerini ve teslimat yöntemini kontrol edin. Paykwik paketleri için WhatsApp bağlantısını kullanın.</p></article><article><h3>03 · Kodunuzu kullanın</h3><p>Teslim edilen kodu ilgili platformun kod kullanma ekranında, ürünün kullanım talimatlarına göre değerlendirin. Kodunuzu başkalarıyla paylaşmayın.</p></article></div></section>
<section class="home-faq" aria-labelledby="home-faq-title">
 <header class="home-faq-heading"><span class="home-section-kicker">YARDIM MERKEZİ</span><h2 id="home-faq-title">Sık sorulan sorular</h2><p>Dijital ürünler, satın alma ve teslimat hakkında merak ettikleriniz.</p></header>
 <div class="home-faq-grid">
 <?php $homeFaq=[
 ['E-pin nedir?','E-pin, desteklenen dijital platformlarda bakiye, oyun veya başka bir dijital hakkı etkinleştirmek için kullanılan elektronik koddur. Kullanım koşulları ürüne göre değişir.'],
 ['Dijital kod teslimatı nasıl yapılır?','Ürün sayfasında belirtilen teslimat yöntemine göre otomatik veya sipariş sonrası teslimat yapılır. Paykwik satın alma talepleri WhatsApp üzerinden iletilir.'],
 ['Yanlış bölgeye ait kod alırsam ne olur?','Bölge kısıtlaması bulunan kodlar uyumsuz hesaplarda çalışmayabilir. Satın almadan önce ürünün bölge ve platform bilgisini kontrol edin.'],
 ['Paykwik fiyatları nasıl belirlenir?','Euro paketlerinin TL fiyatları referans Euro kuru ve pakete özel fiyatlandırma oranı üzerinden hesaplanır. Referans kurdan en az 1 TL değişim olduğunda fiyatlar yenilenir.'],
 ['Satın aldığım kodu nasıl kullanırım?','Ürün detayındaki kullanım talimatlarını izleyin. İlgili platformda hesabınıza giriş yaparak uygun kod etkinleştirme ekranını kullanın.'],
 ['Sipariş durumumu nereden takip edebilirim?','Hesabınıza giriş yaparak siparişlerinize ulaşabilir, ödeme ve teslimat durumunu inceleyebilirsiniz.'],
 ['Dijital ürünlerde iade mümkün mü?','İade koşulları ürünün türüne, teslimat durumuna ve geçerli tüketici haklarına göre değerlendirilir. Teslimat ve iade sayfamızdaki koşulları inceleyin.'],
 ['Kodum çalışmazsa ne yapmalıyım?','Önce platform, hesap bölgesi ve kod girişini kontrol edin. Sorun devam ederse sipariş bilgilerinizle destek ekibine ulaşın; kodunuzu herkese açık şekilde paylaşmayın.']
 ]; foreach($homeFaq as $i=>[$question,$answer]): ?>
 <details class="home-faq-item"><summary><span class="home-faq-number" aria-hidden="true"><?= sprintf('%02d',$i+1) ?></span><span class="home-faq-question"><?= e($question) ?></span><span class="home-faq-toggle" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M5 12h14"/><path class="home-faq-plus" d="M12 5v14"/></svg></span></summary><div class="home-faq-answer"><p><?= e($answer) ?></p></div></details>
 <?php endforeach; ?>
 </div>
 <div class="home-faq-footer"><span>Aradığınız cevabı bulamadınız mı?</span><a href="<?= e(url('page/sss')) ?>">Tüm soruları incele →</a><a href="<?= e(url('page/iletisim')) ?>">İletişime geç →</a></div>
</section></section>
<section class="home-bottom-banner"><div><span class="home-section-kicker">SIRADAKİ MACERAN HAZIR</span><h2>Oyun keyfine ara verme.</h2><p>Platformunu seç, sana uygun dijital ürünü keşfet.</p></div><a href="<?= e(url('search')) ?>">ÜRÜNLERİ KEŞFET <span aria-hidden="true">↗</span></a></section>
