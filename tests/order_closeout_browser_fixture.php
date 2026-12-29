<?php

declare(strict_types=1);

use App\Services\EventOrderSettlement;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

require dirname(__DIR__).'/vendor/autoload.php';
$root=dirname(__DIR__).'/src/views';
$mode=$argv[1] ?? 'paid';
$provider=$argv[2] ?? 'stripe';
$order=(object)[
    'id'=>51,'event_date'=>'2026-12-31','start_time'=>'20:00:00','end_time'=>'01:30:00',
    'event_end_date'=>'2027-01-02','service_date'=>'2027-01-01',
    'address'=>'Art & Oak','invoice_billing_address'=>'','status_workflow'=>'INVOICE_PAID',
    'discount_value'=>50,'tax_percentage'=>7,'id_tip'=>null,
];
$payment=(object)['id'=>1,'amount'=>$mode==='partial' ? 100 : 1320.88,'payment_concept'=>'Order',
    'refunded_amount'=>0,'loyalty_discount_amount'=>0,'is_refunded'=>0];
$payments=[$payment];
if ($mode==='tipped') {
    $payments[]=(object)['id'=>14,'amount'=>85.50,'payment_concept'=>'Gratuity/Tip',
        'refunded_amount'=>0,'loyalty_discount_amount'=>0,'is_refunded'=>0,'receipt_pdf'=>'test.pdf'];
}
if ($mode==='unknown') $order->end_time='';
if ($mode==='edit') $order->invoice_billing_address='Billing Street';
if ($mode==='create') {
    $order->event_end_date='';
    $order->service_date='';
}
$time=new DateTimeImmutable($mode==='before' ? '2027-01-02 01:29:59' : '2027-01-02 01:30:00',
    new DateTimeZone('America/New_York'));
$state=EventOrderSettlement::evaluate($order,1284.47,$payments,0,0,$time);
$feedback=$state['paid'] ? ['csrf_token'=>'mock-only','submission_id'=>str_repeat('a',32)] : null;
$data=[
    'closeout'=>$state['paid'], 'feedback'=>$feedback, 'order'=>$order,
    'settlement'=>$state, 'show_tip_option'=>$state['eligible'] && $feedback!==null,
    'suggested_tips'=>array_map(static fn($v)=>['id'=>$v,'percentage'=>$v],EventOrderSettlement::PERCENTAGES),
    'tip_only'=>false, 'tip_csrf'=>'mock-tip', 'token'=>'fixture-token',
    'order_total'=>$state['base_cents']/100, 'currency_code'=>'USD',
    'rewards'=>['balance'=>in_array($mode,['guest','other-account'],true) ? null : ['available_points'=>100,'available_value'=>10,'pending_points'=>20],
        'signed_in'=>$mode!=='guest',
        'order_points'=>$mode==='pending' ? null : 20, 'order_value'=>$mode==='pending' ? null : 2,
        'available_at'=>'2027-01-05 12:00:00'],
    'activeProvider'=>(object)['provider_type'=>$provider,'currency'=>'USD'],
    'client_email'=>'client@example.test','payment_provider_name'=>ucfirst($provider),
    'stripe_publishable_key'=>'pk_fixture', 'square_environment'=>'sandbox', 'square_location_id'=>'fixture',
    'square_application_id'=>'fixture','paypal_client_id'=>'fixture','base_url'=>'https://orders.test',
    'vnv_event_details'=>true, 'isSubOrder'=>$mode==='suborder', 'admin'=>$mode==='admin',
    'archived'=>false,'page'=>1,'has_next'=>false, 'csrf_token'=>'mock-only','error'=>null,
    'messages'=>[(object)['id'=>14,'order_id'=>51,'order_archived'=>false,'event_date'=>'2026-12-31',
        'created_at'=>'2027-01-01 08:00:00','name'=>'Test client','body'=>"Thanks, team!\n<em>plain text</em>"]],
    'tips'=>[(object)['id_order'=>51,'event_date'=>'2026-12-31','tip_received_at'=>'2027-01-02','amount_cents'=>12345,'status'=>'Pending']],
    'pending'=>[(object)['id_order'=>51,'event_date'=>'2026-12-31','amount'=>'1234.47','paid_at'=>'2027-01-02','id_payment'=>14]],
];
$templates=[
    'templates/base.admin.twig'=>'{% block body %}{% endblock %}',
    'closeout'=>"{% include 'public/commerce/order-access/_closeout.twig' %}
        {% include 'public/commerce/order-access/_tip_form.twig' %}
        {% include 'public/commerce/order-access/_tip_scripts.twig' %}",
    'details'=>'<form>
        <input name="event_date" type="date" value="{{ order.event_date }}">
        <input name="address" value="{{ order.address }}">
        <input type="time" name="{{ create ? "hour_start" : "start_time" }}" value="{{ order.start_time }}">
        <input type="time" name="{{ create ? "hour_end" : "end_time" }}" value="{{ order.end_time }}">
        <input type="checkbox" name="is_gourmet_to_go">
        {% include "templates/components/orderEventDetails.twig" %}
        </form>',
];
$data['create']=$mode==='create';
$twig=new Environment(new ChainLoader([new ArrayLoader($templates),new FilesystemLoader($root)]),['strict_variables'=>true]);
$twig->addFunction(new TwigFunction('path',static fn($path,$params=[])=>'/'.$path.($params?'?'.http_build_query($params):'')));
$twig->addFunction(new TwigFunction('asset_for',static fn($uri)=>'/'.$uri));
$twig->addFunction(new TwigFunction('trans',static fn($key)=>str_replace('_',' ',substr($key,strlen('planner_hub.')))));
$view=match($mode) {
    'create','edit','suborder'=>'details',
    'staff','admin'=>'panel/shared/orders/feedback.twig',
    'personal'=>'panel/level4/planner-hub/team/payroll/tips/index.twig',
    'payroll'=>'panel/level1/planner-hub/management/payroll/pending-tips/index.twig',
    default=>'closeout',
};
echo $twig->render($view,$data);
