<?php
require_once APP_ROOT.'/app/category-editorial.php';
$editorial=category_editorial($category);
?>
<article class="category-editorial">
 <header class="category-editorial-hero"><div><span class="category-editorial-kicker">KATEGORİ REHBERİ</span><h2><?= e($editorial['heading']) ?></h2><p><?= e($editorial['intro']) ?></p><a href="#category-products">Ürünleri keşfet ↑</a></div><svg aria-hidden="true" viewBox="0 0 100 100" fill="none" stroke="currentColor" stroke-width="2"><rect x="15" y="15" width="70" height="70" rx="18"/><path d="M30 38h40M30 50h40M30 62h25"/><circle cx="76" cy="76" r="15" fill="#12334b"/><path d="m69 76 5 5 9-10"/></svg></header>
 <section><span class="category-editorial-kicker">DOĞRU ÜRÜN SEÇİMİ</span><h2><?= e($category['name']) ?> satın almadan önce</h2><div class="category-editorial-grid">
 <article><span class="category-editorial-icon" aria-hidden="true">01</span><h3><?= e($editorial['check_heading']) ?></h3><p><?= e($editorial['check']) ?></p></article>
 <article><span class="category-editorial-icon" aria-hidden="true">02</span><h3>Paket ve fiyat karşılaştırması</h3><p>Ürünlerin nominal tutarını, içerdiği dijital hakkı ve satış fiyatını birlikte değerlendirin. Varsa farklı ürün seçeneklerini detay sayfasında inceleyin.</p></article>
 <article><span class="category-editorial-icon" aria-hidden="true">03</span><h3>Teslimat ve etkinleştirme</h3><p>Ürünün belirtilen teslimat yöntemini kontrol edin. Kod teslim edildikten sonra yalnızca ilgili platformun geçerli kullanım talimatlarını izleyin.</p></article>
 </div></section>
 <?php if(!empty($subcategories)): ?><section><span class="category-editorial-kicker">KATALOĞU KEŞFET</span><h2>Alt kategoriler</h2><div class="category-editorial-grid"><?php foreach($subcategories as $sub): ?><a class="category-editorial-link" href="<?= e(category_url($sub['slug'])) ?>"><strong><?= e($sub['name']) ?></strong><span>Ürünleri incele →</span></a><?php endforeach; ?></div></section><?php endif; ?>
 <section><span class="category-editorial-kicker">SORULAR VE CEVAPLAR</span><h2><?= e($category['name']) ?> hakkında sık sorulan sorular</h2><div class="category-editorial-faq"><?php foreach($editorial['faq'] as [$question,$answer]): ?><details><summary><?= e($question) ?></summary><p><?= e($answer) ?></p></details><?php endforeach; ?></div></section>
 <section class="category-editorial-support"><div><h2>Ürün seçimi konusunda yardıma mı ihtiyacınız var?</h2><p>Satın almadan önce kullanım, teslimat ve iade koşullarını inceleyin.</p></div><div><a href="<?= e(url('page/iletisim')) ?>">İletişim →</a><a href="<?= e(url('page/teslimat-iade')) ?>">Teslimat ve iade →</a></div></section>
</article>
