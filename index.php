<?php
declare(strict_types=1);
require __DIR__.'/app/bootstrap.php';
if(isset($_GET['brand_logo'])){
 $logoName=(string)$_GET['brand_logo'];
 if(!preg_match('/^[a-f0-9]{32}\\.(?:jpg|png|webp)$/i',$logoName)){http_response_code(404);exit;}
 $logoPath=APP_ROOT.'/uploads/branding/'.$logoName;
 if(!is_file($logoPath)||!is_readable($logoPath)){http_response_code(404);header('Cache-Control: no-store');exit;}
 $finfo=new finfo(FILEINFO_MIME_TYPE);$mime=$finfo->file($logoPath);
 if(!in_array($mime,['image/jpeg','image/png','image/webp'],true)){http_response_code(404);exit;}
 header('Content-Type: '.$mime);header('Content-Length: '.(string)filesize($logoPath));header('X-Content-Type-Options: nosniff');header('Cache-Control: public, max-age=86400');readfile($logoPath);exit;
}
require_once APP_ROOT.'/app/payments.php';
require_once APP_ROOT.'/app/paykwik.php';
require_once APP_ROOT.'/app/paykwik-content.php';
if(!is_file(APP_ROOT.'/config.php')){require APP_ROOT.'/install/index.php';exit;}
$path=app_route_path_from_uri((string)($_SERVER['REQUEST_URI']??'/'),app_base_path());
$path=$path?:'home';
if(in_array($path,['yazilim-lisanslari','category/yazilim-lisanslari','kategori/yazilim-lisanslari'],true)){
    $query=(string)($_SERVER['QUERY_STRING']??'');
    header('Location: '.category_url('yazilim-uyelik').($query!==''?'?'.$query:''),true,301);
    exit;
}
require_once APP_ROOT.'/app/seo.php';
if ($path==='robots.txt') {
 header('Content-Type: text/plain; charset=UTF-8');
 echo "User-agent: *\nAllow: /\nSitemap: ".seo_absolute(url('sitemap.xml'))."\n";exit;
}
if ($path==='sitemap.xml') {
 header('Content-Type: application/xml; charset=UTF-8');
 echo seo_sitemap(db());exit;
}
$paykwikRoute = category_route_slug_from_path($path)==='paykwik-kodlari';
if(str_starts_with($path,'product/')){
 $type=db()->prepare("SELECT paykwik_enabled FROM products WHERE slug=? AND status='active'");
 $type->execute([rawurldecode(substr($path,8))]);
 $paykwikRoute=(int)$type->fetchColumn()===1;
}
if($paykwikRoute){
 try{$paykwikRate=paykwik_latest_rate(db());if($paykwikRate)paykwik_refresh_product_prices(db(),$paykwikRate);}catch(Throwable $e){error_log('Paykwik TCMB price refresh failed: '.$e->getMessage());}
}

if(str_starts_with($path,'payment/start/') && $_SERVER['REQUEST_METHOD']==='POST'){
    csrf_check(); require_login();
    $orderId=(int)substr($path,14);
    $q=db()->prepare('SELECT * FROM orders WHERE id=? AND user_id=?');$q->execute([$orderId,(int)$_SESSION['user']['id']]);$order=$q->fetch();
    if(!$order||$order['payment_status']==='paid'||!in_array($order['status'],['pending','payment_failed'],true)){http_response_code(404);exit('Sipariş bulunamadı, iptal edilmiş veya ödemeye uygun değil.');}
    $provider=(string)($_POST['provider']??'');
    $phone=trim((string)($_POST['phone']??''));$address=trim((string)($_POST['address']??''));$city=trim((string)($_POST['city']??''));$zip=trim((string)($_POST['zip']??''));
    $identity=preg_replace('/\D+/','',(string)($_POST['identity']??''));
    if(strlen($phone)<10||strlen($address)<8||$city===''||$zip===''){flash('error','Telefon ve fatura/iletişim adresi bilgilerini tamamlayın.');redirect(url('order/'.$orderId));}
    $user=$_SESSION['user'];$orderNo=(string)$order['order_no'];$paymentReference=$orderNo.'-'.strtoupper(bin2hex(random_bytes(5)));$amount=(float)$order['total'];$amountText=number_format($amount,2,'.','');$attemptReference='';
    try{
      if($provider==='paytr'){
        if(payment_secret('paytr_enabled')!=='1')throw new RuntimeException('PayTR şu anda etkin değil.');
        $merchantId=payment_secret('paytr_merchant_id');$merchantKey=payment_secret('paytr_merchant_key');$salt=payment_secret('paytr_merchant_salt');
        if($merchantId===''||$merchantKey===''||$salt==='')throw new RuntimeException('PayTR mağaza bilgileri eksik.');$attemptReference=$paymentReference;payment_attempt_reserve($orderId,'paytr',$amount,$attemptReference);
        $ip=(string)($_SERVER['REMOTE_ADDR']??'127.0.0.1');$basket=[];
        $items=db()->prepare('SELECT product_name,quantity,unit_price,discount_amount FROM order_items WHERE order_id=?');$items->execute([$orderId]);
        foreach($items->fetchAll() as $it){$qty=max(1,(int)$it['quantity']);$lineNet=max(0,round((float)$it['unit_price']*$qty-(float)$it['discount_amount'],2));$basket[]=[$it['product_name'].' (x'.$qty.')',number_format($lineNet,2,'.',''),1];}
        $basketEncoded=base64_encode(json_encode($basket,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES));
        $test=payment_secret('paytr_sandbox')==='1'?'1':'0';$noInstallment='1';$maxInstallment='0';$currency='TL';
        $hashStr=$merchantId.$ip.$paymentReference.$user['email'].(string)round($amount*100).$basketEncoded.$noInstallment.$maxInstallment.$currency.$test.$user['name'].$address.$phone.$salt;
        $token=base64_encode(hash_hmac('sha256',$hashStr,$merchantKey,true));
        $response=payment_http_post('https://www.paytr.com/odeme/api/get-token',[
          'merchant_id'=>$merchantId,'user_ip'=>$ip,'merchant_oid'=>$paymentReference,'email'=>$user['email'],'payment_amount'=>(string)round($amount*100),'paytr_token'=>$token,'user_basket'=>$basketEncoded,'debug_on'=>$test,'no_installment'=>$noInstallment,'max_installment'=>$maxInstallment,'user_name'=>$user['name'],'user_address'=>$address,'user_phone'=>$phone,'merchant_ok_url'=>absolute_url('order/'.$orderId),'merchant_fail_url'=>absolute_url('order/'.$orderId),'timeout_limit'=>'30','currency'=>$currency,'test_mode'=>$test,'lang'=>'tr'
        ],['Content-Type: application/x-www-form-urlencoded']);
        $data=json_decode($response['body'],true);
        if(($data['status']??'')!=='success'||empty($data['token']))throw new RuntimeException('PayTR ödeme oturumu oluşturulamadı: '.($data['reason']??'Sağlayıcı yanıtı başarısız.'));
        redirect('https://www.paytr.com/odeme/guvenli/'.rawurlencode((string)$data['token']));
      } elseif($provider==='iyzico'){
        if(payment_secret('iyzico_enabled')!=='1')throw new RuntimeException('iyzico şu anda etkin değil.');
        if(strlen($identity)!==11)throw new RuntimeException('iyzico için 11 haneli T.C. kimlik numarası gereklidir.');
        $base=absolute_url('payment/iyzico-callback');$attemptReference='init_'.bin2hex(random_bytes(16));payment_attempt_reserve($orderId,'iyzico',$amount,$attemptReference);
        $items=db()->prepare('SELECT id,product_name,quantity,unit_price,discount_amount FROM order_items WHERE order_id=?');$items->execute([$orderId]);$basketItems=[];$idx=1;
        foreach($items->fetchAll() as $it){$qty=max(1,(int)$it['quantity']);$lineNet=max(0,round((float)$it['unit_price']*$qty-(float)$it['discount_amount'],2));$basketItems[]=['id'=>(string)$it['id'],'name'=>$it['product_name'],'category1'=>'Dijital Oyun Ürünleri','itemType'=>'VIRTUAL','price'=>number_format($lineNet,2,'.','')];$idx++;}
        $buyerName=explode(' ',$user['name']);$surname=count($buyerName)>1?array_pop($buyerName):'Müşteri';$name=implode(' ',$buyerName)?:$user['name'];
        $payload=['locale'=>'tr','conversationId'=>$orderNo,'price'=>$amountText,'paidPrice'=>$amountText,'currency'=>'TRY','basketId'=>$orderNo,'paymentGroup'=>'PRODUCT','callbackUrl'=>$base,'enabledInstallments'=>[1,2,3,6,9],'buyer'=>['id'=>(string)$user['id'],'name'=>$name,'surname'=>$surname,'identityNumber'=>$identity,'email'=>$user['email'],'gsmNumber'=>$phone,'registrationAddress'=>$address,'city'=>$city,'country'=>'Turkey','zipCode'=>$zip,'ip'=>$ip=(string)($_SERVER['REMOTE_ADDR']??'127.0.0.1')],'shippingAddress'=>['contactName'=>$user['name'],'city'=>$city,'country'=>'Turkey','address'=>$address,'zipCode'=>$zip],'billingAddress'=>['contactName'=>$user['name'],'city'=>$city,'country'=>'Turkey','address'=>$address,'zipCode'=>$zip],'basketItems'=>$basketItems];
        $data=iyzico_request('/payment/iyzipos/checkoutform/initialize/auth/ecom',$payload);
        if(($data['status']??'')!=='success'||empty($data['token']))throw new RuntimeException('iyzico ödeme formu oluşturulamadı: '.($data['errorMessage']??'Sağlayıcı yanıtı başarısız.'));
        payment_attempt_update_reference($orderId,'iyzico',$attemptReference,(string)$data['token']);$attemptReference=(string)$data['token'];
        if(!empty($data['paymentPageUrl']))redirect((string)$data['paymentPageUrl']);
        if(!empty($data['checkoutFormContent'])){render('store/iyzico-form',['title'=>'Güvenli ödeme','checkoutFormContent'=>$data['checkoutFormContent']]);exit;}
        throw new RuntimeException('iyzico ödeme formu bağlantısı döndürmedi.');
      } else throw new RuntimeException('Geçersiz ödeme sağlayıcısı.');
    }catch(Throwable $e){if($attemptReference!=='')try{payment_attempt_fail($orderId,$provider,$attemptReference);}catch(Throwable $markError){error_log('Payment attempt cleanup failed: '.$markError->getMessage());}flash('error',$e->getMessage());redirect(url('order/'.$orderId));}
}
if($path==='payment/paytr-callback'&&$_SERVER['REQUEST_METHOD']==='POST'){
    $post=$_POST;
    if(!paytr_callback_valid($post)){http_response_code(400);echo 'PAYTR notification failed: bad hash';exit;}
    $orderNo=(string)($post['merchant_oid']??'');$q=db()->prepare("SELECT o.id,o.total,o.payment_status,pt.amount FROM payment_transactions pt JOIN orders o ON o.id=pt.order_id WHERE pt.provider='paytr' AND pt.provider_reference=? LIMIT 1");$q->execute([$orderNo]);$o=$q->fetch();
    if(!$o){http_response_code(404);echo 'ORDER NOT FOUND';exit;}
    if(!payment_amount_matches($o['amount'],$o['total'])){http_response_code(400);echo 'ORDER AMOUNT MISMATCH';exit;}
    if(!paytr_callback_details_valid($post,$o['total'])){http_response_code(400);echo 'INVALID CALLBACK STATUS OR AMOUNT';exit;}
    if(($post['status']??'')==='success'){
      payment_mark_paid((int)$o['id'],'paytr',$orderNo);
    }else{payment_mark_failed((int)$o['id'],'paytr',$orderNo);}
    echo 'OK';exit;
}
if($path==='payment/iyzico-callback'&&$_SERVER['REQUEST_METHOD']==='POST'){
    $token=trim((string)($_POST['token']??''));if($token===''){http_response_code(400);exit('Missing token');}
    $q=db()->prepare("SELECT pt.order_id,pt.amount,o.total,o.order_no FROM payment_transactions pt JOIN orders o ON o.id=pt.order_id WHERE pt.provider='iyzico' AND pt.provider_reference=? ORDER BY pt.id DESC LIMIT 1");$q->execute([$token]);$tx=$q->fetch();
    if(!$tx){http_response_code(404);exit('Transaction not found');}
    try{if(!payment_amount_matches($tx['amount'],$tx['total']))throw new RuntimeException('iyzico işlem tutarı sipariş tutarıyla eşleşmiyor.');$result=iyzico_request('/payment/iyzipos/checkoutform/auth/ecom/detail',['locale'=>'tr','conversationId'=>$tx['order_no'],'token'=>$token]);if(iyzico_checkout_result_valid($result,(string)$tx['order_no'],$tx['total'])){payment_mark_paid((int)$tx['order_id'],'iyzico',$token);}else{payment_mark_failed((int)$tx['order_id'],'iyzico',$token);}}
    catch(Throwable $e){error_log('iyzico callback: '.$e->getMessage());http_response_code(500);exit('Callback verification failed');}
    redirect(url('order/'.$tx['order_id']));
}

if($path==='logout'){if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);header('Allow: POST');exit('Çıkış işlemi POST yöntemiyle yapılmalıdır.');}csrf_check();$_SESSION=[];if(ini_get('session.use_cookies')){$params=session_get_cookie_params();setcookie(session_name(),'',['expires'=>time()-42000,'path'=>$params['path'],'domain'=>$params['domain'],'secure'=>$params['secure'],'httponly'=>$params['httponly'],'samesite'=>$params['samesite']??'Lax']);}session_destroy();redirect(url('login'));}

if($path==='cart/add'&&$_SERVER['REQUEST_METHOD']==='POST'){csrf_check();$pid=(int)($_POST['product_id']??0);$vid=(int)($_POST['variant_id']??0);$qty=max(1,min(20,(int)($_POST['quantity']??1)));$st=db()->prepare("SELECT id,slug,delivery_type,status FROM products WHERE id=? AND status='active'");$st->execute([$pid]);$p=$st->fetch();if(!$p){flash('error','Ürün bulunamadı.');redirect(url());}$q=db()->prepare("SELECT COUNT(*) FROM product_variants WHERE product_id=? AND status='active'");$q->execute([$pid]);$hasVariants=(int)$q->fetchColumn()>0;$variant=null;if($hasVariants){$q=db()->prepare("SELECT id,name,sku,price FROM product_variants WHERE id=? AND product_id=? AND status='active'");$q->execute([$vid,$pid]);$variant=$q->fetch();if(!$variant){flash('error','Lütfen bir ürün seçeneği belirleyin.');redirect(url('product/'.rawurlencode($p['slug'])));}}elseif($vid>0){flash('error','Geçersiz ürün seçeneği.');redirect(url('product/'.rawurlencode($p['slug'])));}$q=db()->prepare("SELECT COUNT(*) FROM inventory_codes WHERE product_id=? AND ((variant_id IS NULL AND ? IS NULL) OR variant_id=?) AND status='available'");$key=$pid.':'.$vid;$cartQuantity=(int)($_SESSION['cart'][$key]??0);if($p['delivery_type']==='automatic'){$q->execute([$pid,$vid?:null,$vid?:null]);if((int)$q->fetchColumn()<($cartQuantity+$qty)){flash('error','Seçilen seçenek için yeterli dijital kod stoğu bulunmuyor.');redirect(url('product/'.rawurlencode($p['slug'])));}}$_SESSION['cart'][$key]=min(20,$cartQuantity+$qty);flash('success','Ürün sepete eklendi.');redirect(url('cart'));}
if($path==='cart/remove'&&$_SERVER['REQUEST_METHOD']==='POST'){csrf_check();$key=(string)($_POST['cart_key']??'');if($key!==''&&isset($_SESSION['cart'][$key]))unset($_SESSION['cart'][$key]);else unset($_SESSION['cart'][(int)($_POST['product_id']??0)]);redirect(url('cart'));}
if($path==='cart/coupon'&&$_SERVER['REQUEST_METHOD']==='POST'){csrf_check();$code=strtoupper(trim((string)($_POST['coupon_code']??'')));try{$subtotal=0.0;foreach(($_SESSION['cart']??[]) as $key=>$qty){[$pid,$vid]=cart_item_parts($key);$q=$vid?db()->prepare("SELECT v.price FROM product_variants v JOIN products p ON p.id=v.product_id WHERE v.id=? AND p.status='active' AND v.status='active'"):db()->prepare("SELECT price FROM products WHERE id=? AND status='active'");$q->execute($vid?[$vid]:[$pid]);$price=$q->fetchColumn();if($price===false)throw new RuntimeException('Sepetinizde artık satışta olmayan bir ürün veya seçenek var.');$subtotal+=(float)$price*max(1,min(20,(int)$qty));}if($subtotal<=0)throw new RuntimeException('Sepetiniz boş.');$quote=coupon_quote(db(),$code,$subtotal);$_SESSION['coupon_code']=$quote['coupon']['code'];flash('success','Kupon uygulandı. '.number_format($quote['discount'],2,',','.').' ₺ indirim kazandınız.');}catch(Throwable $e){unset($_SESSION['coupon_code']);flash('error',$e->getMessage());}redirect(url('cart'));}
if($path==='cart/coupon/remove'&&$_SERVER['REQUEST_METHOD']==='POST'){csrf_check();unset($_SESSION['coupon_code']);flash('success','Kupon sepetten kaldırıldı.');redirect(url('cart'));}

if($path==='cart'){$cart=[];$total=0;foreach(($_SESSION['cart']??[]) as $key=>$qty){[$pid,$vid]=cart_item_parts($key);$st=db()->prepare("SELECT id,name,slug,price,image,delivery_type FROM products WHERE id=? AND status='active'");$st->execute([$pid]);if($p=$st->fetch()){$variant=null;if($vid){$q=db()->prepare("SELECT id,name,sku,price FROM product_variants WHERE id=? AND product_id=? AND status='active'");$q->execute([$vid,$pid]);$variant=$q->fetch();if(!$variant){unset($_SESSION['cart'][$key]);continue;}}$p['variant_id']=$vid?:null;$p['variant_name']=$variant['name']??null;$p['variant_sku']=$variant['sku']??null;$p['cart_key']=(string)$key;$p['price']=$variant?(float)$variant['price']:(float)$p['price'];$p['quantity']=(int)$qty;$p['line_total']=(float)$p['price']*$p['quantity'];$total+=$p['line_total'];$cart[]=$p;}else unset($_SESSION['cart'][$key]);}$couponQuote=null;if(!empty($_SESSION['coupon_code'])&&$total>0){try{$couponQuote=coupon_quote(db(),(string)$_SESSION['coupon_code'],$total);}catch(Throwable $e){unset($_SESSION['coupon_code']);flash('error',$e->getMessage());}}render('store/cart',['title'=>'Alışveriş sepetim','cart'=>$cart,'total'=>$total,'couponQuote'=>$couponQuote]);exit;}
if($path==='checkout'){require_login();if($_SERVER['REQUEST_METHOD']==='POST'){csrf_check();$cart=$_SESSION['cart']??[];if(!$cart){flash('error','Sepetiniz boş.');redirect(url('cart'));}$pdo=db();$pdo->beginTransaction();try{ksort($cart,SORT_STRING);$items=[];$subtotal=0.0;foreach($cart as $key=>$qty){[$pid,$vid]=cart_item_parts($key);$productSql=config('business_mode')==='multi_vendor'?"SELECT p.id,p.name,p.price,p.delivery_type,p.status,p.seller_id,COALESCE(s.commission_rate,10.00) AS commission_rate FROM products p LEFT JOIN seller_profiles s ON s.id=p.seller_id WHERE p.id=? AND p.status='active' FOR UPDATE":"SELECT id,name,price,delivery_type,status,NULL AS seller_id,10.00 AS commission_rate FROM products WHERE id=? AND status='active' FOR UPDATE";$st=$pdo->prepare($productSql);$st->execute([$pid]);$p=$st->fetch();if(!$p)throw new RuntimeException('Sepetinizde yayından kaldırılmış bir ürün var.');$variantCount=$pdo->prepare("SELECT COUNT(*) FROM product_variants WHERE product_id=? AND status='active'");$variantCount->execute([$pid]);if((int)$variantCount->fetchColumn()>0&&!$vid)throw new RuntimeException('Sepetinizdeki ürün için bir seçenek seçmelisiniz.');$variant=null;if($vid){$q=$pdo->prepare("SELECT id,name,sku,price FROM product_variants WHERE id=? AND product_id=? AND status='active' FOR UPDATE");$q->execute([$vid,$pid]);$variant=$q->fetch();if(!$variant)throw new RuntimeException('Sepetinizdeki ürün seçeneği artık mevcut değil.');$p['price']=$variant['price'];}$p['variant_id']=$vid?:null;$p['variant_name']=$variant['name']??null;$p['variant_sku']=$variant['sku']??null;$p['product_name']=$p['name'].($variant?' · '.$variant['name']:'');$qty=max(1,min(20,(int)$qty));$items[]=$p+['quantity'=>$qty];$price=(float)$p['price'];if(!is_finite($price)||$price<0)throw new RuntimeException('Ürün fiyatı geçersiz.');$subtotal=round($subtotal+round($price*$qty,2),2);}$couponCode='';$discount=0.0;if(!empty($_SESSION['coupon_code'])){$quote=coupon_quote($pdo,(string)$_SESSION['coupon_code'],$subtotal,true);$couponCode=(string)$quote['coupon']['code'];$discount=(float)$quote['discount'];}$discount=round($discount,2);if(!is_finite($discount)||$discount<0||$discount>$subtotal)throw new RuntimeException('Kupon indirimi geçersiz.');$total=round($subtotal-$discount,2);$orderNo='EP'.date('ymd').strtoupper(bin2hex(random_bytes(4)));$st=$pdo->prepare("INSERT INTO orders(user_id,order_no,subtotal,discount_total,coupon_code,total,status,payment_status) VALUES(?,?,?,?,?,?, 'pending','unpaid')");$st->execute([(int)$_SESSION['user']['id'],$orderNo,$subtotal,$discount,$couponCode?:null,$total]);$orderId=(int)$pdo->lastInsertId();$ins=$pdo->prepare("INSERT INTO order_items(order_id,product_id,variant_id,variant_name,variant_sku,seller_id,seller_commission_rate,discount_amount,product_name,quantity,unit_price) VALUES(?,?,?,?,?,?,?,?,?,?,?)");$allocated=0.0;foreach($items as $i=>$p){$lineGross=(float)$p['price']*(int)$p['quantity'];$lineDiscount=$i===count($items)-1?round($discount-$allocated,2):round($discount*$lineGross/max(.01,$subtotal),2);$allocated+=$lineDiscount;$ins->execute([$orderId,(int)$p['id'],$p['variant_id'],$p['variant_name'],$p['variant_sku'],$p['seller_id']!==null?(int)$p['seller_id']:null,(float)$p['commission_rate'],$lineDiscount,$p['product_name'],(int)$p['quantity'],$p['price']]);if($p['delivery_type']==='automatic'){$q=(int)$p['quantity'];$lock=$pdo->prepare("SELECT id FROM inventory_codes WHERE product_id=? AND ((variant_id IS NULL AND ? IS NULL) OR variant_id=?) AND status='available' ORDER BY id LIMIT ".$q." FOR UPDATE");$lock->execute([(int)$p['id'],$p['variant_id'],$p['variant_id']]);$ids=$lock->fetchAll(PDO::FETCH_COLUMN);if(count($ids)<$q)throw new RuntimeException($p['name'].' için yeterli kod stoğu kalmadı.');$reserve=$pdo->prepare("UPDATE inventory_codes SET status='reserved',reserved_order_id=?,reserved_until=DATE_ADD(NOW(),INTERVAL 30 MINUTE) WHERE id=? AND status='available'");foreach($ids as $id){$reserve->execute([$orderId,(int)$id]);if($reserve->rowCount()!==1)throw new RuntimeException('Kod stoğu rezervasyonu sırasında değişti.');}}}if($couponCode!=='')$pdo->prepare('UPDATE coupons SET usage_count=usage_count+1 WHERE code=?')->execute([$couponCode]);$pdo->commit();$_SESSION['cart']=[];unset($_SESSION['coupon_code']);redirect(url('order/'.$orderId));}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();flash('error',$e->getMessage());redirect(url('cart'));}}render('store/checkout',['title'=>'Siparişi onayla']);exit;}
if(str_starts_with($path,'order/')){require_login();$orderId=(int)substr($path,6);$st=db()->prepare("SELECT * FROM orders WHERE id=? AND user_id=?");$st->execute([$orderId,(int)$_SESSION['user']['id']]);$order=$st->fetch();if(!$order){http_response_code(404);render('store/not-found',['title'=>'Sipariş bulunamadı']);exit;}header('Cache-Control: private, no-store, max-age=0');header('Pragma: no-cache');if($_SERVER['REQUEST_METHOD']==='POST'&&($_POST['action']??'')==='reveal_codes'){csrf_check();if($order['payment_status']!=='paid')throw new RuntimeException('Ödeme onaylanmadan kod görüntülenemez.');$_SESSION['reveal_order_codes']=(int)$orderId;redirect(url('order/'.$orderId));}$showDeliveredCodes=isset($_SESSION['reveal_order_codes'])&&(int)$_SESSION['reveal_order_codes']===$orderId;unset($_SESSION['reveal_order_codes']);if($_SERVER['REQUEST_METHOD']==='POST'&&($_POST['action']??'')==='cancel_unpaid'){csrf_check();try{cancel_unpaid_order($orderId,(int)$_SESSION['user']['id']);flash('success','Ödenmemiş siparişiniz iptal edildi.');}catch(Throwable $e){flash('error',$e->getMessage());}redirect(url('order/'.$orderId));}if($_SERVER['REQUEST_METHOD']==='POST'&&($_POST['action']??'')==='refund_request'){csrf_check();try{$reason=trim((string)($_POST['reason']??''));if(strlen($reason)<10||strlen($reason)>3000)throw new RuntimeException('İade açıklaması 10–3000 karakter arasında olmalı.');$pdo=db();$pdo->beginTransaction();$q=$pdo->prepare('SELECT payment_status FROM orders WHERE id=? AND user_id=? FOR UPDATE');$q->execute([$orderId,(int)$_SESSION['user']['id']]);$locked=$q->fetch();if(!$locked||$locked['payment_status']!=='paid')throw new RuntimeException('Yalnızca ödemesi doğrulanmış siparişler için iade talebi açılabilir.');$q=$pdo->prepare("SELECT (SELECT COUNT(*) FROM inventory_codes WHERE sold_order_id=? AND status='sold')+(SELECT COUNT(*) FROM order_deliveries WHERE order_id=?)");$q->execute([$orderId,$orderId]);if((int)$q->fetchColumn()>0)throw new RuntimeException('Dijital kod teslim edilmiş siparişler için panelden iade talebi açılamaz. Destek ekibiyle iletişime geçin.');$pdo->prepare("INSERT INTO refund_requests(order_id,user_id,reason) VALUES(?,?,?)")->execute([$orderId,(int)$_SESSION['user']['id'],$reason]);$pdo->commit();flash('success','İade talebiniz yönetici incelemesine gönderildi.');}catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();flash('error',$e->getMessage());}redirect(url('order/'.$orderId));}$st=db()->prepare("SELECT oi.*,p.delivery_type FROM order_items oi LEFT JOIN products p ON p.id=oi.product_id WHERE oi.order_id=?");$st->execute([$orderId]);$orderItems=$st->fetchAll();$st=db()->prepare("SELECT * FROM inventory_codes WHERE sold_order_id=? AND status='sold' ORDER BY id");$st->execute([$orderId]);$deliveredCodes=$st->fetchAll();$st=db()->prepare('SELECT * FROM order_deliveries WHERE order_id=? AND inventory_code_id IS NULL ORDER BY id');$st->execute([$orderId]);$manualDeliveredCodes=$st->fetchAll();$st=db()->prepare('SELECT * FROM refund_requests WHERE order_id=? LIMIT 1');$st->execute([$orderId]);$refundRequest=$st->fetch()?:null;render('store/order',['title'=>'Sipariş bilgisi','order'=>$order,'orderItems'=>$orderItems,'deliveredCodes'=>$deliveredCodes,'manualDeliveredCodes'=>$manualDeliveredCodes,'refundRequest'=>$refundRequest,'showDeliveredCodes'=>$showDeliveredCodes]);exit;}
if($path==='login'&&$_SERVER['REQUEST_METHOD']==='POST'){
 csrf_check();$email=trim((string)($_POST['email']??''));$ip=trim((string)($_SERVER['REMOTE_ADDR']??'unknown'));if($ip==='')$ip='unknown';$pdo=db();
 if(login_is_rate_limited($pdo,$email,$ip)){http_response_code(429);header('Retry-After: 900');exit('Çok fazla başarısız giriş denemesi yapıldı. Lütfen 15 dakika sonra tekrar deneyin.');}
 $st=$pdo->prepare('SELECT id,name,email,password_hash,role,status FROM users WHERE email=? LIMIT 1');$st->execute([$email]);$u=$st->fetch();
 if($u&&$u['status']==='active'&&password_verify((string)($_POST['password']??''),$u['password_hash'])){
  login_clear_failures($pdo,$email,$ip);session_regenerate_id(true);$_SESSION['user']=['id'=>(int)$u['id'],'name'=>$u['name'],'email'=>$u['email'],'role'=>$u['role']];redirect(url($u['role']==='admin'?'admin':($u['role']==='seller'?'seller':'account')));
 }
 login_record_failure($pdo,$email,$ip);flash('error','Giriş bilgileri doğrulanamadı.');redirect(url('login'));
}

if($path==='forgot-password'&&$_SERVER['REQUEST_METHOD']==='POST'){
 csrf_check();$email=strtolower(trim((string)($_POST['email']??'')));$generic='E-posta adresi sistemimizde kayıtlıysa şifre yenileme bağlantısı gönderilecektir.';
 if(filter_var($email,FILTER_VALIDATE_EMAIL)&&strlen($email)<=190){
  try{
   $pdo=db();$pdo->exec("DELETE FROM password_resets WHERE created_at<DATE_SUB(NOW(),INTERVAL 2 DAY) LIMIT 200");$ip=(string)($_SERVER['REMOTE_ADDR']??'unknown');$ipHash=hash_hmac('sha256',$ip,(string)config('app_key'));$emailHash=hash_hmac('sha256',$email,(string)config('app_key'));
   $limit=$pdo->prepare('SELECT COUNT(*) FROM password_resets WHERE (email_hash=? OR ip_hash=?) AND created_at>=DATE_SUB(NOW(),INTERVAL 1 HOUR)');$limit->execute([$emailHash,$ipHash]);
   if((int)$limit->fetchColumn()<5){
    $q=$pdo->prepare("SELECT id,name,email FROM users WHERE email=? AND status='active' LIMIT 1");$q->execute([$email]);$account=$q->fetch();
    if($account){
     $token=bin2hex(random_bytes(32));$tokenHash=hash('sha256',$token);
     $pdo->prepare('UPDATE password_resets SET used_at=NOW() WHERE user_id=? AND used_at IS NULL')->execute([(int)$account['id']]);
     $pdo->prepare('INSERT INTO password_resets(user_id,email_hash,ip_hash,token_hash,expires_at) VALUES(?,?,?,?,DATE_ADD(NOW(),INTERVAL 1 HOUR))')->execute([(int)$account['id'],$emailHash,$ipHash,$tokenHash]);
     $resetUrl=absolute_url('reset-password?token='.rawurlencode($token));
     $site=(string)(db()->query("SELECT setting_value FROM settings WHERE setting_key='site_title'")->fetchColumn()?:'E-pin');
     $host=(string)(parse_url((string)(db()->query("SELECT setting_value FROM settings WHERE setting_key='site_url'")->fetchColumn()),PHP_URL_HOST)?:'localhost');
     $from='no-reply@'.$host;$subject='=?UTF-8?B?'.base64_encode('Şifre yenileme bağlantısı').'?=';
     $body='<p>Merhaba '.e($account['name']).',</p><p>'.e($site).' hesabınız için şifre yenileme talebi aldık.</p><p><a href="'.e($resetUrl).'">Şifremi yenile</a></p><p>Bu bağlantı 1 saat geçerlidir. Talebi siz yapmadıysanız bu e-postayı dikkate almayın.</p>';
     $headers="MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\nFrom: ".$from;
     if(!mail($account['email'],$subject,$body,$headers)){
      $pdo->prepare('UPDATE password_resets SET used_at=NOW() WHERE token_hash=?')->execute([$tokenHash]);
      error_log('E-pin password recovery email could not be sent.');
     }
    }
   }
  }catch(Throwable $e){error_log('E-pin password recovery request failed: '.$e->getMessage());}
 }
 flash('success',$generic);redirect(url('forgot-password'));
}
if($path==='forgot-password'){render('auth/forgot-password',['title'=>'Şifremi unuttum']);exit;}
if($path==='reset-password'&&$_SERVER['REQUEST_METHOD']==='POST'){
 csrf_check();$token=(string)($_POST['token']??'');$new=(string)($_POST['password']??'');$confirm=(string)($_POST['password_confirm']??'');
 if(strlen($new)<10||strlen($new)>4096||$new!==$confirm){flash('error','Şifre en az 10 karakter olmalı ve tekrarıyla eşleşmelidir.');redirect(url('reset-password?token='.rawurlencode($token)));}
 try{
  if(!preg_match('/^[a-f0-9]{64}$/',$token))throw new RuntimeException('Bu şifre yenileme bağlantısı geçersiz veya süresi dolmuş.');
  $pdo=db();$pdo->beginTransaction();
  $q=$pdo->prepare('SELECT id,user_id FROM password_resets WHERE token_hash=? AND used_at IS NULL AND expires_at>NOW() LIMIT 1 FOR UPDATE');$q->execute([hash('sha256',$token)]);$reset=$q->fetch();
  if(!$reset)throw new RuntimeException('Bu şifre yenileme bağlantısı geçersiz veya süresi dolmuş.');
  $update=$pdo->prepare("UPDATE users SET password_hash=? WHERE id=? AND status='active'");$update->execute([password_hash($new,PASSWORD_DEFAULT),(int)$reset['user_id']]);
  if($update->rowCount()!==1)throw new RuntimeException('Hesap bulunamadı veya kullanıma kapalı.');
  $pdo->prepare('UPDATE password_resets SET used_at=NOW() WHERE user_id=? AND used_at IS NULL')->execute([(int)$reset['user_id']]);
  $pdo->commit();session_regenerate_id(true);flash('success','Şifreniz yenilendi. Yeni şifrenizle giriş yapabilirsiniz.');redirect(url('login'));
 }catch(Throwable $e){if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();flash('error',$e->getMessage());redirect(url('reset-password?token='.rawurlencode($token)));}
}
if($path==='reset-password'){
 $token=(string)($_GET['token']??'');$valid=false;
 if(preg_match('/^[a-f0-9]{64}$/',$token)){try{$q=db()->prepare('SELECT 1 FROM password_resets WHERE token_hash=? AND used_at IS NULL AND expires_at>NOW() LIMIT 1');$q->execute([hash('sha256',$token)]);$valid=(bool)$q->fetchColumn();}catch(Throwable $e){error_log('E-pin password reset validation failed: '.$e->getMessage());}}
 render('auth/reset-password',['title'=>'Yeni şifre belirle','resetToken'=>$valid?$token:'','resetValid'=>$valid]);exit;
}

if($path==='login'){render('auth/login',['title'=>'Giriş yap']);exit;}
if($path==='admin'||str_starts_with($path,'admin/')){require APP_ROOT.'/app/admin.php';exit;}
if($path==='seller/apply'){
 if(config('business_mode')!=='multi_vendor'){http_response_code(404);exit('Sayfa bulunamadı');}
 require_login();
 if(($_SESSION['user']['role']??'')==='admin')redirect(url('admin'));
 $uid=(int)$_SESSION['user']['id'];
 $q=db()->prepare('SELECT * FROM seller_profiles WHERE user_id=? LIMIT 1');$q->execute([$uid]);$sellerApplication=$q->fetch()?:null;
 if($_SERVER['REQUEST_METHOD']==='POST'){
  csrf_check();
  try{
   $shop=trim((string)($_POST['shop_name']??''));
   if(strlen($shop)<3||strlen($shop)>190)throw new RuntimeException('Mağaza adı 3–190 karakter arasında olmalı.');
   $ascii=function_exists('iconv')?iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$shop):$shop;
   $slug=trim(preg_replace('/[^a-z0-9]+/','-',strtolower($ascii?:$shop)),'-');
   if($slug==='')$slug='magaza';
   $slug=substr($slug,0,150).'-'.$uid;
   if($sellerApplication){
    if($sellerApplication['status']==='approved')throw new RuntimeException('Satıcı hesabınız zaten onaylanmış.');
    db()->prepare("UPDATE seller_profiles SET shop_name=?,shop_slug=?,status='pending' WHERE user_id=?")->execute([$shop,$slug,$uid]);
   }else{
    db()->prepare("INSERT INTO seller_profiles(user_id,shop_name,shop_slug,status) VALUES(?,?,?,'pending')")->execute([$uid,$shop,$slug]);
   }
   flash('success','Satıcılık başvurunuz yönetici onayına gönderildi.');
   redirect(url('seller/apply'));
  }catch(Throwable $e){flash('error',$e->getMessage());redirect(url('seller/apply'));}
 }
 render('seller/apply',['title'=>'Satıcı başvurusu','sellerApplication'=>$sellerApplication]);exit;
}
if($path==='seller'||str_starts_with($path,'seller/')){
 if(config('business_mode')!=='multi_vendor'){http_response_code(404);exit('Sayfa bulunamadı');}
 require_login('seller');
 $q=db()->prepare("SELECT * FROM seller_profiles WHERE user_id=? AND status='approved' LIMIT 1");$q->execute([(int)$_SESSION['user']['id']]);$sellerProfile=$q->fetch();
 if(!$sellerProfile){http_response_code(403);exit('Satıcı hesabınız aktif değil.');}
 if($path==='seller/products'){
  $sellerId=(int)$sellerProfile['id'];
  if($_SERVER['REQUEST_METHOD']==='POST'){
   csrf_check();$action=(string)($_POST['action']??'');
   try{
    if($action==='save_product'){
     $id=(int)($_POST['id']??0);$name=trim((string)($_POST['name']??''));$price=(string)($_POST['price']??'');$category=(int)($_POST['category_id']??0);
     $delivery=(string)($_POST['delivery_type']??'manual');$status=(string)($_POST['status']??'draft');
     if(strlen($name)<3||strlen($name)>190||!is_numeric($price)||(float)$price<0)throw new RuntimeException('Ürün adı ve geçerli fiyat girin.');
     if(!in_array($delivery,['manual','automatic'],true)||!in_array($status,['active','draft'],true))throw new RuntimeException('Geçersiz ürün ayarı.');
     $q=db()->prepare('SELECT id FROM categories WHERE id=? AND status=\'active\'');$q->execute([$category]);if(!$q->fetch())throw new RuntimeException('Aktif bir kategori seçin.');
     $ascii=function_exists('iconv')?iconv('UTF-8','ASCII//TRANSLIT//IGNORE',$name):$name;$slug=trim(preg_replace('/[^a-z0-9]+/','-',strtolower($ascii?:$name)),'-');
     $slug=substr($slug?:'urun',0,145).'-s'.$sellerId.($id?'-'.$id:'-'.strtolower(bin2hex(random_bytes(3))));
     $data=[$category,$name,$slug,trim((string)($_POST['short_description']??'')),trim((string)($_POST['description']??'')),number_format((float)$price,2,'.',''),trim((string)($_POST['image']??'')),$delivery,$status,$sellerId];
     if($id){$q=db()->prepare('UPDATE products SET category_id=?,name=?,slug=?,short_description=?,description=?,price=?,image=?,delivery_type=?,status=? WHERE seller_id=? AND id=?');$q->execute([...array_slice($data,0,9),$sellerId,$id]);}
     else{$q=db()->prepare('INSERT INTO products(category_id,name,slug,short_description,description,price,image,delivery_type,status,seller_id) VALUES(?,?,?,?,?,?,?,?,?,?)');$q->execute($data);}
     flash('success','Ürün kaydedildi.');
    }elseif($action==='save_variant'){
     $productId=(int)($_POST['product_id']??0);$variantId=(int)($_POST['variant_id']??0);$variantName=trim((string)($_POST['variant_name']??''));$sku=trim((string)($_POST['sku']??''));$variantPrice=(string)($_POST['variant_price']??'');$variantStatus=(string)($_POST['variant_status']??'active');
     $q=db()->prepare('SELECT id FROM products WHERE id=? AND seller_id=?');$q->execute([$productId,$sellerId]);if(!$q->fetch())throw new RuntimeException('Bu ürün mağazanıza ait değil.');
     if(strlen($variantName)<2||strlen($variantName)>150||!is_numeric($variantPrice)||(float)$variantPrice<0||!in_array($variantStatus,['active','draft'],true)||strlen($sku)>100)throw new RuntimeException('Varyant adı, fiyatı, SKU veya durumu geçersiz.');
     if($variantId){$q=db()->prepare('UPDATE product_variants SET name=?,sku=?,price=?,status=? WHERE id=? AND product_id=?');$q->execute([$variantName,$sku?:null,number_format((float)$variantPrice,2,'.',''),$variantStatus,$variantId,$productId]);$q=db()->prepare('SELECT id FROM product_variants WHERE id=? AND product_id=?');$q->execute([$variantId,$productId]);if(!$q->fetch())throw new RuntimeException('Varyant bu ürüne ait değil.');}
     else{$q=db()->prepare('INSERT INTO product_variants(product_id,name,sku,price,status,sort_order) VALUES(?,?,?,?,?,0)');$q->execute([$productId,$variantName,$sku?:null,number_format((float)$variantPrice,2,'.',''),$variantStatus]);}
     flash('success','Ürün varyantı kaydedildi.');
    }elseif($action==='import_codes'){
     $productId=(int)($_POST['product_id']??0);$variantId=(int)($_POST['variant_id']??0);$q=db()->prepare('SELECT id FROM products WHERE id=? AND seller_id=?');$q->execute([$productId,$sellerId]);if(!$q->fetch())throw new RuntimeException('Bu ürün mağazanıza ait değil.');
     $q=db()->prepare("SELECT COUNT(*) FROM product_variants WHERE product_id=? AND status='active'");$q->execute([$productId]);$hasVariants=(int)$q->fetchColumn()>0;
     if($hasVariants){$q=db()->prepare("SELECT id FROM product_variants WHERE id=? AND product_id=? AND status='active'");$q->execute([$variantId,$productId]);if(!$q->fetch())throw new RuntimeException('Kod eklemek için bu ürüne ait aktif bir varyant seçin.');}elseif($variantId>0)throw new RuntimeException('Varyantsız ürün için varyant seçilemez.');
     $lines=preg_split('/\\r\\n|\\r|\\n/',(string)($_POST['codes']??''));$added=0;$duplicates=0;
     $ins=db()->prepare("INSERT IGNORE INTO inventory_codes(product_id,variant_id,code_ciphertext,code_nonce,code_tag,code_hash,status) VALUES(?,?,?,?,?,?, 'available')");
     foreach($lines as $line){$code=trim($line);if($code==='')continue;if(strlen($code)<3||strlen($code)>250)throw new RuntimeException('Kod uzunluğu 3–250 karakter arasında olmalı.');[$cipher,$nonce,$tag,$hash]=inventory_encrypt($code);$ins->execute([$productId,$variantId?:null,$cipher,$nonce,$tag,$hash]);if($ins->rowCount())$added++;else $duplicates++;}
     db()->prepare("UPDATE products SET delivery_type='automatic' WHERE id=? AND seller_id=?")->execute([$productId,$sellerId]);
     flash('success',$added.' kod eklendi. Tekrarlanan kod: '.$duplicates.'.');
    }else throw new RuntimeException('Geçersiz satıcı işlemi.');
   }catch(Throwable $e){flash('error',$e->getMessage());}
   redirect(url('seller/products'));
  }
  $q=db()->prepare('SELECT id,name,slug,price,delivery_type,status FROM products WHERE seller_id=? ORDER BY id DESC');$q->execute([$sellerId]);$sellerProducts=$q->fetchAll();
  $q=db()->query("SELECT id,name FROM categories WHERE status='active' ORDER BY sort_order,name");$sellerCategories=$q->fetchAll();
  $editProduct=null;if(isset($_GET['edit'])){$q=db()->prepare('SELECT * FROM products WHERE id=? AND seller_id=?');$q->execute([(int)$_GET['edit'],$sellerId]);$editProduct=$q->fetch()?:null;}
  $q=db()->prepare("SELECT p.id,p.name,v.name AS variant_name,SUM(i.status='available') AS available,SUM(i.status='reserved') AS reserved,SUM(i.status='sold') AS sold FROM products p LEFT JOIN inventory_codes i ON i.product_id=p.id LEFT JOIN product_variants v ON v.id=i.variant_id WHERE p.seller_id=? GROUP BY p.id,p.name,v.id,v.name ORDER BY p.name,v.name");$q->execute([$sellerId]);$sellerStock=$q->fetchAll();$q=db()->prepare('SELECT v.id,v.product_id,v.name,v.sku,v.price,v.status,p.name AS product_name FROM product_variants v JOIN products p ON p.id=v.product_id WHERE p.seller_id=? ORDER BY p.name,v.sort_order,v.name');$q->execute([$sellerId]);$sellerVariants=$q->fetchAll();
  render('seller/products',['title'=>'Ürün ve stok yönetimi','sellerProducts'=>$sellerProducts,'sellerCategories'=>$sellerCategories,'editProduct'=>$editProduct,'sellerStock'=>$sellerStock,'sellerVariants'=>$sellerVariants]);exit;
 }
if($path==='seller/earnings'){
$sellerId=(int)$sellerProfile['id'];
if($_SERVER['REQUEST_METHOD']==='POST'){csrf_check();try{$rawAmount=trim((string)($_POST['amount']??''));if($rawAmount===''||!is_numeric($rawAmount))throw new RuntimeException('Geçerli tutar girin.');seller_request_withdrawal($sellerId,(float)$rawAmount,(string)($_POST['note']??''));flash('success','Ödeme talebiniz incelemeye gönderildi.');}catch(Throwable $e){flash('error',$e->getMessage());}redirect(url('seller/earnings'));}
$summary=seller_financial_summary($sellerId);$ledgerBalance=$summary['ledgerBalance'];$reservedBalance=$summary['reservedBalance'];$availableBalance=$summary['availableBalance'];$q=db()->prepare('SELECT * FROM seller_ledger WHERE seller_id=? ORDER BY id DESC LIMIT 100');$q->execute([$sellerId]);$ledgerRows=$q->fetchAll();$q=db()->prepare('SELECT * FROM seller_withdrawals WHERE seller_id=? ORDER BY id DESC LIMIT 50');$q->execute([$sellerId]);$withdrawalRows=$q->fetchAll();render('seller/earnings',['title'=>'Kazançlarım','sellerProfile'=>$sellerProfile,'summary'=>$summary,'ledgerBalance'=>$ledgerBalance,'reservedBalance'=>$reservedBalance,'availableBalance'=>$availableBalance,'ledgerRows'=>$ledgerRows,'withdrawalRows'=>$withdrawalRows]);exit;
}
 if($path==='seller/orders'){
  $q=db()->prepare("SELECT o.order_no,o.created_at,o.payment_status,o.status,oi.id AS order_item_id,oi.product_name,oi.quantity,oi.unit_price,(oi.quantity*oi.unit_price) AS line_total,p.delivery_type,(SELECT COUNT(*) FROM order_deliveries d WHERE d.order_item_id=oi.id AND d.inventory_code_id IS NULL) AS manual_delivered,(SELECT COUNT(*) FROM inventory_codes c WHERE c.product_id=oi.product_id AND ((c.variant_id IS NULL AND oi.variant_id IS NULL) OR c.variant_id=oi.variant_id) AND c.sold_order_id=o.id AND c.status='sold') AS automatic_delivered FROM order_items oi LEFT JOIN products p ON p.id=oi.product_id JOIN orders o ON o.id=oi.order_id WHERE oi.seller_id=? ORDER BY o.id DESC LIMIT 300");$q->execute([(int)$sellerProfile['id']]);$sellerOrders=$q->fetchAll();
  render('seller/orders',['title'=>'Satış siparişleri','sellerOrders'=>$sellerOrders]);exit;
 }
 if($path!=='seller'){http_response_code(404);exit('Sayfa bulunamadı');}
 $q=db()->prepare('SELECT COUNT(*) FROM products WHERE seller_id=?');$q->execute([(int)$sellerProfile['id']]);$sellerProductCount=(int)$q->fetchColumn();
 $q=db()->prepare("SELECT COALESCE(SUM(oi.quantity),0) FROM order_items oi JOIN orders o ON o.id=oi.order_id WHERE oi.seller_id=? AND o.payment_status='paid' AND o.status<>'refunded'");$q->execute([(int)$sellerProfile['id']]);$sellerSalesCount=(int)$q->fetchColumn();
 $sellerFinance=seller_financial_summary((int)$sellerProfile['id']);render('seller/dashboard',['title'=>'Satıcı paneli','sellerProfile'=>$sellerProfile,'sellerProductCount'=>$sellerProductCount,'sellerSalesCount'=>$sellerSalesCount,'sellerFinance'=>$sellerFinance]);exit;
}

if(str_starts_with($path,'account/')&&$_SERVER['REQUEST_METHOD']==='POST'){
 require_login();csrf_check();$uid=(int)$_SESSION['user']['id'];$action=substr($path,8);
 try{
  if($action==='profile'){
   $name=trim((string)($_POST['name']??''));$email=strtolower(trim((string)($_POST['email']??'')));
   if(strlen($name)<2||!filter_var($email,FILTER_VALIDATE_EMAIL))throw new RuntimeException('Ad soyad ve geçerli e-posta adresi girin.');
   db()->prepare('UPDATE users SET name=?,email=? WHERE id=?')->execute([$name,$email,$uid]);
   $_SESSION['user']['name']=$name;$_SESSION['user']['email']=$email;flash('success','Profil bilgileriniz güncellendi.');
  }elseif($action==='password'){
   $current=(string)($_POST['current_password']??'');$new=(string)($_POST['new_password']??'');$confirm=(string)($_POST['confirm_password']??'');
   $q=db()->prepare('SELECT password_hash FROM users WHERE id=?');$q->execute([$uid]);$hash=(string)$q->fetchColumn();
   if(!password_verify($current,$hash))throw new RuntimeException('Mevcut şifreniz hatalı.');
   if(strlen($new)<10)throw new RuntimeException('Yeni şifre en az 10 karakter olmalı.');
   if($new!==$confirm)throw new RuntimeException('Yeni şifre tekrarı eşleşmiyor.');
   db()->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($new,PASSWORD_DEFAULT),$uid]);flash('success','Şifreniz değiştirildi.');
  }elseif($action==='ticket'){
   $subject=trim((string)($_POST['subject']??''));$message=trim((string)($_POST['message']??''));
   if(strlen($subject)<4||strlen($message)<15)throw new RuntimeException('Konu en az 4, mesajınız en az 15 karakter olmalı.');
   db()->prepare("INSERT INTO support_tickets(user_id,subject,message) VALUES(?,?,?)")->execute([$uid,substr($subject,0,190),$message]);flash('success','Destek talebiniz oluşturuldu.');
  }else{http_response_code(404);exit('İşlem bulunamadı.');}
 }catch(PDOException $e){flash('error',$e->getCode()==='23000'?'Bu e-posta adresi başka bir hesapta kullanılıyor.':'Bilgiler kaydedilemedi. Lütfen tekrar deneyin.');}
 catch(Throwable $e){flash('error',$e->getMessage());}
 redirect(url('account'));
}
if($path==='account'){
 require_login();$uid=(int)$_SESSION['user']['id'];
 $q=db()->prepare('SELECT id,order_no,total,status,payment_status,created_at FROM orders WHERE user_id=? ORDER BY id DESC LIMIT 50');$q->execute([$uid]);$accountOrders=$q->fetchAll();
 $q=db()->prepare('SELECT id,subject,message,status,admin_reply,created_at,updated_at FROM support_tickets WHERE user_id=? ORDER BY id DESC LIMIT 30');$q->execute([$uid]);$tickets=$q->fetchAll();
 $q=db()->prepare('SELECT name,email,created_at FROM users WHERE id=?');$q->execute([$uid]);$accountUser=$q->fetch();
 render('account/dashboard',['title'=>'Hesabım','accountUser'=>$accountUser,'accountOrders'=>$accountOrders,'tickets'=>$tickets]);exit;
}
if($path==='search'){
 $term=trim((string)($_GET['q']??''));$term=function_exists('mb_substr')?mb_substr($term,0,80,'UTF-8'):substr($term,0,240);$sort=(string)($_GET['sort']??'relevance');
 $sortSql=['relevance'=>'p.id DESC','price_asc'=>'p.price ASC,p.id DESC','price_desc'=>'p.price DESC,p.id DESC','newest'=>'p.created_at DESC,p.id DESC'][$sort]??'p.id DESC';
 $searchProducts=[];
 if((function_exists('mb_strlen')?mb_strlen($term,'UTF-8'):strlen($term))>=2){$like='%'.$term.'%';$q=db()->prepare("SELECT p.id,p.name,p.slug,p.short_description,p.price,p.image,c.name AS category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.status='active' AND (p.name LIKE ? OR p.short_description LIKE ? OR p.description LIKE ? OR c.name LIKE ?) ORDER BY ".$sortSql." LIMIT 60");$q->execute([$like,$like,$like,$like]);$searchProducts=$q->fetchAll();}
 render('store/search',['title'=>$term!==''?'Arama: '.$term:'Ürün ara','searchTerm'=>$term,'searchSort'=>$sort,'searchProducts'=>$searchProducts]);exit;
}
if(str_starts_with($path,'page/')){$slug=substr($path,5);$st=db()->prepare("SELECT slug,title,content FROM pages WHERE slug=? AND status='active'");$st->execute([$slug]);$page=$st->fetch();if(!$page){http_response_code(404);$page=['title'=>'Sayfa bulunamadı','content'=>''];}if(in_array($page['slug']??'', ['iletisim','contact'],true)&&$_SERVER['REQUEST_METHOD']==='POST'){require_once APP_ROOT.'/app/contact.php';contact_submit(db());}render('store/page',['title'=>$page['title'],'page'=>$page]);exit;}
if(str_starts_with($path,'category/')||str_starts_with($path,'categor/')){
 $legacyPrefix=str_starts_with($path,'category/')?9:8;$legacySlug=rawurldecode(substr($path,$legacyPrefix));
 $st=db()->prepare("SELECT slug FROM categories WHERE slug=? AND status='active' LIMIT 1");$st->execute([$legacySlug]);$legacyCategory=$st->fetch();
 if(!$legacyCategory){http_response_code(404);render('store/not-found',['title'=>'Kategori bulunamadı']);exit;}
 $queryString=(string)($_SERVER['QUERY_STRING']??'');header('Location: '.category_url((string)$legacyCategory['slug']).($queryString!==''?'?'.$queryString:''),true,301);exit;
}
if(str_starts_with($path,'product/')){$slug=rawurldecode(substr($path,8));$st=db()->prepare("SELECT p.*,c.name AS category_name,c.slug AS category_slug FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.slug=? AND p.status='active' LIMIT 1");$st->execute([$slug]);$product=$st->fetch();if(!$product){http_response_code(404);render('store/not-found',['title'=>'Ürün bulunamadı']);exit;}$variantQuery=db()->prepare("SELECT v.id,v.name,v.sku,v.price,(SELECT COUNT(*) FROM inventory_codes i WHERE i.variant_id=v.id AND i.status='available') AS available_stock FROM product_variants v WHERE v.product_id=? AND v.status='active' ORDER BY v.sort_order,v.name");$variantQuery->execute([(int)$product['id']]);$productVariants=$variantQuery->fetchAll();$related=[];if(!empty($product['category_id'])){$st=db()->prepare("SELECT id,name,slug,short_description,price,image FROM products WHERE category_id=? AND id<>? AND status='active' ORDER BY sort_order,id DESC LIMIT 4");$st->execute([(int)$product['category_id'],(int)$product['id']]);$related=$st->fetchAll();}$st=db()->prepare("SELECT COUNT(*) FROM inventory_codes WHERE product_id=? AND status='available'");$st->execute([(int)$product['id']]);$availableStock=(int)$st->fetchColumn();render('store/product',['title'=>$product['name'],'product'=>$product,'related'=>$related,'available_stock'=>$availableStock,'productVariants'=>$productVariants]);exit;}
$categorySlug=category_route_slug_from_path($path);
if($categorySlug!==null){
 $st=db()->prepare("SELECT id,name,slug,description FROM categories WHERE slug=? AND status='active' LIMIT 1");$st->execute([$categorySlug]);$category=$st->fetch();
 if($category){
  $sort=(string)($_GET['sort']??'default');$sortSql=['default'=>'sort_order ASC,id DESC','newest'=>'created_at DESC,id DESC','price_asc'=>'price ASC,id DESC','price_desc'=>'price DESC,id DESC','name_asc'=>'name ASC,id DESC'][$sort]??'sort_order ASC,id DESC';
  $minRaw=trim((string)($_GET['min_price']??''));$maxRaw=trim((string)($_GET['max_price']??''));$minPrice=$minRaw!==''&&is_numeric($minRaw)&&(float)$minRaw>=0?(float)$minRaw:null;$maxPrice=$maxRaw!==''&&is_numeric($maxRaw)&&(float)$maxRaw>=0?(float)$maxRaw:null;
  $allCategories=db()->query("SELECT id,parent_id FROM categories WHERE status='active'")->fetchAll(PDO::FETCH_ASSOC);$descendants=[(int)$category['id']];$seen=array_fill_keys($descendants,true);do{$added=false;foreach($allCategories as $node){$cid=(int)$node['id'];if(!isset($seen[$cid])&&isset($seen[(int)$node['parent_id']])){$seen[$cid]=true;$descendants[]=$cid;$added=true;}}}while($added);$placeholders=implode(',',array_fill(0,count($descendants),'?'));$sql="SELECT id,name,slug,short_description,price,image,paykwik_enabled,paykwik_eur_amount FROM products WHERE category_id IN ($placeholders) AND status='active'";if($category['slug']==='paykwik-kodlari')$sql.=" AND paykwik_enabled=1";$params=$descendants;if($minPrice!==null){$sql.=" AND price>=?";$params[]=$minPrice;}if($maxPrice!==null){$sql.=" AND price<=?";$params[]=$maxPrice;}if($minPrice!==null&&$maxPrice!==null&&$minPrice>$maxPrice){[$minPrice,$maxPrice]=[$maxPrice,$minPrice];$params=[(int)$category['id'],$minPrice,$maxPrice];}$sql.=" ORDER BY ".$sortSql." LIMIT 120";$st=db()->prepare($sql);$st->execute($params);$products=$st->fetchAll();
  $subcategoriesQuery=db()->prepare("SELECT id,name,slug FROM categories WHERE parent_id=? AND status='active' ORDER BY sort_order,name");$subcategoriesQuery->execute([(int)$category['id']]);$subcategories=$subcategoriesQuery->fetchAll();render('store/category',['paykwikLanding'=>$category['slug']==='paykwik-kodlari','paykwikRate'=>$category['slug']==='paykwik-kodlari'?paykwik_latest_rate(db(),false):null,'title'=>$category['name'],'category'=>$category,'subcategories'=>$subcategories,'products'=>$products,'categorySort'=>$sort,'minPrice'=>$minPrice,'maxPrice'=>$maxPrice]);exit;
 }
}
if(!app_is_home_path($path)){http_response_code(404);render('store/not-found',['title'=>'Sayfa bulunamadı']);exit;}
$settings=[];foreach(db()->query('SELECT setting_key,setting_value FROM settings')->fetchAll() as $r)$settings[$r['setting_key']]=$r['setting_value'];
$categories=db()->query("SELECT id,name,slug,description FROM categories WHERE status='active' ORDER BY sort_order,name")->fetchAll();
$products=db()->query("SELECT id,name,slug,short_description,price,image FROM products WHERE status='active' ORDER BY sort_order,id DESC LIMIT 24")->fetchAll();
render('store/home',['title'=>$settings['site_title']??'E-pin mağazası','settings'=>$settings,'categories'=>$categories,'products'=>$products]);
