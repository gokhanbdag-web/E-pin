<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/app/paykwik.php';
$cases = [
 [10.0,55.0,20.0,660.0],
 [10.0,68.002,0.0,680.0],
 [10.0,68.05,0.0,681.0],
 [20.0,55.0,20.0,1320.0],
 [50.0,55.3446,20.0,3321.0],
 [100.0,55.3446,0.0,5534.0],
];
foreach ($cases as [$eur,$rate,$margin,$expected]) {
 $actual=paykwik_calculate_price($eur,$rate,$margin);
 if (abs($actual-$expected)>0.001) throw new RuntimeException('Paykwik pricing calculation mismatch.');
}
foreach ([[0,55,20], [10,0,20], [10,55,-1], [10,55,501], [NAN,55,20]] as $bad) {
 $rejected=false; try { paykwik_calculate_price((float)$bad[0],(float)$bad[1],(float)$bad[2]); } catch (InvalidArgumentException) { $rejected=true; }
 if (!$rejected) throw new RuntimeException('Invalid Paykwik pricing input was accepted.');
}
$source=file_get_contents(dirname(__DIR__).'/database/migrations/013_paykwik_pricing.sql');
foreach (['paykwik_eur_amount','paykwik_margin_percent','paykwik_exchange_rates','SELECT 1000.00,7','55.3446'] as $needle) if (!str_contains($source,$needle)) throw new RuntimeException('Paykwik migration contract missing '.$needle);
echo "Paykwik pricing contract checks passed.\n";

foreach ([[55.2,false],[55.5,false],[54.9,false],[55.9999,false],[54.0001,false],[56.0,true],[54.0,true],[56.2,true],[53.8,true]] as [$rate,$expected]) {
 if (paykwik_rate_threshold_reached(55.0,$rate)!==$expected) throw new RuntimeException('Paykwik reference threshold mismatch.');
}
if (!paykwik_rate_threshold_reached(55.2432,56.2432)) throw new RuntimeException('Exact decimal threshold must trigger.');
