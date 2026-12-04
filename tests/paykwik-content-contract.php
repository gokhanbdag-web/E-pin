<?php
require dirname(__DIR__).'/app/paykwik-content.php';
$c=paykwik_page_content([]);
if($c['heading']!=='Paykwik Satın Al'||count(paykwik_page_faq($c['faq']))!==4)throw new RuntimeException('Default content invalid');
if(paykwik_page_content(['paykwik_page_heading'=>'Test'])['heading']!=='Test')throw new RuntimeException('Override invalid');
if(paykwik_page_faq("bad\nQuestion | Answer")!==[['Question','Answer']])throw new RuntimeException('FAQ parsing invalid');

$link=paykwik_whatsapp_url(['name'=>'Paykwik 15 Euro','paykwik_eur_amount'=>15,'price'=>999.5]);
if(!str_starts_with($link,'https://wa.me/905326647032?text=')||rawurldecode(substr($link,strlen('https://wa.me/905326647032?text=')))!=="Merhaba, 15€ pin satın almak istiyorum.\nGörüntülenen fiyat: 1.000 TL. Bilgi alabilir miyim?")throw new RuntimeException('WhatsApp link invalid');
