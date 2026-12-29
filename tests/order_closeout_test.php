<?php

declare(strict_types=1);

use App\Services\EventOrderSettlement as Settlement;
use App\Services\OrderAccessLink;
use App\Services\OrderEventDetails;

require dirname(__DIR__).'/vendor/autoload.php';
$_ENV = ['SITE_KEY'=>'vnvevents', 'VNV_EVENTS_OWNER_ID'=>'2', 'VNV_SECRET_KEY'=>bin2hex(random_bytes(32))];
$count = 0;
$check = static function (bool $ok, string $message) use (&$count): void {
    if (!$ok) throw new RuntimeException($message);
    $count++;
};
$deny = static function (callable $call) use ($check): void {
    try { $call(); } catch (DomainException|InvalidArgumentException) { $check(true,'Rejected'); return; }
    throw new RuntimeException('Expected a rejection.');
};
$order = (object)['id'=>22,'id_owner'=>2,'id_client'=>91,'status_workflow'=>'INVOICE_PAID',
    'event_date'=>'2026-12-31','start_time'=>'19:30:00','end_time'=>'01:00:00','discount_value'=>100,
    'tax_percentage'=>10,'address'=>'The venue','billing_address'=>'Card holder address'];
$pay = static fn(float $amount, float $credit = 0, string $concept = 'Payment'): object =>
    (object)['payment_concept'=>$concept,'amount'=>$amount,'is_refunded'=>0,'refunded_amount'=>0,'loyalty_discount_amount'=>$credit];
$paid = [$pay(500), $pay(450,40)];
$time = static fn(string $s) => new DateTimeImmutable($s,new DateTimeZone('America/New_York'));
$early = Settlement::evaluate($order,1000,$paid,0,0,$time('2027-01-01 00:59'));
$check($early['paid'] && !$early['eligible'],'No tip while event is still running.');
$end = Settlement::evaluate($order,1000,$paid,0,0,$time('2027-01-01 01:00'));
$check($end['eligible'] && $end['base_cents']===90000,'Tip uses amount after discount and before tax.');
foreach ([10,15,20] as $percent) {
    $check(Settlement::tipCents($end,['tip_type'=>'percentage','tip_percentage'=>(string)$percent,
        'tip_amount'=>(string)(9*$percent)])===900*$percent,'Percentage');
}
$check(Settlement::tipCents($end,['tip_type'=>'custom','tip_amount'=>'1250.50'])===125050,'Custom');
$deny(fn()=>Settlement::tipCents($early,['tip_amount'=>'50']));
$deny(fn()=>Settlement::tipCents($end,['tip_type'=>'percentage','tip_percentage'=>'15','tip_amount'=>'105']));
foreach (['-1','0','1,001.50','0.001','1e3','2.00 USD','10000000'] as $bad) $deny(fn()=>Settlement::tipCents($end,['tip_amount'=>$bad]));
$check(!Settlement::evaluate($order,1000,[$pay(500),$pay(600,0,'Gratuity/Tip')],0)['paid'],'Tip cannot settle a balance.');
$check(Settlement::evaluate($order,1000,[$pay(500)],490)['paid'],'Advances count toward payment.');
$check(!Settlement::evaluate($order,1000,[...$paid,$pay(200,0,'💝 Tip Receipt')],0)['eligible'],'Prevent a second tip.');
$paid[1]->refunded_amount=1;
$check(!Settlement::evaluate($order,1000,$paid,0)['paid'],'Partial refund.');
$check(OrderEventDetails::end($order)->format('Y-m-d H:i')==='2027-01-01 01:00','Midnight');
$order->event_end_date='2027-01-02';
$check(OrderEventDetails::end($order)->format('Y-m-d H:i')==='2027-01-02 01:00','Multi-day');
$check(OrderEventDetails::end((object)['event_date'=>'2026-11-21'])===null,'Missing time');
$check(OrderEventDetails::billingAddress($order)==='Card holder address','Legacy billing');
$fields = OrderEventDetails::fromForm([],'2026-12-31','19:30','01:00');
$check($fields['event_end_date']==='2027-01-01' && $fields['service_date']==='2026-12-31','Defaults');
$check(OrderEventDetails::billingAddress((object)($fields+(array)$order))==='The venue','Same address wins over card');
$fields=OrderEventDetails::fromForm(['different_billing_address'=>'1','invoice_billing_address'=>'  Accounts Office  '],
    '2026-12-31','19:30','01:00');
$check(OrderEventDetails::billingAddress((object)($fields+(array)$order))==='Accounts Office','Separate address');
$deny(fn()=>OrderEventDetails::fromForm(['different_billing_address'=>'1'],'2026-12-31','19:30','01:00'));
$deny(fn()=>OrderEventDetails::fromForm(['event_end_date'=>'2026-12-31'],'2026-12-31','19:30','01:00'));
$now=$time('2026-06-01')->getTimestamp();
$expires=OrderAccessLink::expires($order->event_date,$now);
$check($expires > $time('2027-03-29')->getTimestamp(),'Long lead time and after event.');
$claims=['order_id'=>'22','user_id'=>91,'exp'=>$expires];
$token=base64_encode(json_encode($claims+['hash'=>hash_hmac('sha256',json_encode($claims),$_ENV['VNV_SECRET_KEY'])]));
$check(OrderAccessLink::belongsTo($order,OrderAccessLink::verify($token,$now)),'Legacy numeric string');
$deny(fn()=>OrderAccessLink::verify($token,$expires+1));
$deny(fn()=>OrderAccessLink::verify(base64_encode(json_encode($claims+['hash'=>str_repeat('a',64)])),$now));
$check(!OrderAccessLink::belongsTo((object)['id'=>22,'id_client'=>92],OrderAccessLink::verify($token,$now)),'Different customer');
echo "PASS: $count order closeout checks.\n";
