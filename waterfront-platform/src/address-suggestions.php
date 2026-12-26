<?php
declare(strict_types=1);

use App\Services\WaterfrontInterestLocation;

header('Content-Type: application/json; charset=UTF-8');
try {
    if ($_SERVER['REQUEST_METHOD']!=='POST') throw new ClubError('Method not allowed.',405);
    $viewer = clubAccess($club,$token);
    if (!hash_equals($_SESSION['csrf'],inputText($_POST,'csrf')) || empty($viewer['verified_at'])
        || !in_array($viewer['status'],['pending','active'],true)) {
        throw new ClubError('Refresh the page and try again.',403);
    }
    $club->rate('address-suggestions',$viewer['id'],65,300);
    $counties = $club->serviceArea()->enabled();
    session_write_close();

    $key = setting('GOOGLE_MAPS_API_KEY',setting('GOOGLE_KEY'));
    if ($key==='' && setting('WATERFRONT_ENV')==='production') {
        // Read the Maps setting independently of the portal's database and session.
        $config = Dotenv\Dotenv::createArrayBacked(dirname(__DIR__,2))->safeLoad();
        $key = trim($config['GOOGLE_MAPS_API_KEY'] ?? $config['GOOGLE_KEY'] ?? '');
    }
    require_once dirname(__DIR__,2).'/src/Services/WaterfrontInterestLocation.php';
    $suggestions = WaterfrontInterestLocation::suggestAddress(inputText($_POST,'location'),$counties,$key);
    echo json_encode(['suggestions'=>$suggestions],JSON_THROW_ON_ERROR);
} catch (ClubError $e) {
    http_response_code($e->status);
    echo json_encode(['error'=>$e->getMessage()]);
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode(['error'=>'Address suggestions are temporarily unavailable.']);
}
