<?php
declare(strict_types=1);
function contact_validate(array $input): array {
    $values=[];
    foreach(['name'=>150,'email'=>190,'subject'=>190,'message'=>5000] as $key=>$limit){
        $value=$input[$key]??null;
        if(!is_string($value)||trim($value)===''||strlen($value)>$limit)throw new InvalidArgumentException('Lütfen tüm alanları geçerli uzunlukta doldurun.');
        $values[]=trim($value);
    }
    if(!filter_var($values[1],FILTER_VALIDATE_EMAIL))throw new InvalidArgumentException('Geçerli bir e-posta adresi girin.');
    return $values;
}
function contact_submit(PDO $pdo): void {
    csrf_check();
    try {
        if(!empty($_POST['website']))throw new InvalidArgumentException('Mesaj gönderilemedi.');
        if(time()-(int)($_SESSION['contact_last_sent']??0)<60)throw new InvalidArgumentException('Yeni mesaj göndermek için bir dakika bekleyin.');
        $values=contact_validate($_POST);
        $pdo->prepare('INSERT INTO contact_messages(name,email,subject,message) VALUES(?,?,?,?)')->execute($values);
        $_SESSION['contact_last_sent']=time();
        flash('success','Mesajınız yönetim ekibine iletildi.');
    }catch(InvalidArgumentException $e){flash('error',$e->getMessage());}
    catch(Throwable $e){error_log('Contact message insert failed');flash('error','Mesaj kaydedilemedi. Lütfen tekrar deneyin.');}
    redirect(url('page/iletisim'));
}
