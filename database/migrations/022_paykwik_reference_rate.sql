-- Initialize the reference from the latest stored rate and align prices once.
INSERT IGNORE INTO settings(setting_key,setting_value)
SELECT 'paykwik_pricing_reference_rate',rate FROM paykwik_exchange_rates WHERE currency='EUR' ORDER BY rate_date DESC LIMIT 1;
UPDATE products p CROSS JOIN (SELECT setting_value AS rate FROM settings WHERE setting_key='paykwik_pricing_reference_rate') r
SET p.price=ROUND(p.paykwik_eur_amount*r.rate*(1+p.paykwik_margin_percent/100),0)
WHERE p.paykwik_enabled=1 AND p.paykwik_eur_amount IS NOT NULL AND r.rate>0;
