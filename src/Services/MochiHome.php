<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\Connection;
use App\Utils\SiteContext;
use DateTimeImmutable;
use DateTimeZone;

final class MochiHome
{
    public static function language(): string
    {
        $route=trim((string)parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH),'/');
        if (in_array($route,['es','en'],true)) return $route;
        foreach ([$_GET['lang']??null,$_COOKIE['mochi_lang']??null] as $lang) {
            if (in_array($lang,['es','en'],true)) return $lang;
        }
        $best=0;
        $selected='en';
        foreach (explode(',',$_SERVER['HTTP_ACCEPT_LANGUAGE']??'') as $part) {
            [$tag,$quality]=array_pad(explode(';',trim($part),2),2,'q=1');
            $lang=strtolower(explode('-',$tag)[0]);
            $weight=(float)substr(trim($quality),2);
            if ($weight>$best && in_array($lang,['es','en'],true)) {
                $best=$weight;
                $selected=$lang;
            }
        }
        return $selected;
    }

    public static function rememberLanguage(string $language): void
    {
        if (!in_array($language,['es','en'],true) || ($_COOKIE['mochi_lang']??null)===$language) return;
        setcookie('mochi_lang',$language,[
            'expires'=>time()+31536000, 'path'=>'/', 'secure'=>true, 'httponly'=>true, 'samesite'=>'Lax'
        ]);
    }

    public static function signedIn(): bool
    {
        $user=$_SESSION['user']??null;
        return $user instanceof \App\Entity\User && in_array((int)$user->getLevel(),[1,2],true)
            && (int)$user->getOwner()===SiteContext::businessOwnerId() && (int)$user->getIsActive()===1
            && (int)($_SESSION['vnv_credentials_verified_for']??0)===(int)$user->getId();
    }

    // A verified child can return to their own space from the public landing.
    public static function space(): ?string
    {
        if (isset($_SESSION['mochi_solo']['child_id']) && empty($_SESSION['mochi_solo']['demo'])) {
            return 'mochi-play?solo=1';
        }
        return self::signedIn() ? 'panel/mochi' : null;
    }

    // Only weekly totals are persisted. No profile, IP address or recording is collected.
    public static function count(string $lang,string $event): void
    {
        if (!in_array($lang,['es','en'],true) || !in_array($event,['visit','voice','opened','finished','signup'],true)) return;
        $now=new DateTimeImmutable('now',new DateTimeZone('America/New_York'));
        $week=$now->modify('monday this week')->format('Y-m-d');
        $db=(new Connection())->pdo();
        $q=$db->prepare('INSERT INTO mochi_home_totals(week,language,event,total) VALUES(?,?,?,1)
            ON CONFLICT(week,language,event) DO UPDATE SET total=total+1');
        $q->execute([$week,$lang,$event]);
    }

    public static function event(string $lang): never
    {
        $name=$_GET['home_event'];
        if (($_SERVER['REQUEST_METHOD']??'')!=='POST' || ($_SERVER['HTTP_X_MOCHI_HOME']??'')!=='1'
            || ($_SERVER['HTTP_SEC_FETCH_SITE']??'same-origin')!=='same-origin'
            || !in_array($name,['visit','voice','opened','finished'],true)) {
            http_response_code(403);
            exit;
        }
        $space=self::space();
        $active=$space!==null;
        if ($name==='opened' && !$active) $_SESSION['mochi_demo_started']=time();
        if ($name==='finished') {
            if (empty($_SESSION['mochi_demo_started']) || time()-$_SESSION['mochi_demo_started']>900) {
                http_response_code(409);
                exit;
            }
            unset($_SESSION['mochi_demo_started']);
        }
        if (!$active || !in_array($name,['opened','finished'],true)) {
            self::count($lang,$name);
        }
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['active'=>$active,'space'=>$space],JSON_THROW_ON_ERROR);
        exit;
    }

    public static function report(int $admin): array
    {
        if ((new MochiFamilyService())->adult($admin)!==1) throw new \DomainException('Administrator required.');
        $db=(new Connection())->pdo();
        return $db->query("SELECT week,language,
            SUM(CASE WHEN event='visit' THEN total ELSE 0 END) visits,
            SUM(CASE WHEN event='voice' THEN total ELSE 0 END) voices,
            SUM(CASE WHEN event='opened' THEN total ELSE 0 END) opened,
            SUM(CASE WHEN event='finished' THEN total ELSE 0 END) finished,
            SUM(CASE WHEN event='signup' THEN total ELSE 0 END) signups
            FROM mochi_home_totals GROUP BY week,language ORDER BY week DESC, language")->fetchAll(\PDO::FETCH_ASSOC);
    }
}
