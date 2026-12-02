INSERT INTO products(category_id,name,slug,short_description,description,price,image,delivery_type,status,sort_order,paykwik_eur_amount,paykwik_margin_percent,paykwik_enabled)
SELECT c.id,CONCAT('Paykwik ',d.amount,' Euro'),CONCAT('paykwik-',d.amount),CONCAT('Paykwik ',d.amount,' Euro dijital kod talebi.'),'Satın alma ve teslimat bilgileri için WhatsApp üzerinden iletişime geçin.',ROUND(d.amount*r.rate*1.20,2),'assets/images/paykwik-guide.svg','manual','active',d.amount,d.amount,20.000,1
FROM categories c
CROSS JOIN (SELECT 10 AS amount UNION ALL SELECT 15 UNION ALL SELECT 20 UNION ALL SELECT 25 UNION ALL SELECT 30 UNION ALL SELECT 35 UNION ALL SELECT 40 UNION ALL SELECT 45 UNION ALL SELECT 50 UNION ALL SELECT 60 UNION ALL SELECT 70 UNION ALL SELECT 80 UNION ALL SELECT 90 UNION ALL SELECT 100 UNION ALL SELECT 150 UNION ALL SELECT 200 UNION ALL SELECT 250 UNION ALL SELECT 500 UNION ALL SELECT 1000) d
CROSS JOIN (SELECT rate FROM paykwik_exchange_rates WHERE currency='EUR' ORDER BY rate_date DESC LIMIT 1) r
WHERE c.slug='paykwik-kodlari' AND NOT EXISTS (SELECT 1 FROM products p WHERE p.slug=CONCAT('paykwik-',d.amount) OR (p.paykwik_enabled=1 AND p.paykwik_eur_amount=d.amount));
UPDATE products SET sort_order=CAST(paykwik_eur_amount AS UNSIGNED) WHERE paykwik_enabled=1 AND paykwik_eur_amount IN (10,15,20,25,30,35,40,45,50,60,70,80,90,100,150,200,250,500,1000);
