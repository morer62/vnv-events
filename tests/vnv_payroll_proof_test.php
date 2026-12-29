<?php

declare(strict_types=1);

namespace App\Services {
    // Only the fixture below can stand in for an HTTP upload, and only in this CLI test.
    function is_uploaded_file(string $name): bool
    {
        return PHP_SAPI === 'cli' && $name === ($GLOBALS['fixture_upload'] ?? null);
    }
}

namespace {
    use App\Entity\User;
    use App\Entity\UserPermissions2;
    use App\Repositories\Connection;
    use App\Services\VnvPayrollProof as Proof;

    if (PHP_SAPI !== 'cli') {
        exit(1);
    }
    require dirname(__DIR__) . '/vendor/autoload.php';
    $root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'vnv-proof-test-' . bin2hex(random_bytes(12));
    if (!mkdir($root, 0700)) {
        throw new RuntimeException('Cannot create isolated receipt fixture.');
    }
    $fixture_upload = $root . DIRECTORY_SEPARATOR . 'fixture';
    $_ENV = ['SITE_KEY'=>'vnvevents', 'VNV_EVENTS_OWNER_ID'=>'2', 'VNV_PAYROLL_PROOF_DIR'=>$root];
    $_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__) . '/public';
    $pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    $db = new class($pdo) extends Connection {
        public function __construct(PDO $pdo) {
            (new ReflectionProperty(Connection::class, 'dbh'))->setValue($this, $pdo);
        }
    };
    $pdo->exec(<<<'SQL'
CREATE TABLE users (id INT, id_owner INT, level INT, is_active INT);
CREATE TABLE user_institutions (user_id INT, institution_id INT, secondary_institution_id INT, is_active INT);
CREATE TABLE institution_profile (id INT, id_owner INT);
CREATE TABLE payroll_payments (id_owner INT,id_user INT,proof_url TEXT);
CREATE TABLE user_feature_permissions (id_user INT, feature_slug TEXT);
INSERT INTO user_feature_permissions VALUES (5,'payroll'),(6,'payroll'),(7,'payroll');
INSERT INTO users VALUES (2,NULL,1,1),(4,2,4,1),(5,2,4,1),(6,2,4,1),(7,2,4,0),(8,8,1,1),(9,2,5,1);
INSERT INTO institution_profile VALUES (20,2),(21,8);
INSERT INTO user_institutions VALUES (4,20,NULL,1),(5,20,NULL,1),(6,20,21,1),(7,20,NULL,1);
SQL);
    $actor = static function (int $id, int $level = 4, bool $manager = false, int $institution = 20): User {
        $_SESSION = ['vnv_credentials_verified_for'=>$id, 'current_institution_id'=>$institution];
        return new User($id, 'Test', 'User', '', '', null, null, null, $level, null, $level === 1 ? $id : 2,
            $manager ? [new UserPermissions2('payroll', 'feature_full')] : [], 0, 'FREE', '1');
    };
    $count = 0;
    $check = static function (bool $ok, string $label) use (&$count): void {
        if (!$ok) {
            throw new RuntimeException($label);
        }
        ++$count;
    };
    $deny = static function (callable $action) use ($check): void {
        try {
            $action();
        } catch (DomainException|RuntimeException $e) {
            $check(true, 'Denied');
            return;
        }
        throw new RuntimeException('Expected receipt access or upload to be denied.');
    };
    $upload = ['error'=>UPLOAD_ERR_OK,'tmp_name'=>$fixture_upload,'name'=>'receipt.pdf','type'=>'text/plain'];
    $images = [];
    if (extension_loaded('gd')) {
        $canvas = imagecreatetruecolor(2, 2);
        foreach (['png'=>'imagepng','jpeg'=>'imagejpeg'] as $ext=>$format) {
            ob_start();
            $format($canvas);
            $images[$ext] = ob_get_clean();
        }
    }
    $urls = [];
    try {
        Proof::requireManager($actor(2,1), $db);
        Proof::requireManager($actor(5,4,true), $db);
        $deny(fn()=>Proof::requireManager($actor(4), $db));
        $deny(fn()=>Proof::requireManager($actor(6,4,true,21), $db));
        $deny(fn()=>Proof::requireManager($actor(8,1), $db));
        $deny(fn()=>Proof::requireManager($actor(9,5), $db));
        $deny(fn()=>Proof::requireManager($actor(5,4,true,0), $db));
        $deny(fn()=>Proof::store([]));
        $deny(fn()=>Proof::store(['error'=>UPLOAD_ERR_PARTIAL] + $upload));
        $deny(fn()=>Proof::store(['tmp_name'=>__FILE__] + $upload));
        file_put_contents($fixture_upload, 'Not a PDF');
        $deny(fn()=>Proof::store($upload));
        file_put_contents($fixture_upload, "%PDF-1.4\n" . str_repeat('a', 5 * 1024 * 1024) . "\n%%EOF\n");
        $deny(fn()=>Proof::store($upload));
        foreach (['pdf'=>"%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF\n"] + $images as $ext=>$bytes) {
            file_put_contents($fixture_upload, $bytes);
            $input = ['name'=>'receipt.'.$ext] + $upload;
            $deny(fn()=>Proof::store(['name'=>'receipt.php'] + $input));
            $url = Proof::store($input);
            $urls[] = $url;
            $ref = substr($url, strlen(Proof::PREFIX));
            $check(preg_match('/^[a-f0-9]{64}$/D', $ref) === 1 && str_starts_with($url, Proof::PREFIX), 'Opaque URL');
            $deny(fn()=>Proof::read($actor(4), $ref, $db));
            $pdo->prepare('INSERT INTO payroll_payments VALUES (2,4,?)')->execute([$url]);
            foreach ([$actor(4), $actor(5,4,true), $actor(2,1)] as $reader) {
                $_SESSION['vnv_credentials_verified_for'] = $reader->getId();
                $file = Proof::read($reader, $ref, $db);
                $check($file['bytes'] === $bytes && $file['extension'] === ($ext === 'jpeg' ? 'jpg' : $ext), 'Receipt contents');
            }
            $deny(fn()=>Proof::read($actor(5), $ref, $db));
            $pdo->exec('DELETE FROM user_feature_permissions WHERE id_user=5');
            $deny(fn()=>Proof::read($actor(5,4,true), $ref, $db));
            $pdo->exec("INSERT INTO user_feature_permissions VALUES (5,'payroll')");
            $deny(fn()=>Proof::read($actor(6,4,true,21), $ref, $db));
            $deny(fn()=>Proof::read($actor(7,4,true), $ref, $db));
            $deny(fn()=>Proof::read($actor(8,1), $ref, $db));
            $deny(fn()=>Proof::read($actor(9,5), $ref, $db));
            $deny(fn()=>Proof::read($actor(4), '../'.$ref, $db));
            $deny(fn()=>Proof::read($actor(4), strtoupper($ref), $db));
            $user = $actor(4);
            unset($_SESSION['vnv_credentials_verified_for']);
            $deny(fn()=>Proof::read($user, $ref, $db));
            $pdo->prepare('INSERT INTO payroll_payments VALUES (2,5,?)')->execute([$url]);
            $deny(fn()=>Proof::read($actor(2,1), $ref, $db));
            $pdo->prepare('DELETE FROM payroll_payments WHERE proof_url=?')->execute([$url]);
            $deny(fn()=>Proof::read($actor(2,1), $ref, $db));
        }
        if ($images) {
            $deny(fn()=>Proof::store(['name'=>'receipt.pdf'] + $upload));
        }
        $_ENV['SITE_KEY'] = 'avomeal';
        $deny(fn()=>Proof::store($input));
        $_ENV['SITE_KEY'] = 'vnvevents';
        $_ENV['VNV_PAYROLL_PROOF_DIR'] = $_SERVER['DOCUMENT_ROOT'];
        $deny(fn()=>Proof::store($input));
        $_ENV['VNV_PAYROLL_PROOF_DIR'] = $root;
        Proof::discard(Proof::PREFIX . '../fixture');
        $check(is_file($fixture_upload), 'Traversal did not remove the fixture');
        foreach ($urls as $url) {
            Proof::discard($url);
            $check(!is_file($root . DIRECTORY_SEPARATOR . substr($url, strlen(Proof::PREFIX))), 'Rollback removes only its own file');
        }
    } finally {
        $_ENV['SITE_KEY'] = 'vnvevents';
        $_ENV['VNV_PAYROLL_PROOF_DIR'] = $root;
        foreach ($urls as $url) {
            Proof::discard($url);
        }
        if (is_file($fixture_upload)) {
            unlink($fixture_upload);
        }
        rmdir($root);
    }
    echo "PASS: $count private payroll receipt checks.\n";
}
