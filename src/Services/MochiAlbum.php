<?php
declare(strict_types=1);

namespace App\Services;

use DomainException;
use PDO;

final class MochiAlbum
{
    public function __construct(private PDO $db) {}

    public function add(int $profile,string $kind,string $label,string $image): void
    {
        $png=null;
        if ($kind==='paint') {
            if (strlen($image)>450000) throw new DomainException('The drawing is too large.');
            $binary=base64_decode($image,true);
            $info=$binary?getimagesizefromstring($binary):false;
            if (!$info || $info[2]!==IMAGETYPE_PNG || $info[0]>600 || $info[1]>600) throw new DomainException('Invalid image.');
            $bitmap=imagecreatefromstring($binary);
            if (!$bitmap) throw new DomainException('Invalid image.');
            ob_start();
            imagepng($bitmap);
            $png=ob_get_clean();
        }
        if ($label==='' || mb_strlen($label)>70 || !in_array($kind,['paint','letters','write'],true)) {
            throw new DomainException('Invalid creation.');
        }
        $q=$this->db->prepare('INSERT INTO mochi_album(profile_id,kind,label,drawing,created_at) VALUES(?,?,?,?,?)');
        $q->execute([$profile,$kind,$label,$png,time()]);
    }

    public function items(int $profile): array
    {
        $q=$this->db->prepare('SELECT id,label,kind,created_at FROM mochi_album WHERE profile_id=? ORDER BY id DESC');
        $q->execute([$profile]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public function remove(int $owner,int $profile,int $id): void
    {
        (new MochiFamilyService($this->db))->child($owner,$profile);
        $this->db->prepare('DELETE FROM mochi_album WHERE profile_id=? AND id=?')->execute([$profile,$id]);
    }

    public function display(int $owner,int $profile,int $id,bool $download): never
    {
        (new MochiFamilyService($this->db))->child($owner,$profile);
        $q=$this->db->prepare('SELECT drawing,label FROM mochi_album WHERE profile_id=? AND id=?');
        $q->execute([$profile,$id]);
        $item=$q->fetch(PDO::FETCH_ASSOC);
        if (!$item || (!$item['drawing'] && !$download)) {http_response_code(404);exit;}
        $type=$item['drawing']?'image/png':'text/plain; charset=utf-8';
        $ext=$item['drawing']?'png':'txt';
        header('Content-Type: '.$type);
        header('X-Content-Type-Options: nosniff');
        if ($download) header('Content-Disposition: attachment; filename="mochi-'.$id.'.'.$ext.'"');
        echo $item['drawing']?:$item['label'];
        exit;
    }
}
