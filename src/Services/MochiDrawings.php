<?php
declare(strict_types=1);

namespace App\Services;

use PDO;
use DomainException;

/** One album row per drawing. Repeated uploads and offline replays are idempotent. */
final class MochiDrawings
{
    public function __construct(private PDO $db) {}

    public static function scope(array $row): string
    {
        return hash('sha256','draw:'.$row['owner_id'].':'.$row['profile_id']);
    }

    public function read(int $profile,string $key): array
    {
        $query=$this->db->prepare("SELECT drawing_id,template,version,strokes,completed,voice_asked FROM mochi_album
            WHERE profile_id=? AND drawing_id=? AND kind='paint'");
        $query->execute([$profile,$key]);
        $item=$query->fetch(PDO::FETCH_ASSOC);
        if (!$item) throw new DomainException('Drawing unavailable.');
        $item['strokes']=json_decode($item['strokes'],true,512,JSON_THROW_ON_ERROR);
        return $item;
    }

    private static function validate(array $strokes): void
    {
        if (!array_is_list($strokes)) throw new DomainException('Invalid strokes.');
        foreach ($strokes as $mark) {
            if (!is_array($mark) || !array_is_list($mark) || count($mark)!==5) throw new DomainException('Invalid stroke.');
            [$region,$color,$width,$magic,$points]=$mark;
            if (!is_int($region) || $region<0 || $region>7 || !is_int($color) || $color< -1 || $color>9
                || !is_int($width) || $width<0 || $width>80 || !is_int($magic) || $magic<0 || $magic>3
                || !is_array($points) || !array_is_list($points) || count($points)%2
                || ($width===0 ? $points!==[] : !$points)) throw new DomainException('Invalid stroke.');
            foreach ($points as $coordinate) {
                if (!is_int($coordinate) || $coordinate<0 || $coordinate>480) throw new DomainException('Invalid point.');
            }
        }
    }

    public function save(int $profile,array $data): array
    {
        $key=(string)($data['drawing_id']??'');
        $template=(string)($data['template']??'');
        $label=trim((string)($data['label']??''));
        $version=filter_var($data['version']??null,FILTER_VALIDATE_INT);
        $done=(int)(($data['completed']??'')==='1');
        $asked=(int)(($data['voice_asked']??'')==='1');
        $raw=(string)($data['strokes']??'');
        $preview=(string)($data['preview']??'');
        if (!preg_match('/^[a-f0-9-]{36}$/D',$key) || !preg_match('/^[a-z0-9-]{1,40}$/D',$template)
            || !$version || $version<0 || $label==='' || mb_strlen($label)>70
            || strlen($raw)>2000000 || strlen($preview)>145000) throw new DomainException('Invalid drawing.');
        $strokes=json_decode($raw,true);
        if (!is_array($strokes)) throw new DomainException('Invalid drawing.');
        self::validate($strokes);
        $png=base64_decode($preview,true);
        $size=$png?getimagesizefromstring($png):false;
        if (!$size || $size[2]!==IMAGETYPE_PNG || $size[0]!==180 || $size[1]!==180) throw new DomainException('Invalid preview.');
        $bitmap=imagecreatefromstring($png);
        if (!$bitmap) throw new DomainException('Invalid preview.');
        ob_start();
        imagepng($bitmap);
        $thumbnail=ob_get_clean();

        $now=time();
        $sql="INSERT INTO mochi_album(profile_id,kind,label,drawing,created_at,drawing_id,template,strokes,version,completed,updated_at,voice_asked)
            VALUES(?,'paint',?,?,?,?,?,?,?,?,?,?)
            ON CONFLICT(profile_id,drawing_id) DO UPDATE SET
                drawing=excluded.drawing,strokes=excluded.strokes,version=excluded.version,
                completed=excluded.completed,updated_at=excluded.updated_at,voice_asked=max(voice_asked,excluded.voice_asked)
            WHERE mochi_album.kind='paint' AND mochi_album.completed=0
                AND mochi_album.template=excluded.template AND mochi_album.version<excluded.version";
        $this->db->prepare($sql)->execute([$profile,$label,$thumbnail,$now,$key,$template,$raw,$version,$done,$now,$asked]);
        $query=$this->db->prepare('SELECT id,kind,version,completed,label,template,drawing_id,updated_at FROM mochi_album WHERE profile_id=? AND drawing_id=?');
        $query->execute([$profile,$key]);
        $record=$query->fetch(PDO::FETCH_ASSOC);
        if (!$record || $record['kind']==='deleted') return ['deleted'=>true];
        return $record;
    }

    public function rename(int $adult,int $profile,int $id,string $title): void
    {
        (new MochiFamilyService($this->db))->child($adult,$profile);
        $title=trim($title);
        if ($title==='' || mb_strlen($title)>70) throw new DomainException('Invalid title.');
        $this->db->prepare("UPDATE mochi_album SET label=? WHERE id=? AND profile_id=? AND kind='paint'")
            ->execute([$title,$id,$profile]);
    }
}
