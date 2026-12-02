<?php
declare(strict_types=1);

function seo_absolute(string $path): string {
    if (preg_match('~^https?://~i', $path)) return $path;
    $host = (string)($_SERVER['HTTP_HOST'] ?? '');
    if (!preg_match('/^[a-z0-9.-]+(?::[0-9]+)?$/i', $host)) return $path;
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $scheme.'://'.$host.'/'.ltrim($path,'/');
}

function seo_text(string $value): string {
    $value = trim(preg_replace('/\s+/u',' ',html_entity_decode(strip_tags($value),ENT_QUOTES,'UTF-8')) ?? '');
    return mb_strlen($value)>160 ? mb_substr($value,0,157).'…' : $value;
}

function seo_metadata(string $view, array $data): array {
    $settings=$data['settings']??[];
    $brand=trim((string)($settings['site_title']??'E-pin')) ?: 'E-pin';
    $name=(string)($data['title']??$brand);
    $m=['title'=>$name.' | '.$brand,'description'=>'','canonical'=>null,'robots'=>'noindex, follow','type'=>'website','image'=>null,'schema'=>[]];
    if (http_response_code()===404) return $m;
    $crumbs=[['@type'=>'ListItem','position'=>1,'name'=>'Ana sayfa','item'=>seo_absolute(url())]];
    $schema=['@context'=>'https://schema.org'];
    switch ($view) {
        case 'store/home':
            $m['title']=$brand.' | Dijital Oyun Kodları ve E-pin';
            $m['description']=seo_text((string)($settings['home_description']??'')) ?: 'Dijital oyun kodlarını ve e-pin paketlerini keşfedin. Ürün fiyatlarını, kullanım ve teslimat bilgilerini inceleyin.';
            $m['canonical']=seo_absolute(url());
            $m['schema'][]=$schema+['@type'=>'WebSite','name'=>$brand,'url'=>$m['canonical'],'inLanguage'=>'tr'];
            $m['schema'][]=$schema+['@type'=>'Organization','name'=>$brand,'url'=>$m['canonical']];
            break;
        case 'store/category':
            $c=$data['category'];
            $m['canonical']=seo_absolute(category_url($c['slug']));
            $m['title']=$c['name'].' – Ürünler ve Fiyatlar | '.$brand;
            $m['description']=seo_text((string)($c['description']??'')) ?: $c['name'].' kategorisindeki ürünleri, paket seçeneklerini ve güncel fiyatları inceleyin.';
            if (!empty($data['paykwikLanding'])) {
                $p=paykwik_page_content($settings);
                $m['title']=$p['seo_title'];$m['description']=$p['seo_description'];$m['image']=seo_absolute(paykwik_page_image($p['image']));
            } else {
                require_once __DIR__.'/category-editorial.php';
                $editorial=category_editorial($c);
                if (empty(trim((string)($c['description']??'')))) $m['description']=seo_text($editorial['intro']);
                $items=[];
                foreach (($data['products']??[]) as $product) $items[]=['@type'=>'ListItem','position'=>count($items)+1,'url'=>seo_absolute(url('product/'.rawurlencode($product['slug']))),'name'=>$product['name']];
                if ($items) $m['schema'][]=$schema+['@type'=>'ItemList','itemListElement'=>$items];
                $m['schema'][]=$schema+['@type'=>'CollectionPage','name'=>$c['name'],'url'=>$m['canonical'],'description'=>$m['description']];
                $crumbs[]=['@type'=>'ListItem','position'=>2,'name'=>$c['name'],'item'=>$m['canonical']];
            }
            break;
        case 'store/product':
            $p=$data['product'];$m['type']='product';
            $m['canonical']=seo_absolute(url('product/'.rawurlencode($p['slug'])));
            $m['title']=$p['name'].' – Fiyat ve Satın Alma | '.$brand;
            $m['description']=seo_text((string)($p['short_description']??'')) ?: seo_text((string)($p['description']??'')) ?: $p['name'].' ürününün fiyatını, kullanım ve teslimat bilgilerini inceleyin.';
            if (!empty($p['image'])) $m['image']=seo_absolute(preg_match('~^https?://~i',$p['image'])?$p['image']:url($p['image']));
            $product=$schema+['@type'=>'Product','name'=>$p['name'],'url'=>$m['canonical'],'description'=>$m['description']];
            if ($m['image']) $product['image']=$m['image'];
            if (empty($data['productVariants'])) {
                $offer=['@type'=>'Offer','price'=>(float)$p['price'],'priceCurrency'=>'TRY','url'=>$m['canonical']];
                if (($p['delivery_type']??'')==='automatic' && empty($p['paykwik_enabled'])) $offer['availability']='https://schema.org/'.(!empty($data['available_stock'])?'InStock':'OutOfStock');
                $product['offers']=$offer;
            }
            $m['schema'][]=$product;
            if (!empty($p['category_slug'])) $crumbs[]=['@type'=>'ListItem','position'=>2,'name'=>$p['category_name'],'item'=>seo_absolute(category_url($p['category_slug']))];
            $crumbs[]=['@type'=>'ListItem','position'=>count($crumbs)+1,'name'=>$p['name'],'item'=>$m['canonical']];
            break;
        case 'store/page':
            $p=$data['page']; if (empty($p['slug'])) break;
            $m['canonical']=seo_absolute(url('page/'.rawurlencode($p['slug'])));
            $m['description']=seo_text((string)$p['content']);
            $about=in_array($p['slug'],['hakkimizda','about','about-us'],true);
            if ($about) {
                $m['title']=$brand.' Hakkında | Dijital Oyun ve E-pin Mağazası';
                $m['description']=$brand.' mağazasını, dijital ürün kategorilerini, hizmet anlayışımızı, misyonumuzu ve satın alma süreçlerini keşfedin.';
            }
            $m['schema'][]=$schema+['@type'=>$about?'AboutPage':'WebPage','name'=>$p['title'],'url'=>$m['canonical'],'description'=>$m['description'],'inLanguage'=>'tr'];
            break;
    }
    if ($m['canonical']) $m['robots']='index, follow, max-image-preview:large';
    if ($view==='store/category' && (!empty($data['minPrice']) || !empty($data['maxPrice']) || ($data['categorySort']??'default')!=='default')) $m['robots']='noindex, follow';
    if (count($crumbs)>1) $m['schema'][]=$schema+['@type'=>'BreadcrumbList','itemListElement'=>$crumbs];
    return $m;
}

function seo_sitemap(PDO $pdo): string {
    $urls=[seo_absolute(url())];
    foreach ($pdo->query("SELECT slug FROM categories WHERE status='active'")->fetchAll(PDO::FETCH_COLUMN) as $slug) $urls[]=seo_absolute(category_url($slug));
    foreach ($pdo->query("SELECT slug FROM products WHERE status='active'")->fetchAll(PDO::FETCH_COLUMN) as $slug) $urls[]=seo_absolute(url('product/'.rawurlencode($slug)));
    foreach ($pdo->query("SELECT slug FROM pages WHERE status='active'")->fetchAll(PDO::FETCH_COLUMN) as $slug) $urls[]=seo_absolute(url('page/'.rawurlencode($slug)));
    return '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.implode('',array_map(static fn($u)=>'<url><loc>'.htmlspecialchars($u,ENT_XML1|ENT_QUOTES,'UTF-8').'</loc></url>',array_unique($urls))).'</urlset>';
}
