-- Keep the footer contact link and add an independently editable header link.
UPDATE menus SET status='active' WHERE location='header' AND url='page/iletisim' AND menu_type='link';
INSERT INTO menus(title,url,location,sort_order,status,menu_type)
SELECT 'İletişim','page/iletisim','header',COALESCE((SELECT MAX(sort_order)+1 FROM menus WHERE location='header'),1),'active','link' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM menus WHERE location='header' AND url='page/iletisim' AND menu_type='link');
