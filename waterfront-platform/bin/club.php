<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit;
require dirname(__DIR__) . '/src/bootstrap.php';
try {
    $db = connectClub();
    $command = $argv[1] ?? '';
    switch ($command) {
        case 'renew-memberships':
            $club = new Club($db,sendClubLink(...));
            $result = $club->subscriptions()->runDue();
            $result['errors'] += $club->ticketSales()->releaseExpired();
            echo json_encode($result,JSON_THROW_ON_ERROR).PHP_EOL;
            exit($result['errors'] ? 1 : 0);
        case 'migrate-billing':
            MembershipBilling::install($db);
            echo "Waterfront membership pricing available.\n";
            break;
        case 'migrate-sponsor-descriptions':
            Sponsors::install($db);
            echo "Waterfront sponsor descriptions available.\n";
            break;
        case 'migrate-tickets':
        case 'migrate-community':
        case 'migrate-chat':
        case 'migrate-experience-reports':
        case 'migrate-photo-posts':
        case 'migrate-host-guests':
        case 'migrate-sponsor-portfolio':
        case 'migrate-subscriptions':
        case 'migrate-annual-sandbox':
        case 'migrate':
            $sql = file_get_contents(dirname(__DIR__) . '/database/schema.sql');
            // Remove whole-line comments before splitting: a comment may contain a semicolon.
            $sql = preg_replace('/^[ \t]*--[^\r\n]*\r?$/m', '', $sql);
            foreach (explode(';', $sql) as $i => $statement) {
                if (!trim($statement)) continue;
                if ($command==='migrate-chat' && !preg_match('/^\s*CREATE TABLE IF NOT EXISTS club_direct_message_experiences\s*\(/',$statement)) continue;
                if ($command==='migrate-experience-reports' && !preg_match('/^\s*CREATE TABLE IF NOT EXISTS club_experience_reports\s*\(/',$statement)) continue;
                if ($command==='migrate-tickets' && !preg_match('/^\s*CREATE TABLE IF NOT EXISTS club_(ticket_categories|ticket_sales|event_messages)\s*\(/',$statement)) continue;
                if ($command==='migrate-subscriptions' && !preg_match('/^\s*CREATE TABLE IF NOT EXISTS club_(membership_subscriptions|membership_renewal_attempts|client_saved_payment_methods)\s*\(/',$statement)) continue;
                if ($command==='migrate-annual-sandbox' && !preg_match('/^\s*CREATE TABLE IF NOT EXISTS club_membership_sandbox_(checkouts|payments)\s*\(/',$statement)) continue;
                if ($command==='migrate-sponsor-portfolio' && !preg_match('/^\s*CREATE TABLE IF NOT EXISTS club_sponsor_(details|services)\s*\(/',$statement)) continue;
                if ($command==='migrate-host-guests' && !preg_match('/^\s*CREATE TABLE IF NOT EXISTS club_host_(guests|contacts)\s*\(/',$statement)) continue;
                if ($command==='migrate-photo-posts' && !preg_match('/^\s*CREATE TABLE IF NOT EXISTS club_(photo_posts|profile_links)\s*\(/',$statement)) continue;
                if ($command==='migrate-community' && !preg_match('/^\s*CREATE TABLE IF NOT EXISTS club_(community_locations|sponsor_publications|sponsor_follows)\s*\(/',$statement)) continue;
                $mysql = $db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql';
                $db->exec($statement . ($mysql ? ' ENGINE=InnoDB DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci' : ''));
            }
            if ($command==='migrate-subscriptions') {
                MembershipSubscriptions::install($db);
                echo "Waterfront renewals available.\n";
                break;
            }
            if ($command==='migrate-tickets') { echo "Waterfront ticket tables available.\n"; break; }
            if ($command==='migrate-annual-sandbox') { echo "Waterfront Sandbox payment tables available.\n"; break; }
            if ($command==='migrate-sponsor-portfolio') { echo "Waterfront sponsor portfolio tables available.\n"; break; }
            if ($command==='migrate-host-guests') { echo "Waterfront organizer guest tables available.\n"; break; }
            if ($command==='migrate-photo-posts') { echo "Waterfront profile posts available.\n"; break; }
            if ($command==='migrate-chat') { echo "Waterfront experience references available.\n"; break; }
            if ($command==='migrate-experience-reports') { echo "Waterfront experience reports available.\n"; break; }
            if ($command==='migrate-community') { echo "Waterfront community tables available.\n"; break; }
            WaterfrontIdentityRepository::install($db);
            Sponsors::install($db);
            MembershipBilling::install($db);
            MembershipSubscriptions::install($db);
            Crm::install($db);
            ServiceArea::install($db);
            echo "Waterfront schema available.\n";
            break;
        case 'grant':
            $role = $argv[2] ?? '';
            $email = $argv[3] ?? '';
            if (!in_array($role, ['admin','staff'], true) || !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Usage: club.php grant admin|staff verified-email');
            $stmt = $db->prepare('UPDATE club_users SET role=?,status=? WHERE email=? AND verified_at IS NOT NULL');
            $stmt->execute([$role, 'active', strtolower($email)]);
            if (!$stmt->rowCount()) throw new RuntimeException('No verified Waterfront user was updated.');
            echo "Waterfront role set.\n";
            break;
        case 'invite-admin':
            if (count($argv) !== 4) throw new InvalidArgumentException('Usage: club.php invite-admin business-email "Operator name"');
            (new Club($db, sendClubLink(...)))->inviteAdmin($argv[2], $argv[3]);
            echo "Waterfront administrator invitation sent.\n";
            break;
        case 'test-email':
            if (count($argv) !== 3) throw new InvalidArgumentException('Usage: club.php test-email recipient@example.org');
            sendClubTestEmail($argv[2]);
            echo "Waterfront SMTP accepted the test message.\n";
            break;
        case 'assign':
            $stmt = $db->prepare("INSERT INTO club_staff_assignments (user_id,experience_id) SELECT id,? FROM club_users WHERE email=? AND role='staff' AND status='active'");
            $stmt->execute([$argv[2] ?? '', strtolower($argv[3] ?? '')]);
            if (!$stmt->rowCount()) throw new RuntimeException('No active staff account was assigned.');
            echo "Waterfront event assignment set.\n";
            break;
        case 'purge-expired':
            foreach (['club_limits', 'club_tokens'] as $table) {
                $stmt = $db->prepare('DELETE FROM ' . $table . ' WHERE expires_at<=?');
                $stmt->execute([time()]);
            }
            echo "Expired Waterfront tokens and rate records removed.\n";
            break;
        default: throw new InvalidArgumentException('Available commands: migrate, migrate-billing, migrate-subscriptions, renew-memberships, migrate-sponsor-descriptions, migrate-sponsor-portfolio, migrate-host-guests, migrate-photo-posts, migrate-community, migrate-experience-reports, grant, invite-admin, test-email, assign, purge-expired.');
    }
} catch (Throwable $e) {
    fwrite(STDERR, ($e instanceof PDOException ? 'Waterfront database operation failed.' : $e->getMessage()) . PHP_EOL);
    exit(1);
}
