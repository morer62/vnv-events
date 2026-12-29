<?php

use App\Repositories\Connection;
use App\Services\LoginService;
use App\Services\VnvPayrollProof;
use App\Utils\LocationUtils;
use App\Utils\Router;
use App\Utils\SiteContext;
use App\Utils\TemplateResponse;

$router = new Router();

$router->get(function (): string {
    $user = LoginService::getSession();
    if (!$user || $user->getLevel() !== 4 || SiteContext::siteKey() !== SiteContext::DEFAULT_SITE_KEY) {
        LocationUtils::redirectInternal('panel/home');
    }
    header('Cache-Control: private, no-store');
    try {
        $db = new Connection();
        $owner = VnvPayrollProof::viewerOwner($user, $db);
        $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1, 'max_range'=>100000]]) ?: 1;
        $offset = ($page - 1) * 25;
        $db->query("SELECT p.paid_at, p.hours_count, p.proof_url, s.amount_cents, s.method
            FROM payroll_payments p LEFT JOIN vnv_payroll_settlements s ON s.payment_id=p.id
                AND s.owner_id=p.id_owner AND s.user_id=p.id_user AND s.status='paid'
            WHERE p.id_user=:actor AND p.id_owner=:owner
            ORDER BY p.paid_at DESC,p.id DESC LIMIT 26 OFFSET " . $offset);
        $db->bind(':actor', (int)$user->getId());
        $db->bind(':owner', $owner);
        $payments = $db->fetchAll();
        return TemplateResponse::render(__DIR__ . '/index.twig', [
            'payments'=>array_slice($payments, 0, 25), 'page'=>$page, 'has_next'=>count($payments) > 25,
            'proof_prefix'=>VnvPayrollProof::PREFIX, 'error'=>false,
        ]);
    } catch (DomainException $e) {
        http_response_code(403);
        return TemplateResponse::render(__DIR__ . '/index.twig', ['error'=>true]);
    } catch (Throwable $e) {
        error_log('Personal payroll lookup failed: ' . get_class($e));
        http_response_code(500);
        return TemplateResponse::render(__DIR__ . '/index.twig', ['error'=>true]);
    }
});

$router->run();
