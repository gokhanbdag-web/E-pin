<?php
require dirname(__DIR__).'/app/paykwik-content.php';
$c=paykwik_page_content([]);
if($c['heading']!=='Paykwik Satın Al'||count(paykwik_page_faq($c['faq']))!==4)throw new RuntimeException('Default content invalid');
if(paykwik_page_content(['paykwik_page_heading'=>'Test'])['heading']!=='Test')throw new RuntimeException('Override invalid');
if(paykwik_page_faq("bad\nQuestion | Answer")!==[['Question','Answer']])throw new RuntimeException('FAQ parsing invalid');
