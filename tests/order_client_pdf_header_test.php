<?php

declare(strict_types=1);

// In-memory fixtures: no live account, SQL, credentials, external resources or document upload.
namespace App\Repositories {
    final class OrdersRepository {
        public function getOne(array $criteria): object {
            return (object)['id'=>51,'id_owner'=>7,'id_client'=>6,'id_contract'=>2,
                'event_date'=>'2026-12-31','start_time'=>'20:00:00','event_end_date'=>'2027-01-02',
                'end_time'=>'01:30:00','service_date'=>'2027-01-01','address'=>'Palm & Oak',
                'invoice_billing_address'=>'Sample billing avenue','notes'=>'Guests: 25'];
        }
        public function getByIdWithoutOwnershipCheck(int $id): array { return (array)$this->getOne(['id'=>$id]); }
        public function calculateTotal(int $id): float { return 100.00; }
    }
    final class UserRepository {
        public function getOne(array $criteria, array $columns): object {
            if ($criteria['id']!==6 || $columns!==['name','lastname','email','phone']) {
                throw new \RuntimeException('Unexpected client or contact fields.');
            }
            return (object)['name'=>'Sample','lastname'=>'Client','email'=>'contact@example.test','phone'=>'5550100'];
        }
    }
    final class InstitutionProfileRepository {
        public function getByOwner(int $id): object {
            if ($id!==7) throw new \RuntimeException('Wrong business.');
            return (object)['name'=>'Test Company','email'=>'company@example.test'];
        }
    }
    final class OrdersContractRepository {
        public function getOneByIdAndOwner(int $id, int $owner): object {
            if ($id!==2 || $owner!==7) throw new \RuntimeException('Wrong contract.');
            return (object)['content'=>'<p>Service agreement example</p>'];
        }
    }
    final class OrdersAcceptanceContractTemplateRepository {
        public function getOrCreateByOwner(int $id): object { return (object)['content'=>'Accepted #ORDER_ID#']; }
    }
    final class OrdersServicesAssignedRepository {
        public function getAllBy(array $criteria): array {
            return [(object)['id_service'=>10,'quantity'=>1,'unit_price'=>100,'is_variable'=>'NO']];
        }
    }
    final class OrdersServiceRepository {
        public function getOne(array $criteria): object { return (object)['price'=>100,'name'=>'Test service']; }
    }
    final class OrdersPaymentsRepository {
        public function getAllBy(array $criteria): array { return []; }
    }
    final class OrdersSuborderRepository {
        public function getOne(array $criteria): ?object { return null; }
    }
    final class Connection {
        public function query(string $sql): void {}
        public function bind(string $param, mixed $value): void {}
        public function execute(): void {}
        public function fetchAll(): array { return []; }
    }
}
namespace App\Utils {
    final class FileUtils {
        public static string $data = '';
        public static function saveFileFromContent(string $data, string $dir, string $type): string {
            self::$data=$data;
            return 'test.pdf';
        }
    }
}
namespace {
    use App\Repositories\OrdersRepository;
    use App\Services\ContractPdfGenerator;
    use App\Services\InvoicePdfGenerator;
    use App\Services\OrderAcceptancePdfGenerator;
    use App\Services\OrderEventDetails;
    use App\Services\OrderInvoicePdfGenerator;
    use App\Services\OrderProposalPdfGenerator;
    use App\Services\PaymentReceiptPdfGenerator;
    use App\Services\TipReceiptPdfGenerator;
    use App\Utils\FileUtils;

    require dirname(__DIR__).'/vendor/autoload.php';
    $_SERVER['REMOTE_ADDR']='127.0.0.1';
    $_POST['typed_initials']='SC';
    $check = static function (bool $ok, string $message): void {
        if (!$ok) throw new RuntimeException($message);
    };
    $order=(new OrdersRepository())->getOne(['id'=>51]);
    $header=OrderEventDetails::pdfHeader($order,(object)['name'=>'<Client>']);
    foreach (['Dec 31, 2026','Jan 2, 2027','Jan 1, 2027','Palm &amp; Oak','&lt;Client&gt;','Sample billing avenue'] as $value) {
        $check(str_contains($header,$value),'Missing header value: '.$value);
    }
    $legacy=clone $order;
    unset($legacy->invoice_billing_address,$legacy->event_end_date);
    $legacy->billing_address='Previous billing address';
    $check(str_contains(OrderEventDetails::pdfHeader($legacy,(object)[]),'Previous billing address'),'Legacy billing address.');
    unset($legacy->billing_address);
    $check(substr_count(OrderEventDetails::pdfHeader($legacy,(object)[]),'Palm &amp; Oak')===2,'Venue fallback.');

    $invoice=(object)['id_owner'=>7,'id_order'=>51,'status'=>'PAID','invoice_number'=>'Fixture-51',
        'billing_name'=>'Billing client','billing_email'=>'billing@example.test','billing_phone'=>'5550101',
        'billing_address'=>'Invoice snapshot avenue','internal_reference'=>'Reference','invoice_notes'=>''];
    $data=['invoice'=>$invoice,'order'=>$order,'company'=>['company_name'=>'Test Company'],'lines'=>[],'payments'=>[],
        'totals'=>['tax_rate'=>null,'subtotal'=>100,'discount'=>0,'tax'=>0,'total'=>100,'net_paid'=>100,'balance'=>0]];
    $documents=[];
    $documents['Invoice']=InvoicePdfGenerator::render($data,1);
    $invoice->id_owner=8;
    try {
        InvoicePdfGenerator::render($data,1);
        throw new RuntimeException('Wrong owner was accepted.');
    } catch (DomainException) {}
    $signed=ContractPdfGenerator::generateAndSave(51);
    $check(hash('sha256',FileUtils::$data)===$signed['hash'],'Contract hash.');
    $documents['Contract']=FileUtils::$data;
    OrderInvoicePdfGenerator::generateAndSave(51);
    $documents['Order summary']=FileUtils::$data;
    PaymentReceiptPdfGenerator::generateAndSave(51,null,40.00,'Test','Deposit');
    $documents['Payment']=FileUtils::$data;
    TipReceiptPdfGenerator::generateAndSave(51,5.00,'Test');
    $documents['Tip']=FileUtils::$data;
    $signed=OrderAcceptancePdfGenerator::generateAndSave(51);
    $check(hash('sha256',FileUtils::$data)===$signed['hash'],'Acceptance hash.');
    $documents['Acceptance']=FileUtils::$data;
    $signed=(new OrderProposalPdfGenerator())->generateAndSave((object)['id_owner'=>7,'id_order'=>51],
        (object)['content_html'=>'<p>Menu example</p>'],'typed','SC',null);
    $check(hash('sha256',FileUtils::$data)===$signed['hash'],'Proposal hash.');
    $documents['Proposal']=FileUtils::$data;

    foreach ($documents as $name=>$bytes) {
        $check(str_starts_with($bytes,'%PDF-'),$name.' is not a PDF.');
        $check(preg_match_all('/\/Type\s*\/Page\b/', $bytes)===($name==='Payment'?2:1),$name.' page count.');
        if ($name==='Proposal') continue; // DejaVu Sans uses embedded glyph indexes.
        preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s',$bytes,$matches);
        $text=implode('',array_map(static fn($stream)=>@gzuncompress($stream) ?: $stream,$matches[1]));
        foreach (['Event starts','Event ends','Service date','Billing address','Palm & Oak'] as $label) {
            $check(str_contains($text,$label),$name.' missing '.$label);
        }
        $check(str_contains($text,$name==='Invoice' ? 'Invoice snapshot avenue' : 'Sample billing avenue'),$name.' billing address.');
        if ($name==='Invoice') {
            $check(!str_contains($text,'Sample billing avenue') && str_contains($text,'Billing client'),'Invoice snapshot should override the order.');
            $check(str_contains($text,'PAID IN FULL') && str_contains($text,'$100.00'),'Invoice total and paid stamp.');
        } elseif ($name==='Payment') {
            $check(substr_count($text,'Order VNV-34151')===2 && !str_contains($text,'#0001300'),'Actual order number on both pages.');
            $check(str_contains($text,'$40.00') && str_contains($text,'Deposit'),'Receipt amount and concept.');
        } elseif ($name==='Tip') {
            $check(str_contains($text,'$5.00') && str_contains($text,'TIP AMOUNT'),'Tip amount and label.');
        } elseif ($name==='Acceptance') {
            $check(stripos($text,'Electronic Signature')!==false,'Acceptance signature label.');
        }
    }
    echo "Seven customer PDFs rendered with isolated fixtures.\n";
}
