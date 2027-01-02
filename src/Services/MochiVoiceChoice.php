<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\Connection;
use DomainException;
use PDO;

final class MochiVoiceChoice
{
    public const VOICES=['marin','coral','shimmer','cedar'];

    public static function state(): array
    {
        $db=(new Connection())->pdo();
        $row=$db->query('SELECT active,requested,pending,last_error FROM mochi_voice_choice WHERE id=1')->fetch(PDO::FETCH_ASSOC);
        return $row;
    }

    public static function request(int $admin,string $voice): void
    {
        if (!in_array($voice,self::VOICES,true) || (new MochiFamilyService())->adult($admin)!==1) {
            throw new DomainException('Administrator required.');
        }
        $db=(new Connection())->pdo();
        $lines=json_decode(file_get_contents(dirname(__DIR__,2).'/content/mochi/voice-lines.json'),true,512,JSON_THROW_ON_ERROR);
        $count=count($lines['es'])+count($lines['en']);
        $db->prepare('UPDATE mochi_voice_choice SET requested=CASE WHEN active=? THEN NULL ELSE ? END,
            pending=CASE WHEN active=? THEN 0 ELSE ? END,last_error=0 WHERE id=1')->execute([$voice,$voice,$voice,$count]);
    }

    public static function assets(): array
    {
        $voice=self::state()['active'];
        $suffix=$voice==='marin'?'':'-'.$voice;
        return ['voice'=>$voice,'guide'=>'guide-voices'.$suffix.'.js','math'=>'math-voices'.$suffix.'.js'];
    }
}