<?php
require dirname(__DIR__).'/app/category-editorial.php';
$headings=[];
foreach(['pc-oyunlari','mobil-oyunlar','konsol-oyunlari','steam','playstation','xbox','pubg','valorant','hediye-kartlari','abonelik','unknown'] as $slug){
 $p=category_editorial(['slug'=>$slug,'name'=>$slug]);
 if(empty($p['intro'])||count($p['faq'])!==4||in_array($p['heading'],$headings,true))throw new RuntimeException('Invalid editorial profile: '.$slug);
 $headings[]=$p['heading'];
}
echo "Category editorial contracts passed\n";
