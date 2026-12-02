<?php $content=paykwik_page_content($settings); ?>
<details class="admin-panel"><summary><strong>Sayfa içeriği ve SEO ayarları</strong></summary>
<form method="post" class="admin-form">
<input type="hidden" name="_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save_content">
<?php foreach(paykwik_content_fields() as $key=>$field): ?>
<label><?= e($field[0]) ?><?php if(in_array($key,['heading','seo_title','image','image_alt'],true)): ?><input name="content[<?= e($key) ?>]" required value="<?= e($content[$key]) ?>"><?php else: ?><textarea name="content[<?= e($key) ?>]" required rows="<?= $key==='faq'?7:3 ?>"><?= e($content[$key]) ?></textarea><?php endif; ?></label>
<?php endforeach; ?><button type="submit">İçeriği kaydet</button>
</form></details>