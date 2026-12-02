<?php
declare(strict_types=1);
require_login('admin');
$pdo=db();
$id=max(0,(int)($_GET['id']??0));
if($_SERVER['REQUEST_METHOD']==='POST'){
    csrf_check();
    $id=(int)($_POST['id']??0);
    $action=$_POST['action']??'';
    if($action==='read')$pdo->prepare('UPDATE contact_messages SET read_at=NOW() WHERE id=?')->execute([$id]);
    elseif($action==='unread')$pdo->prepare('UPDATE contact_messages SET read_at=NULL WHERE id=?')->execute([$id]);
    redirect(url('admin?section=contact_messages&id='.$id));
}
$selected=null;
if($id){$q=$pdo->prepare('SELECT * FROM contact_messages WHERE id=?');$q->execute([$id]);$selected=$q->fetch();}
$pageNumber=max(1,min(100000,(int)($_GET['p']??1)));
$offset=($pageNumber-1)*50;
$messages=$pdo->query('SELECT id,name,email,subject,created_at,read_at FROM contact_messages ORDER BY id DESC LIMIT 51 OFFSET '.$offset)->fetchAll();
$hasNext=count($messages)>50;$messages=array_slice($messages,0,50);
$unread=(int)$pdo->query('SELECT COUNT(*) FROM contact_messages WHERE read_at IS NULL')->fetchColumn();
render('admin/contact-messages',['title'=>'İletişim Mesajları','resource'=>'contact_messages','messages'=>$messages,'selected'=>$selected,'unread'=>$unread,'pageNumber'=>$pageNumber,'hasNext'=>$hasNext]);
