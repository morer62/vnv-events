<?php
declare(strict_types=1);

use Dompdf\Dompdf;
use Dompdf\Options;

/** Membership agreement snapshots follow VNV's offer -> sign -> PDF pattern. */
final class MembershipOffers
{
    public function __construct(private readonly PDO $db, private readonly Club $club) {}

    private function enabled(): void
    {
        if (!MembershipRequests::enabled()) throw new ClubError('Membership offers are not open yet.', 404);
    }

    private function query(string $sql, array $args = []): PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($args);
        return $stmt;
    }

    private static function text(string $value, int $max, string $label): string
    {
        $value = trim(str_replace("\r\n", "\n", $value));
        if ($value === '' || strlen($value) > $max || str_contains($value, "\0")) {
            throw new ClubError('Enter ' . $label . ' (up to ' . $max . ' characters).');
        }
        return $value;
    }

    private static function cents(string $amount): int
    {
        $amount = trim($amount);
        if (!preg_match('/\A([0-9]{1,6})(?:\.([0-9]{1,2}))?\z/', $amount, $match)) {
            throw new ClubError('Enter a USD amount with up to two decimal places.');
        }
        $cents = (int)$match[1] * 100 + (int)str_pad($match[2] ?? '', 2, '0');
        if ($cents < 1) throw new ClubError('The membership amount must be greater than zero.');
        return $cents;
    }

    public function saveDraft(array $operator, string $requestId, string $concept, string $amount, string $agreement, string $program = 'member'): string
    {
        $this->enabled();
        $this->club->staffOnly($operator);
        $concept = self::text($concept, 160, 'a membership concept');
        $agreement = self::text($agreement, 20000, 'the approved agreement text');
        $cents = self::cents($amount);
        if (!in_array($program, ['member','sponsor'], true)) throw new ClubError('Choose a valid membership program.');
        $this->db->beginTransaction();
        try {
            $this->query('UPDATE club_membership_requests SET state=state WHERE id=?', [$requestId]);
            $request = $this->query("SELECT r.id,r.user_id,r.state,u.role,u.status,u.verified_at
                FROM club_membership_requests r JOIN club_users u ON u.id=r.user_id WHERE r.id=?", [$requestId])->fetch();
            if (!$request || $request['state'] !== 'offer_pending' || $request['role'] !== 'member' || !$request['verified_at']
                || !in_array($request['status'], ['pending','active'], true)) {
                throw new ClubError('This reviewed membership request is not available.', 409);
            }
            if ($program === 'sponsor' && $this->query("SELECT state FROM club_sponsor_profiles WHERE user_id=?", [$request['user_id']])->fetchColumn() !== 'approved') {
                throw new ClubError('Approve the sponsor profile before preparing a sponsor agreement.', 409);
            }
            $old = $this->query('SELECT id,state FROM club_membership_offers WHERE request_id=?', [$requestId])->fetch();
            if ($old && $old['state'] !== 'draft') throw new ClubError('An issued agreement cannot be edited.', 409);
            $id = $old['id'] ?? Club::issueId();
            if ($old) {
                $this->query('UPDATE club_membership_offers SET concept=?,amount_cents=?,agreement_text=? WHERE id=? AND state=?',
                    [$concept,$cents,$agreement,$id,'draft']);
            } else {
                $this->query("INSERT INTO club_membership_offers
                    (id,request_id,user_id,concept,amount_cents,agreement_text,state,created_by,created_at)
                    VALUES (?,?,?,?,?,?,'draft',?,?)",
                    [$id,$requestId,$request['user_id'],$concept,$cents,$agreement,$operator['id'],time()]);
            }
            if ($old) $this->query('DELETE FROM club_membership_offer_programs WHERE offer_id=?', [$id]);
            $this->query('INSERT INTO club_membership_offer_programs (offer_id,program) VALUES (?,?)', [$id,$program]);
            $this->club->audit($operator['id'], 'membership_agreement_draft_saved', $id);
            $this->db->commit();
            return $id;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function issue(array $operator, string $requestId): void
    {
        $this->enabled();
        $this->club->staffOnly($operator);
        $this->db->beginTransaction();
        try {
            $this->query('UPDATE club_membership_offers SET state=state WHERE request_id=?', [$requestId]);
            $offer = $this->query("SELECT o.id,o.state,r.state AS request_state,u.status
                FROM club_membership_offers o JOIN club_membership_requests r ON r.id=o.request_id
                JOIN club_users u ON u.id=o.user_id WHERE o.request_id=?", [$requestId])->fetch();
            if (!$offer || $offer['state'] !== 'draft' || $offer['request_state'] !== 'offer_pending' || $offer['status'] === 'suspended') {
                throw new ClubError('This agreement draft cannot be issued.', 409);
            }
            $this->query("UPDATE club_membership_offers SET state='offered',offered_at=? WHERE id=? AND state='draft'", [time(),$offer['id']]);
            $this->club->audit($operator['id'], 'membership_agreement_issued', $offer['id']);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function forRequest(array $operator, string $requestId): ?array
    {
        $this->enabled();
        $this->club->staffOnly($operator);
        return $this->query('SELECT o.id,o.request_id,o.user_id,o.concept,o.amount_cents,o.agreement_text,o.state,o.created_at,o.offered_at,o.signed_at,o.pdf_sha256,
            (SELECT MAX(previous.ends_at) FROM club_membership_terms previous WHERE previous.user_id=o.user_id) AS current_expiry,
            COALESCE(program.program,\'member\') AS program,t.paid_at,t.starts_at,t.ends_at,g.grant_type,c.checkout_url,v.verified_at FROM club_membership_offers o LEFT JOIN club_membership_terms t ON t.offer_id=o.id
            LEFT JOIN club_membership_offer_programs program ON program.offer_id=o.id
            LEFT JOIN club_manual_membership_grants g ON g.offer_id=o.id
            LEFT JOIN club_membership_checkouts c ON c.offer_id=o.id
            LEFT JOIN club_membership_verified_payments v ON v.offer_id=o.id WHERE o.request_id=?', [$requestId])->fetch() ?: null;
    }

    public function forMember(array $member): array
    {
        $this->enabled();
        if (($member['role'] ?? '') !== 'member') throw new ClubError('Member access is required.',403);
        $offers = $this->query("SELECT o.id,o.request_id,o.concept,o.amount_cents,o.agreement_text,o.state,o.offered_at,o.signed_at,o.pdf_sha256,
            COALESCE(program.program,'member') AS program,t.paid_at,t.starts_at,t.ends_at,g.grant_type,c.checkout_url,v.verified_at FROM club_membership_offers o LEFT JOIN club_membership_terms t ON t.offer_id=o.id
            LEFT JOIN club_membership_offer_programs program ON program.offer_id=o.id
            LEFT JOIN club_manual_membership_grants g ON g.offer_id=o.id
            LEFT JOIN club_membership_checkouts c ON c.offer_id=o.id
            LEFT JOIN club_membership_verified_payments v ON v.offer_id=o.id
            WHERE o.user_id=? AND o.state IN ('offered','signed') ORDER BY o.created_at DESC LIMIT 10", [$member['id']])->fetchAll();
        if (!$this->club->membershipCheckoutReady() || ($member['status'] ?? '') === 'suspended') {
            foreach ($offers as &$offer) $offer['checkout_url'] = null;
            unset($offer);
        }
        foreach ($offers as &$offer) if ($offer['verified_at']) $offer['checkout_url'] = null;
        unset($offer);
        return $offers;
    }

    /** Only typed names and verified raster images may enter the PDF renderer. */
    private static function signatureImage(?string $bytes): ?string
    {
        if ($bytes === null) return null;
        if (strlen($bytes) > 1024 * 1024) throw new ClubError('Choose a signature image smaller than 1 MB.',413);
        $info = @getimagesizefromstring($bytes);
        if (!$info || !in_array($info['mime'] ?? '', ['image/png','image/jpeg'], true)
            || $info[0] < 1 || $info[1] < 1 || $info[0] > 2000 || $info[1] > 1000) {
            throw new ClubError('Choose a PNG or JPEG signature image.');
        }
        $source = @imagecreatefromstring($bytes);
        if (!$source) throw new ClubError('The signature image could not be read.');
        $width = min(600, $info[0]);
        $height = max(1, (int)round($info[1] * $width / $info[0]));
        $clean = imagecreatetruecolor($width,$height);
        imagealphablending($clean,false);
        imagesavealpha($clean,true);
        imagefill($clean,0,0,imagecolorallocatealpha($clean,255,255,255,127));
        imagecopyresampled($clean,$source,0,0,0,0,$width,$height,$info[0],$info[1]);
        ob_start();
        imagepng($clean);
        $png = (string)ob_get_clean();
        imagedestroy($clean);
        imagedestroy($source);
        return 'data:image/png;base64,' . base64_encode($png);
    }

    private static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private static function pdf(array $offer, string $name, int $signedAt, string $ip, ?string $image): string
    {
        if (!class_exists(Dompdf::class)) throw new RuntimeException('PDF rendering is not installed.');
        $body = nl2br(self::escape($offer['agreement_text']), false);
        $signature = $image === null
            ? '<div class="typed">' . self::escape($name) . '</div>'
            : '<img src="' . $image . '" alt="Signature" class="signature">';
        $date = (new DateTimeImmutable('@'.$signedAt))->setTimezone(new DateTimeZone('America/New_York'))->format('F j, Y g:i A T');
        $html = '<!doctype html><html><head><meta charset="utf-8"><style>
            @page{margin:48px}body{font-family:DejaVu Sans,sans-serif;color:#17333b;font-size:11px;line-height:1.5}
            h1{font-family:DejaVu Serif,serif;font-size:22px;font-weight:normal}h2{font-size:12px;margin-top:24px}
            .rule{border-top:3px solid #bd9654;margin:18px 0}.agreement{white-space:normal;margin-top:24px}
            .typed{font-family:DejaVu Serif,serif;font-size:23px;font-style:italic}.signature{max-width:260px;max-height:100px}
            .small{font-size:9px;color:#465b60;margin-top:14px}</style></head><body>
            <div>The Waterfront Mom Club · Operated by VNV Events</div><div class="rule"></div>
            <h1>Membership Agreement</h1><p>Reference: ' . self::escape($offer['id']) . '<br>Member: ' . self::escape($offer['member_name']) .
            '<br>Email: ' . self::escape($offer['member_email']) . '<br>Concept: ' . self::escape($offer['concept']) .
            '<br>Total: $' . number_format((int)$offer['amount_cents']/100,2) . ' USD</p>
            <div class="agreement">' . $body . '</div><h2>Electronic signature</h2>' . $signature .
            '<p>Signed by ' . self::escape($name) . ' on ' . self::escape($date) . '.</p>
            <p class="small">The member consented to sign this exact agreement electronically. IP: ' . self::escape($ip) . '.</p>
            </body></html>';
        $options = new Options();
        $options->set('isRemoteEnabled',false);
        $options->set('isPhpEnabled',false);
        $options->set('isHtml5ParserEnabled',true);
        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('letter');
        $pdf->render();
        return $pdf->output();
    }

    public function sign(array $member, string $offerId, string $name, bool $consent, ?string $imageBytes = null): void
    {
        $this->enabled();
        if (($member['role'] ?? '') !== 'member' || $member['status'] === 'suspended' || empty($member['verified_at'])) {
            throw new ClubError('Verified member access is required to sign.', 403);
        }
        if (!$consent) throw new ClubError('Confirm that you agree to sign electronically.');
        $name = self::text($name,120,'your full signature name');
        if (strlen($name) < 2) throw new ClubError('Enter your full signature name.');
        $image = self::signatureImage($imageBytes);
        $this->club->rate('agreement-sign', $member['id'], 5, 3600);
        $this->db->beginTransaction();
        try {
            $this->query('UPDATE club_membership_offers SET state=state WHERE id=?', [$offerId]);
            $offer = $this->query("SELECT o.*,u.name AS member_name,u.email AS member_email,u.status AS member_status
                FROM club_membership_offers o JOIN club_users u ON u.id=o.user_id WHERE o.id=? AND o.user_id=?", [$offerId,$member['id']])->fetch();
            if (!$offer || $offer['state'] !== 'offered' || $offer['member_status'] === 'suspended') {
                throw new ClubError('This agreement is not available for signature.', 409);
            }
            $signedAt = time();
            $ip = filter_var($_SERVER['REMOTE_ADDR'] ?? '',FILTER_VALIDATE_IP) ?: 'unknown';
            $bytes = self::pdf($offer,$name,$signedAt,$ip,$image);
            $digest = hash('sha256',$bytes);
            $this->query("UPDATE club_membership_offers SET state='signed',signed_at=?,signer_name=?,signature_method=?,signed_ip=?,pdf_sha256=?,signed_pdf=? WHERE id=? AND state='offered'",
                [$signedAt,$name,$image===null?'typed':'image',$ip,$digest,$bytes,$offerId]);
            $this->club->audit($member['id'],'membership_agreement_signed',$offerId);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function signedPdf(array $viewer, string $offerId): string
    {
        $this->enabled();
        $staff = in_array($viewer['role'] ?? '',['admin','staff'],true) && $viewer['status'] === 'active';
        $offer = $this->query("SELECT user_id,state,pdf_sha256,signed_pdf FROM club_membership_offers WHERE id=?",[$offerId])->fetch();
        if (!$offer || (!$staff && (($viewer['role'] ?? '') !== 'member' || $offer['user_id'] !== $viewer['id']))
            || $offer['state'] !== 'signed' || !is_string($offer['signed_pdf'])) {
            throw new ClubError('The signed agreement is not available.',404);
        }
        if (!hash_equals((string)$offer['pdf_sha256'],hash('sha256',$offer['signed_pdf']))) {
            throw new RuntimeException('Signed agreement integrity check failed.');
        }
        return $offer['signed_pdf'];
    }
}
