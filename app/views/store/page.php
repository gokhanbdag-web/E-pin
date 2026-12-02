<?php if(in_array($page['slug']??'', ['hakkimizda','about','about-us'],true)): ?>
<?php require APP_ROOT.'/app/views/store/about.php'; ?>
<?php elseif(in_array($page['slug']??'', ['iletisim','contact'],true)): ?>
<?php require APP_ROOT.'/app/views/store/contact.php'; ?>
<?php else: ?>
<article class="content-page"><h1><?= e($page['title']) ?></h1><div class="page-content"><?= nl2br(e($page['content']??'')) ?></div></article>
<?php endif; ?>
