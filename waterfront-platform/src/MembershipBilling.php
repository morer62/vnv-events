<?php
declare(strict_types=1);

/** Settings and Level 5 onboarding; payments and activation use the existing membership ledger. */
final class MembershipBilling
{
    public const PROGRAMS = ['member'=>'Member','sponsor'=>'Vendor / Sponsor'];
    public const MINIMUM_OPEN = '2027-01-01 00:00:00';
    private const INITIAL_MEMBER_CENTS = 29000;
    private const ET = 'America/New_York';
    public const SANDBOX_SPONSOR_CONCEPT = 'Waterfront sponsor · Sandbox only';

    public function __construct(private readonly PDO $db, private readonly Club $club) {}

    private function q(string $sql, array $params = []): PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function date(int $timestamp): string { return (new DateTimeImmutable('@'.$timestamp))->setTimezone(new DateTimeZone(self::ET))->format('j M Y · g:i A T'); }
    public static function dollars(int $cents): string { return '$' . number_format($cents / 100, 2, '.', ','); }

    public static function parseDollars(string $value, int $maxCents=99999999, int $minCents=0): int
    {
        $value=trim($value);
        if (!preg_match('/\A\$?([0-9]{1,7}|[0-9]{1,3}(?:,[0-9]{3}){1,2})(?:\.([0-9]{1,2}))?\z/D',$value,$parts)) {
            throw new ClubError('Enter a USD amount with up to two decimal places, such as $1,234.56.');
        }
        $cents=(int)str_replace(',','',$parts[1])*100+(int)str_pad($parts[2] ?? '',2,'0');
        if ($cents<$minCents || $cents>$maxCents) {
            throw new ClubError('Enter an amount between '.self::dollars($minCents).' and '.self::dollars($maxCents).'.');
        }
        return $cents;
    }

    // Older applications can contain a written pricing proposal, including more than one amount.
    public static function displayVendorPrice(string $value): string
    {
        try { return self::dollars(self::parseDollars($value)); }
        catch (ClubError) { return $value; }
    }

    public static function install(PDO $db): void
    {
        $prefix = $db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql' ? 'INSERT IGNORE' : 'INSERT OR IGNORE';
        // Existing installations require this legacy column at insert time.
        $db->prepare("$prefix INTO club_membership_billing (id,member_cents,founder_cents,updated_at) VALUES (1,?,?,?)")
            ->execute([self::INITIAL_MEMBER_CENTS,self::INITIAL_MEMBER_CENTS,time()]);
        $db->prepare("$prefix INTO club_membership_paths (user_id,updated_at)
            SELECT id,? FROM club_users WHERE role='member'")->execute([time()]);
    }

    public function configuration(): ?array
    {
        try {
            return $this->q('SELECT member_cents,sponsor_cents,payments_enabled,opens_at FROM club_membership_billing WHERE id=1')->fetch() ?: null;
        } catch (PDOException $e) {
            if ($e->getCode() === '42S02' || str_contains($e->getMessage(),'no such table: club_membership_billing')) return null;
            throw $e;
        }
    }

    public static function rate(array $rates, string $program): ?int
    {
        $cents = $rates[$program.'_cents'] ?? null;
        return $cents === null ? null : (int)$cents;
    }

    public static function displayConcept(string $concept): string
    {
        return $concept==='Waterfront founding membership · 1 year' ? 'Waterfront annual membership' : $concept;
    }

    public function enroll(string $id, ?string $program): void
    {
        if (!$this->configuration()) return;
        $operation = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql' ? 'INSERT IGNORE' : 'INSERT OR IGNORE';
        $this->q("$operation INTO club_membership_paths (user_id,program,updated_at) VALUES (?,?,?)",[$id,$program,time()]);
    }

    public function save(array $admin, string $member, string $sponsor, string $datetime, bool $enabled): void
    {
        $this->club->staffOnly($admin,true);
        $current=$this->configuration();
        if (!$current) throw new ClubError('Run the Waterfront migration first.',503);
        $member = self::parseDollars($member,9999999,100);
        $sponsor = trim($sponsor) === '' && $current['sponsor_cents']===null ? null : self::parseDollars($sponsor,9999999,100);
        $opens = null;
        if ($datetime !== '') {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$datetime,new DateTimeZone(self::ET));
            if (!$date || $date->format('Y-m-d\TH:i') !== $datetime || $date->format('Y-m-d H:i:s') < self::MINIMUM_OPEN)
                throw new ClubError('Choose a valid Eastern date and time on or after January 1, 2027.');
            $opens = $date->getTimestamp();
        }
        if ($enabled && !$opens) throw new ClubError('Set an opening date and time first.');
        $this->q('UPDATE club_membership_billing SET member_cents=?,sponsor_cents=?,payments_enabled=?,opens_at=?,updated_at=?,updated_by=? WHERE id=1',
            [$member,$sponsor,$enabled?1:0,$opens,time(),$admin['id']]);
        $this->club->audit($admin['id'],'membership_billing_settings','annual');
    }

    public function gate(?int $now = null, ?string $memberEmail = null): array
    {
        $settings = $this->configuration();
        $now ??= time();
        $opens = !empty($settings['opens_at']) ? (int)$settings['opens_at'] : null;
        $scheduled = !empty($settings['payments_enabled']) && $opens !== null;
        $provider = $scheduled ? $this->club->paymentProviders()->annualReady() : false;
        $sandbox = $memberEmail !== null && $this->club->paymentProviders()->annualSandboxReady($memberEmail);
        $open = $scheduled && $provider && $opens <= $now;
        $status = match (true) {
            $open => 'open',
            $sandbox => 'sandbox',
            $opens === null => 'unscheduled',
            !$scheduled => 'paused',
            $opens > $now => 'scheduled',
            default => 'unavailable',
        };
        return ['open'=>$open,'opens_at'=>$opens,'scheduled'=>$scheduled,'provider_ready'=>$provider,'sandbox'=>$sandbox,'status'=>$status];
    }

    public function toggle(array $admin, bool $enabled): void
    {
        $this->club->staffOnly($admin,true);
        $rates = $this->configuration();
        if (!$rates || ($enabled && empty($rates['opens_at']))) throw new ClubError('Save the opening date and time first.');
        $this->q('UPDATE club_membership_billing SET payments_enabled=?,updated_at=?,updated_by=? WHERE id=1',
            [$enabled?1:0,time(),$admin['id']]);
        $this->club->audit($admin['id'],$enabled?'annual_checkout_scheduled':'annual_checkout_closed','annual');
    }

    private function member(array $member): void
    {
        if (($member['role'] ?? '')!=='member' || empty($member['verified_at']) || ($member['status'] ?? '') === 'suspended') {
            throw new ClubError('Sign in with a verified Waterfront account.',403);
        }
    }

    public function path(array $member): ?array
    {
        $this->member($member);
        return $this->configuration() ? ($this->q('SELECT user_id,program,vendor_title,vendor_plan,vendor_price,updated_at FROM club_membership_paths WHERE user_id=?',[$member['id']])->fetch() ?: null) : null;
    }

    public function reviewPath(array $operator, string $memberId): ?array
    {
        $this->club->staffOnly($operator);
        return $this->q('SELECT user_id,program,vendor_title,vendor_plan,vendor_price,updated_at FROM club_membership_paths WHERE user_id=?',[$memberId])->fetch() ?: null;
    }

    public function lockApplication(array $member, string $program): string
    {
        $this->member($member);
        if (!$this->db->inTransaction()) throw new LogicException('An application edit requires a transaction.');
        $this->q('UPDATE club_users SET status=status WHERE id=?',[$member['id']]);
        $status = $this->q("SELECT status FROM club_users WHERE id=? AND verified_at IS NOT NULL AND role='member'",[$member['id']])->fetchColumn();
        $state = (string)$this->q("SELECT state FROM club_membership_requests WHERE user_id=? AND kind='initial'",[$member['id']])->fetchColumn();
        if ($status!=='pending' || !in_array($state,['','requested'],true)
            || ($program==='sponsor' && $this->club->sponsors()->publication($member['id']))
            || ($this->path($member)['program'] ?? '')!==$program
            || ($this->club->memberAccess()->term($member['id'])['state'] ?? '')==='scheduled') {
            throw new ClubError('Your application is no longer open for edits. Refresh your profile.',409);
        }
        return $state;
    }

    public function profile(array $member, string $program, bool $changeRequested=false): void
    {
        $this->member($member);
        if (!isset(self::PROGRAMS[$program])) throw new ClubError('Choose Member or Vendor / Sponsor.');
        if (!$this->configuration()) throw new ClubError('Membership setup is not ready.',503);
        $this->db->beginTransaction();
        try {
            $this->q('UPDATE club_users SET status=status WHERE id=?',[$member['id']]);
            $stored = $this->q("SELECT status FROM club_users WHERE id=? AND role='member' AND verified_at IS NOT NULL",[$member['id']])->fetch();
            if (!$stored || $stored['status']==='suspended') throw new ClubError('Profile access is unavailable.',403);
            $old = $this->path($member);
            if ($changeRequested) {
                if ($this->lockApplication($member,$old['program'] ?? '')!=='requested') throw new ClubError('Refresh your application before changing its type.',409);
                if ($old['program']!==$program && ($this->club->sponsors()->profile($member)['state'] ?? '')==='approved') {
                    throw new ClubError('Contact the club team to change an approved organization’s profile type.',409);
                }
                $this->club->audit($member['id'],'application_type_updated',$member['id']);
            } elseif ($this->q("SELECT 1 FROM club_membership_requests WHERE user_id=? AND kind='initial'",[$member['id']])->fetchColumn()) {
                throw new ClubError('Open your application to change its profile type.',409);
            }
            $this->enroll($member['id'],$program);
            $this->q('UPDATE club_membership_paths SET program=?,updated_at=? WHERE user_id=?',[$program,time(),$member['id']]);
            $this->db->commit();
        } catch (Throwable $e) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }

    public function request(array $member, array $input, bool $edit=false): void
    {
        $this->member($member);
        $this->club->rate('annual-membership-request',$member['id'],8,3600);
        $this->db->beginTransaction();
        try {
            $path = $this->path($member);
            if (empty($path['program'])) throw new ClubError('Choose your profile type first.');
            $state = $this->lockApplication($member,$path['program']);
            if ($edit && ($state!=='requested' || $path['program']!=='sponsor')) throw new ClubError('This organization application is no longer editable.',409);
            if (!$edit && $state!=='') {
                throw new ClubError('Your application is already on file.',409);
            }
            if ($path['program']==='sponsor') $this->club->saveApplicationContact($member,$input,null);
            if (!isset($this->club->serviceArea()->configured()[$this->q('SELECT county FROM club_member_regions WHERE user_id=?',[$member['id']])->fetchColumn()]))
                throw new ClubError('Contact the club team to set your county first.');
            if ($path['program'] === 'member' && !$this->club->applicationProfiles()->details($member, $member['id'])) {
                throw new ClubError('Add your introduction and profile photo before sending the application.');
            }
            if ($path['program'] === 'sponsor') {
                if ($this->club->sponsors()->details($member,$member['id'])) {
                    throw new ClubError('Finish your application from the profile review step.',409);
                }
                if (!in_array($input['vendor'] ?? null, ['0','1'], true)) throw new ClubError('Choose vendor or sponsor only.');
                $this->club->sponsors()->save($member,array_filter(array_intersect_key($input,array_flip(['organization','description','website'])), 'is_string'));
                if (($input['vendor'] ?? '') === '1') {
                    $values = [];
                    foreach (['vendor_title'=>140,'vendor_plan'=>600] as $key=>$length) {
                        $value = is_string($input[$key] ?? null) ? trim($input[$key]) : '';
                        if ($value==='' || mb_strlen($value)>$length || str_contains($value,"\0"))
                            throw new ClubError('Add your first experience and preferred member pricing.');
                        $values[] = $value;
                    }
                    $values[]=self::dollars(self::parseDollars(inputText($input,'vendor_price')));
                    if (($input['monthly_commitment'] ?? '') !== '1') throw new ClubError('Confirm your monthly experience commitment.');
                    $this->q('UPDATE club_membership_paths SET vendor_title=?,vendor_plan=?,vendor_price=? WHERE user_id=?',[...$values,$member['id']]);
                } else {
                    $this->q('UPDATE club_membership_paths SET vendor_title=NULL,vendor_plan=NULL,vendor_price=NULL WHERE user_id=?',[$member['id']]);
                }
            }
            if ($edit) {
                $this->club->audit($member['id'],'application_organization_updated',$member['id']);
                $this->db->commit();
                return;
            }
            $this->recordApplication($member);
            $this->db->commit();
        } catch (Throwable $e) { if ($this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }

    private function recordApplication(array $member): void
    {
        $request = Club::issueId();
        $this->q("INSERT INTO club_membership_requests (id,user_id,kind,state,created_at) VALUES (?,?,'initial','requested',?)",
            [$request,$member['id'],time()]);
        $this->club->audit($member['id'],'annual_membership_requested',$request);
    }

    /** A first proposal and its application are committed together under the member lock. */
    public function finishSponsor(array $member, string $experience='', array $data=[]): void
    {
        $state=$this->lockApplication($member,'sponsor');
        $id=$member['id'];
        $details=$this->club->sponsors()->details($member,$id);
        if (!$details || !$details['categories'] || !$details['phone'] || !$this->club->memberRegion($member)['county']) {
            throw new ClubError('Finish your organization and categories before continuing.');
        }
        if ($details['vendor']) {
            $first=$details['first_experience_id'];
            if ($experience==='' || ($first && $first!==$experience)) throw new ClubError('Add your first experience to continue.');
            $proposal=$this->q("SELECT e.title,e.description FROM club_experiences e JOIN club_experience_hosts h ON h.experience_id=e.id
                WHERE e.id=? AND h.user_id=? AND e.status='draft' AND h.review_state='draft'",[$experience,$id])->fetch();
            if (!$proposal) throw new ClubError('Choose a draft from your own organization.',403);
            $price=self::dollars(self::parseDollars(inputText($data,'vendor_price')));
            if (!isChecked($data,'monthly_commitment')) throw new ClubError('Confirm your monthly experience commitment.');
            $this->q('UPDATE club_sponsor_details SET first_experience_id=? WHERE user_id=?',[$experience,$id]);
            $this->q('UPDATE club_membership_paths SET vendor_title=?,vendor_plan=?,vendor_price=? WHERE user_id=?',
                [$proposal['title'],mb_substr($proposal['description'],0,600),$price,$id]);
        } else {
            $this->q('UPDATE club_membership_paths SET vendor_title=NULL,vendor_plan=NULL,vendor_price=NULL WHERE user_id=?',[$id]);
            $this->q('UPDATE club_sponsor_details SET first_experience_id=NULL WHERE user_id=?',[$id]);
        }
        $this->q("UPDATE club_sponsor_profiles SET state='pending',updated_at=? WHERE user_id=? AND state='draft'",[time(),$id]);
        if ($state==='') $this->recordApplication($member);
        else $this->club->audit($id,'application_organization_updated',$id);
    }

    public function submitSponsor(array $member): void
    {
        $this->club->rate('annual-membership-request',$member['id'],8,3600);
        $this->db->beginTransaction();
        try {
            $this->finishSponsor($member);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function approve(array $admin, string $id, bool $vendorVerified): void
    {
        $this->club->staffOnly($admin,true);
        $ownTransaction=!$this->db->inTransaction();
        if ($ownTransaction) $this->db->beginTransaction();
        try {
            $memberId = $this->q('SELECT user_id FROM club_membership_requests WHERE id=?',[$id])->fetchColumn();
            if ($memberId) $this->q('UPDATE club_users SET status=status WHERE id=?',[$memberId]);
            $this->q('UPDATE club_membership_requests SET state=state WHERE id=?',[$id]);
            $request = $this->q("SELECT r.user_id,r.state,r.kind,u.status,u.email,u.verified_at,p.program,p.vendor_title,
                COALESCE(g.county,'') AS county FROM club_membership_requests r
                JOIN club_users u ON u.id=r.user_id JOIN club_membership_paths p ON p.user_id=r.user_id
                LEFT JOIN club_member_regions g ON g.user_id=r.user_id WHERE r.id=? AND r.kind IN ('initial','renewal') AND u.role='member'",[$id])->fetch();
            if (!$request || $request['state']!=='requested'
                || $request['status']!==($request['kind']==='initial'?'pending':'active')
                || !$request['verified_at'] || !isset($this->club->serviceArea()->configured()[$request['county']]))
                throw new ClubError('No eligible annual request was found.',409);
            $this->club->guardAnnualCapacity($request['county'],$request['user_id']);
            $rates = $this->configuration();
            if (!$rates) throw new ClubError('Membership setup is not ready.',503);
            $program = $request['program'];
            if (!isset(self::PROGRAMS[$program])) throw new ClubError('The applicant needs to select a profile type.');
            $price = self::rate($rates,$program);
            if ($program==='member' && $request['kind']==='initial' && !$this->club->applicationProfiles()->details($admin, $request['user_id'])) {
                throw new ClubError('The member must complete their application profile before approval.',409);
            }
            $concept = $program==='sponsor' ? 'Waterfront annual sponsor membership' : 'Waterfront annual membership';
            if ($program==='sponsor') {
                $business=$this->club->sponsors()->details($admin,$request['user_id']);
                if ($business && (!$business['categories'] || ($business['vendor'] && !$business['first_experience_id']))) {
                    throw new ClubError('The sponsor needs to complete the profile and first experience before approval.',409);
                }
                if ($price===null) {
                    $raw=setting('WATERFRONT_ANNUAL_SANDBOX_SPONSOR_CENTS');
                    if ($request['kind']!=='initial' || !$this->club->paymentProviders()->annualSandboxReady($request['email'])
                        || !preg_match('/\A[1-9][0-9]{2,5}\z/D',$raw)) throw new ClubError('Set an annual sponsor price first.');
                    $price=(int)$raw;
                    $concept=self::SANDBOX_SPONSOR_CONCEPT;
                }
                if ($request['vendor_title'] && !$vendorVerified)
                    throw new ClubError('Review the vendor’s first experience and preferential pricing before authorizing payment.');
                if ($this->q('SELECT state FROM club_sponsor_profiles WHERE user_id=?',[$request['user_id']])->fetchColumn()!=='approved')
                    throw new ClubError('Approve the organization in Sponsor profiles first.');
            }
            $offerId = Club::issueId();
            $this->q("INSERT INTO club_membership_offers (id,request_id,user_id,concept,amount_cents,agreement_text,state,created_by,created_at,offered_at)
                VALUES (?,?,?,?,?,'','direct',?,?,?)",[$offerId,$id,$request['user_id'],$concept,$price,$admin['id'],time(),time()]);
            $this->q('INSERT INTO club_membership_offer_programs (offer_id,program) VALUES (?,?)',[$offerId,$program]);
            $this->q("UPDATE club_membership_requests SET state='offer_pending',decided_at=?,decided_by=? WHERE id=?", [time(),$admin['id'],$id]);
            $this->club->audit($admin['id'],'annual_payment_authorized',$offerId);
            if ($ownTransaction) $this->db->commit();
        } catch (Throwable $e) { if ($ownTransaction && $this->db->inTransaction()) $this->db->rollBack(); throw $e; }
    }

    public function statements(array $member): array
    {
        $this->member($member);
        return $this->q("SELECT o.id,o.concept,o.state,o.amount_cents,COALESCE(p.program,'member') AS program,
            v.verified_at,t.paid_at,t.starts_at,t.ends_at,g.grant_type,r.state AS request_state,
            CASE WHEN s.verified_at IS NOT NULL OR SUBSTR(c.provider_session,1,8)='cs_test_' THEN 1 ELSE 0 END AS sandbox_payment
            FROM club_membership_offers o JOIN club_membership_requests r ON r.id=o.request_id
            LEFT JOIN club_membership_offer_programs p ON p.offer_id=o.id
            LEFT JOIN club_membership_verified_payments v ON v.offer_id=o.id
            LEFT JOIN club_membership_terms t ON t.offer_id=o.id
            LEFT JOIN club_manual_membership_grants g ON g.offer_id=o.id
            LEFT JOIN club_membership_checkouts c ON c.offer_id=o.id
            LEFT JOIN club_membership_sandbox_payments s ON s.offer_id=o.id
            WHERE o.user_id=? AND (o.state='direct' OR v.offer_id IS NOT NULL OR t.offer_id IS NOT NULL)
            ORDER BY o.created_at DESC LIMIT 100",[$member['id']])->fetchAll();
    }

    public function sandboxTestConfirmed(array $member, string $offerId): bool
    {
        $this->member($member);
        return (bool)$this->q('SELECT s.verified_at FROM club_membership_sandbox_payments s
            JOIN club_membership_offers o ON o.id=s.offer_id WHERE o.id=? AND o.user_id=?',[$offerId,$member['id']])->fetchColumn();
    }

    public function offerForRequest(string $id): ?array
    {
        return $this->q("SELECT o.id,o.concept,o.amount_cents,v.verified_at,t.ends_at,s.verified_at AS sandbox_at,
            op.program, EXISTS (SELECT 1 FROM club_membership_checkouts c WHERE c.offer_id=o.id) AS has_checkout,
            EXISTS (SELECT 1 FROM club_membership_sandbox_checkouts c WHERE c.offer_id=o.id) AS has_test_checkout
            FROM club_membership_offers o
            LEFT JOIN club_membership_offer_programs op ON op.offer_id=o.id
            LEFT JOIN club_membership_sandbox_payments s ON s.offer_id=o.id
            LEFT JOIN club_membership_verified_payments v ON v.offer_id=o.id
            LEFT JOIN club_membership_terms t ON t.offer_id=o.id WHERE o.request_id=? AND o.state='direct'",[$id])->fetch() ?: null;
    }

    public static function allowsCourtesy(?array $offer,string $program): bool
    {
        return $offer && $offer['program']===$program && !$offer['verified_at'] && !$offer['ends_at']
            && !$offer['has_checkout'] && (!$offer['has_test_checkout'] || $offer['sandbox_at']);
    }

    public function notify(array $admin, string $offer): void
    {
        $this->club->staffOnly($admin,true);
        if (!$this->gate()['open']) throw new ClubError('The membership payment gateway is closed.',409);
        $recipient = $this->q("SELECT u.email,o.amount_cents FROM club_membership_offers o
            JOIN club_users u ON u.id=o.user_id JOIN club_membership_requests r ON r.id=o.request_id
            LEFT JOIN club_membership_verified_payments v ON v.offer_id=o.id
            WHERE o.id=? AND o.state='direct' AND o.concept<>? AND r.state='offer_pending' AND u.verified_at IS NOT NULL
            AND u.status<>'suspended' AND v.offer_id IS NULL",[$offer,self::SANDBOX_SPONSOR_CONCEPT])->fetch();
        if (!$recipient) throw new ClubError('No approved unpaid membership was found.',409);
        $this->club->rate('annual-payment-email',$offer,3,86400);
        $url = storefrontUrl() . '/index.php?view=profile#membership-billing';
        if (setting('WATERFRONT_ENV') === 'local') {
            $dir = setting('WATERFRONT_CAPTURE_DIR');
            if ($dir === '' || !is_dir($dir) || file_put_contents($dir . '/mail.jsonl',
                json_encode(['to'=>$recipient['email'],'url'=>$url,'purpose'=>'annual-payment'],JSON_THROW_ON_ERROR) . PHP_EOL, FILE_APPEND|LOCK_EX) === false)
                throw new ClubError('The local email fixture is unavailable.');
        } else {
            $mail = configuredClubMailer();
            $mail->addAddress($recipient['email']);
            $mail->Subject = 'Your Waterfront membership payment is ready';
            $mail->Body = "Your annual membership payment of " . self::dollars((int)$recipient['amount_cents'])
                . " USD is ready. Sign in to your private Waterfront account to pay: \n" . $url . "\n\nWaterfront will verify payment before activating your term.";
            $mail->send();
        }
        $this->club->audit($admin['id'],'annual_payment_notice_sent',$offer);
    }
}
