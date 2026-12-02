<?php
function paykwik_content_fields(): array {
 return [
 'heading'=>['Sayfa başlığı','Paykwik Satın Al'],
 'intro'=>['Giriş','Paykwik Euro paketlerini karşılaştırın ve TL satış fiyatlarını inceleyin.'],
 'seo_title'=>['SEO başlığı','Paykwik Satın Al | Euro Paketleri ve TL Fiyatları'],
 'seo_description'=>['Meta açıklama','Paykwik Euro paketlerini, TL satış fiyatlarını ve satın alma adımlarını inceleyin. Paykwik fiyatlandırması hakkında bilgi alın.'],
 'image'=>['Görsel yolu veya HTTPS adresi','assets/images/paykwik-guide.svg'],
 'image_alt'=>['Görsel alternatif metni','Paykwik Euro paketi, TL fiyatı ve dijital kod satın alma rehberi'],
 'about'=>['Paykwik nedir?','Paykwik, mağazamızda Euro tutarıyla listelenen dijital kod ürünüdür. Kullanım koşulları ve kabul edildiği hizmetler ilgili sağlayıcıya göre değişebilir.'],
 'guide'=>['Paykwik nasıl satın alınır?','Listeden istediğiniz Euro paketini seçin. Ürün detayında teslimat ve fiyat bilgilerini inceleyin. Sepete ekleyin ve ödeme adımlarını tamamlayın.'],
 'pricing'=>['Paykwik fiyatları nasıl hesaplanır?','TL satış fiyatı, Euro paket tutarı, TCMB Euro döviz satış kuru ve mağazanın kâr oranı kullanılarak hesaplanır. Ödenecek tutarı sipariş öncesinde kontrol edin.'],
 'usage'=>['Paykwik kodu nasıl kullanılır?','Satın almadan önce kullanacağınız hizmetin Paykwik kabul ettiğini ve ilgili paket koşullarını doğrulayın. Teslim edilen kodu yalnızca güvenilir ve yetkili kullanım ekranında girin. Kodunuzu üçüncü kişilerle paylaşmayın.'],
 'faq'=>['Sıkça sorulan sorular (her satır: soru | cevap)','Paykwik fiyatları neden değişir? | Euro kuru veya mağazanın kâr oranı değiştiğinde TL fiyatı değişebilir.\nHangi Euro paketleri mevcut? | Satışa açık paketler ve fiyatları yukarıdaki listede gösterilir.\nPaykwik her sitede geçerli mi? | Hayır, kullanacağınız hizmetin kabul koşullarını önceden doğrulayın.\nKod teslimatı nasıl yapılır? | Teslimat yöntemi ürün detayında belirtilir.']
 ];
}
function paykwik_page_content(array $settings): array {
 $out=[];foreach(paykwik_content_fields() as $key=>$field)$out[$key]=(string)($settings['paykwik_page_'.$key]??$field[1]);return $out;
}
function paykwik_page_faq(string $raw): array {
 $out=[];foreach(preg_split('/\\R/',$raw) as $line){$parts=array_map('trim',explode('|',$line,2));if(count($parts)===2&&$parts[0]!==''&&$parts[1]!=='')$out[]=$parts;}return $out;
}
function paykwik_page_image(string $image): string {
 return str_starts_with($image,'https://')?$image:url($image);
}
