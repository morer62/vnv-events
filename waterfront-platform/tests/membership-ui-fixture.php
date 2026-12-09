<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';
if (setting('WATERFRONT_ENV') !== 'local' || !str_starts_with(setting('WATERFRONT_DSN'), 'sqlite:')) {
    throw new RuntimeException('The UI fixture may run only against a local disposable SQLite database.');
}
$db = connectClub();
$club = new Club($db, static function (): void {});
$email = 'waterfront-qa-admin@example.test';
if ($db->query("SELECT COUNT(*) FROM club_users WHERE email='waterfront-qa-admin@example.test'")->fetchColumn()) {
    throw new RuntimeException('Fixture account already exists; use a fresh database.');
}
$db->prepare("INSERT INTO club_users (id,email,name,password_hash,role,status,created_at,verified_at,terms_version,terms_at)
    VALUES (?,?,?,?,'admin','active',?,?,?,?)")->execute([
        Club::issueId(),$email,'QA Administrator',WaterfrontIdentityRepository::hash('QA-Local-Only-890'),time(),time(),Club::TERMS,time(),
    ]);
echo "Local UI fixture ready.\n";
