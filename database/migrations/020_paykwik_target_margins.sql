-- Target retail list calibrated against TCMB EUR ForexSelling 2026-12-02: 55.2432 TRY.
INSERT INTO paykwik_exchange_rates(currency,rate,rate_type,rate_date,fetched_at,source_url)
VALUES('EUR',55.243200,'ForexSelling','2026-12-02',NOW(),'https://www.tcmb.gov.tr/kurlar/202612/02122026.xml')
ON DUPLICATE KEY UPDATE rate=VALUES(rate),rate_type=VALUES(rate_type),source_url=VALUES(source_url);
UPDATE products p JOIN categories c ON c.id=p.category_id
SET p.paykwik_margin_percent=CASE p.paykwik_eur_amount
 WHEN 10 THEN 23.092
 WHEN 15 THEN 20.679
 WHEN 20 THEN 17.662
 WHEN 25 THEN 15.851
 WHEN 30 THEN 15.248
 WHEN 35 THEN 15.334
 WHEN 40 THEN 14.494
 WHEN 45 THEN 14.443
 WHEN 50 THEN 14.041
 WHEN 60 THEN 13.438
 WHEN 70 THEN 13.007
 WHEN 80 THEN 12.684
 WHEN 90 THEN 12.432
 WHEN 100 THEN 13.136
 WHEN 150 THEN 12.231
 WHEN 200 THEN 11.326
 WHEN 250 THEN 11.869
 WHEN 500 THEN 10.421
 WHEN 1000 THEN 9.878
 ELSE p.paykwik_margin_percent END
WHERE c.slug='paykwik-kodlari' AND p.paykwik_enabled=1 AND p.paykwik_eur_amount IN (10,15,20,25,30,35,40,45,50,60,70,80,90,100,150,200,250,500,1000);
UPDATE products p JOIN categories c ON c.id=p.category_id
CROSS JOIN (SELECT rate FROM paykwik_exchange_rates WHERE currency='EUR' ORDER BY rate_date DESC LIMIT 1) r
SET p.price=ROUND(p.paykwik_eur_amount*r.rate*(1+p.paykwik_margin_percent/100),2)
WHERE c.slug='paykwik-kodlari' AND p.paykwik_enabled=1 AND p.paykwik_eur_amount IN (10,15,20,25,30,35,40,45,50,60,70,80,90,100,150,200,250,500,1000);
