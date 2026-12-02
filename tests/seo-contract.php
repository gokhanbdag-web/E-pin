<?php
declare(strict_types=1);
function url(string $path=''):string{return '/'.ltrim($path,'/');}
function category_url(string $slug):string{return url(rawurlencode($slug));}
require dirname(__DIR__).'/app/seo.php';
$_SERVER['HTTP_HOST']='example.com';$_SERVER['HTTPS']='on';
$home=seo_metadata('store/home',['settings'=>['site_title'=>'E-pin']]);
if($home['canonical']!=='https://example.com/' || count($home['schema'])!==2)throw new RuntimeException('Home SEO invalid');
$category=['category'=>['slug'=>'steam','name'=>'Steam','description'=>'Steam kodları']];
$m=seo_metadata('store/category',$category);
if($m['canonical']!=='https://example.com/steam'||$m['description']!=='Steam kodları')throw new RuntimeException('Category SEO invalid');
if(seo_metadata('store/category',$category+['categorySort'=>'price_asc'])['robots']!=='noindex, follow')throw new RuntimeException('Filtered category indexed');
$p=seo_metadata('store/product',['product'=>['slug'=>'steam-10','name'=>'Steam 10','price'=>100,'delivery_type'=>'automatic'],'available_stock'=>0]);
if($p['schema'][0]['offers']['availability']!=='https://schema.org/OutOfStock')throw new RuntimeException('Stock metadata invalid');
foreach(['store/cart','store/checkout','store/search','account/dashboard','auth/login'] as $view)if(seo_metadata($view,[])['robots']!=='noindex, follow')throw new RuntimeException('Private or utility page indexed');
echo "SEO contracts passed\n";
