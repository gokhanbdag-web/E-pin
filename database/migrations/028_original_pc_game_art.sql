-- Publisher artwork hosted on Steam CDN; preserve existing product images.
UPDATE products SET image='https://cdn.cloudflare.steamstatic.com/steam/apps/1091500/library_600x900.jpg' WHERE slug='cyberpunk-2077-standart-pc' AND (image IS NULL OR image='');
UPDATE products SET image='https://cdn.cloudflare.steamstatic.com/steam/apps/413150/library_600x900.jpg' WHERE slug='stardew-valley-standart-pc' AND (image IS NULL OR image='');
UPDATE products SET image='https://cdn.cloudflare.steamstatic.com/steam/apps/105600/library_600x900.jpg' WHERE slug='terraria-standart-pc' AND (image IS NULL OR image='');
UPDATE products SET image='https://cdn.cloudflare.steamstatic.com/steam/apps/1145360/library_600x900.jpg' WHERE slug='hades-standart-pc' AND (image IS NULL OR image='');
UPDATE products SET image='https://cdn.cloudflare.steamstatic.com/steam/apps/367520/library_600x900.jpg' WHERE slug='hollow-knight-standart-pc' AND (image IS NULL OR image='');
UPDATE products SET image='https://cdn.cloudflare.steamstatic.com/steam/apps/1086940/library_600x900.jpg' WHERE slug='baldur-s-gate-3-standart-pc' AND (image IS NULL OR image='');
UPDATE products SET image='https://cdn.cloudflare.steamstatic.com/steam/apps/292030/library_600x900.jpg' WHERE slug='the-witcher-3-complete-edition-pc' AND (image IS NULL OR image='');
