<?php
declare(strict_types=1);

final class ClubError extends RuntimeException
{
    public function __construct(string $message, public readonly int $status = 422, public readonly ?int $retryAfter = null)
    {
        parent::__construct($message);
    }
}

require_once __DIR__ . '/ExperienceMedia.php';
require_once __DIR__ . '/ExperienceReports.php';
require_once __DIR__ . '/HostGuests.php';
require_once __DIR__ . '/ClubTicketSales.php';

final class Club
{
    use ExperienceMedia, ExperienceReports, HostGuests;

    public const TERMS = '2026-12-v1';
    public const PASSWORD_MIN_LENGTH = 8;
    public const CATEGORIES = ['mom-kids' => 'Mom & Kids', 'family' => 'With Family', 'solo' => 'Just for Me'];
    private readonly WaterfrontIdentityRepository $identity;

    public function __construct(
        private readonly PDO $db,
        private readonly Closure $sendLink,
        private readonly bool $webDiscovery = false
    ) {
        $this->identity = new WaterfrontIdentityRepository($db);
    }

    public static function issueId(): string { return bin2hex(random_bytes(16)); }
    public function community(): Community { return new Community($this->db, $this); }
    public function communityMap(): CommunityMap { return new CommunityMap($this->db, $this); }
    public function memberProfiles(): MemberProfiles { return new MemberProfiles($this->db, $this); }
    public function memberChat(): MemberChat { return new MemberChat($this->db, $this); }
    public function sponsors(): Sponsors { return new Sponsors($this->db, $this); }
    public function partners(): Partners { return new Partners($this->db, $this); }
    public function crm(): Crm { return new Crm($this->db, $this); }
    public function hostCrm(): HostCrm { return new HostCrm($this->db, $this); }
    public function membership(): MembershipRequests { return new MembershipRequests($this->db, $this); }
    public function billing(): MembershipBilling { return new MembershipBilling($this->db, $this); }
    public function subscriptions(): MembershipSubscriptions { return new MembershipSubscriptions($this->db,$this); }
    public function paymentMethods(): ClientPaymentMethods { return new ClientPaymentMethods($this->db,$this); }
    public function ticketSales(): ClubTicketSales
    {
        return new ClubTicketSales($this->db,$this,$this->transaction(...),$this->lockEvent(...));
    }

    public function requireClubAccess(array $user): void
    {
        if ($user['role']!=='member' || (!$this->memberAccess()->active($user['id']) && !$this->paidPreview($user))) {
            throw new ClubError('Club access is required.',403);
        }
    }
    public function websiteRequests(): WebsiteRequests { return new WebsiteRequests($this->db, $this); }
    public function serviceArea(): ServiceArea { return new ServiceArea($this->db, $this); }
    public function applicationProfiles(): ApplicationProfiles { return new ApplicationProfiles($this->db, $this); }
    public function memberAccess(): MemberAccess { return new MemberAccess($this->db); }
    public function membershipOffers(): MembershipOffers { return new MembershipOffers($this->db, $this); }
    public function manualMemberships(): ManualMembershipGrants { return new ManualMembershipGrants($this->db, $this); }
    public function paymentSettings(): PaymentSettings { return new PaymentSettings($this->db, $this); }
    public function paymentProviders(): PaymentProviders { return new PaymentProviders($this->db, $this); }
    public function annualCards(): AnnualCardPayments { return new AnnualCardPayments($this->db,$this); }
    public function verifyMembershipOffer(array $admin,string $id): array
    {
        $this->staffOnly($admin,true);
        $account=$this->query('SELECT provider_account FROM club_membership_checkouts WHERE offer_id=?',[$id])->fetchColumn();
        if (is_string($account) && str_starts_with($account,'embedded:')) return $this->annualCards()->verify($admin,$id);
        return $this->membershipPayments()->verifyOffer($admin,$id);
    }
    public function membershipCheckoutReady(): bool
    {
        $providers = $this->paymentProviders();
        return $providers->activeCredentials() ? $providers->checkoutReady() : PaymentSettings::testGateOpen();
    }
    public function membershipPaymentEnvironment(): string
    {
        return $this->paymentProviders()->activeCredentials()['environment'] ?? 'sandbox';
    }
    public function smtpSettings(): SmtpSettings { return new SmtpSettings($this->db, $this); }
    public function membershipPayments(?array $provider = null): MembershipPayments
    {
        if (PlayReview::enabled()) throw new ClubError('External payments are disabled for review.', 403);
        $provider ??= $this->paymentProviders()->activeCredentials();
        if ($provider && empty($provider['legacy'])) {
            if ($provider['provider_type'] !== 'stripe') throw new ClubError('The selected provider is not connected to membership checkout.', 409);
            return new MembershipPayments($this->db, $this,
                new StripeMembershipGateway($provider['secret_key'], $provider['environment']));
        }
        if (!PaymentSettings::testKeyConfigured()) throw new ClubError('Stripe test credentials are not configured.', 409);
        return new MembershipPayments($this->db, $this, new StripeMembershipGateway(setting('WATERFRONT_STRIPE_KEY')));
    }

    private function query(string $sql, array $args = []): PDOStatement
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($args);
        return $stmt;
    }

    private function transaction(Closure $work): mixed
    {
        $this->db->beginTransaction();
        try {
            $result = $work();
            $this->db->commit();
            return $result;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function rate(string $scope, string $identity, int $max, int $window): void
    {
        $start = intdiv(time(), $window) * $window;
        $bucket = hash('sha256', $scope . '|' . $identity . '|' . $start);
        $upsert = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
            ? 'ON DUPLICATE KEY UPDATE hits = hits + 1'
            : 'ON CONFLICT(bucket) DO UPDATE SET hits = hits + 1';
        $this->query('INSERT INTO club_limits (bucket,hits,expires_at) VALUES (?,1,?) ' . $upsert, [$bucket, $start + $window]);
        if ((int) $this->query('SELECT hits FROM club_limits WHERE bucket=?', [$bucket])->fetchColumn() > $max) {
            throw new ClubError('Too many attempts. Please wait and try again.', 429, max(1,$start + $window - time()));
        }
    }

    private static function email(mixed $value): string
    {
        if (PlayReview::isEmail($value) && !PlayReview::enabled()) throw new ClubError('Invalid email address.');
        $email = strtolower(trim((string) $value));
        if (strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) throw new ClubError('Enter a valid email address.');
        return $email;
    }

    private static function password(mixed $value): string
    {
        $pass = (string) $value;
        if (strlen($pass) < self::PASSWORD_MIN_LENGTH || strlen($pass) > 72 || str_contains($pass, "\0")) {
            throw new ClubError('Use at least 8 characters (up to 72 bytes).');
        }
        if (ctype_digit($pass) || in_array(strtolower(trim($pass)), ['password','password1','password123','qwerty123','letmein123'], true)) {
            throw new ClubError('Choose a less predictable password. Do not use only numbers or a common password.');
        }
        return $pass;
    }

    private static function name(mixed $value): string
    {
        $name = trim((string) $value);
        if ($name === '' || strlen($name) > 120) throw new ClubError('Enter a name up to 120 characters.');
        return $name;
    }

    private function token(string $id, string $purpose, int $seconds, string $binding = ''): string
    {
        $value = PlayReview::enabled() && $purpose === 'session' ? PlayReview::sessionToken() : bin2hex(random_bytes(32));
        $this->query('INSERT INTO club_tokens (digest,user_id,purpose,expires_at) VALUES (?,?,?,?)',
            [hash('sha256', $value . $binding), $id, $purpose, time() + $seconds]);
        return $value;
    }

    private function send(string $email, string $action, string $token): void
    {
        try {
            ($this->sendLink)($email, $action, $token);
        } catch (Throwable) {
            error_log('Waterfront transactional email delivery failed (' . $action . ').');
        }
    }

    public function signup(array $data): void
    {
        if (($data['adult_terms'] ?? null) !== true && ($data['adult_terms'] ?? null) !== '1') {
            throw new ClubError('Please confirm that you are 18 or older and accept the terms.');
        }
        $email = self::email($data['email'] ?? '');
        $name = self::name($data['name'] ?? '');
        // Older clients may omit county; the administrator must then assign it
        // before approval. New web/native forms require the selection.
        $county = trim((string)($data['county'] ?? ''));
        if ($county !== '' && !in_array($county, $this->serviceArea()->enabled(), true)) throw new ClubError('Choose a county in the club’s service area.');
        $program = is_string($data['program'] ?? null) ? $data['program'] : '';
        if ($program !== '' && !isset(MembershipBilling::PROGRAMS[$program])) throw new ClubError('Choose a valid profile type.');
        $referral = strtoupper(trim((string)($data['referral_code'] ?? '')));
        if ($referral !== '' && !preg_match('/\A[A-F0-9]{10}\z/', $referral)) throw new ClubError('Enter a valid referral code.');
        $hash = WaterfrontIdentityRepository::hash(self::password($data['password'] ?? ''));
        $this->rate('signup-email', $email, 3, 3600);
        try {
            $link = $this->transaction(function () use ($email, $name, $hash, $county, $referral, $program) {
                $id = self::issueId();
                $referrer = null;
                if ($referral !== '') {
                    $active = MemberAccess::activeSql('u', time());
                    $referrer = $this->query("SELECT u.id FROM club_member_regions r JOIN club_users u ON u.id=r.user_id
                        WHERE r.referral_code=? AND $active",[$referral])->fetchColumn();
                    if (!$referrer) throw new ClubError('This referral code is not available.');
                }
                $now = time();
                $this->query('INSERT INTO club_users (id,email,name,password_hash,created_at,terms_version,terms_at) VALUES (?,?,?,?,?,?,?)',
                    [$id, $email, $name, $hash, $now, self::TERMS, $now]);
                $this->query('INSERT INTO club_member_regions (user_id,county,referral_code,referred_by) VALUES (?,?,?,?)',
                    [$id,$county,strtoupper(substr(self::issueId(),0,10)),$referrer]);
                $this->billing()->enroll($id, $program ?: null);
                return $this->token($id, 'verify', 86400);
            });
        } catch (PDOException $e) {
            if ((string) $e->getCode() === '23000' && $this->query('SELECT 1 FROM club_users WHERE email=?',[$email])->fetchColumn()) return;
            throw $e;
        }
        $this->send($email, 'verify', $link);
    }

    public function recovery(array $data, bool $verify): void
    {
        $email = self::email($data['email'] ?? '');
        $purpose = $verify ? 'verify' : 'reset';
        $this->rate($purpose . '-email', $email, 3, 3600);
        $user = $this->query('SELECT id,role,status,verified_at FROM club_users WHERE email=?', [$email])->fetch();
        if (!$user || $user['status'] === 'suspended' || ($verify && ($user['verified_at'] || $user['role'] !== 'member')) || (!$verify && !$user['verified_at'])) return;
        if ($verify && $this->query("SELECT 1 FROM club_member_invites i JOIN club_users u ON u.id=i.user_id WHERE i.user_id=? AND u.terms_at=0", [$user['id']])->fetchColumn()) {
            $link = $this->transaction(function () use ($user) {
                $this->query('UPDATE club_users SET status=status WHERE id=?', [$user['id']]);
                if (!$this->query("SELECT 1 FROM club_users WHERE id=? AND role='member' AND status='pending' AND verified_at IS NULL AND terms_at=0", [$user['id']])->fetchColumn()) return null;
                return $this->issueMemberInvitation($user['id']);
            });
            if ($link) $this->send($email, 'activate-member', $link);
            return;
        }
        $this->send($email, $purpose, $this->token($user['id'], $purpose, $verify ? 86400 : 1800));
    }

    private function issueMemberInvitation(string $id): string
    {
        $this->query("DELETE FROM club_tokens WHERE user_id=? AND purpose IN ('activate-member','verify')", [$id]);
        return $this->token($id, 'activate-member', 86400);
    }

    public function inviteMember(array $admin, array $data): string
    {
        $this->staffOnly($admin, true);
        $name = self::name($data['name'] ?? '');
        $email = self::email($data['email'] ?? '');
        $program = $data['program'] ?? '';
        $county = $data['county'] ?? '';
        $phone = WebsiteRequests::normalizePhone(is_string($data['phone'] ?? null) ? $data['phone'] : '');
        if (!is_string($program) || !isset(MembershipBilling::PROGRAMS[$program])) throw new ClubError('Choose Member or Vendor / Sponsor.');
        if (!in_array($county, $this->serviceArea()->enabled(), true)) throw new ClubError('Choose a county in the club’s service area.');
        [$organization,$description,$website] = $program==='sponsor' ? Sponsors::organizationDetails($data) : ['','',''];
        $this->rate('member-admin-invite', $admin['id'], 12, 3600);
        [$id,$link] = $this->transaction(function () use ($admin,$email,$name,$program,$county,$phone,$organization,$description,$website) {
            if ($this->query('SELECT id FROM club_users WHERE email=?', [$email])->fetchColumn()) {
                throw new ClubError('This email already has an account. Find it in Users instead.', 409);
            }
            $id = self::issueId();
            $now = time();
            $hash = WaterfrontIdentityRepository::hash(bin2hex(random_bytes(32)));
            $this->query("INSERT INTO club_users (id,email,name,password_hash,role,status,created_at,terms_version,terms_at)
                VALUES (?,?,?,?,'member','pending',?,'',0)",[$id,$email,$name,$hash,$now]);
            $this->query('INSERT INTO club_member_regions (user_id,county,referral_code) VALUES (?,?,?)',
                [$id,$county,strtoupper(substr(self::issueId(),0,10))]);
            $this->query('INSERT INTO club_member_invites (user_id,program,phone,organization,description,website,invited_at) VALUES (?,?,?,?,?,?,?)',
                [$id,$program,$phone,$organization,$description,$website,$now]);
            $this->audit($admin['id'],'member_invited',$id);
            return [$id,$this->issueMemberInvitation($id)];
        });
        try { ($this->sendLink)($email,'activate-member',$link); }
        catch (Throwable) { throw new ClubError('The account is saved, but email delivery failed. Resend the invitation from Users after checking SMTP.',503); }
        return $id;
    }

    public function resendMemberInvite(array $admin, string $id): void
    {
        $this->staffOnly($admin, true);
        $this->rate('member-admin-invite', $admin['id'], 12, 3600);
        [$email,$link] = $this->transaction(function () use ($admin,$id) {
            $this->query('UPDATE club_users SET status=status WHERE id=?', [$id]);
            $email = $this->query("SELECT u.email FROM club_users u JOIN club_member_invites i ON i.user_id=u.id
                WHERE u.id=? AND u.status='pending' AND u.verified_at IS NULL AND u.terms_at=0", [$id])->fetchColumn();
            if (!$email) throw new ClubError('No pending invitation was found.',404);
            $this->audit($admin['id'],'member_invite_resent',$id);
            return [$email,$this->issueMemberInvitation($id)];
        });
        try { ($this->sendLink)($email,'activate-member',$link); }
        catch (Throwable) { throw new ClubError('The invitation could not be delivered. Check SMTP and try again.',503); }
    }

    public function activateMemberAccount(array $data): void
    {
        if (($data['adult_terms'] ?? '') !== '1') throw new ClubError('Please confirm that you are 18 or older and accept the terms.');
        $raw = is_string($data['token'] ?? null) ? $data['token'] : '';
        if (!preg_match('/\A[a-f0-9]{64}\z/', $raw)) throw new ClubError('This invitation is invalid or has expired.');
        $hash = WaterfrontIdentityRepository::hash(self::password($data['password'] ?? ''));
        $this->transaction(function () use ($raw,$hash) {
            $digest = hash('sha256',$raw);
            $now = time();
            $id = $this->query("SELECT user_id FROM club_tokens WHERE digest=? AND purpose='activate-member' AND expires_at>?",[$digest,$now])->fetchColumn();
            if (!$id) throw new ClubError('This invitation is invalid or has expired.');
            $this->query('UPDATE club_users SET status=status WHERE id=?', [$id]);
            $draft = $this->query('SELECT program,organization,description,website FROM club_member_invites WHERE user_id=?',[$id])->fetch();
            if (!$draft || !$this->query("DELETE FROM club_tokens WHERE digest=? AND purpose='activate-member' AND expires_at>?",[$digest,$now])->rowCount()
                || !$this->query("UPDATE club_users SET password_hash=?,verified_at=?,created_at=?,terms_version=?,terms_at=?
                    WHERE id=? AND role='member' AND status='pending' AND verified_at IS NULL AND terms_at=0",
                    [$hash,$now,$now,self::TERMS,$now,$id])->rowCount()) {
                throw new ClubError('This invitation is invalid or has expired.');
            }
            $this->billing()->enroll($id,$draft['program']);
            if ($draft['program']==='sponsor') {
                $this->sponsors()->save(['id'=>$id,'role'=>'member','status'=>'pending','verified_at'=>$now],$draft);
            }
            $this->query('DELETE FROM club_tokens WHERE user_id=?',[$id]);
            $this->audit($id,'member_invite_accepted',$id);
        });
    }

    /** Hosting-terminal enrollment, never accessible as a public action. */
    public function inviteAdmin(string $email, string $name): void
    {
        $this->inviteOperatorAccount(null, $email, $name, 'admin');
    }

    /** Level 1 can invite operators, without issuing or displaying a password. */
    public function inviteOperator(array $actor, string $email, string $name, string $role): void
    {
        $this->staffOnly($actor, true);
        if (!in_array($role, ['admin', 'staff'], true)) throw new ClubError('Choose Level 1 or Level 4.');
        $this->rate('operator-invite', $actor['id'], 10, 3600);
        $this->inviteOperatorAccount($actor['id'], $email, $name, $role);
    }

    private function inviteOperatorAccount(?string $actorId, string $email, string $name, string $role): void
    {
        $email = self::email($email);
        $name = self::name($name);
        $purpose = $role === 'admin' ? 'activate-admin' : 'activate-staff';
        $token = $this->transaction(function () use ($actorId, $email, $name, $role, $purpose) {
            $user = $this->query('SELECT id,role,status,verified_at FROM club_users WHERE email=?', [$email])->fetch();
            if ($user && ($user['role'] !== $role || $user['status'] !== 'pending' || $user['verified_at'] !== null)) {
                throw new ClubError('This address already has a Waterfront account. No changes were made.', 409);
            }
            $id = $user['id'] ?? self::issueId();
            if (!$user) {
                $this->query("INSERT INTO club_users (id,email,name,password_hash,role,status,created_at,terms_version,terms_at) VALUES (?,?,?,?,?,'pending',?,'',0)",
                    [$id, $email, $name, WaterfrontIdentityRepository::hash(bin2hex(random_bytes(32))), $role, time()]);
            } elseif (!$this->query("UPDATE club_users SET name=? WHERE id=? AND role=? AND status='pending' AND verified_at IS NULL", [$name,$id,$role])->rowCount()
                && !$this->query("SELECT 1 FROM club_users WHERE id=? AND role=? AND status='pending' AND verified_at IS NULL", [$id,$role])->fetchColumn()) {
                throw new ClubError('This invitation can no longer be renewed.', 409);
            }
            $this->query('DELETE FROM club_tokens WHERE user_id=? AND purpose=?', [$id,$purpose]);
            $this->audit($actorId, $role . '_invited', $id);
            return $this->token($id, $purpose, 3600);
        });
        try { ($this->sendLink)($email, $purpose, $token); }
        catch (Throwable) { throw new ClubError('No invitation email was delivered. Re-run for the pending account after checking SMTP.', 503); }
    }

    public function activateAdmin(array $data): void
    {
        $this->activateOperator($data, 'admin');
    }

    public function activateOperator(array $data, string $role): void
    {
        if (!in_array($role, ['admin', 'staff'], true)) throw new ClubError('Invalid operator role.', 400);
        $purpose = $role === 'admin' ? 'activate-admin' : 'activate-staff';
        $raw = is_string($data['token'] ?? null) ? $data['token'] : '';
        if (!preg_match('/\A[a-f0-9]{64}\z/', $raw)) throw new ClubError('This invitation is invalid or has expired.');
        $hash = WaterfrontIdentityRepository::hash(self::password($data['password'] ?? ''));
        $this->transaction(function () use ($raw, $hash, $role, $purpose) {
            $digest = hash('sha256', $raw);
            $now = time();
            $id = $this->query('SELECT user_id FROM club_tokens WHERE digest=? AND purpose=? AND expires_at>?', [$digest,$purpose,$now])->fetchColumn();
            if (!$id || !$this->query("UPDATE club_users SET password_hash=?,verified_at=?,status='active' WHERE id=? AND role=? AND status='pending' AND verified_at IS NULL", [$hash,$now,$id,$role])->rowCount()
                || !$this->query('DELETE FROM club_tokens WHERE digest=? AND purpose=? AND expires_at>?', [$digest,$purpose,$now])->rowCount()) {
                throw new ClubError('This invitation is invalid or has expired.');
            }
            $this->query('DELETE FROM club_tokens WHERE user_id=?', [$id]);
            $this->audit($id, $role . '_activated', $id);
        });
    }

    public function confirm(array $data, bool $verify): void
    {
        $raw = (string) ($data['token'] ?? '');
        $purpose = $verify ? 'verify' : 'reset';
        if (!preg_match('/\A[a-f0-9]{64}\z/', $raw)) throw new ClubError('This link is invalid or has expired.');
        $hash = $verify ? null : WaterfrontIdentityRepository::hash(self::password($data['password'] ?? ''));
        $this->transaction(function () use ($raw, $purpose, $verify, $hash) {
            $digest = hash('sha256', $raw);
            $id = $this->query('SELECT user_id FROM club_tokens WHERE digest=? AND purpose=? AND expires_at>?', [$digest, $purpose, time()])->fetchColumn();
            if (!$id) throw new ClubError('This link is invalid or has expired.');
            $this->query('UPDATE club_users SET status=status WHERE id=?', [$id]);
            if ($this->query('DELETE FROM club_tokens WHERE digest=? AND purpose=? AND expires_at>?', [$digest, $purpose, time()])->rowCount() !== 1) {
                throw new ClubError('This link is invalid or has expired.');
            }
            if ($verify) {
                $this->query('UPDATE club_users SET verified_at=? WHERE id=? AND verified_at IS NULL AND status<>?', [time(), $id, 'suspended']);
                $this->query("DELETE FROM club_tokens WHERE user_id=? AND purpose='verify'", [$id]);
            } else {
                $this->query('UPDATE club_users SET password_hash=? WHERE id=? AND verified_at IS NOT NULL AND status<>?', [$hash, $id, 'suspended']);
                $this->query("DELETE FROM club_tokens WHERE user_id=? AND purpose IN ('reset','session','confirm-email')", [$id]);
            }
        });
    }

    private function lockMemberAccount(array $member, string $password): void
    {
        if (($member['role'] ?? '') !== 'member') throw new ClubError('These settings are for Waterfront members.',403);
        $this->query('UPDATE club_users SET status=status WHERE id=?',[$member['id']]);
        $account = $this->identity->byEmail($member['email']);
        if (($account['id'] ?? null)!==$member['id'] || $account['role']!=='member' || !$account['is_active']
            || !WaterfrontIdentityRepository::matches($password,$account['password'])) {
            throw new ClubError('Enter your current password.',403);
        }
    }

    public function changePassword(array $member, string $current, string $next, string $repeat): void
    {
        $this->rate('password-change',$member['id'],5,900);
        if ($next!==$repeat) throw new ClubError('The new passwords do not match.');
        $next = self::password($next);
        if ($current===$next) throw new ClubError('Choose a different password.');
        $this->transaction(function () use ($member,$current,$next) {
            $this->lockMemberAccount($member,$current);
            $this->query('UPDATE club_users SET password_hash=? WHERE id=?',[WaterfrontIdentityRepository::hash($next),$member['id']]);
            $this->query('DELETE FROM club_tokens WHERE user_id=?',[$member['id']]);
            $this->audit($member['id'],'member_password_changed',$member['id']);
        });
    }

    public function requestEmailChange(array $member, string $password, string $newEmail): void
    {
        $this->rate('email-change',$member['id'],5,900);
        $email = self::email($newEmail);
        $link = $this->transaction(function () use ($member,$password,$email) {
            $this->lockMemberAccount($member,$password);
            if ($email===$member['email']) throw new ClubError('Enter a different email address.');
            if ($this->identity->byEmail($email)) throw new ClubError('This email address is unavailable.',409);
            $this->query("DELETE FROM club_tokens WHERE user_id=? AND purpose='confirm-email'",[$member['id']]);
            // Bind the request to the new address without putting the address in the link.
            return $this->token($member['id'],'confirm-email',3600,$email);
        });
        try {
            ($this->sendLink)($email,'confirm-email',$link);
        } catch (Throwable $e) {
            $this->query("DELETE FROM club_tokens WHERE digest=? AND purpose='confirm-email'",[hash('sha256',$link.$email)]);
            throw new ClubError('We could not send the confirmation email. Your current sign-in email is still active.',503);
        }
    }

    public function confirmEmailChange(string $token, string $newEmail): void
    {
        $email = self::email($newEmail);
        $invalid = 'Check the new email address and use your latest confirmation link within one hour.';
        if (!preg_match('/\A[a-f0-9]{64}\z/D',$token)) throw new ClubError($invalid);
        $digest = hash('sha256',$token.$email);
        try {
            $this->transaction(function () use ($digest,$email,$invalid) {
                $id = $this->query("SELECT user_id FROM club_tokens WHERE digest=? AND purpose='confirm-email' AND expires_at>?",[$digest,time()])->fetchColumn();
                if (!$id) throw new ClubError($invalid);
                $this->query('UPDATE club_users SET status=status WHERE id=?',[$id]);
                if (!$this->query("DELETE FROM club_tokens WHERE digest=? AND purpose='confirm-email' AND expires_at>?",[$digest,time()])->rowCount()) {
                    throw new ClubError($invalid);
                }
                if (!$this->query("UPDATE club_users SET email=?,verified_at=? WHERE id=? AND role='member' AND verified_at IS NOT NULL AND status IN ('pending','active')",
                    [$email,time(),$id])->rowCount()) throw new ClubError($invalid);
                $this->query('DELETE FROM club_tokens WHERE user_id=?',[$id]);
                $this->audit($id,'member_email_changed',$id);
            });
        } catch (PDOException $e) {
            if ((string)$e->getCode()==='23000') throw new ClubError('This email address is unavailable.',409);
            throw $e;
        }
    }

    public function login(array $data): array
    {
        $email = self::email($data['email'] ?? '');
        $this->rate('login-email', $email, 8, 900);
        $user = $this->identity->byEmail($email);
        $password = (string) ($data['password'] ?? '');
        if (!WaterfrontIdentityRepository::matches($password, $user['password'] ?? null) || $user['status'] === 'suspended') {
            throw new ClubError('The email or password was not accepted.', 401);
        }
        if (!$user['verified_at']) throw new ClubError('Verify your email before signing in.', 403);
        if ((int) $user['is_active'] !== 1) throw new ClubError('The email or password was not accepted.', 401);
        return ['token' => $this->token($user['id'], 'session', 86400 * 30), 'user' => self::profile($this->effectiveMembership($user))];
    }

    public function user(string $token): ?array
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) return null;
        $user = $this->identity->bySession(hash('sha256', $token), time());
        return $user ? $this->effectiveMembership($user) : null;
    }

    private function effectiveMembership(array $user): array
    {
        if (($user['role'] ?? '') === 'member' && ($user['status'] ?? '') === 'active'
            && !$this->memberAccess()->active($user['id'])) {
            $user['status']='expired';
        }
        return $user;
    }

    public function logout(string $token): void
    {
        $this->query("DELETE FROM club_tokens WHERE digest=? AND purpose='session'", [hash('sha256', $token)]);
    }

    public static function profile(array $user): array
    {
        return array_intersect_key($user, array_flip(['id', 'name', 'email', 'role', 'status']));
    }

    public function updateProfile(array $u, array $data): array
    {
        $u['name'] = self::name($data['name'] ?? '');
        $this->query('UPDATE club_users SET name=? WHERE id=?', [$u['name'], $u['id']]);
        return self::profile($u);
    }

    public function applicationContact(array $u): array
    {
        if (($u['role'] ?? '')!=='member' || empty($u['verified_at'])) throw new ClubError('Member access is required.',403);
        $contact = $this->query('SELECT contact_email,phone FROM club_user_contacts WHERE user_id=?',[$u['id']])->fetch();
        return ['email'=>($contact['contact_email'] ?? '') ?: $u['email'], 'phone'=>$contact['phone'] ?? ''];
    }

    // Called under the same member lock as the application save and Level 1 approval.
    public function saveApplicationContact(array $u, array $data, ?string $phone): void
    {
        if (!$this->db->inTransaction()) throw new LogicException('Save contact details with the application.');
        $field=static fn(string $key):string=>is_string($data[$key] ?? null)?trim($data[$key]):'';
        if (isset($data['name'])) $this->updateProfile($u,['name'=>$field('name')]);
        if (isset($data['county'])) {
            $county = $field('county');
            if ($county!==$this->memberRegion($u)['county']) {
                if (!in_array($county,$this->serviceArea()->enabled(),true)) throw new ClubError('Choose a county in the club’s service area.');
                $this->updateCounty($u,$u['id'],$county);
            }
        }
        if (isset($data['area'])) {
            $this->community()->saveArea($u,$field('area'));
            if (MemberProfiles::enabled()) $this->memberProfiles()->saveCountyVisibility($u,($data['show_county'] ?? '')==='1');
        }
        $existing = $this->applicationContact($u);
        $email = isset($data['contact_email']) ? self::email($field('contact_email')) : $existing['email'];
        if ($phone!==null || $email!==$u['email'] || $existing['email']!==$u['email'] || $existing['phone']!=='') {
            $this->saveContact($u['id'],$phone ?? $existing['phone'],$email===$u['email']?'':$email);
        }
    }

    private function saveContact(string $id, string $phone, string $email): void
    {
        $upsert=$this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'
            ? 'ON DUPLICATE KEY UPDATE phone=VALUES(phone),contact_email=VALUES(contact_email),updated_at=VALUES(updated_at)'
            : 'ON CONFLICT(user_id) DO UPDATE SET phone=excluded.phone,contact_email=excluded.contact_email,updated_at=excluded.updated_at';
        $this->query("INSERT INTO club_user_contacts (user_id,phone,contact_email,updated_at) VALUES (?,?,?,?) $upsert",[$id,$phone,$email,time()]);
    }

    public function memberRegion(array $u): array
    {
        if ($u['role'] !== 'member' || !in_array($u['status'], ['pending','active'], true)) return ['county'=>'','referral_code'=>'','referrals'=>0];
        $row = $this->query('SELECT county,referral_code FROM club_member_regions WHERE user_id=?',[$u['id']])->fetch();
        if ($u['status'] === 'pending') return ['county'=>$row['county'] ?? '','referral_code'=>'','referrals'=>0];
        return [
            'county'=>$row['county'] ?? '',
            'referral_code'=>$row['referral_code'] ?? '',
            'referrals'=>(int)$this->query('SELECT COUNT(*) FROM club_member_regions r JOIN club_users u ON u.id=r.user_id
                WHERE r.referred_by=? AND u.verified_at IS NOT NULL',[$u['id']])->fetchColumn(),
        ];
    }

    private function capacityRow(string $scope): int
    {
        $default = $scope === 'total' ? 600 : 200;
        $driver = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME);
        $insert = $driver === 'mysql' ? 'INSERT IGNORE INTO club_capacities (scope,max_members) VALUES (?,?)'
            : 'INSERT OR IGNORE INTO club_capacities (scope,max_members) VALUES (?,?)';
        $this->query($insert,[$scope,$default]);
        return (int)$this->query('SELECT max_members FROM club_capacities WHERE scope=?' . ($driver === 'mysql' ? ' FOR UPDATE' : ''),[$scope])->fetchColumn();
    }

    private function capacityGuard(string $county, string $memberId): void
    {
        if (!isset($this->serviceArea()->configured()[$county])) throw new ClubError('Assign a service area county before approving access.',409);
        $totalLimit = $this->capacityRow('total');
        $countyLimit = $this->capacityRow($county);
        $active=MemberAccess::activeSql('u',time());
        $total = (int)$this->query("SELECT COUNT(*) FROM club_users u WHERE $active AND u.id<>?",[$memberId])->fetchColumn();
        $inCounty = (int)$this->query("SELECT COUNT(*) FROM club_member_regions r JOIN club_users u ON u.id=r.user_id
            WHERE r.county=? AND $active AND u.id<>?",[$county,$memberId])->fetchColumn();
        if ($total >= $totalLimit || $inCounty >= $countyLimit)
            throw new ClubError('This county or the club has reached its current capacity.',409);
    }

    public function guardAnnualCapacity(string $county, string $memberId): void
    {
        if (!$this->db->inTransaction()) throw new LogicException('Annual capacity must be checked under a transaction.');
        if (!$this->memberAccess()->active($memberId)) $this->capacityGuard($county,$memberId);
    }

    public function capacities(array $u): array
    {
        $this->staffOnly($u,true);
        $active=MemberAccess::activeSql('u',time());
        $counts = ['total'=>(int)$this->query("SELECT COUNT(*) FROM club_users u WHERE $active")->fetchColumn()];
        foreach (array_keys($this->serviceArea()->configured()) as $county) $counts[$county] = (int)$this->query("SELECT COUNT(*) FROM club_member_regions r JOIN club_users u ON u.id=r.user_id
            WHERE r.county=? AND $active",[$county])->fetchColumn();
        $limits = ['total'=>600,'Broward'=>200,'Miami-Dade'=>200,'Palm Beach'=>200];
        foreach ($this->query('SELECT scope,max_members FROM club_capacities')->fetchAll() as $row)
            if (array_key_exists($row['scope'],$limits)) $limits[$row['scope']] = (int)$row['max_members'];
        return ['active'=>$counts,'limits'=>$limits];
    }

    public function setCapacity(array $u, string $scope, int $limit): void
    {
        $this->staffOnly($u,true);
        if (($scope !== 'total' && !isset($this->serviceArea()->configured()[$scope])) || $limit < 1 || $limit > 10000)
            throw new ClubError('Choose a valid county and capacity.');
        $this->transaction(function () use ($u,$scope,$limit) {
            $this->capacityRow($scope);
            $counts = $this->capacities($u)['active'];
            if ($limit < $counts[$scope]) throw new ClubError('Capacity cannot be lower than current active membership.',409);
            $this->query('UPDATE club_capacities SET max_members=? WHERE scope=?',[$limit,$scope]);
            $this->audit($u['id'],'capacity_updated',$scope);
        });
    }

    public function setCounty(array $u, string $id, string $county): void
    {
        $this->staffOnly($u,true);
        if (!in_array($county, $this->serviceArea()->enabled(), true)) throw new ClubError('Choose a county in the club’s service area.');
        $this->transaction(function () use ($u,$id,$county) {
            $this->query("UPDATE club_users SET status=status WHERE id=? AND role='member'",[$id]);
            $this->updateCounty($u,$id,$county);
        });
    }

    private function updateCounty(array $u, string $id, string $county): void
    {
        if (!$this->query("SELECT 1 FROM club_users WHERE id=? AND role='member'",[$id])->fetchColumn()) throw new ClubError('Member not found.',404);
        if ($this->memberAccess()->active($id)) $this->capacityGuard($county,$id);
        if ($this->query('SELECT 1 FROM club_member_regions WHERE user_id=?',[$id])->fetchColumn()) {
            $this->query('UPDATE club_member_regions SET county=? WHERE user_id=?',[$county,$id]);
        } else {
            $this->query('INSERT INTO club_member_regions (user_id,county,referral_code) VALUES (?,?,?)',
                [$id,$county,strtoupper(substr(self::issueId(),0,10))]);
        }
        $this->audit($u['id'],'member_county_updated',$id);
    }

    public function deleteAccount(array $u, mixed $password, bool $retainRecords=false): void
    {
        $this->transaction(function () use ($u,$password,$retainRecords) {
            $this->lockMemberAccount($u,(string)$password);
            $id = $u['id'];
            $this->subscriptions()->cancelForRemoval($id);
            $hasSales=$this->query("SELECT 1 FROM club_ticket_sales WHERE user_id=? AND status<>'cancelled' LIMIT 1",[$id])->fetchColumn();
            $this->query("DELETE FROM club_ticket_sales WHERE user_id=? AND status='cancelled'",[$id]);
            $this->query('DELETE FROM club_event_messages WHERE member_id=?',[$id]);
            $protected = $this->query("SELECT o.id FROM club_membership_offers o WHERE o.user_id=? AND (
                o.state='signed' OR o.signed_at IS NOT NULL
                OR EXISTS (SELECT 1 FROM club_membership_checkouts c WHERE c.offer_id=o.id)
                OR EXISTS (SELECT 1 FROM club_membership_sandbox_checkouts c WHERE c.offer_id=o.id)
                OR EXISTS (SELECT 1 FROM club_membership_verified_payments p WHERE p.offer_id=o.id)
                OR EXISTS (SELECT 1 FROM club_membership_sandbox_payments p WHERE p.offer_id=o.id)
                OR EXISTS (SELECT 1 FROM club_membership_terms t WHERE t.offer_id=o.id)
                OR EXISTS (SELECT 1 FROM club_sponsor_terms t WHERE t.offer_id=o.id)
            )",[$id])->fetchAll(PDO::FETCH_COLUMN);
            if (($protected || $hasSales) && !$retainRecords) {
                throw new ClubError('Confirm account deletion in Settings. Signed agreements and payment records are retained.',409);
            }
            // Release free reservations and promote a waitlisted member when applicable.
            $eventIds = $this->query('SELECT experience_id FROM club_reservations WHERE user_id=? ORDER BY experience_id', [$u['id']])->fetchAll(PDO::FETCH_COLUMN);
            foreach ($eventIds as $eventId) {
                $event = $this->lockEvent($eventId);
                $this->release($u['id'], $event);
            }
            $this->query('DELETE FROM club_partner_codes WHERE member_id=?', [$u['id']]);
            $this->query('DELETE FROM club_audit WHERE subject=?', [$u['id']]);
            if ($protected || $hasSales || $this->subscriptions()->latest($id)) {
                $this->retainMembershipRecords($id,$protected);
            } else {
                $this->query('DELETE FROM club_membership_offers WHERE user_id=?',[$id]);
                $this->query("DELETE FROM club_users WHERE id=? AND role='member'", [$id]);
            }
            $this->audit(null, 'member_deleted', null);
        });
    }

    /** Keep the reference required by immutable agreements and payments, with no usable identity. */
    private function retainMembershipRecords(string $id, array $offers): void
    {
        if ($offers) {
            $placeholders = implode(',',array_fill(0,count($offers),'?'));
            $this->query("DELETE FROM club_membership_offers WHERE user_id=? AND id NOT IN ($placeholders)",[$id,...$offers]);
        }
        $this->query('DELETE FROM club_membership_requests WHERE user_id=? AND id NOT IN
            (SELECT request_id FROM club_membership_offers WHERE user_id=?)',[$id,$id]);
        foreach (['club_sponsor_publications','club_sponsor_follows','club_community_locations','club_tokens','club_member_regions','club_user_contacts','club_member_invites','club_application_profiles',
            'club_membership_paths','club_sponsor_profiles','club_complimentary_terms','club_reservations','club_editorial_marks',
            'club_notices','club_profiles','club_connection_visibility','club_profile_details','club_profile_links','club_profile_images'] as $table) {
            $this->query("DELETE FROM $table WHERE user_id=?",[$id]);
        }
        $this->query('DELETE FROM club_host_contacts WHERE owner_id=?',[$id]);
        $this->query('DELETE FROM club_host_guests WHERE user_id=? OR experience_id IN (SELECT experience_id FROM club_experience_hosts WHERE user_id=?)',[$id,$id]);
        $this->query('DELETE FROM club_photos WHERE uploader_id=?',[$id]);
        $this->query('DELETE FROM club_connections WHERE member_a=? OR member_b=?',[$id,$id]);
        $this->query('DELETE FROM club_blocks WHERE actor_id=? OR blocked_id=?',[$id,$id]);
        $this->query('DELETE FROM club_photo_tags WHERE recipient_id=?',[$id]);
        $this->query('DELETE FROM club_photo_reports WHERE reporter_id=?',[$id]);
        $this->query('DELETE FROM club_member_reports WHERE reporter_id=?',[$id]);
        $this->query('DELETE FROM club_experience_reports WHERE member_id=?',[$id]);
        $this->query('UPDATE club_member_regions SET referred_by=NULL WHERE referred_by=?',[$id]);
        $this->query('UPDATE club_experience_hosts SET user_id=NULL WHERE user_id=?',[$id]);
        $this->query('UPDATE club_partner_accounts SET user_id=NULL WHERE user_id=?',[$id]);
        $this->query('UPDATE club_audit SET actor_id=NULL WHERE actor_id=?',[$id]);
        $this->query("UPDATE club_users SET name='Deleted member',email=?,password_hash='',role='archive',
            status='suspended',verified_at=NULL,terms_version='',terms_at=0 WHERE id=?",['deleted-'.$id.'@waterfront.invalid',$id]);
    }

    public function staffOnly(array $u, bool $admin = false): void
    {
        if (!in_array($u['role'], $admin ? ['admin'] : ['admin', 'staff'], true) || $u['status'] !== 'active') {
            throw new ClubError('This area is restricted.', 403);
        }
    }

    public function applicants(array $u, string $search = '', bool $includeSuspended = true): array
    {
        $this->staffOnly($u, true);
        $term = strtolower(trim($search));
        $term = '%' . strtr(substr($term, 0, 120), ['!'=>'!!','%'=>'!%','_'=>'!_']) . '%';
        $active=MemberAccess::activeSql('u',time());
        return $this->query("SELECT u.id,u.name,u.email,u.status,u.verified_at,COALESCE(r.county,'') AS county,
            CASE WHEN u.status='active' AND NOT $active THEN 'expired' ELSE u.status END AS access_status
            FROM club_users u LEFT JOIN club_member_regions r ON r.user_id=u.id
            WHERE u.role='member' AND u.verified_at IS NOT NULL AND (?=1 OR u.status<>'suspended')
            AND (LOWER(u.name) LIKE ? ESCAPE '!' OR LOWER(u.email) LIKE ? ESCAPE '!') ORDER BY u.created_at DESC LIMIT 100", [$includeSuspended?1:0,$term,$term])->fetchAll();
    }

    public function managedMembers(array $admin, string $search = '', string $program = ''): array
    {
        $this->staffOnly($admin, true);
        $term = '%' . strtr(substr(strtolower(trim($search)), 0, 120), ['!'=>'!!','%'=>'!%','_'=>'!_']) . '%';
        $filter = isset(MembershipBilling::PROGRAMS[$program]) ? $program : '';
        $active = MemberAccess::activeSql('u', time());
        return $this->query("SELECT u.id,u.name,u.email,u.status,u.verified_at,COALESCE(r.county,'') AS county,
            CASE WHEN u.status='active' AND NOT $active THEN 'expired' ELSE u.status END AS access_status,
            COALESCE(p.program,i.program) AS program, COALESCE(org.organization,i.organization) AS organization,
            org.state AS organization_state,i.invited_at, pa.partner_id, COALESCE(NULLIF(c.contact_email,''),u.email) AS contact_email,
            COALESCE(c.phone,a.phone,i.phone,(SELECT w.phone FROM club_website_requests w
                WHERE w.email=u.email AND u.verified_at IS NOT NULL AND w.phone<>'' ORDER BY w.received_at DESC,w.id DESC LIMIT 1)) AS phone,
            a.updated_at AS application_profile_at, m.id AS request_id,m.kind AS request_kind,m.state AS review_state,
            o.id AS offer_id,o.state AS offer_state,v.verified_at AS payment_at,
            CASE WHEN sb.verified_at IS NOT NULL OR SUBSTR(v.provider_session,1,8)='cs_test_' THEN 1 ELSE 0 END AS sandbox_payment,
            t.ends_at AS offer_ends_at,g.grant_type
            FROM club_users u LEFT JOIN club_member_regions r ON r.user_id=u.id
            LEFT JOIN club_membership_paths p ON p.user_id=u.id
            LEFT JOIN club_member_invites i ON i.user_id=u.id
            LEFT JOIN club_user_contacts c ON c.user_id=u.id
            LEFT JOIN club_partner_accounts pa ON pa.user_id=u.id
            LEFT JOIN club_sponsor_profiles org ON org.user_id=u.id
            LEFT JOIN club_application_profiles a ON a.user_id=u.id
            LEFT JOIN club_membership_requests m ON m.id=(SELECT recent.id FROM club_membership_requests recent
                WHERE recent.user_id=u.id ORDER BY recent.created_at DESC,recent.kind DESC,recent.id DESC LIMIT 1)
            LEFT JOIN club_membership_offers o ON o.request_id=m.id
            LEFT JOIN club_membership_verified_payments v ON v.offer_id=o.id
            LEFT JOIN club_membership_sandbox_payments sb ON sb.offer_id=o.id
            LEFT JOIN club_membership_terms t ON t.offer_id=o.id
            LEFT JOIN club_manual_membership_grants g ON g.offer_id=o.id
            WHERE u.role='member' AND u.status<>'suspended' AND (?='' OR COALESCE(p.program,i.program)=?)
            AND (LOWER(u.name) LIKE ? ESCAPE '!' OR LOWER(u.email) LIKE ? ESCAPE '!' OR LOWER(c.contact_email) LIKE ? ESCAPE '!'
                OR LOWER(COALESCE(org.organization,i.organization)) LIKE ? ESCAPE '!')
            ORDER BY u.created_at DESC,u.id DESC LIMIT 100", [$filter,$filter,$term,$term,$term,$term])->fetchAll();
    }

    public function operators(array $u, string $search = '', bool $includeSuspended = true): array
    {
        $this->staffOnly($u, true);
        $term = '%' . strtr(substr(strtolower(trim($search)), 0, 120), ['!'=>'!!','%'=>'!%','_'=>'!_']) . '%';
        return $this->query("SELECT id,name,email,role,status,verified_at,created_at FROM club_users
            WHERE role IN ('admin','staff') AND (?=1 OR status<>'suspended') AND (LOWER(name) LIKE ? ESCAPE '!' OR LOWER(email) LIKE ? ESCAPE '!')
            ORDER BY created_at DESC,id LIMIT 100", [$includeSuspended?1:0,$term,$term])->fetchAll();
    }

    public function suspendedUsers(array $u, string $search = ''): array
    {
        $this->staffOnly($u, true);
        $term = '%' . strtr(substr(strtolower(trim($search)), 0, 120), ['!'=>'!!','%'=>'!%','_'=>'!_']) . '%';
        return $this->query("SELECT u.id,u.name,u.email,u.role,u.status,u.verified_at,COALESCE(r.county,'') AS county
            FROM club_users u LEFT JOIN club_member_regions r ON r.user_id=u.id
            WHERE u.status='suspended' AND (LOWER(u.name) LIKE ? ESCAPE '!' OR LOWER(u.email) LIKE ? ESCAPE '!')
            ORDER BY u.created_at DESC,u.id LIMIT 100", [$term,$term])->fetchAll();
    }

    public function renameUser(array $u, string $id, string $name): void
    {
        $this->staffOnly($u, true);
        $name = self::name($name);
        $this->transaction(function () use ($u,$id,$name) {
            if (!$this->query('SELECT 1 FROM club_users WHERE id=?',[$id])->fetchColumn()) {
                throw new ClubError('User not found.',404);
            }
            $this->query('UPDATE club_users SET name=? WHERE id=?',[$name,$id]);
            $this->audit($u['id'],'user_renamed',$id);
        });
    }

    public function managedAccount(array $admin, string $id): array
    {
        $this->staffOnly($admin,true);
        return $this->query("SELECT u.id,u.role,u.name,u.email,u.verified_at,u.status,COALESCE(r.county,'') AS county,
            COALESCE(c.phone,a.phone,i.phone,(SELECT w.phone FROM club_website_requests w WHERE w.email=u.email
                AND u.verified_at IS NOT NULL AND w.phone<>'' ORDER BY w.received_at DESC,w.id DESC LIMIT 1),'') AS phone,
            COALESCE(c.contact_email,'') AS contact_email,
            COALESCE(p.program,i.program) AS program, i.invited_at,
            s.organization,s.description,s.website,s.state AS organization_state
            FROM club_users u LEFT JOIN club_user_contacts c ON c.user_id=u.id
            LEFT JOIN club_member_regions r ON r.user_id=u.id LEFT JOIN club_member_invites i ON i.user_id=u.id
            LEFT JOIN club_membership_paths p ON p.user_id=u.id LEFT JOIN club_application_profiles a ON a.user_id=u.id
            LEFT JOIN club_sponsor_profiles s ON s.user_id=u.id WHERE u.id=?",[$id])->fetch()
            ?: throw new ClubError('User not found.',404);
    }

    public function updateManagedAccount(array $admin, string $id, array $data): void
    {
        $this->staffOnly($admin,true);
        $field=static fn(string $key):string=>is_string($data[$key] ?? null)?trim($data[$key]):'';
        $name=self::name($field('name'));
        $phone=$field('phone');
        $phone=$phone!=='' ? WebsiteRequests::normalizePhone($phone) : '';
        $contactEmail=$field('contact_email');
        $contactEmail=$contactEmail!=='' ? self::email($contactEmail) : '';
        $county=$field('county');
        $this->transaction(function () use ($admin,$id,$data,$name,$phone,$contactEmail,$county) {
            $this->query('UPDATE club_users SET status=status WHERE id=?',[$id]);
            $current=$this->managedAccount($admin,$id);
            $this->query('UPDATE club_users SET name=? WHERE id=?',[$name,$id]);
            if ($phone!==$current['phone'] || $contactEmail!==$current['contact_email']) {
                $this->saveContact($id,$phone,$contactEmail);
            }
            if ($current['role']==='member' && $county!==$current['county']) {
                if (!in_array($county,$this->serviceArea()->enabled(),true)) throw new ClubError('Choose an enabled service county.');
                $this->updateCounty($admin,$id,$county);
            }
            if ($current['organization_state']!==null && array_key_exists('organization',$data)) {
                [$organization,$description,$website]=Sponsors::organizationDetails($data);
                $this->query('UPDATE club_sponsor_profiles SET organization=?,description=?,website=?,updated_at=? WHERE user_id=?',
                    [$organization,$description,$website,time(),$id]);
            }
            $this->audit($admin['id'],'user_contact_updated',$id);
        });
    }

    public function setOperatorStatus(array $u, string $id, string $status): void
    {
        $this->staffOnly($u, true);
        if (!in_array($status,['active','suspended'],true)) throw new ClubError('Choose a valid status.');
        $this->transaction(function () use ($u,$id,$status) {
            $operator = $this->query("SELECT role,status,verified_at FROM club_users WHERE id=? AND role IN ('admin','staff')",[$id])->fetch();
            if (!$operator || $operator['status']===$status) throw new ClubError('No eligible team member was updated.',404);
            if ($id===$u['id']) throw new ClubError('You cannot change your own administrator access here.',403);
            if ($status==='suspended' && $operator['role']==='admin'
                && (int)$this->query("SELECT COUNT(*) FROM club_users WHERE role='admin' AND status='active' AND verified_at IS NOT NULL")->fetchColumn()<=1) {
                throw new ClubError('The last active administrator cannot be suspended.',409);
            }
            $next = $status==='active' && $operator['verified_at']===null ? 'pending' : $status;
            $this->query('UPDATE club_users SET status=? WHERE id=?',[$next,$id]);
            $this->query('DELETE FROM club_tokens WHERE user_id=?',[$id]);
            if ($status==='suspended' && $operator['role']==='staff') {
                $this->query('DELETE FROM club_staff_assignments WHERE user_id=?',[$id]);
            }
            $this->audit($u['id'],'operator_'.$next,$id);
        });
    }

    public function restoreSuspendedMember(array $u, string $id): void
    {
        $this->staffOnly($u, true);
        $this->transaction(function () use ($u,$id) {
            $member=$this->query("SELECT u.status,COALESCE(r.county,'') AS county FROM club_users u
                LEFT JOIN club_member_regions r ON r.user_id=u.id WHERE u.id=? AND u.role='member' AND u.verified_at IS NOT NULL",[$id])->fetch();
            if (!$member || $member['status']!=='suspended') throw new ClubError('No suspended member was updated.',404);
            $term=$this->memberAccess()->term($id);
            $next = ($term !== null ? $term['state'] !== 'active' : MembershipRequests::enabled()) ? 'pending' : 'active';
            if ($next==='active') $this->capacityGuard($member['county'],$id);
            $this->query("UPDATE club_users SET status=? WHERE id=? AND role='member' AND status='suspended'",[$next,$id]);
            $this->audit($u['id'],'member_restored_'.$next,$id);
            if ($next==='active') $this->notify($id,'access_approved','Your Waterfront club access is restored.');
        });
    }

    public function grantCourtesyTerm(array $actor, string $memberId, string $program, string $validThrough, string $reason,
        bool $reviewSponsor=false, bool $vendorVerified=false): void
    {
        $this->staffOnly($actor,true);
        if (!in_array($program,['member','sponsor'],true)) throw new ClubError('Choose a valid courtesy program.');
        $reason=trim($reason);
        if (mb_strlen($reason)<10 || mb_strlen($reason)>500 || str_contains($reason,"\0")) throw new ClubError('Enter a reason between 10 and 500 characters.');
        $zone=new DateTimeZone('America/New_York');
        $date=DateTimeImmutable::createFromFormat('!Y-m-d',$validThrough,$zone);
        if (!$date || $date->format('Y-m-d')!==$validThrough) throw new ClubError('Choose a valid date.');
        $end=$date->modify('+1 day')->getTimestamp();
        $this->transaction(function () use ($actor,$memberId,$program,$end,$reason,$zone,$reviewSponsor,$vendorVerified) {
            $this->query('UPDATE club_users SET status=status WHERE id=?',[$memberId]);
            if ($this->subscriptions()->running($memberId)) throw new ClubError('Cancel automatic renewal before granting a separate term.',409);
            $member=$this->query("SELECT u.status, r.county, COALESCE(p.program,i.program) AS program
                FROM club_users u LEFT JOIN club_member_regions r ON r.user_id=u.id
                LEFT JOIN club_membership_paths p ON p.user_id=u.id LEFT JOIN club_member_invites i ON i.user_id=u.id
                WHERE u.id=? AND u.role='member' AND u.verified_at IS NOT NULL",[$memberId])->fetch();
            if (!$member || !in_array($member['status'],['pending','active'],true)) throw new ClubError('Choose a verified, non-suspended Level 5 account.',409);
            if ($member['program'] && $member['program']!==$program) throw new ClubError('Use the program selected for this account.',409);
            $county=$member['county'] ?? '';
            if (!isset($this->serviceArea()->configured()[$county])) throw new ClubError('Assign a service area county before granting access.',409);
            $kind=$member['status']==='pending'?'initial':'renewal';
            $request=$this->query("SELECT id,state FROM club_membership_requests WHERE user_id=? AND kind=?
                ORDER BY created_at DESC,id DESC LIMIT 1",[$memberId,$kind])->fetch();
            if ($kind==='initial' && ($request['state']??'')==='declined') throw new ClubError('This application was declined.',409);
            $offer=null;
            if (($request['state']??'')==='offer_pending') {
                // Serialize with checkout creation before replacing an unpaid authorization.
                $this->query('UPDATE club_membership_offers SET state=state WHERE request_id=?',[$request['id']]);
                $offer=$this->billing()->offerForRequest($request['id']);
                if (!MembershipBilling::allowsCourtesy($offer,$program)) throw new ClubError('Resolve the current payment or agreement before granting access.',409);
            }
            if ($program==='sponsor') {
                if ($reviewSponsor && $kind==='initial' && $request && !$this->sponsors()->publication($memberId)) {
                    $this->sponsors()->approvePublication($actor,$request['id'],$vendorVerified);
                }
                $this->query('UPDATE club_sponsor_profiles SET state=state WHERE user_id=?',[$memberId]);
                $profile=$this->query('SELECT state FROM club_sponsor_profiles WHERE user_id=?',[$memberId])->fetchColumn();
                if ($profile!=='approved') throw new ClubError('Approve the organization profile before granting sponsor access.',409);
            }
            $duplicate=$this->query('SELECT 1 FROM club_complimentary_terms WHERE user_id=? AND program=? AND ends_at=?',[$memberId,$program,$end])->fetchColumn();
            if ($duplicate) return;
            $now=time();
            if (!$this->memberAccess()->active($memberId)) $this->capacityGuard($county,$memberId);
            $table=$program==='sponsor'?'club_sponsor_terms':'club_membership_terms';
            $priorAgreement=(int)$this->query("SELECT MAX(ends_at) FROM $table WHERE user_id=?",[$memberId])->fetchColumn();
            $priorGift=(int)$this->query('SELECT MAX(ends_at) FROM club_complimentary_terms WHERE user_id=? AND program=?',[$memberId,$program])->fetchColumn();
            $start=max($now,$priorAgreement,$priorGift);
            $latest=(new DateTimeImmutable('@'.$start))->setTimezone($zone)->modify('+2 years')->getTimestamp();
            if ($end<=$start || $end>$latest) throw new ClubError('The end date must be after the current term and within two years of the new start.',409);
            $grant=self::issueId();
            $this->query('INSERT INTO club_complimentary_terms (id,user_id,program,starts_at,ends_at,reason,recorded_by,recorded_at)
                VALUES (?,?,?,?,?,?,?,?)',[$grant,$memberId,$program,$start,$end,$reason,$actor['id'],$now]);
            $this->query("UPDATE club_users SET status='active' WHERE id=?",[$memberId]);
            if ($request && in_array($request['state'],['requested','offer_pending'],true)) {
                $this->query("UPDATE club_membership_requests SET state='fulfilled',decided_at=?,decided_by=?
                    WHERE id=? AND state=?",[$now,$actor['id'],$request['id'],$request['state']]);
                if ($offer['sandbox_at']??null) $this->audit($actor['id'],'sandbox_courtesy_fulfilled',$request['id']);
            }
            $this->audit($actor['id'],'courtesy_'.$program.'_granted',$grant);
            $this->notify($memberId,'access_approved','The club granted you complimentary '.$program.' access.');
        });
    }

    public const TOTALS = [
        'registered'=>'Registered members', 'verified'=>'Verified members', 'pending'=>'Pending approval',
        'active'=>'Active members', 'upcoming'=>'Upcoming experiences',
        'confirmed'=>'Confirmed reservations', 'arrivals'=>'Arrivals recorded',
    ];

    private static function totalFilter(string $key,int $now): string
    {
        return match($key) {
            'registered'=>"u.role='member'",
            'verified'=>"u.role='member' AND u.verified_at IS NOT NULL",
            'pending'=>"u.role='member' AND u.status='pending' AND u.verified_at IS NOT NULL
                AND NOT EXISTS (SELECT 1 FROM club_membership_requests m WHERE m.id=(SELECT recent.id
                    FROM club_membership_requests recent WHERE recent.user_id=u.id AND recent.kind='initial'
                    ORDER BY recent.created_at DESC,recent.id DESC LIMIT 1) AND m.state IN ('declined','fulfilled'))",
            'active'=>MemberAccess::activeSql('u',$now),
            'upcoming'=>"e.status='published' AND e.starts_at>$now",
            'confirmed'=>"r.status='confirmed'",
            'arrivals'=>'r.checked_in_at IS NOT NULL',
        };
    }

    public function overview(array $u): array
    {
        $this->staffOnly($u, true);
        $now = time();
        $totals=[];
        foreach (self::TOTALS as $key=>$label) {
            $table=match($key) {
                'confirmed','arrivals'=>'club_reservations r',
                'upcoming'=>'club_experiences e',
                default=>'club_users u',
            };
            $totals[$label]=(int)$this->query("SELECT COUNT(*) FROM $table WHERE ".self::totalFilter($key,$now))->fetchColumn();
        }
        return $totals;
    }

    public function totalRecords(array $admin,string $key,int $page): array
    {
        $this->staffOnly($admin,true);
        if (!isset(self::TOTALS[$key])) throw new ClubError('Unknown club total.',404);
        $now=time();
        $where=self::totalFilter($key,$now);
        $offset=(max(1,min($page,10000))-1)*30;
        $sql=match($key) {
            'confirmed','arrivals'=>"SELECT r.user_id,u.name,r.status,r.checked_in_at,e.id AS experience_id,e.title,e.starts_at,e.status AS event_status,a.archived_at
                FROM club_reservations r JOIN club_users u ON u.id=r.user_id JOIN club_experiences e ON e.id=r.experience_id
                LEFT JOIN club_archived_experiences a ON a.experience_id=e.id
                WHERE $where ORDER BY e.starts_at DESC, u.name, r.id",
            'upcoming'=>"SELECT e.id AS experience_id,e.title,e.starts_at,e.status AS event_status,a.archived_at
                FROM club_experiences e LEFT JOIN club_archived_experiences a ON a.experience_id=e.id
                WHERE $where ORDER BY e.starts_at,e.id",
            default=>"SELECT u.id AS user_id,u.name,u.email,u.verified_at,u.status,
                COALESCE(p.program,i.program,CASE WHEN sp.user_id IS NOT NULL THEN 'sponsor' END) AS program,
                CASE WHEN u.status='active' AND NOT ".MemberAccess::activeSql('u',$now)." THEN 'expired' ELSE u.status END AS access_status
                FROM club_users u LEFT JOIN club_membership_paths p ON p.user_id=u.id
                LEFT JOIN club_sponsor_profiles sp ON sp.user_id=u.id
                LEFT JOIN club_member_invites i ON i.user_id=u.id WHERE $where ORDER BY u.name,u.id",
        };
        return $this->query("$sql LIMIT 30 OFFSET $offset")->fetchAll();
    }

    public function setMember(array $u, string $id, string $status): void
    {
        $this->staffOnly($u, true);
        if (!in_array($status, ['active', 'suspended'], true)) throw new ClubError('Choose a valid status.');
        if ($status === 'active' && MembershipRequests::enabled()) {
            throw new ClubError('Access cannot be activated before the membership contract and verified payment.', 409);
        }
        $this->transaction(function () use ($u, $id, $status) {
            $member = $this->query("SELECT u.status,COALESCE(r.county,'') AS county FROM club_users u
                LEFT JOIN club_member_regions r ON r.user_id=u.id WHERE u.id=? AND u.role='member' AND u.verified_at IS NOT NULL",[$id])->fetch();
            if (!$member || $member['status'] === $status) throw new ClubError('No eligible member was updated.',404);
            if ($status === 'active') $this->capacityGuard($member['county'],$id);
            if (!$this->query("UPDATE club_users SET status=? WHERE id=? AND role='member' AND verified_at IS NOT NULL AND status<>?", [$status, $id, $status])->rowCount()) {
                throw new ClubError('No eligible member was updated.', 404);
            }
            if ($status === 'suspended') {
                $this->subscriptions()->cancelForRemoval($id);
                $this->query("UPDATE club_client_saved_payment_methods SET revoked_at=?,phone_authorized_at=NULL,state='removed',is_default=0 WHERE user_id=? AND state IN ('active','pending')",[time(),$id]);
                $this->query('DELETE FROM club_tokens WHERE user_id=?', [$id]);
                // A suspended attendee must not regain old private connections on restoration.
                $this->query('DELETE FROM club_connections WHERE member_a=? OR member_b=?', [$id,$id]);
                $this->query('UPDATE club_connection_visibility SET enabled=0 WHERE user_id=?', [$id]);
                $eventIds = $this->query('SELECT experience_id FROM club_reservations WHERE user_id=? ORDER BY experience_id', [$id])->fetchAll(PDO::FETCH_COLUMN);
                foreach ($eventIds as $eventId) $this->release($id, $this->lockEvent($eventId));
            }
            $this->audit($u['id'], 'member_' . $status, $id);
            if ($status === 'active') $this->notify($id, 'access_approved', 'Your Waterfront club access is approved.');
        });
    }

    public function audit(?string $actor, string $action, ?string $subject): void
    {
        $this->query('INSERT INTO club_audit (id,actor_id,action,subject,created_at) VALUES (?,?,?,?,?)',
            [self::issueId(), $actor, $action, $subject, time()]);
    }

    public function paidPreview(array $member): bool
    {
        return $this->webDiscovery && ($member['status']??'')==='pending' && $this->billing()->discoveryPreview($member);
    }

    public function experiences(bool $organizerChannels = false, string $viewer = '', string $hostId = '',bool $showCover=false): array
    {
        $hostEligible=self::organizerEligibleSql(time());
        $listingVisible="NOT EXISTS (SELECT 1 FROM club_sponsor_publications pub
            JOIN club_experience_hosts h ON h.experience_id=pub.first_experience_id
            WHERE pub.first_experience_id=e.id AND NOT $hostEligible)";
        $channels=$organizerChannels ? ',h.user_id AS host_id,h.organization AS host_organization,h.reviewed_at AS published_at,oc.checkout_url,oc.contact_kind,oc.contact_value,
            EXISTS (SELECT 1 FROM club_experience_images m WHERE m.experience_id=e.id AND m.slot=0) AS has_cover' : '';
        if ($showCover && !$organizerChannels) {
            $channels=',h.user_id AS host_id,h.organization AS host_organization,
                EXISTS (SELECT 1 FROM club_experience_images m WHERE m.experience_id=e.id AND m.slot=0) AS has_cover';
        }
        $ownHost=($organizerChannels || $showCover) && $viewer!=='' ? ',CASE WHEN h.user_id=? THEN 1 ELSE 0 END AS own_host' : '';
        $join=($organizerChannels || $showCover) ? " LEFT JOIN club_experience_hosts h ON h.experience_id=e.id AND h.review_state='approved' AND $hostEligible" : '';
        if ($organizerChannels) $join.=" LEFT JOIN club_experience_organizer_channels oc ON oc.experience_id=h.experience_id AND e.method='organizer'";
        if ($viewer!=='' && $join!=='') {
            $channels.=", (SELECT p.vendor_price FROM club_membership_paths p JOIN club_sponsor_details d ON d.user_id=p.user_id
                WHERE d.first_experience_id=e.id AND p.user_id=h.user_id) AS member_price";
        }
        $args=$ownHost!=='' ? [$viewer,time()] : [time()];
        $scope='';
        if ($hostId!=='') {
            if (!$organizerChannels) throw new InvalidArgumentException('Host listings require organizer access.');
            $scope=' AND h.user_id=? AND NOT EXISTS (SELECT 1 FROM club_archived_experiences ar WHERE ar.experience_id=e.id)';
            $args[]=$hostId;
        }
        if ($viewer!=='' && $join!=='') {
            $scope.=" AND NOT EXISTS (SELECT 1 FROM club_blocks b WHERE (b.actor_id=? AND b.blocked_id=h.user_id) OR (b.actor_id=h.user_id AND b.blocked_id=?))";
            array_push($args,$viewer,$viewer);
        }
        return $this->query("SELECT e.id,e.title,e.description,e.category,e.location,e.starts_at,e.ends_at,e.deadline,e.capacity,e.method$channels$ownHost,
            NOT EXISTS (SELECT 1 FROM club_experience_hosts owner WHERE owner.experience_id=e.id) AS club_event
            FROM club_experiences e$join WHERE e.status='published' AND e.ends_at>? AND $listingVisible $scope ORDER BY e.starts_at,e.id LIMIT 70",
            $args)->fetchAll();
    }

    private static function organizerEligibleSql(int $now): string
    {
        $visible= Sponsors::visibleSql('owner',$now,'h.experience_id');
        return "EXISTS (SELECT 1 FROM club_users owner JOIN club_sponsor_profiles sp ON sp.user_id=owner.id AND sp.state='approved'
            WHERE owner.id=h.user_id AND $visible)";
    }

    /** No host identifier is exposed unless the existing connection rules allow this peer. */
    public function experienceHostPeer(array $u, string $id): ?array
    {
        if (!Community::connectionsEnabled() || !MemberProfiles::enabled()) return null;
        $eligible=self::organizerEligibleSql(time());
        $host=$this->query("SELECT h.user_id FROM club_experience_hosts h
            JOIN club_experiences e ON e.id=h.experience_id
            WHERE e.id=? AND e.status='published' AND e.ends_at>? AND h.review_state='approved' AND $eligible",
            [$id,time()])->fetchColumn();
        if (!$host || $host===$u['id']) return null;
        try {
            return $this->community()->peer($u,$host);
        } catch (ClubError $error) {
            if ($error->status!==404) throw $error;
            return null;
        }
    }

    public function myExperiences(array $u): array
    {
        return $this->query('SELECT r.id,r.status,r.checked_in_at,e.title,e.location,e.starts_at,e.ends_at,e.method,e.id AS experience_id,e.status AS experience_status,
            g.reported_at,g.verified_at,
            CASE WHEN c.reservation_id IS NOT NULL THEN 1 ELSE 0 END AS complimentary,t.name AS ticket_type
            FROM club_reservations r JOIN club_experiences e ON e.id=r.experience_id LEFT JOIN club_courtesy_tickets c ON c.reservation_id=r.id
            LEFT JOIN club_host_guests g ON g.experience_id=r.experience_id AND g.user_id=r.user_id
            LEFT JOIN club_ticket_sales sale ON sale.id=r.id AND sale.status=\'paid\'
            LEFT JOIN club_event_ticket_types t ON t.id=COALESCE(c.ticket_type_id,sale.ticket_type_id)
            WHERE r.user_id=? ORDER BY e.starts_at DESC,r.id LIMIT 100', [$u['id']])->fetchAll();
    }

    private function lockEvent(string $id): array
    {
        // Acquires a row write lock on MySQL and a write transaction on SQLite.
        $this->query('UPDATE club_experiences SET capacity=capacity WHERE id=?', [$id]);
        return $this->query('SELECT * FROM club_experiences WHERE id=?', [$id])->fetch() ?: throw new ClubError('Experience not found.', 404);
    }

    public function reserve(array $u, string $id): string
    {
        if ($u['role'] !== 'member' || $u['status'] !== 'active') throw new ClubError('Your club access must be approved before reserving.', 403);
        return $this->transaction(function () use ($u, $id) {
            $this->query('UPDATE club_users SET status=status WHERE id=?', [$u['id']]);
            if (!$this->memberAccess()->active($u['id'])) throw new ClubError('Club access is required.', 403);
            $e = $this->lockEvent($id);
            $old = $this->query('SELECT id,status FROM club_reservations WHERE experience_id=? AND user_id=?', [$id, $u['id']])->fetch();
            $deadline = ($old['status'] ?? null) === 'invited' ? (int) $e['starts_at'] : min((int) $e['deadline'], (int) $e['starts_at']);
            if ($e['status'] !== 'published' || $e['method'] !== 'free' || time() >= $deadline) {
                throw new ClubError('This experience is not accepting free reservations.', 409);
            }
            if ($old && $old['status'] === 'invited') {
                $this->query("UPDATE club_reservations SET status='confirmed' WHERE id=? AND status='invited'", [$old['id']]);
                $this->notify($u['id'], 'rsvp_confirmed', $e['title']);
                return 'confirmed';
            }
            if ($old && $old['status'] !== 'cancelled') return $old['status'];
            $taken = $this->reservedCount($id);
            $status = $taken < (int) $e['capacity'] ? 'confirmed' : 'waitlist';
            if ($old) {
                $this->query('UPDATE club_reservations SET status=?,created_at=? WHERE id=?', [$status, time(), $old['id']]);
            } else {
                $this->query('INSERT INTO club_reservations (id,user_id,experience_id,status,created_at) VALUES (?,?,?,?,?)',
                    [self::issueId(), $u['id'], $id, $status, time()]);
            }
            $this->notify($u['id'], $status === 'confirmed' ? 'rsvp_confirmed' : 'joined_waitlist', $e['title']);
            return $status;
        });
    }

    public function requestOrganizerConfirmation(array $u, string $id, bool $paid=false): string
    {
        if ($u['role']!=='member' || $u['status']!=='active') throw new ClubError('Active club access is required.',403);
        $this->rate('organizer-confirmation-request',$u['id'],20,3600);
        return $this->transaction(function () use ($u,$id,$paid): string {
            $this->query('UPDATE club_users SET status=status WHERE id=?',[$u['id']]);
            if (!$this->memberAccess()->active($u['id'])) throw new ClubError('Active club access is required.',403);
            $event=$this->lockEvent($id);
            if ($event['status']!=='published' || $event['method']!=='organizer'
                || time()>=min((int)$event['deadline'],(int)$event['starts_at'])) {
                throw new ClubError('This experience is not accepting organizer confirmation requests.',409);
            }
            $eligibility=self::organizerEligibleSql(time());
            $host=$this->query("SELECT h.user_id FROM club_experience_hosts h
                WHERE h.experience_id=? AND h.review_state='approved' AND $eligibility",[$id])->fetchColumn();
            if (!$host || $host===$u['id']) throw new ClubError('This organizer confirmation is not available to your account.',403);
            if ($paid && !$this->query("SELECT 1 FROM club_experience_organizer_channels WHERE experience_id=? AND checkout_url<>''",[$id])->fetchColumn()) {
                throw new ClubError('This experience has no external payment link.',409);
            }
            $old=$this->query('SELECT id,status FROM club_reservations WHERE experience_id=? AND user_id=?',[$id,$u['id']])->fetch();
            if ($paid && ($old['status'] ?? '')!=='confirmed' && $this->recordExternalPayment($id,$u['id'],null)) {
                $this->notify($host,'host_payment_reported',$event['title']);
                $this->audit($u['id'],'external_payment_reported',$id);
            }
            if ($old && $old['status']!=='cancelled') return $old['status'];
            if ($old) {
                $this->query("UPDATE club_reservations SET status='requested',created_at=?,checked_in_at=NULL WHERE id=?",[time(),$old['id']]);
            } else {
                $this->query("INSERT INTO club_reservations (id,user_id,experience_id,status,created_at) VALUES (?,?,?,'requested',?)",
                    [self::issueId(),$u['id'],$id,time()]);
            }
            $this->audit($u['id'],'organizer_confirmation_requested',$id);
            return 'requested';
        });
    }

    public function confirmOrganizerGuest(array $u, string $id, string $reservation, bool $verifyPayment=false): void
    {
        if (!in_array($u['role'],['admin','member'],true)) throw new ClubError('Only the organizer or Level 1 can confirm attendance.',403);
        $this->rosterEvent($u,$id);
        $this->rate('organizer-confirmation',$u['id'],150,3600);
        $this->transaction(function () use ($u,$id,$reservation,$verifyPayment): void {
            $event=$this->lockEvent($id);
            $this->rosterEvent($u,$id);
            if ($event['status']!=='published' || $event['method']!=='organizer' || time()>=(int)$event['ends_at']) {
                throw new ClubError('Organizer confirmations are not open for this experience.',409);
            }
            $guest=$this->query('SELECT user_id,status FROM club_reservations WHERE id=? AND experience_id=?',[$reservation,$id])->fetch();
            if (!$guest || !$this->memberAccess()->active($guest['user_id'])) throw new ClubError('An active member request is required.',409);
            if ($guest['status']==='confirmed' && !$verifyPayment) return;
            if ($guest['status']!=='requested' && $guest['status']!=='confirmed') throw new ClubError('This guest no longer has a pending request.',409);
            $external=$this->query("SELECT 1 FROM club_experience_organizer_channels WHERE experience_id=? AND checkout_url<>''",[$id])->fetchColumn();
            if ($verifyPayment && !$external) throw new ClubError('There is no external payment to verify.',409);
            if ($external && !$verifyPayment) {
                throw new ClubError('Verify the external payment before confirming this guest.',409);
            }
            if ($guest['status']!=='confirmed' && $this->reservedCount($id)>=(int)$event['capacity']) throw new ClubError('All places are confirmed. No change was made.',409);
            if ($verifyPayment) {
                if (!$this->recordExternalPayment($id,$guest['user_id'],$u['id'])) return;
                $this->audit($u['id'],'external_payment_verified',$reservation);
            }
            $this->query("UPDATE club_reservations SET status='confirmed' WHERE id=? AND experience_id=?",[$reservation,$id]);
            $this->notify($guest['user_id'],$verifyPayment?'host_payment_verified':'organizer_attendance_confirmed',$event['title']);
            $this->audit($u['id'],'organizer_attendance_confirmed',$reservation);
        });
    }

    private function reservedCount(string $id): int
    {
        return (int) $this->query("SELECT COUNT(*) FROM club_reservations WHERE experience_id=? AND status IN ('confirmed','invited')", [$id])->fetchColumn();
    }

    public function invite(array $actor, string $member, string $id): void
    {
        $this->staffOnly($actor, true);
        $this->transaction(function () use ($actor, $member, $id) {
            $this->query('UPDATE club_users SET status=status WHERE id=?', [$member]);
            if (!$this->memberAccess()->active($member)) {
                throw new ClubError('Choose an approved member.', 404);
            }
            $e = $this->lockEvent($id);
            if ($e['status'] !== 'published' || $e['method'] !== 'free' || time() >= (int) $e['deadline']) throw new ClubError('This event is not accepting invitations.', 409);
            $old = $this->query('SELECT id,status FROM club_reservations WHERE user_id=? AND experience_id=?', [$member,$id])->fetch();
            if ($old && in_array($old['status'], ['invited','confirmed'], true)) return;
            if ($this->reservedCount($id) >= (int) $e['capacity']) throw new ClubError('There are no remaining spots for invitations.', 409);
            if ($old) {
                $this->query("UPDATE club_reservations SET status='invited',created_at=? WHERE id=?", [time(),$old['id']]);
            } else {
                $this->query("INSERT INTO club_reservations (id,user_id,experience_id,status,created_at) VALUES (?,?,?,'invited',?)", [self::issueId(),$member,$id,time()]);
            }
            $this->notify($member, 'club_invitation', $e['title']);
            $this->audit($actor['id'], 'invitation_issued', $id);
        });
    }

    public function grantComplimentaryTicket(array $actor, string $member, string $id, string $allocation=''): void
    {
        $this->staffOnly($actor, true);
        $this->transaction(function () use ($actor, $member, $id, $allocation) {
            $this->query('UPDATE club_users SET status=status WHERE id=?', [$member]);
            if (!$this->memberAccess()->active($member)) {
                throw new ClubError('Choose an approved member.', 404);
            }
            $event = $this->lockEvent($id);
            if ($event['status'] !== 'published' || !in_array($event['method'],['free','manual'],true) || time() >= (int)$event['starts_at']) {
                throw new ClubError('Only an upcoming free or manual experience can receive a complimentary ticket.', 409);
            }
            $type=$stage=null;
            if ($event['method']==='manual') {
                if (!preg_match('/\A([a-f0-9]{32}):([a-f0-9]{32})\z/D',$allocation,$m)) throw new ClubError('Choose a ticket type and stage.');
                [, $type,$stage]=$m;
                $qty=$this->query('SELECT a.quantity FROM club_event_ticket_inventory a
                    JOIN club_event_ticket_types t ON t.id=a.ticket_type_id JOIN club_event_ticket_stages s ON s.id=a.stage_id
                    WHERE t.experience_id=? AND s.experience_id=? AND a.ticket_type_id=? AND a.stage_id=?',[$id,$id,$type,$stage])->fetchColumn();
                if ($qty===false) throw new ClubError('The allocation is not part of this experience.',404);
            } elseif ($allocation!=='') {
                throw new ClubError('This free event has no tier allocation.');
            }
            $old = $this->query('SELECT id,status FROM club_reservations WHERE user_id=? AND experience_id=?', [$member, $id])->fetch();
            if (($old['status'] ?? '') === 'confirmed') {
                if ($type===null) return;
                $current=$this->query('SELECT ticket_type_id,stage_id FROM club_courtesy_tickets WHERE reservation_id=?',[$old['id']])->fetch();
                if ($current && $current['ticket_type_id']===$type && $current['stage_id']===$stage) return;
                throw new ClubError('This member already holds an entrance for the event.',409);
            }
            if (($old['status'] ?? '') !== 'invited' && $this->reservedCount($id) >= (int)$event['capacity']) {
                throw new ClubError('There are no remaining spots for complimentary tickets.', 409);
            }
            if ($type!==null) {
                $used=(int)$this->query("SELECT COUNT(*) FROM club_courtesy_tickets c JOIN club_reservations r ON r.id=c.reservation_id
                    WHERE r.experience_id=? AND r.status='confirmed' AND c.ticket_type_id=? AND c.stage_id=?",[$id,$type,$stage])->fetchColumn();
                if ($used >= (int)$qty) throw new ClubError('This ticket allocation is full.',409);
            }
            $reservation=$old['id'] ?? self::issueId();
            if ($old) {
                $this->query("UPDATE club_reservations SET status='confirmed',created_at=? WHERE id=?", [time(), $old['id']]);
            } else {
                $this->query("INSERT INTO club_reservations (id,user_id,experience_id,status,created_at) VALUES (?,?,?,'confirmed',?)",
                    [$reservation, $member, $id, time()]);
            }
            $upsert=$this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'
                ? 'ON DUPLICATE KEY UPDATE ticket_type_id=VALUES(ticket_type_id),stage_id=VALUES(stage_id),recorded_by=VALUES(recorded_by),recorded_at=VALUES(recorded_at)'
                : 'ON CONFLICT(reservation_id) DO UPDATE SET ticket_type_id=excluded.ticket_type_id,stage_id=excluded.stage_id,recorded_by=excluded.recorded_by,recorded_at=excluded.recorded_at';
            $this->query('INSERT INTO club_courtesy_tickets (reservation_id,ticket_type_id,stage_id,recorded_by,recorded_at) VALUES (?,?,?,?,?) '.$upsert,
                [$reservation,$type,$stage,$actor['id'],time()]);
            $this->notify($member, 'rsvp_confirmed', $event['title']);
            // The reservation identifies both the member and experience and fits the audit subject column.
            $this->audit($actor['id'], 'complimentary_ticket_granted', $reservation);
        });
    }

    private function release(string $userId, array $event): void
    {
        if ($event['status'] !== 'published' || time() >= (int) $event['starts_at']) return;
        $released = $this->query("UPDATE club_reservations SET status='cancelled' WHERE user_id=? AND experience_id=? AND status IN ('confirmed','invited') AND checked_in_at IS NULL", [$userId, $event['id']])->rowCount();
        $this->query("UPDATE club_reservations SET status='cancelled' WHERE user_id=? AND experience_id=? AND status='waitlist'", [$userId, $event['id']]);
        if (!$released || $event['method']!=='free') return;
        $active=MemberAccess::activeSql('u',time());
        $next = $this->query("SELECT r.id,r.user_id FROM club_reservations r JOIN club_users u ON u.id=r.user_id
            WHERE r.experience_id=? AND r.status='waitlist' AND $active ORDER BY r.created_at,r.id LIMIT 1", [$event['id']])->fetch();
        if ($next) {
            $this->query("UPDATE club_reservations SET status='confirmed' WHERE id=?", [$next['id']]);
            $this->notify($next['user_id'], 'waitlist_promoted', $event['title']);
        }
    }

    public function cancel(array $u, string $eventId): void
    {
        $this->transaction(function () use ($u, $eventId) {
            $event = $this->lockEvent($eventId);
            if (time() >= (int) $event['starts_at']) throw new ClubError('Reservations cannot be cancelled here after the experience starts.', 409);
            if ($event['method']==='paid') throw new ClubError('Contact the club about changes to your ticket.',409);
            if ($event['method']==='organizer') {
                if (!$this->query("UPDATE club_reservations SET status='cancelled' WHERE user_id=? AND experience_id=? AND status='requested'",
                    [$u['id'],$eventId])->rowCount()) throw new ClubError('Contact the organizer to change a confirmed place.',409);
                $this->query('UPDATE club_host_guests SET reported_at=NULL WHERE experience_id=? AND user_id=? AND verified_at IS NULL',[$eventId,$u['id']]);
                return;
            }
            $this->release($u['id'], $event);
        });
    }

    public function staffEvents(array $u, string $host = ''): array
    {
        $this->staffOnly($u);
        if ($u['role'] === 'admin') return $this->adminExperienceList(false,$host);
        return $this->query('SELECT e.* FROM club_experiences e JOIN club_staff_assignments a ON a.experience_id=e.id LEFT JOIN club_archived_experiences ar ON ar.experience_id=e.id WHERE a.user_id=? AND ar.experience_id IS NULL ORDER BY e.starts_at DESC LIMIT 100', [$u['id']])->fetchAll();
    }

    public function archivedEvents(array $u, string $host = ''): array
    {
        $this->staffOnly($u, true);
        return $this->adminExperienceList(true,$host);
    }

    private function adminExperienceList(bool $archived, string $host): array
    {
        $filters = [$archived ? 'ar.experience_id IS NOT NULL' : 'ar.experience_id IS NULL'];
        $args = [];
        if ($host==='waterfront') $filters[] = 'h.experience_id IS NULL';
        elseif ($host==='sponsors') $filters[] = 'h.experience_id IS NOT NULL';
        elseif (preg_match('/\A[a-f0-9]{32}\z/D',$host)) { $filters[] = 'h.user_id=?'; $args[] = $host; }
        $order = $archived ? 'ar.archived_at DESC' : "CASE WHEN h.review_state='submitted' THEN 0 ELSE 1 END,e.starts_at DESC";
        return $this->query(self::EXPERIENCE_WORKSPACE_SQL.' WHERE '.implode(' AND ',$filters)." ORDER BY $order,e.id LIMIT 100",$args)->fetchAll();
    }

    private const EXPERIENCE_WORKSPACE_SQL = "SELECT e.*,g.enabled AS gallery_enabled,ar.archived_at,h.organization AS host_organization,
        h.user_id AS host_user_id,h.review_state AS host_review_state,h.review_note AS host_review_note,h.submitted_at AS host_submitted_at,
        oc.checkout_url,oc.contact_kind,oc.contact_value
        FROM club_experiences e LEFT JOIN club_galleries g ON g.experience_id=e.id
        LEFT JOIN club_archived_experiences ar ON ar.experience_id=e.id LEFT JOIN club_experience_hosts h ON h.experience_id=e.id
        LEFT JOIN club_experience_organizer_channels oc ON oc.experience_id=h.experience_id";

    /** Scope, dates and status are filtered in SQL before any page cap. */
    public function workspaceEvents(array $actor, bool $archived, string $host, string $status, ?array $week, int $page): array
    {
        $this->staffOnly($actor);
        $where=[$archived ? 'ar.experience_id IS NOT NULL' : 'ar.experience_id IS NULL'];
        $args=[];
        if ($actor['role']!=='admin') {
            if ($archived) throw new ClubError('This area is restricted.',403);
            $where[]='EXISTS (SELECT 1 FROM club_staff_assignments a WHERE a.experience_id=e.id AND a.user_id=?)';
            $args[]=$actor['id'];
        } elseif ($host==='waterfront') $where[]='h.experience_id IS NULL';
        elseif ($host==='sponsors') $where[]='h.experience_id IS NOT NULL';
        elseif (preg_match('/\A[a-f0-9]{32}\z/D',$host)) { $where[]='h.user_id=?'; $args[]=$host; }
        if ($status==='proposals') {
            $this->staffOnly($actor,true);
            $where[]="e.status='draft' AND h.user_id IS NOT NULL AND h.review_state IN ('draft','submitted','changes')";
        } elseif ($status==='review') $where[]="e.status='draft' AND h.review_state='submitted'";
        elseif ($status==='draft') $where[]="e.status='draft' AND (h.review_state IS NULL OR h.review_state<>'submitted')";
        elseif (in_array($status,['published','cancelled'],true)) { $where[]='e.status=?'; $args[]=$status; }
        if ($week!==null) {
            $where[]='e.starts_at>=? AND e.starts_at<?';
            array_push($args,$week['first'],$week['until']);
        }
        $page=max(1,min(10000,$page));
        $size=30;
        $limit=$week===null?' LIMIT '.($size+1).' OFFSET '.(($page-1)*$size):'';
        $order=match($status) {
            'review'=>'h.submitted_at,e.starts_at,e.id',
            'proposals'=>"CASE h.review_state WHEN 'submitted' THEN 0 WHEN 'changes' THEN 1 ELSE 2 END,e.starts_at,e.id",
            default=>'e.starts_at,e.id',
        };
        $items=$this->query(self::EXPERIENCE_WORKSPACE_SQL.' WHERE '.implode(' AND ',$where).' ORDER BY '.$order.$limit,$args)->fetchAll();
        return ['items'=>$week===null?array_slice($items,0,$size):$items,'page'=>$page,'more'=>$week===null && count($items)>$size];
    }

    public function workspaceEvent(array $actor, string $id): array
    {
        $this->staffOnly($actor);
        if (!preg_match('/\A[a-f0-9]{32}\z/D',$id)) throw new ClubError('Experience not found.',404);
        $args=[$id];
        $where=' WHERE e.id=?';
        if ($actor['role']!=='admin') {
            $where.=' AND ar.experience_id IS NULL AND EXISTS (SELECT 1 FROM club_staff_assignments a WHERE a.experience_id=e.id AND a.user_id=?)';
            $args[]=$actor['id'];
        }
        return $this->query(self::EXPERIENCE_WORKSPACE_SQL.$where,$args)->fetch()
            ?: throw new ClubError('Experience not found.',404);
    }

    public function experienceHosts(array $admin): array
    {
        $this->staffOnly($admin,true);
        return $this->query('SELECT user_id,MAX(organization) AS organization FROM club_experience_hosts
            WHERE user_id IS NOT NULL GROUP BY user_id ORDER BY organization,user_id')->fetchAll();
    }

    public function experienceReviewCount(array $admin): int
    {
        return $this->proposalCounts($admin)['submitted'];
    }

    public function proposalCounts(array $admin): array
    {
        $this->staffOnly($admin,true);
        $counts=$this->query("SELECT h.review_state,COUNT(*) FROM club_experience_hosts h
            JOIN club_experiences e ON e.id=h.experience_id
            LEFT JOIN club_archived_experiences ar ON ar.experience_id=e.id
            WHERE e.status='draft' AND h.user_id IS NOT NULL AND h.review_state IN ('draft','submitted','changes')
            AND ar.experience_id IS NULL GROUP BY h.review_state")->fetchAll(PDO::FETCH_KEY_PAIR);
        return ['submitted'=>(int)($counts['submitted']??0),'draft'=>(int)($counts['draft']??0),'changes'=>(int)($counts['changes']??0)];
    }

    private function requireExperienceHost(array $u): void
    {
        if (($u['role'] ?? '') !== 'member' || !$this->sponsors()->active($u) || !$this->memberAccess()->active($u['id'])) {
            throw new ClubError('An active Vendor / Sponsor account is required.',403);
        }
    }

    public function hostedExperiences(array $u): array
    {
        $pending=$this->sponsors()->canDraft($u);
        if (!$pending && !$this->sponsors()->canReviewHosted($u)) $this->requireExperienceHost($u);
        $scope=$pending ? " AND e.status='draft' AND h.review_state='draft'" : '';
        return $this->query("SELECT e.*,h.organization,h.review_state,h.review_note,ar.archived_at,oc.checkout_url,oc.contact_kind,oc.contact_value,
            EXISTS (SELECT 1 FROM club_experience_images m WHERE m.experience_id=e.id AND m.slot=0) AS has_cover
            FROM club_experience_hosts h JOIN club_experiences e ON e.id=h.experience_id
            LEFT JOIN club_archived_experiences ar ON ar.experience_id=e.id
            LEFT JOIN club_experience_organizer_channels oc ON oc.experience_id=h.experience_id
            WHERE h.user_id=? $scope ORDER BY CASE WHEN ar.archived_at IS NULL THEN 0 ELSE 1 END,
                CASE WHEN h.review_state IN ('draft','changes','submitted') THEN 0 ELSE 1 END,e.starts_at DESC,e.id LIMIT 100",
            [$u['id']])->fetchAll();
    }

    public function saveHostedExperience(array $u, array $data, string $id = '', array $media=[]): string
    {
        $pending=$this->sponsors()->canDraft($u);
        if (!$pending) $this->requireExperienceHost($u);
        $this->rate('host-event-edit',$u['id'],30,3600);
        $media=self::prepareListingPhotos($media);
        return $this->transaction(function () use ($u,$id,$data,$media,$pending): string {
            if ($pending) {
                $this->billing()->lockApplication($u,'sponsor');
                if (!$this->sponsors()->canDraft($u)) throw new ClubError('Your application is no longer open for drafts.',409);
                $first=$this->sponsors()->details($u,$u['id'])['first_experience_id'];
            } else $this->requireExperienceHost($u);
            $previous=$id!=='' ? $this->editableHostedEvent($u,$id) : null;
            $fields=self::experienceFields($data,$previous);
            $source=(string)($data['repeat_from'] ?? '');
            if ($source!=='') {
                if ($previous || ($pending && !$first)) throw new ClubError('Save your first experience before repeating it.',409);
                $original=$this->query('SELECT e.starts_at FROM club_experiences e JOIN club_experience_hosts h ON h.experience_id=e.id
                    WHERE e.id=? AND h.user_id=?',[$source,$u['id']])->fetchColumn();
                if (!$original) throw new ClubError('Choose an experience from your own organization.',403);
                if ((int)$original===$fields[4]) throw new ClubError('Choose a different date or start time for the next experience.');
            }
            if ($id==='') {
                $id = self::issueId();
                $this->query("INSERT INTO club_experiences (id,title,description,category,location,starts_at,ends_at,deadline,capacity,status,method)
                    VALUES (?,?,?,?,?,?,?,?,?,'draft','free')", [$id,...$fields]);
                $organization = $this->sponsors()->profile($u)['organization'];
                $this->query("INSERT INTO club_experience_hosts (experience_id,user_id,organization,review_state) VALUES (?,?,?,'draft')",
                    [$id,$u['id'],$organization]);
                $this->audit($u['id'],'host_experience_draft_created',$id);
            } else {
                $this->query('UPDATE club_experiences SET title=?,description=?,category=?,location=?,starts_at=?,ends_at=?,deadline=?,capacity=? WHERE id=?',
                    [...$fields,$id]);
                $this->audit($u['id'],'host_experience_draft_updated',$id);
            }
            if ($source!=='' && !$media['cover'] && !$media['gallery']) {
                $this->query('INSERT INTO club_experience_images (experience_id,slot,revision,jpeg)
                    SELECT ?,slot,revision,jpeg FROM club_experience_images WHERE experience_id=?',[$id,$source]);
            }
            $this->saveListingMedia($id,$data,$media);
            if (isset($data['event_date']) && isset($data['vendor_price']) && MembershipBilling::parseDollars($data['vendor_price'])>0
                && trim((string)($data['organizer_checkout'] ?? ''))==='') {
                throw new ClubError('Add your external booking link for this paid experience.');
            }
            $this->saveOrganizerChannels($id,$data);
            if ($pending && (!$first || $first===$id)) $this->billing()->finishSponsor($u,$id,$data);
            return $id;
        });
    }

    private function saveOrganizerChannels(string $id,array $data): void
    {
        if (!array_key_exists('organizer_checkout',$data) && !array_key_exists('organizer_contact_kind',$data) && !array_key_exists('organizer_contact',$data)) return;
        $channels=self::organizerChannelsFromInput($data);
        if (!$channels['checkout_url'] && !$channels['contact_kind']) {
            $this->query('DELETE FROM club_experience_organizer_channels WHERE experience_id=?',[$id]);
            return;
        }
        if ($this->query('SELECT 1 FROM club_event_ticket_types WHERE experience_id=? LIMIT 1',[$id])->fetchColumn()) {
            throw new ClubError('This draft already has Waterfront ticket tiers and cannot use organizer-managed admission.',409);
        }
        $upsert=$this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql'
            ? 'ON DUPLICATE KEY UPDATE checkout_url=VALUES(checkout_url),contact_kind=VALUES(contact_kind),contact_value=VALUES(contact_value)'
            : 'ON CONFLICT(experience_id) DO UPDATE SET checkout_url=excluded.checkout_url,contact_kind=excluded.contact_kind,contact_value=excluded.contact_value';
        $this->query('INSERT INTO club_experience_organizer_channels (experience_id,checkout_url,contact_kind,contact_value) VALUES (?,?,?,?) '.$upsert,
            [$id,$channels['checkout_url'],$channels['contact_kind'],$channels['contact_value']]);
    }

    public static function organizerChannelsFromInput(array $data): array
    {
        $fields=[];
        foreach (['organizer_checkout','organizer_contact_kind','organizer_contact'] as $name) {
            $value=$data[$name] ?? '';
            if (!is_string($value) || preg_match('/[\x00-\x1f\x7f]/',$value)) throw new ClubError('Check the organizer contact and checkout fields.');
            $fields[]=trim($value);
        }
        [$url,$kind,$contact]=$fields;
        if ($url!=='') {
            $parts=parse_url($url);
            $host=strtolower($parts['host'] ?? '');
            if (strlen($url)>2048 || !filter_var($url,FILTER_VALIDATE_URL) || preg_match('/[\s\\\\]/',$url)
                || ($parts['scheme'] ?? '')!=='https' || isset($parts['user']) || isset($parts['pass'])
                || (isset($parts['port']) && $parts['port']!==443)
                || !preg_match('/\A(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{1,62}\z/i',$host)
                || preg_match('/(?:^|\.)(?:localhost|local|internal|lan|test|invalid|onion|example)\z/i',$host)) {
                throw new ClubError('Enter a public HTTPS checkout link with no username or password.');
            }
        }
        if ($kind==='email') {
            if (strlen($contact)>190 || !filter_var($contact,FILTER_VALIDATE_EMAIL) || !preg_match('/\A[a-z0-9._+\-]+@[a-z0-9.\-]+\z/i',$contact)) {
                throw new ClubError('Enter a valid public business email address.');
            }
        } elseif ($kind==='whatsapp') {
            if (!preg_match('/\A\+?[0-9 ().-]{7,26}\z/',$contact)) throw new ClubError('Enter a business WhatsApp number with its country code.');
            $digits=preg_replace('/\D/','',$contact);
            if (!str_starts_with($contact,'+') && strlen($digits)===10) $digits='1'.$digits;
            elseif (!str_starts_with($contact,'+') && !(strlen($digits)===11 && $digits[0]==='1')) $digits='';
            if (!preg_match('/\A[1-9][0-9]{7,14}\z/',$digits)) throw new ClubError('Enter a business WhatsApp number with its country code.');
            $contact='+'.$digits;
        } elseif ($kind!=='' || $contact!=='') {
            throw new ClubError('Choose email or WhatsApp for the public business contact, or leave both blank.');
        }
        return ['checkout_url'=>$url,'contact_kind'=>$kind,'contact_value'=>$contact];
    }

    public static function organizerContactLink(array $event): string
    {
        $contact=$event['contact_value'] ?? '';
        return match($event['contact_kind'] ?? '') {
            'email' => 'mailto:'.str_replace('%40','@',rawurlencode($contact)),
            'whatsapp' => 'https://wa.me/'.ltrim($contact,'+'),
            default => '',
        };
    }

    public static function organizerChannelsRevision(array $event): string
    {
        return hash('sha256',json_encode([$event['checkout_url'] ?? '',$event['contact_kind'] ?? '',$event['contact_value'] ?? ''],JSON_THROW_ON_ERROR));
    }

    private function editableHostedEvent(array $u, string $id): array
    {
        $owner = $this->query('SELECT user_id FROM club_experience_hosts WHERE experience_id=?',[$id])->fetchColumn();
        if ($owner !== $u['id']) throw new ClubError('This experience is not assigned to your organization.',403);
        $event = $this->lockEvent($id);
        $review = $this->query('SELECT review_state FROM club_experience_hosts WHERE experience_id=?',[$id])->fetchColumn();
        if ($event['status']!=='draft' || !in_array($review,['draft','changes'],true)
            || $this->query('SELECT 1 FROM club_archived_experiences WHERE experience_id=?',[$id])->fetchColumn()) {
            throw new ClubError('Only an unsubmitted draft or a proposal returned for changes can be edited.',409);
        }
        return $event;
    }

    public function submitHostedExperience(array $u, string $id): void
    {
        $this->requireExperienceHost($u);
        $this->transaction(function () use ($u,$id) {
            $this->requireExperienceHost($u);
            $event = $this->editableHostedEvent($u,$id);
            if ((int)$event['deadline']<=time()) throw new ClubError('Choose a new date and start time before submitting.',409);
            $this->query("UPDATE club_experience_hosts SET review_state='submitted',review_note='',submitted_at=?,reviewed_at=NULL,reviewed_by=NULL WHERE experience_id=?",
                [time(),$id]);
            $this->audit($u['id'],'host_experience_submitted',$id);
        });
    }

    public function returnHostedExperience(array $admin, string $id, string $reason): void
    {
        $this->staffOnly($admin,true);
        $reason = trim($reason);
        if (mb_strlen($reason)<5 || mb_strlen($reason)>500 || str_contains($reason,"\0")) throw new ClubError('Explain the requested changes in 5 to 500 characters.');
        $this->transaction(function () use ($admin,$id,$reason) {
            $event = $this->lockEvent($id);
            if ($event['status']!=='draft' || $this->query('SELECT 1 FROM club_archived_experiences WHERE experience_id=?',[$id])->fetchColumn()
                || $this->query("UPDATE club_experience_hosts SET review_state='changes',review_note=?,reviewed_at=?,reviewed_by=?
                    WHERE experience_id=? AND review_state='submitted'",[$reason,time(),$admin['id'],$id])->rowCount()!==1) {
                throw new ClubError('This proposal is not awaiting review.',409);
            }
            $this->audit($admin['id'],'host_experience_changes_requested',$id);
            $owner=$this->query('SELECT user_id FROM club_experience_hosts WHERE experience_id=?',[$id])->fetchColumn();
            if ($owner) $this->notify($owner,'experience_changes_requested',$event['title']);
        });
    }

    public function archiveExperience(array $u, string $id, bool $archive): void
    {
        $this->staffOnly($u, true);
        $this->transaction(function () use ($u, $id, $archive) {
            $event = $this->lockEvent($id);
            if ($archive) {
                if ($event['status'] === 'published' && (int) $event['ends_at'] > time()) {
                    throw new ClubError('An upcoming published experience cannot be archived. Cancel it first.', 409);
                }
                $sql = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
                    ? 'INSERT IGNORE INTO club_archived_experiences (experience_id,archived_at,actor_id) VALUES (?,?,?)'
                    : 'INSERT OR IGNORE INTO club_archived_experiences (experience_id,archived_at,actor_id) VALUES (?,?,?)';
                $this->query($sql, [$id, time(), $u['id']]);
            } else {
                $this->query('DELETE FROM club_archived_experiences WHERE experience_id=?', [$id]);
            }
            $this->audit($u['id'], $archive ? 'experience_archived' : 'experience_restored', $id);
        });
    }

    public function duplicateExperience(array $u, string $sourceId): string
    {
        $this->staffOnly($u, true);
        return $this->transaction(function () use ($u, $sourceId): string {
            $event = $this->lockEvent($sourceId);
            $id = self::issueId();
            $this->query("INSERT INTO club_experiences (id,title,description,category,location,starts_at,ends_at,deadline,capacity,status,method)
                VALUES (?,?,?,?,?,?,?,?,?,'draft','free')", [$id, $event['title'], $event['description'], $event['category'], $event['location'], $event['starts_at'], $event['ends_at'], $event['deadline'], $event['capacity']]);
            $this->query('INSERT INTO club_experience_addresses (experience_id,address)
                SELECT ?,address FROM club_experience_addresses WHERE experience_id=?',[$id,$sourceId]);
            $this->query('INSERT INTO club_experience_images (experience_id,slot,revision,jpeg)
                SELECT ?,slot,revision,jpeg FROM club_experience_images WHERE experience_id=?',[$id,$sourceId]);
            $this->audit($u['id'], 'experience_duplicated', $id);
            return $id;
        });
    }

    public function staffDirectory(array $u): array
    {
        $this->staffOnly($u, true);
        return $this->query("SELECT id,name,email FROM club_users WHERE role='staff' AND status='active' AND verified_at IS NOT NULL ORDER BY name,email LIMIT 100")->fetchAll();
    }

    public function staffAssignments(array $u): array
    {
        $this->staffOnly($u, true);
        return $this->query('SELECT experience_id,user_id FROM club_staff_assignments ORDER BY experience_id,user_id')->fetchAll();
    }

    public function assignStaff(array $u, string $eventId, string $staffId, bool $assigned): void
    {
        $this->staffOnly($u, true);
        $this->transaction(function () use ($u, $eventId, $staffId, $assigned) {
            $event = $this->lockEvent($eventId);
            if ($event['status'] === 'cancelled') throw new ClubError('Cancelled experiences cannot receive staff assignments.', 409);
            if (!$this->query("SELECT 1 FROM club_users WHERE id=? AND role='staff' AND status='active' AND verified_at IS NOT NULL", [$staffId])->fetchColumn()) {
                throw new ClubError('Choose an active staff member.', 404);
            }
            if ($assigned) {
                $sql = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
                    ? 'INSERT IGNORE INTO club_staff_assignments (experience_id,user_id) VALUES (?,?)'
                    : 'INSERT OR IGNORE INTO club_staff_assignments (experience_id,user_id) VALUES (?,?)';
                $this->query($sql, [$eventId, $staffId]);
            } else {
                $this->query('DELETE FROM club_staff_assignments WHERE experience_id=? AND user_id=?', [$eventId, $staffId]);
            }
            $this->audit($u['id'], $assigned ? 'staff_assigned' : 'staff_unassigned', $eventId);
        });
    }

    public function newExperience(array $u, array $data, array $media=[]): string
    {
        $this->staffOnly($u, true);
        [$title, $description, $cat, $loc, $start, $end, $deadline, $capacity] = self::experienceFields($data);
        $id = self::issueId();
        $media=self::prepareListingPhotos($media);
        $this->transaction(function () use ($u, $id, $title, $description, $cat, $loc, $start, $end, $deadline, $capacity, $data, $media) {
            $this->query("INSERT INTO club_experiences (id,title,description,category,location,starts_at,ends_at,deadline,capacity,status,method)
                VALUES (?,?,?,?,?,?,?,?,?,'draft','free')", [$id, $title, $description, $cat, $loc, $start, $end, $deadline, $capacity]);
            $this->saveListingMedia($id,$data,$media);
            $this->audit($u['id'], 'experience_created', $id);
        });
        return $id;
    }

    /** Ticket terms and capacity are fixed on publication. */
    public function ticketConfiguration(array $u, string $eventId): array
    {
        $this->staffOnly($u, true);
        return [
            'types'=>$this->query("SELECT t.*,COALESCE(c.category,'general') AS category FROM club_event_ticket_types t
                LEFT JOIN club_ticket_categories c ON c.ticket_type_id=t.id WHERE t.experience_id=? ORDER BY t.name", [$eventId])->fetchAll(),
            'stages'=>$this->query('SELECT * FROM club_event_ticket_stages WHERE experience_id=? ORDER BY starts_at', [$eventId])->fetchAll(),
            'inventory'=>$this->query('SELECT i.* FROM club_event_ticket_inventory i JOIN club_event_ticket_types t ON t.id=i.ticket_type_id WHERE t.experience_id=?', [$eventId])->fetchAll(),
        ];
    }

    public function experienceAdmissions(array $admin, string $eventId): array
    {
        $this->staffOnly($admin,true);
        if ($this->query('SELECT method FROM club_experiences WHERE id=?',[$eventId])->fetchColumn()==='organizer') {
            $row=$this->query("SELECT SUM(CASE WHEN status='confirmed' THEN 1 ELSE 0 END) AS confirmed,
                SUM(CASE WHEN status='requested' THEN 1 ELSE 0 END) AS requested,
                SUM(CASE WHEN status='confirmed' AND checked_in_at IS NOT NULL THEN 1 ELSE 0 END) AS checked_in
                FROM club_reservations WHERE experience_id=?",[$eventId])->fetch();
            return array_map('intval',$row);
        }
        $row=$this->query("SELECT
            SUM(CASE WHEN r.status='confirmed' AND c.reservation_id IS NULL THEN 1 ELSE 0 END) AS rsvp,
            SUM(CASE WHEN r.status='confirmed' AND c.reservation_id IS NOT NULL THEN 1 ELSE 0 END) AS courtesy,
            SUM(CASE WHEN r.status='invited' THEN 1 ELSE 0 END) AS invited,
            SUM(CASE WHEN r.status='waitlist' THEN 1 ELSE 0 END) AS waiting,
            SUM(CASE WHEN r.status='confirmed' AND r.checked_in_at IS NOT NULL THEN 1 ELSE 0 END) AS checked_in
            FROM club_reservations r LEFT JOIN club_courtesy_tickets c ON c.reservation_id=r.id WHERE r.experience_id=?",[$eventId])->fetch();
        return array_map('intval',$row);
    }

    public function saveTicketConfiguration(array $u, string $eventId, string $kind, array $data): void
    {
        $this->staffOnly($u, true);
        $this->transaction(function () use ($u,$eventId,$kind,$data) {
            $event = $this->lockEvent($eventId);
            if ($event['status'] !== 'draft') throw new ClubError('Ticket configuration is available only on event drafts.', 409);
            if ($this->query('SELECT 1 FROM club_experience_organizer_channels WHERE experience_id=?',[$eventId])->fetchColumn()) {
                throw new ClubError('Ticket tiers are managed outside Waterfront for this experience.',409);
            }
            if ($kind === 'type') {
                $name = trim((string)($data['name'] ?? ''));
                $description = trim((string)($data['description'] ?? ''));
                if ($name === '' || mb_strlen($name) > 120 || mb_strlen($description) > 500) throw new ClubError('Provide a ticket name and a description of up to 500 characters.');
                $cents = MembershipBilling::parseDollars((string)($data['price'] ?? ''));
                $category=$data['ticket_category'] ?? 'general';
                if (!in_array($category,['general','sponsor'],true)) throw new ClubError('Choose a ticket category.');
                $typeId=self::issueId();
                $this->query('INSERT INTO club_event_ticket_types (id,experience_id,name,description,price_cents) VALUES (?,?,?,?,?)', [$typeId,$eventId,$name,$description,$cents]);
                $this->query('INSERT INTO club_ticket_categories (ticket_type_id,category) VALUES (?,?)',[$typeId,$category]);
            } elseif ($kind === 'stage') {
                $name = trim((string)($data['name'] ?? ''));
                $start = self::localTime($data['starts'] ?? '');
                $end = self::localTime($data['ends'] ?? '');
                $discount = filter_var($data['discount'] ?? '', FILTER_VALIDATE_INT, ['options'=>['min_range'=>0,'max_range'=>100]]);
                if ($name === '' || mb_strlen($name)>120 || $end <= $start || $end > (int)$event['starts_at'] || $discount === false) throw new ClubError('Check the stage name, dates and discount.');
                $this->query('INSERT INTO club_event_ticket_stages (id,experience_id,name,starts_at,ends_at,discount_percent) VALUES (?,?,?,?,?,?)', [self::issueId(),$eventId,$name,$start,$end,$discount]);
            } elseif ($kind === 'inventory') {
                $type = (string)($data['ticket_type'] ?? ''); $stage = (string)($data['stage'] ?? '');
                $quantity = filter_var($data['quantity'] ?? '', FILTER_VALIDATE_INT, ['options'=>['min_range'=>0,'max_range'=>100000]]);
                if ($quantity === false || !$this->query('SELECT 1 FROM club_event_ticket_types WHERE id=? AND experience_id=?',[$type,$eventId])->fetchColumn() || !$this->query('SELECT 1 FROM club_event_ticket_stages WHERE id=? AND experience_id=?',[$stage,$eventId])->fetchColumn()) throw new ClubError('Choose a valid ticket, stage and quantity.');
                $upsert = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql' ? 'ON DUPLICATE KEY UPDATE quantity=VALUES(quantity)' : 'ON CONFLICT(ticket_type_id,stage_id) DO UPDATE SET quantity=excluded.quantity';
                $this->query('INSERT INTO club_event_ticket_inventory (ticket_type_id,stage_id,quantity) VALUES (?,?,?) '.$upsert,[$type,$stage,$quantity]);
            } else throw new ClubError('Unknown ticket configuration.');
            $this->audit($u['id'],'ticket_draft_configured',$eventId);
        });
    }

    public function updateExperience(array $u, string $id, array $data, array $media=[]): void
    {
        $this->staffOnly($u, true);
        $media=self::prepareListingPhotos($media);
        $this->transaction(function () use ($u, $id, $data, $media) {
            $event = $this->lockEvent($id);
            if ($event['status'] !== 'draft') throw new ClubError('Only an unpublished draft can be edited here.', 409);
            [$title, $description, $cat, $loc, $start, $end, $deadline, $capacity] = self::experienceFields($data,$event);
            $this->query('UPDATE club_experiences SET title=?,description=?,category=?,location=?,starts_at=?,ends_at=?,deadline=?,capacity=? WHERE id=? AND status=?',
                [$title, $description, $cat, $loc, $start, $end, $deadline, $capacity, $id, 'draft']);
            $hosted=(bool)$this->query('SELECT 1 FROM club_experience_hosts WHERE experience_id=?',[$id])->fetchColumn();
            $this->saveListingMedia($id,$data,$media);
            if ($hosted) {
                $this->saveOrganizerChannels($id,$data);
            }
            $this->audit($u['id'], 'experience_updated', $id);
        });
    }

    public static function experienceRevision(array $row): string
    {
        return hash('sha256',json_encode(array_map(static fn($key)=>(string)$row[$key],self::EXPERIENCE_FIELDS),JSON_THROW_ON_ERROR));
    }

    private const EXPERIENCE_FIELDS = ['title','description','category','location','starts_at','ends_at','deadline','capacity'];

    /** Level 1 can maintain approved sponsor events without replacing reservations or ticket terms. */
    public function updatePublishedHostedExperience(array $admin, string $id, array $data, array $media=[]): bool
    {
        $this->staffOnly($admin,true);
        $media=self::prepareListingPhotos($media);
        return $this->transaction(function () use ($admin,$id,$data,$media): bool {
            $previous=$this->lockEvent($id);
            $host=$this->query("SELECT user_id FROM club_experience_hosts WHERE experience_id=? AND review_state='approved'",[$id])->fetch();
            if (!$host || $previous['status']!=='published' || !in_array($previous['method'],['free','manual','organizer'],true)
                || (int)$previous['starts_at']<=time()
                || $this->query('SELECT 1 FROM club_archived_experiences WHERE experience_id=?',[$id])->fetchColumn()) {
                throw new ClubError('Only upcoming published sponsor experiences can be edited here.',409);
            }
            if (!hash_equals(self::experienceRevision($previous),(string)($data['revision'] ?? ''))) {
                throw new ClubError('The experience changed since you opened it. Reload it before editing again.',409);
            }
            $fields=self::experienceFields($data,$previous);
            $next=array_combine(self::EXPERIENCE_FIELDS,$fields);
            $changes=array_filter(self::EXPERIENCE_FIELDS,static fn($field)=>(string)$previous[$field] !== (string)$next[$field]);
            $moved=$this->saveListingMedia($id,$data,$media,true);
            if (!$changes && !$moved && !$media['cover'] && !$media['gallery'] && !$media['remove']) return false;
            if ($next['starts_at']<=time()) throw new ClubError('The new start time must be in the future.',409);
            $logistics=$moved || array_intersect($changes,['location','starts_at','ends_at','deadline']);
            $schedule=array_intersect($changes,['location','starts_at','ends_at']);
            if ($logistics && !in_array($data['confirm_logistics'] ?? null,['1',true],true)) {
                throw new ClubError('Confirm before changing the venue, schedule or registration deadline.',422);
            }
            if ($schedule && $this->query('SELECT 1 FROM club_reservations WHERE experience_id=? AND checked_in_at IS NOT NULL LIMIT 1',[$id])->fetchColumn()) {
                throw new ClubError('The venue and event time cannot be changed after check-in begins for a guest.',409);
            }
            if ($next['capacity']<$this->reservedCount($id)) throw new ClubError('Capacity cannot be lower than confirmed places and invitations.',409);
            if ($next['capacity']>(int)$previous['capacity'] && $this->query(
                "SELECT 1 FROM club_reservations WHERE experience_id=? AND status='waitlist' LIMIT 1",[$id])->fetchColumn()) {
                throw new ClubError('Capacity cannot be increased while members are waitlisted. The current queue must keep priority.',409);
            }
            if ($next['starts_at']!==(int)$previous['starts_at'] && $this->query(
                'SELECT 1 FROM club_event_ticket_stages WHERE experience_id=? AND ends_at>? LIMIT 1',[$id,$next['starts_at']])->fetchColumn()) {
                throw new ClubError('The new start time conflicts with an existing ticket stage.',409);
            }
            // Reserved tier allocations are unchanged. Do not reduce the overall ceiling below the issued places.
            $this->query('UPDATE club_experiences SET title=?,description=?,category=?,location=?,starts_at=?,ends_at=?,deadline=?,capacity=? WHERE id=?',
                [...$fields,$id]);
            $this->audit($admin['id'],$logistics?'experience_logistics_updated':'experience_details_updated',$id);
            if ($logistics) {
                $recipients=$this->query("SELECT user_id FROM club_reservations
                    WHERE experience_id=? AND status IN ('confirmed','invited','waitlist','requested')",[$id])->fetchAll(PDO::FETCH_COLUMN);
                if ($host['user_id']) $recipients[]=$host['user_id'];
                foreach (array_unique($recipients) as $recipient) $this->notify($recipient,'experience_updated',$next['title']);
            }
            return true;
        });
    }

    public function experienceHistory(array $admin, string $id): array
    {
        $this->staffOnly($admin,true);
        return $this->query("SELECT a.action,a.created_at,COALESCE(u.name,'') AS actor
            FROM club_audit a LEFT JOIN club_users u ON u.id=a.actor_id
            WHERE a.subject=? AND a.action IN ('host_experience_submitted','host_experience_changes_requested',
                'experience_updated','experience_published','experience_details_updated','experience_logistics_updated','experience_cancelled')
            ORDER BY a.created_at DESC,a.id DESC LIMIT 20",[$id])->fetchAll();
    }

    private static function experienceFields(array $data, ?array $previous=null): array
    {
        $title = self::name($data['title'] ?? '');
        $cat = (string) ($data['category'] ?? '');
        $loc = trim((string) ($data['location'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $capacity = filter_var($data['capacity'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000]]);
        $previousDeadline=$previous ? (int)$previous['deadline'] : null;
        if (isset($data['event_date']) || isset($data['start_time']) || isset($data['duration_minutes'])) {
            $start=self::localTime(($data['event_date'] ?? '').'T'.($data['start_time'] ?? ''));
            $minutes=filter_var($data['duration_minutes'] ?? '',FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>10080]]);
            if (!$minutes) throw new ClubError('Choose a duration for the experience.');
            $end=$start+$minutes*60;
            $deadline=$previous && (int)$previous['starts_at']===$start ? $previousDeadline : $start;
        } else {
            $start = self::localTime($data['starts'] ?? '');
            $end = self::localTime($data['ends'] ?? '');
            $deadline = self::localTime($data['deadline'] ?? '');
        }
        if (!isset(self::CATEGORIES[$cat]) || !$capacity || $loc === '' || strlen($loc) > 160 || $description === '' || strlen($description) > 3000 || $end <= $start || $deadline > $start
            || ($deadline <= time() && $deadline!==$previousDeadline)) {
            throw new ClubError('Check the category, capacity, location, description and event dates.');
        }
        return [$title, $description, $cat, $loc, $start, $end, $deadline, $capacity];
    }

    private static function localTime(mixed $value): int
    {
        $string = (string) $value;
        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $string, new DateTimeZone('America/New_York'));
        if (!$date || $date->format('Y-m-d\TH:i') !== $string) throw new ClubError('Choose a valid date and time in Miami.');
        return $date->getTimestamp();
    }

    public function publishExperience(array $u, string $id, bool $publish, bool $manualTickets=false, ?string $organizerRevision=null, bool $paidTickets=false): void
    {
        $this->staffOnly($u, true);
        $this->transaction(fn()=>$this->applyPublication($u,$id,$publish,$manualTickets,$organizerRevision,null,$paidTickets));
    }

    public function publishReviewedFirst(array $admin,string $owner,string $id): void
    {
        $this->staffOnly($admin,true);
        if (!$this->db->inTransaction() || !$this->query('SELECT 1 FROM club_sponsor_publications WHERE user_id=? AND first_experience_id=? AND approved_by=?',
            [$owner,$id,$admin['id']])->fetchColumn()) throw new ClubError('Review the sponsor application first.',409);
        $event=$this->workspaceEvent($admin,$id);
        if ($event['host_user_id']!==$owner || !in_array($event['host_review_state'],['draft','submitted'],true)) {
            throw new ClubError('The first experience is no longer available for approval.',409);
        }
        $revision=($event['checkout_url'] || $event['contact_kind']) ? self::organizerChannelsRevision($event) : null;
        $this->applyPublication($admin,$id,true,false,$revision,$owner);
    }

    private function applyPublication(array $u,string $id,bool $publish,bool $manualTickets,?string $organizerRevision,?string $reviewedOwner=null,bool $paidTickets=false): void
    {
            $e = $this->lockEvent($id);
            if ($this->query('SELECT 1 FROM club_archived_experiences WHERE experience_id=?', [$id])->fetchColumn()) {
                throw new ClubError('Restore the experience before changing its publication status.', 409);
            }
            if ($publish && ($e['status'] !== 'draft' || time() >= (int) $e['deadline'])) throw new ClubError('Only upcoming drafts can be published.', 409);
            if ($publish) {
                $host = $this->query('SELECT h.review_state,u.id,u.role,u.status,u.verified_at FROM club_experience_hosts h
                    LEFT JOIN club_users u ON u.id=h.user_id WHERE h.experience_id=?',[$id])->fetch();
                if ($host && $reviewedOwner!==$host['id'] && ($host['review_state']!=='submitted' || empty($host['verified_at'])
                    || !$this->sponsors()->active($host) || !$this->memberAccess()->active($host['id']))) {
                    throw new ClubError('The proposal must be submitted by an active sponsor before publication.',409);
                }
                $hasTiers=$this->query('SELECT 1 FROM club_event_ticket_types WHERE experience_id=? LIMIT 1',[$id])->fetchColumn();
                $channels=$this->query('SELECT checkout_url,contact_kind,contact_value FROM club_experience_organizer_channels WHERE experience_id=?',[$id])->fetch();
                if ($organizerRevision!==null) {
                    if (!$host || !$channels || $manualTickets || $hasTiers || !hash_equals(self::organizerChannelsRevision($channels),$organizerRevision)) {
                        throw new ClubError('The organizer settings are missing or changed. Reload and review the latest proposal.',409);
                    }
                } elseif ($channels) {
                    throw new ClubError('Review the organizer options and use “Publish with organizer registration”.',409);
                }
                if ($paidTickets) {
                    if ($host || $manualTickets || $organizerRevision!==null) throw new ClubError('Only Waterfront can sell club tickets.',403);
                    $this->ticketSales()->validateInventory($e);
                }
                if ($hasTiers && !$manualTickets && !$paidTickets) throw new ClubError('Select online sales or manual admissions for this experience.',409);
                if ($manualTickets && !$this->query('SELECT 1 FROM club_event_ticket_inventory i
                    JOIN club_event_ticket_types t ON t.id=i.ticket_type_id JOIN club_event_ticket_stages s ON s.id=i.stage_id
                    WHERE t.experience_id=? AND s.experience_id=? AND i.quantity>0 LIMIT 1',[$id,$id])->fetchColumn()) {
                    throw new ClubError('Configure at least one tier with inventory before publishing for manual admissions.',409);
                }
                if ($host) {
                    $this->query("UPDATE club_experience_hosts SET review_state='approved',review_note='',reviewed_at=?,reviewed_by=? WHERE experience_id=?",
                        [time(),$u['id'],$id]);
                    $this->notify($host['id'],'experience_published',$e['title']);
                    $this->sponsors()->notifyConnections($host['id'],$e['title']);
                }
            }
            if (!$publish && ($e['status'] !== 'published' || time() >= (int) $e['starts_at'])) throw new ClubError('Only upcoming public events can be cancelled here.', 409);
            if (!in_array($e['method'],['free','manual','organizer'],true)) throw new ClubError('Use the ticket operations workflow for this event.',409);
            $method=$publish ? ($paidTickets?'paid':($organizerRevision!==null?'organizer':($manualTickets?'manual':'free'))) : $e['method'];
            $this->query('UPDATE club_experiences SET status=?,method=? WHERE id=?', [$publish ? 'published' : 'cancelled', $method, $id]);
            if (!$publish) {
                $this->query("INSERT INTO club_notices (id,user_id,kind,title,created_at)
                    SELECT r.id,r.user_id,?,?,? FROM club_reservations r
                    WHERE r.experience_id=? AND r.status IN ('confirmed','invited','waitlist','requested')",
                    [$method==='organizer'?'organizer_experience_cancelled':'experience_cancelled',$e['title'],time(),$id]);
                $this->query("UPDATE club_reservations SET status='cancelled' WHERE experience_id=? AND status IN ('confirmed','invited','waitlist','requested')", [$id]);
            }
            $this->audit($u['id'], $publish ? 'experience_published' : 'experience_cancelled', $id);
    }

    private function rosterEvent(array $u, string $eventId): array
    {
        if ($u['role']==='member') {
            $this->requireExperienceHost($u);
            return $this->query("SELECT e.id,e.title,e.location,e.starts_at,e.ends_at,e.deadline,e.status,e.method FROM club_experiences e
                JOIN club_experience_hosts h ON h.experience_id=e.id LEFT JOIN club_archived_experiences ar ON ar.experience_id=e.id
                WHERE e.id=? AND h.user_id=? AND e.status='published' AND h.review_state='approved' AND ar.experience_id IS NULL",
                [$eventId,$u['id']])->fetch() ?: throw new ClubError('This roster is not available to your account.',403);
        }
        $this->staffOnly($u);
        if ($u['role'] !== 'admin' && !$this->query('SELECT 1 FROM club_staff_assignments WHERE experience_id=? AND user_id=?', [$eventId, $u['id']])->fetchColumn()) {
            throw new ClubError('This event is not assigned to you.', 403);
        }
        return $this->query('SELECT id,title,location,starts_at,ends_at,deadline,status,method FROM club_experiences WHERE id=?',[$eventId])->fetch()
            ?: throw new ClubError('Experience not found.',404);
    }

    public static function checkInState(array $event, ?int $now = null): string
    {
        $now ??= time();
        return match (true) {
            $event['status']!=='published'=>'unavailable',
            $now < (int)$event['starts_at']-7200=>'scheduled',
            $now > (int)$event['ends_at']=>'closed',
            default=>'open',
        };
    }

    public function rosterContext(array $u, string $eventId): array
    {
        $event=$this->rosterEvent($u,$eventId);
        $waiting = $this->query("SELECT u.name,r.status FROM club_reservations r JOIN club_users u ON u.id=r.user_id
            WHERE r.experience_id=? AND r.status IN ('invited','waitlist') ORDER BY r.status,r.created_at,r.id",[$eventId])->fetchAll();
        $organizerRequests=$event['method']==='organizer' && $u['role']!=='staff'
            ? $this->query("SELECT r.id,u.name,g.reported_at,oc.checkout_url FROM club_reservations r JOIN club_users u ON u.id=r.user_id
                LEFT JOIN club_host_guests g ON g.experience_id=r.experience_id AND g.user_id=r.user_id
                LEFT JOIN club_experience_organizer_channels oc ON oc.experience_id=r.experience_id
                WHERE r.experience_id=? AND r.status='requested' ORDER BY r.created_at,r.id",[$eventId])->fetchAll()
            : [];
        $invited=$u['role']==='member' ? $this->query("SELECT u.name FROM club_host_guests g JOIN club_users u ON g.user_id=u.id
            WHERE g.experience_id=? AND g.invited_at IS NOT NULL AND u.role='member'
            AND NOT EXISTS (SELECT 1 FROM club_reservations r WHERE r.user_id=u.id AND r.experience_id=g.experience_id
                AND r.status<>'cancelled') ORDER BY u.name",[$eventId])->fetchAll() : [];
        return ['event'=>$event,'state'=>self::checkInState($event),'opens_at'=>(int)$event['starts_at']-7200,
            'arrivals'=>$this->confirmedRoster($eventId),'waiting'=>$waiting,'organizer_requests'=>$organizerRequests,'host_invited'=>$invited];
    }

    public function roster(array $u, string $eventId): array
    {
        $this->rosterEvent($u,$eventId);
        return $this->confirmedRoster($eventId);
    }

    private function confirmedRoster(string $eventId): array
    {
        return $this->query("SELECT r.id,r.checked_in_at,u.name,t.name AS ticket_type,g.verified_at,sale.id AS paid_ticket FROM club_reservations r JOIN club_users u ON u.id=r.user_id
            LEFT JOIN club_host_guests g ON g.experience_id=r.experience_id AND g.user_id=r.user_id
            LEFT JOIN club_courtesy_tickets c ON c.reservation_id=r.id
            LEFT JOIN club_ticket_sales sale ON sale.id=r.id AND sale.status='paid'
            LEFT JOIN club_event_ticket_types t ON t.id=COALESCE(c.ticket_type_id,sale.ticket_type_id)
            WHERE r.experience_id=? AND r.status='confirmed' ORDER BY u.name,r.id", [$eventId])->fetchAll();
    }

    public function checkIn(array $u, string $eventId, string $reservation): void
    {
        $this->rosterEvent($u, $eventId);
        $this->transaction(function () use ($u, $eventId, $reservation) {
            $e = $this->lockEvent($eventId);
            if ($u['role']==='member') $this->rosterEvent($u, $eventId);
            if (self::checkInState($e)!=='open') throw new ClubError('Check-in is not open.', 409);
            $guest=$this->query('SELECT user_id FROM club_reservations WHERE id=? AND experience_id=?',[$reservation,$eventId])->fetchColumn();
            if (!$guest || !$this->memberAccess()->active($guest)) throw new ClubError('Active club access is required for check-in.',409);
            if (!$this->query("UPDATE club_reservations SET checked_in_at=? WHERE id=? AND experience_id=? AND status='confirmed' AND checked_in_at IS NULL",
                [time(), $reservation, $eventId])->rowCount()) throw new ClubError('Already checked in or reservation unavailable.', 409);
            $this->audit($u['id'], match($e['method']) {
                'paid'=>'club_ticket_checkin','manual'=>'courtesy_ticket_checkin','organizer'=>'organizer_guest_checkin',default=>'free_rsvp_checkin',
            }, $reservation);
        });
    }

    public function marks(array $u): array
    {
        return $this->query("SELECT item_key FROM club_editorial_marks WHERE user_id=? AND item_key NOT LIKE 'experience:%'
            AND item_key NOT LIKE 'external-ticket:%' AND item_key NOT LIKE 'report-prompt:%'", [$u['id']])->fetchAll(PDO::FETCH_COLUMN);
    }

    // Reuse private, user-scoped bookmarks, never a reservation or a payment record.
    public function interests(array $u): array
    {
        $keys = $this->query("SELECT item_key FROM club_editorial_marks WHERE user_id=? AND item_key LIKE 'experience:%'", [$u['id']])->fetchAll(PDO::FETCH_COLUMN);
        return array_map(static fn($key)=>substr($key,11), $keys);
    }

    /** Calendar entries are private and independent of interest, admission and payment. */
    public function calendarPlans(array $u): array
    {
        $keys=$this->query("SELECT item_key FROM club_editorial_marks WHERE user_id=? AND item_key LIKE 'calendar:%'",
            [$u['id']])->fetchAll(PDO::FETCH_COLUMN);
        return array_map(static fn(string $key): string=>substr($key,strlen('calendar:')), $keys);
    }

    public function setCalendarPlan(array $u,string $id,bool $on): void
    {
        $this->requireClubAccess($u);
        $active=$this->memberAccess()->active($u['id']);
        if (!preg_match('/\A[a-f0-9]{32}\z/D',$id)) throw new ClubError('Experience not available.',404);
        if ($on) {
            $event=array_column($this->experiences($active,$u['id'],showCover:!$active),null,'id')[$id] ?? null;
            if (!$event || !empty($event['own_host'])) throw new ClubError('Experience not available.',404);
        }
        $this->saveBookmark($u,'calendar:'.$id,$on);
    }

    public function interest(array $u, string $event, bool $on): void
    {
        if ($u['role'] !== 'member' || $u['status'] !== 'active') throw new ClubError('Member access required.',403);
        if (!preg_match('/\A[a-f0-9]{32}\z/', $event) || !$this->query(
            "SELECT id FROM club_experiences WHERE id=? AND status='published' AND ends_at>?", [$event,time()]
        )->fetchColumn()) throw new ClubError('Experience not available.',404);
        $this->saveBookmark($u, 'experience:'.$event, $on);
    }

    /** A personal calendar note: never part of reservations, payments, rosters or check-in. */
    public function externalTickets(array $u): array
    {
        $keys=$this->query("SELECT item_key FROM club_editorial_marks WHERE user_id=? AND item_key LIKE 'external-ticket:%'",
            [$u['id']])->fetchAll(PDO::FETCH_COLUMN);
        return array_map(static fn(string $key): string=>substr($key,strlen('external-ticket:')), $keys);
    }

    public function setExternalTicket(array $u, string $id, bool $on): void
    {
        if ($u['role']!=='member' || $u['status']!=='active' || !$this->memberAccess()->active($u['id'])) {
            throw new ClubError('Active club access is required.',403);
        }
        if (!preg_match('/\A[a-f0-9]{32}\z/', $id)) throw new ClubError('Experience not available.',404);
        $this->rate('external-ticket-mark',$u['id'],40,3600);
        if ($on) {
            $eligible=self::organizerEligibleSql(time());
            $host=$this->query("SELECT h.user_id FROM club_experience_hosts h
                JOIN club_experiences e ON e.id=h.experience_id
                JOIN club_experience_organizer_channels oc ON oc.experience_id=e.id
                WHERE e.id=? AND e.status='published' AND e.method='organizer' AND e.starts_at>?
                  AND h.review_state='approved' AND oc.checkout_url<>'' AND $eligible",[$id,time()])->fetchColumn();
            if (!$host || $host===$u['id']) throw new ClubError('External tickets are not available for this experience.',409);
        }
        $this->saveBookmark($u,'external-ticket:'.$id,$on);
    }

    public function week(array $u, int $start, int $end): array
    {
        if ($u['role'] !== 'member' || $u['status'] !== 'active') throw new ClubError('Member access required.',403);
        $eligible=self::organizerEligibleSql(time());
        return $this->query("SELECT e.id,e.title,e.location,e.starts_at,e.ends_at,e.deadline,e.method,r.status,r.checked_in_at,g.reported_at,g.verified_at,
            oc.checkout_url, CASE WHEN h.user_id=? THEN 1 ELSE 0 END AS own_host,
            NOT EXISTS (SELECT 1 FROM club_experience_hosts owner WHERE owner.experience_id=e.id) AS club_event
            FROM club_experiences e LEFT JOIN club_reservations r ON r.experience_id=e.id AND r.user_id=?
            LEFT JOIN club_host_guests g ON g.experience_id=e.id AND g.user_id=r.user_id
            LEFT JOIN club_experience_hosts h ON h.experience_id=e.id AND h.review_state='approved'
            LEFT JOIN club_experience_organizer_channels oc ON oc.experience_id=h.experience_id AND e.method='organizer' AND $eligible
            WHERE e.status='published' AND e.starts_at>=? AND e.starts_at<? ORDER BY e.starts_at,e.id",
            [$u['id'],$u['id'],$start,$end])->fetchAll();
    }

    private function notify(string $user, string $kind, string $title): void
    {
        $this->query('INSERT INTO club_notices (id,user_id,kind,title,created_at) VALUES (?,?,?,?,?)', [self::issueId(),$user,$kind,$title,time()]);
    }

    public function eventConversations(array $viewer): array
    {
        $admin=$viewer['role']==='admin';
        if ($admin) $this->staffOnly($viewer,true);
        else $this->requireClubAccess($viewer);
        $filter=$admin?'':' AND m.member_id=?';
        return $this->query("SELECT m.experience_id,m.member_id,u.name,e.title,MAX(m.created_at) AS latest
            FROM club_event_messages m JOIN club_experiences e ON e.id=m.experience_id JOIN club_users u ON u.id=m.member_id
            WHERE u.role='member' AND u.status IN ('active','pending') $filter
            GROUP BY m.experience_id,m.member_id,u.name,e.title ORDER BY latest DESC,m.experience_id,m.member_id",
            $admin?[]:[$viewer['id']])->fetchAll();
    }

    public function eventConversation(array $viewer,string $event,string $member): array
    {
        $admin=$viewer['role']==='admin';
        if ($admin) $this->staffOnly($viewer,true);
        else {
            $this->requireClubAccess($viewer);
            $member=$viewer['id'];
        }
        $thread=$this->query("SELECT e.title,e.id AS experience_id,u.id AS member_id,u.name
            FROM club_experiences e JOIN club_users u ON u.id=? AND u.role='member' AND u.status IN ('active','pending')
            WHERE e.id=? AND e.status='published' AND NOT EXISTS (SELECT 1 FROM club_experience_hosts h WHERE h.experience_id=e.id)",
            [$member,$event])->fetch();
        if (!$thread) throw new ClubError('This conversation is unavailable.',404);
        $thread['messages']=$this->query('SELECT body,from_club,created_at FROM club_event_messages
            WHERE experience_id=? AND member_id=? ORDER BY created_at,id',[$event,$member])->fetchAll();
        if ($admin && !$thread['messages']) throw new ClubError('This conversation is unavailable.',404);
        return $thread;
    }

    public function sendEventMessage(array $viewer,string $event,string $member,string $body): void
    {
        $this->rate('club-event-message',$viewer['id'],30,300);
        $body=trim($body);
        if ($body==='' || mb_strlen($body)>2000) throw new ClubError('Enter a message of up to 2,000 characters.');
        $thread=$this->eventConversation($viewer,$event,$member);
        $this->query('INSERT INTO club_event_messages (id,experience_id,member_id,from_club,body,created_at) VALUES (?,?,?,?,?,?)',
            [self::issueId(),$event,$thread['member_id'],(int)($viewer['role']==='admin'),$body,time()]);
    }

    public function notices(array $u): array
    {
        return $this->query('SELECT id,kind,title,created_at,read_at FROM club_notices WHERE user_id=? ORDER BY created_at DESC,id LIMIT 40', [$u['id']])->fetchAll();
    }

    public function readNotices(array $u): void
    {
        $this->query('UPDATE club_notices SET read_at=? WHERE user_id=? AND read_at IS NULL', [time(),$u['id']]);
    }

    public function mark(array $u, string $key, bool $on): void
    {
        if ($u['role'] !== 'member' || $u['status'] !== 'active') throw new ClubError('This area is for approved members.', 403);
        if (!in_array($key, Editorial::keys(), true)) throw new ClubError('That activity is not available.', 404);
        $this->saveBookmark($u,$key,$on);
    }

    private function saveBookmark(array $u, string $key, bool $on): void
    {
        if (!$on) {
            $this->query('DELETE FROM club_editorial_marks WHERE user_id=? AND item_key=?', [$u['id'], $key]);
            return;
        }
        $upsert = $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql'
            ? 'ON DUPLICATE KEY UPDATE item_key=item_key' : 'ON CONFLICT(user_id,item_key) DO NOTHING';
        $this->query('INSERT INTO club_editorial_marks (user_id,item_key) VALUES (?,?) ' . $upsert, [$u['id'], $key]);
    }
}
