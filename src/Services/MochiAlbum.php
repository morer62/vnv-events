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

    public function addMix(int $profile,string $sequence): void
    {
        if (strlen($sequence)>65536) throw new DomainException('Invalid mix.');
        $notes=json_decode($sequence,true);
        if (!is_array($notes) || !$notes) throw new DomainException('Invalid mix.');
        if (!array_is_list($notes)) {
            $this->validateSong($notes);
        } else {
            // Older recordings store pad toggles instead of piano notes.
            if (count($notes)>4096) throw new DomainException('Invalid mix.');
            $previous=0;
            foreach ($notes as $note) {
                if (!is_array($note) || !array_is_list($note) || count($note)!==2
                    || !is_int($note[0]) || $note[0]<$previous || $note[0]>7200000
                    || !is_int($note[1]) || $note[1]<0 || $note[1]>7) {
                    throw new DomainException('Invalid mix.');
                }
                $previous=$note[0];
            }
        }
        $this->db->prepare("INSERT INTO mochi_album(profile_id,kind,label,sequence,created_at) VALUES(?,'dj','Mochi DJ',?,?)")
            ->execute([$profile,json_encode($notes,JSON_THROW_ON_ERROR),time()]);
    }

    private function validateSong(array $song): void
    {
        $duration=$song['duration']??null;
        $notes=$song['notes']??null;
        if (count($song)!==3 || ($song['version']??null)!==2
            || !is_int($duration) || $duration<1 || $duration>180000
            || !is_array($notes) || !array_is_list($notes) || !$notes || count($notes)>2048) {
            throw new DomainException('Invalid piano song.');
        }
        $previous=0;
        foreach ($notes as $note) {
            if (!is_array($note) || !array_is_list($note) || count($note)!==4
                || !is_int($note[0]) || $note[0]<$previous || $note[0]>=$duration
                || !is_int($note[1]) || $note[1]<0 || $note[1]>12
                || !is_int($note[2]) || $note[2]<1 || $note[2]>3000 || $note[0]+$note[2]>$duration
                || !is_int($note[3]) || $note[3]<0 || $note[3]>2) {
                throw new DomainException('Invalid piano note.');
            }
            $previous=$note[0];
        }
    }

    public function items(int $profile,bool $playback=false): array
    {
        $columns='id,label,kind,created_at,drawing_id,template,version,completed,updated_at';
        if ($playback) $columns.=',sequence';
        $q=$this->db->prepare("SELECT $columns FROM mochi_album WHERE profile_id=? AND kind<>'deleted' ORDER BY COALESCE(updated_at,created_at) DESC,id DESC");
        $q->execute([$profile]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public function remove(int $owner,int $profile,int $id): void
    {
        (new MochiFamilyService($this->db))->child($owner,$profile);
        $this->db->prepare("UPDATE mochi_album SET kind='deleted',drawing=NULL,strokes=NULL,label='',template=NULL
            WHERE profile_id=? AND id=? AND drawing_id IS NOT NULL")->execute([$profile,$id]);
        $this->db->prepare('DELETE FROM mochi_album WHERE profile_id=? AND id=? AND drawing_id IS NULL')->execute([$profile,$id]);
    }

    public function display(int $owner,int $profile,int $id,bool $download): never
    {
        (new MochiFamilyService($this->db))->child($owner,$profile);
        header('Cache-Control: private, no-store');
        $q=$this->db->prepare("SELECT drawing,label,sequence FROM mochi_album WHERE profile_id=? AND id=? AND kind<>'deleted'");
        $q->execute([$profile,$id]);
        $item=$q->fetch(PDO::FETCH_ASSOC);
        if (!$item || (!$item['drawing'] && !$download)) {http_response_code(404);exit;}
        if ($item['sequence']!==null) {
            header('Content-Type: application/json');
            header('Content-Disposition: attachment; filename="mochi-'.$id.'.json"');
            echo $item['sequence'];
            exit;
        }
        $type=$item['drawing']?'image/png':'text/plain; charset=utf-8';
        $ext=$item['drawing']?'png':'txt';
        header('Content-Type: '.$type);
        header('X-Content-Type-Options: nosniff');
        if ($download) header('Content-Disposition: attachment; filename="mochi-'.$id.'.'.$ext.'"');
        echo $item['drawing']?:$item['label'];
        exit;
    }
}
