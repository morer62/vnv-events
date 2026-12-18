<?php

declare(strict_types=1);

use App\Services\PublicSeoService as Seo;
use App\Services\VnvBrandAuthority as Vnv;

$root = dirname(__DIR__);
$loader = require getenv('VNV_QA_AUTOLOAD') ?: $root . '/vendor/autoload.php';
$loader->addPsr4('App\\',$root . '/src',true);
require_once $root . '/src/Services/VnvBrandAuthority.php';
require_once $root . '/src/Services/PublicSeoService.php';
require_once $root . '/src/Services/CauseOnCueIntake.php';
$twig = new Twig\Environment(new Twig\Loader\FilesystemLoader($root . '/src/views'));
foreach (['path','asset_for'] as $fn) {
    $twig->addFunction(new Twig\TwigFunction($fn,static fn(string $uri = '',array $query = []): string => '/'.ltrim($uri,'/').($query?'?'.http_build_query($query):'')));
}
foreach (['csrf_token','get_csrf','trans'] as $fn) $twig->addFunction(new Twig\TwigFunction($fn,static fn(): string => 'qa-fixture'));
$twig->addFilter(new Twig\TwigFilter('json_decode', static fn($value) => json_decode((string)$value,true)));
$seo=Vnv::seo();
$faqs=Vnv::questions();
$data=['seo'=>$seo,'schemaJson'=>Seo::commitmentSchema($seo,$faqs),'pillars'=>Vnv::pillars(),'cases'=>Vnv::cases(),'faqs'=>$faqs,
    'commitment_image'=>Vnv::IMAGE,'commitment_image_alt'=>Vnv::IMAGE_ALT,'commitment_slogan'=>Vnv::SLOGAN,'founding_year'=>Vnv::FOUNDING_YEAR,
    'founders'=>Vnv::founderProfiles(),
    'vnv_commitment_footer_link'=>true,'skip_public_google_maps'=>true,'skip_public_stripe'=>true];
if (($argv[1] ?? '')==='home') {
    $data['businessDescription']=Seo::BUSINESS_DESCRIPTION;
    $data['seo']=['title'=>'South Florida Event Production & Catering | VNV Events','canonical'=>'https://vnvevents.com/'];
    $data['schemaJson']=Seo::homepageSchema($data['seo']);
    echo $twig->render('public/app/planner-hub/index.twig',$data);
} else {
    echo $twig->render('public/pages/our-commitment/index.twig',$data);
}
