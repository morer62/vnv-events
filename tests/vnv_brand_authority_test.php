<?php

declare(strict_types=1);

foreach (['VnvBrandAuthority','PublicSeoService','PublicEventRequestReceipt','CateringLandingProductService'] as $class) {
    require dirname(__DIR__) . '/src/Services/' . $class . '.php';
}
use App\Services\VnvBrandAuthority as Vnv;
use App\Services\PublicSeoService as Seo;
use App\Services\PublicEventRequestReceipt as Receipt;

function check(bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
    echo "PASS $message\n";
}

$seo = Vnv::seo();
$faqs = Vnv::questions();
$graph = Seo::commitmentSchema($seo,$faqs)['@graph'];
$nodes = array_column($graph, null, '@type');
check(count($graph)===8 && $nodes['AboutPage']['url']===$seo['canonical'],'Single organization, website and canonical AboutPage graph');
check(array_column($nodes['LocalBusiness']['founder'],'name')===array_values(Vnv::FOUNDERS),'Both founders share stable IDs');
check($nodes['LocalBusiness']['foundingDate']==='2021' && $nodes['ImageObject']['url']===$seo['og_image'],'Organization year and authentic source image');
foreach ($faqs as $i=>$faq) {
    $question = $nodes['FAQPage']['mainEntity'][$i];
    check($question['name']===$faq['question'] && $question['acceptedAnswer']['text']===$faq['answer'],'FAQ schema matches visible item '.($i+1));
}
foreach (['/login/','/checkout','/order-access','/panel/home','/terms_and_conditions/','/our-commitment/'] as $path) check(!Vnv::showServiceNote($path),'No service note on '.$path);
foreach (['/event-planners/','/pasta-station-catering-south-florida/','/locations/miami','/event-staffing/'] as $path) check(Vnv::showServiceNote($path),'Service note on '.$path);
foreach ([false,true] as $full) {
    $body=Vnv::llms($full);
    check(str_starts_with($body,"# VNV Events\n\n> ") && str_contains($body,'https://vnvevents.com/our-commitment/'),'Public discovery has valid structure and a commitment link');
    check(!preg_match('~https://vnvevents\.com/(panel|checkout|storage/private|api)/~',$body) && !preg_match('/\$\d/',$body),'Discovery contains no private paths or copied prices');
}
$session=[];
check(Receipt::take($session,'42',1)===null && Receipt::issue($session,0,'fake',1)===null,'Direct or unsuccessful confirmation does not issue a lead');
$issued=Receipt::issue($session,42,'our_commitment',1);
$other=[];
check(Receipt::take($other,$issued,2)===null,'Receipt does not transfer to a different session');
check(Receipt::take($session,$issued,2)===['event_id'=>'event-request-42','form_name'=>'public_event_request','form_source'=>'our_commitment'],'Saved request emits one identifier without personal data');
check(Receipt::take($session,$issued,3)===null,'Reload or replay cannot emit a second conversion');
$expired=Receipt::issue($session,48,'public_event_request',4);
check(Receipt::take($session,$expired,904)===null,'Receipt has a bounded lifetime');
