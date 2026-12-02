-- Align existing Paykwik prices with whole-lira calculation without changing margins.
UPDATE products SET price=ROUND(price,0) WHERE paykwik_enabled=1 AND paykwik_eur_amount IS NOT NULL;
