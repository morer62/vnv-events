<?php
declare(strict_types=1);

namespace App\Services;

use DomainException;
use PDO;

final class MochiFamilyVideos
{
    public function __construct(private PDO $db) {}

    public function options(int $profile): array
    {
        $q=$this->db->prepare('SELECT video_key,enabled,finish,seconds,pinned FROM mochi_video_options WHERE profile_id=?');
        $q->execute([$profile]);
        return $q->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
    }

    public function storageLimit(): array
    {
        return $this->db->query("SELECT storage_limit_enabled, family_max_bytes FROM mochi_plans WHERE code='friends'")->fetch(PDO::FETCH_ASSOC);
    }

    public function setStorageLimit(bool $enabled): void
    {
        $this->db->prepare("UPDATE mochi_plans SET storage_limit_enabled=? WHERE code='friends'")->execute([(int)$enabled]);
    }

    public function totals(): array
    {
        return $this->db->query("SELECT owner_id,COUNT(*) AS total,SUM(bytes) AS bytes
            FROM mochi_family_videos WHERE status!='failed' GROUP BY owner_id")
            ->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
    }

    public function catalog(int $owner): array
    {
        $items=[];
        foreach ((new MochiPrograms($this->db))->catalog() as $episode) {
            $items[$episode['id']]=$episode;
        }
        $q=$this->db->prepare("SELECT * FROM mochi_family_videos WHERE owner_id=? AND status='saved' ORDER BY created_at DESC");
        $q->execute([$owner]);
        foreach ($q as $row) $items[$row['id']]=$row;
        return $items;
    }

    public function toggle(int $owner,int $profile,string $key,bool $enabled): void
    {
        (new MochiFamilyService($this->db))->child($owner,$profile);
        if (!isset($this->catalog($owner)[$key])) throw new DomainException('Video unavailable.');
        $this->db->beginTransaction();
        try {
            $this->setEnabled($profile,$key,$enabled);
            $this->db->commit();
        } catch (\Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    public function setSpeechLanguages(int $owner,int $profile,string $language): void
    {
        (new MochiFamilyService($this->db))->child($owner,$profile);
        if (!in_array($language,['es','en','both'],true)) throw new DomainException('Invalid language.');
        $this->db->beginTransaction();
        try {
            foreach ((new MochiPrograms($this->db))->catalog() as $item) {
                if (!isset($item['language'])) continue;
                $this->setEnabled($profile,$item['id'],$language==='both' || $item['language']===$language);
            }
            $this->db->commit();
        } catch (\Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    private function setEnabled(int $profile,string $key,bool $enabled): void
    {
        $q=$this->db->prepare('SELECT id,owner_id FROM mochi_video_lists WHERE default_profile=?');
        $q->execute([$profile]);
        $list=$q->fetch(PDO::FETCH_ASSOC);
        if (!$list) throw new DomainException('list');
        if ($enabled) $this->appendToList((int)$list['id'],$key);
        else $this->db->prepare('DELETE FROM mochi_video_list_items WHERE list_id=? AND video_key=?')
            ->execute([$list['id'],$key]);
        $this->syncAccess((int)$list['owner_id']);
    }

    public static function familyWord(string $word,string $language): string
    {
        // Family nicknames are personal. Only translate the built-in relationship labels.
        $names=['papá'=>'dad','mamá'=>'mom','abuelo'=>'grandpa','abuela'=>'grandma'];
        $key=mb_strtolower(trim($word));
        if ($language==='en') return $names[$key]??$word;
        return array_flip($names)[$key]??$word;
    }

    public function weekly(int $profile,array $progress): array
    {
        $options=$this->options($profile);
        return array_values(array_filter((new MochiPrograms($this->db))->catalog(),fn($item)=>!empty($options[$item['id']]['enabled'])));
    }
    public function limits(int $owner): array
    {
        $q=$this->db->prepare('SELECT storage_limit_enabled,video_max_bytes,family_max_bytes,video_max_seconds FROM mochi_plans
            JOIN mochi_family_plans ON code=plan_code WHERE adult_id=?');
        $q->execute([$owner]);
        $limits=$q->fetch(PDO::FETCH_ASSOC);
        if (!$limits) throw new DomainException('Plan unavailable.');
        if (!$limits['storage_limit_enabled']) $limits['video_max_bytes']=$limits['family_max_bytes']=PHP_INT_MAX;
        return $limits;
    }

    public static function directory(string $id): string
    {
        if (!preg_match('/^family-[a-f0-9]{16}$/D',$id)) throw new DomainException('Video unavailable.');
        $path=dirname(substr($_ENV['DATABASE_URL'],7)).'/family-videos';
        return $path.'/'.$id;
    }

    public function listing(int $owner): array
    {
        $q=$this->db->prepare("SELECT * FROM mochi_family_videos WHERE owner_id=? ORDER BY created_at DESC,id");
        $q->execute([$owner]);
        return $q->fetchAll(PDO::FETCH_ASSOC);
    }

    public function get(int $owner,string $id): array
    {
        $q=$this->db->prepare('SELECT * FROM mochi_family_videos WHERE id=? AND owner_id=?');
        $q->execute([$id,$owner]);
        $row=$q->fetch(PDO::FETCH_ASSOC);
        if (!$row) throw new DomainException('Video unavailable.');
        return $row;
    }

    public static function title(string $name): string
    {
        $name=preg_replace('/[\x00-\x1f_]+|(?<!\p{L})\d{4,}|\s*[-.]+\s*/u',' ',$name);
        $name=trim(preg_replace('/\s+/u',' ',$name));
        return mb_substr($name,0,100);
    }

    public function begin(int $owner,string $name,int $bytes,bool $permission,?int $list=null,string $language='both'): string
    {
        if (!$permission || !preg_match('/\.(mp4|mov|webm|mp3|m4a)$/iD',$name) || $bytes<=0) {
            throw new DomainException('format');
        }
        $limits=$this->limits($owner);
        if ($bytes>$limits['video_max_bytes']) throw new DomainException('size');
        $id='family-'.bin2hex(random_bytes(8));
        $title=self::title(pathinfo(str_replace('\\','/',$name),PATHINFO_FILENAME));
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $q=$this->db->prepare("SELECT COALESCE(SUM(bytes),0) FROM mochi_family_videos WHERE owner_id=? AND status!='failed'");
            $q->execute([$owner]);
            if ($bytes+(int)$q->fetchColumn()>$limits['family_max_bytes']) throw new DomainException('quota');
            if (($list && !isset($this->lists($owner)[$list])) || !in_array($language,['es','en','both'],true)) {
                throw new DomainException('list');
            }
            $this->db->prepare("INSERT INTO mochi_family_videos(id,owner_id,status,bytes,title,created_at,updated_at,destination,language)
                VALUES(?,?,'uploading',?,?,?,?,?,?)")->execute([$id,$owner,$bytes,$title,time(),time(),$list,$language]);
            if (!mkdir(self::directory($id),0700,true)) throw new \RuntimeException('Storage unavailable.');
            $this->db->exec('COMMIT');
        } catch (\Throwable $error) {
            $this->db->exec('ROLLBACK');
            throw $error;
        }
        return $id;
    }

    public function chunk(int $owner,string $id,int $offset,string $part): int
    {
        $current=$this->get($owner,$id);
        if ($current['status']!=='uploading') return (int)$current['uploaded'];
        $file=fopen(self::directory($id).'/incoming','c+b');
        if (!$file || !flock($file,LOCK_EX)) throw new \RuntimeException('Storage unavailable.');
        try {
            $row=$this->get($owner,$id);
            if ($row['status']!=='uploading') return (int)$row['uploaded'];
            $size=(int)fstat($file)['size'];
            if ($offset!==$size) return $size;
            $length=strlen($part);
            if (!$length || $length>4194304 || $size+$length>$row['bytes']) throw new DomainException('format');
            fseek($file,$size);
            if (fwrite($file,$part)!==$length || !fflush($file)) {
                ftruncate($file,$size);
                throw new \RuntimeException('Storage unavailable.');
            }
            $size+=$length;
            $status=$size===$row['bytes']?'queued':'uploading';
            $this->db->prepare('UPDATE mochi_family_videos SET status=?,uploaded=?,updated_at=? WHERE id=? AND owner_id=?')
                ->execute([$status,$size,time(),$id,$owner]);
            return $size;
        } finally {
            fclose($file);
        }
    }

    public static function purge(string $id): void
    {
        $path=self::directory($id);
        if (!is_dir($path)) return;
        foreach (new \FilesystemIterator($path) as $file) {
            if (!unlink($file->getPathname())) throw new \RuntimeException('Could not delete media.');
        }
        if (!rmdir($path)) throw new \RuntimeException('Could not remove folder.');
    }

    public function delete(int $owner,string $id): void
    {
        $row=$this->get($owner,$id);
        if ($row['status']==='processing') throw new DomainException('busy');
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $q=$this->db->prepare("DELETE FROM mochi_family_videos WHERE id=? AND owner_id=? AND status!='processing'");
            $q->execute([$id,$owner]);
            if (!$q->rowCount()) throw new DomainException('busy');
            $this->db->prepare('DELETE FROM mochi_video_suggestions WHERE video_id=?')->execute([$id]);
            $this->db->prepare('DELETE FROM mochi_video_list_items WHERE video_key=?')->execute([$id]);
            $this->db->prepare('DELETE FROM mochi_video_options WHERE video_key=?')->execute([$id]);
            $this->db->prepare('DELETE FROM mochi_content_progress WHERE content_key=?')->execute([$id]);
            if (!$row['youtube']) self::purge($id);
            $this->db->exec('COMMIT');
        } catch (\Throwable $error) {
            $this->db->exec('ROLLBACK');
            throw $error;
        }
    }

    public function save(int $owner,string $id,array $data,?string $photo): void
    {
        $row=$this->get($owner,$id);
        $title=trim($data['title']??'');
        $description=trim($data['description']??'');
        $words=array_values(array_filter(array_map('trim',$data['words']??[]),fn($word)=>$word!==''));
        $cover=(int)($data['cover']??0);
        if (!in_array($row['status'],['ready','saved'],true) || $title==='' || mb_strlen($title)>100
            || mb_strlen($description)>600 || count($words)>5 || count(array_unique($words))!==count($words)
            || array_filter($words,fn($word)=>mb_strlen($word)>25 || preg_match('/[\x00-\x1f]/u',$word))
            || !in_array($cover,[1,2,3,4],true)) throw new DomainException('details');
        $dir=self::directory($id);
        if ($photo) {
            $info=@getimagesize($photo);
            if (!$info || !in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true)
                || $info[0]*$info[1]>20000000 || filesize($photo)>8388608) throw new DomainException('photo');
            $image=@imagecreatefromstring(file_get_contents($photo));
            if (!$image) throw new DomainException('photo');
            $scaled=imagescale($image,min(960,imagesx($image)));
            if (!$scaled || !imagewebp($scaled,$dir.'/frame4.webp',88)) throw new DomainException('photo');
            $cover=4;
        }
        if (!is_file($dir.'/frame'.$cover.'.webp')) throw new DomainException('photo');
        $this->db->beginTransaction();
        try {
            $this->db->prepare("UPDATE mochi_family_videos SET title=?,description=?,words=?,cover=?,status='saved',updated_at=?
                WHERE id=? AND owner_id=?")->execute([$title,$description,json_encode($words,JSON_THROW_ON_ERROR),$cover,time(),$id,$owner]);
            $this->db->prepare('DELETE FROM mochi_video_suggestions WHERE video_id=?')->execute([$id]);
            if ($row['destination'] && isset($this->lists($owner)[$row['destination']])) {
                $this->appendToList((int)$row['destination'],$id);
                $this->db->prepare('UPDATE mochi_family_videos SET destination=NULL WHERE id=?')->execute([$id]);
            }
            $this->syncAccess($owner);
            $this->db->commit();
        } catch (\Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    public function addYoutube(int $owner,string $url,string $title,int $list,string $language): string
    {
        $parts=parse_url(trim($url));
        $host=strtolower($parts['host']??'');
        $path=$parts['path']??'';
        parse_str($parts['query']??'',$query);
        $code='';
        if ($host==='youtu.be') $code=trim($path,'/');
        if (in_array($host,['www.youtube.com','m.youtube.com','youtube.com'],true)) {
            if ($path==='/watch') $code=$query['v']??'';
            elseif (preg_match('~^/(?:shorts|embed)/([A-Za-z0-9_-]{11})/?$~D',$path,$match)) $code=$match[1];
        }
        $title=trim($title);
        if (($parts['scheme']??'')!=='https' || !is_string($code) || !preg_match('/^[A-Za-z0-9_-]{11}$/D',$code)
            || $title==='' || mb_strlen($title)>100 || !in_array($language,['es','en','both'],true)) {
            throw new DomainException('youtube');
        }
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            if ($list && !isset($this->lists($owner)[$list])) throw new DomainException('list');
            $q=$this->db->prepare('SELECT id FROM mochi_family_videos WHERE owner_id=? AND youtube=?');
            $q->execute([$owner,$code]);
            $id=$q->fetchColumn();
            if (!$id) {
                $id='family-'.bin2hex(random_bytes(8));
                $this->db->prepare("INSERT INTO mochi_family_videos(id,owner_id,status,bytes,title,created_at,updated_at,youtube,language)
                    VALUES(?,?,'saved',0,?,?,?,?,?)")->execute([$id,$owner,$title,time(),time(),$code,$language]);
            }
            if ($list) $this->appendToList($list,$id);
            $this->syncAccess($owner);
            $this->db->exec('COMMIT');
            return $id;
        } catch (\Throwable $error) {
            $this->db->exec('ROLLBACK');
            throw $error;
        }
    }

    public function publishUpload(int $owner,string $id): void
    {
        $row=$this->get($owner,$id);
        if ($row['status']==='ready' && $row['destination']) {
            $this->save($owner,$id,['title'=>$row['title'],'cover'=>$row['cover']],null);
        }
    }

    public function media(int $owner,string $id,string $part): never
    {
        $row=$this->get($owner,$id);
        if ($row['youtube'] || !in_array($row['status'],['ready','saved'],true)) throw new DomainException('Video unavailable.');
        $file=match ($part) {
            'clip'=>'clip.mp4',
            'cover'=>'frame'.$row['cover'].'.webp',
            '1','2','3','4'=>'frame'.$part.'.webp',
            default=>throw new DomainException('Video unavailable.'),
        };
        MochiPrograms::stream(self::directory($id).'/'.$file);
    }
    public function familyForChild(int $owner,array $options): array
    {
        $items=[];
        $art=[];
        $audio=[];
        foreach (MochiPrograms::episodes() as $episode) {
            foreach ($episode['words'] as $language) {
                foreach ($language as $i=>$word) {
                    $art[mb_strtolower($word)]=$episode['art'][$i];
                    $audio[mb_strtolower($word)]=$episode['audio'][$i]??null;
                }
            }
        }
        foreach ($this->listing($owner) as $row) {
            $id=$row['id'];
            if ($row['status']!=='saved' || empty($options[$id]['enabled'])) continue;
            $words=json_decode($row['words'],true,8,JSON_THROW_ON_ERROR);
            $items[]=['id'=>$id,'title'=>[$row['title'],$row['title']],'family'=>true,
                'words'=>[$words,$words],'duration'=>(int)$row['duration'],
                'art'=>array_map(fn($word)=>$art[mb_strtolower($word)]??null,$words),
                'audio'=>array_map(fn($word)=>$audio[mb_strtolower($word)]??null,$words),
                'audio_only'=>(bool)$row['audio_only'],'youtube'=>$row['youtube'],'resume'=>(int)$options[$id]['seconds']];
        }
        return $items;
    }

    public function finish(int $owner,int $profile,string $key,bool $finish): void
    {
        (new MochiFamilyService($this->db))->child($owner,$profile);
        if (!isset($this->catalog($owner)[$key])) throw new DomainException('Video unavailable.');
        $this->db->prepare('INSERT INTO mochi_video_options(profile_id,video_key,enabled,finish) VALUES(?,?,?,?)
            ON CONFLICT(profile_id,video_key) DO UPDATE SET finish=excluded.finish')
            ->execute([$profile,$key,0,(int)$finish]);
    }

    public function position(int $profile,string $key,int $seconds): void
    {
        $this->db->prepare('INSERT INTO mochi_video_options(profile_id,video_key,enabled,seconds) VALUES(?,?,?,?)
            ON CONFLICT(profile_id,video_key) DO UPDATE SET seconds=excluded.seconds')
            ->execute([$profile,$key,0,max(0,$seconds)]);
    }

    private function visible(int $owner,int $profile,string $id): bool
    {
        $q=$this->db->prepare('SELECT 1 FROM mochi_visible_videos WHERE owner_id=? AND profile_id=? AND video_key=?');
        $q->execute([$owner,$profile,$id]);
        return (bool)$q->fetchColumn();
    }

    public function platformMedia(int $owner,string $id,int $language,?int $profile=null): never
    {
        $video=$this->catalog($owner)[$id]??null;
        if (!$video || isset($video['owner_id']) || ($profile!==null && !$this->visible($owner,$profile,$id))) {
            throw new DomainException('Video unavailable.');
        }
        header('Cache-Control: private, no-store');
        if (isset($video['language']) && preg_match('/^mochi-speech-(?:0[1-9]|1[0-2])-[01]$/D',$id)) {
            MochiPrograms::stream(dirname(__DIR__,3).'/private/learning-media/'.$id.'.mp4');
        }
        if (isset($video['file'])) (new MochiPrograms($this->db))->serve($video['file']);
        throw new DomainException('Video unavailable.');
    }

    public function childMedia(int $owner,int $profile,string $id,string $part): never
    {
        if (!$this->visible($owner,$profile,$id) || $this->get($owner,$id)['status']!=='saved') {
            throw new DomainException('Video unavailable.');
        }
        $this->media($owner,$id,$part);
    }
    public const MASCOTS = ['rana','gato-vaquero','panda-explorador','oso-audifonos','conejo-lazo','pinguino-fiesta',
        'dragon-mago','pulpo-pirata','sol-antifaz','gato-lentes','monstruo-corona','rana-astronauta',
        'robot-astronauta','pinguino-arcoiris','oso-gorra','conejo-flor'];
    public const COLORS = ['mint','peach','blue','gold','violet','pink'];

    public function lists(int $owner): array
    {
        $q=$this->db->prepare('SELECT id,title,mascot,color,default_profile FROM mochi_video_lists
            WHERE owner_id=? ORDER BY default_profile IS NULL,id');
        $q->execute([$owner]);
        $lists=[];
        foreach ($q as $row) {
            $row['id']=(int)$row['id'];
            $row['default_profile']=$row['default_profile']===null?null:(int)$row['default_profile'];
            $lists[$row['id']]=$row+['items'=>[],'profiles'=>[]];
        }
        foreach (['items'=>'video_key','profiles'=>'profile_id'] as $type=>$field) {
            $order=$type==='items'?'position':'profile_id';
            $q=$this->db->prepare("SELECT r.list_id,r.$field FROM mochi_video_list_$type r
                JOIN mochi_video_lists l ON l.id=r.list_id WHERE l.owner_id=? ORDER BY r.$order");
            $q->execute([$owner]);
            foreach ($q as $row) $lists[$row['list_id']][$type][]=$type==='profiles'?(int)$row[$field]:$row[$field];
        }
        return $lists;
    }

    public function collections(int $owner,int $profile,string $lang,array $episodes): array
    {
        $available=array_column($episodes,null,'id');
        $result=[];
        foreach ($this->lists($owner) as $list) {
            if (!in_array($profile,$list['profiles'],true)) continue;
            $keys=array_values(array_filter($list['items'],fn($key)=>isset($available[$key])));
            if (!$keys) continue;
            $result[]=['id'=>$list['id'],'title'=>$list['title'] ?: ($lang==='en'?'My videos':'Mis videos'),
                'mascot'=>$list['mascot'],'color'=>$list['color'],'items'=>$keys];
        }
        return $result;
    }

    private function appendToList(int $id,string $key): void
    {
        $this->db->prepare('INSERT OR IGNORE INTO mochi_video_list_items(list_id,video_key,position)
            SELECT ?,?,COALESCE(MAX(position),0)+1 FROM mochi_video_list_items WHERE list_id=?')
            ->execute([$id,$key,$id]);
    }

    // The union of collections is authoritative. Preserve viewing positions and per-video settings.
    private function syncAccess(int $owner): void
    {
        $this->db->prepare('UPDATE mochi_video_options SET enabled=0,pinned=0
            WHERE enabled=1 AND profile_id IN (SELECT id FROM mochi_child_profiles WHERE owner_id=?)
            AND NOT EXISTS (SELECT 1 FROM mochi_visible_videos v WHERE v.profile_id=mochi_video_options.profile_id
                AND v.video_key=mochi_video_options.video_key)')->execute([$owner]);
        $this->db->prepare('INSERT INTO mochi_video_options(profile_id,video_key,enabled)
            SELECT DISTINCT profile_id,video_key,1 FROM mochi_visible_videos WHERE owner_id=?
            ON CONFLICT(profile_id,video_key) DO UPDATE SET enabled=1 WHERE enabled=0')->execute([$owner]);
    }

    public function saveList(int $owner,int $id,string $title,array $keys,?array $profiles=null,
        ?string $mascot=null,?string $color=null): int
    {
        $title=trim($title);
        $catalog=$this->catalog($owner);
        if ($title==='' || mb_strlen($title)>70 || preg_match('/[\x00-\x1f]/u',$title)) throw new DomainException('list');
        $seen=[];
        foreach ($keys as $key) {
            if (!is_string($key) || !isset($catalog[$key]) || isset($seen[$key])) throw new DomainException('list');
            $seen[$key]=true;
        }
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $lists=$this->lists($owner);
            $current=$lists[$id]??null;
            if ($id && !$current) throw new DomainException('list');
            $profiles=array_map('intval',$profiles??$current['profiles']??[]);
            if ($current['default_profile']??null) $profiles[]=(int)$current['default_profile'];
            $profiles=array_unique($profiles);
            $family=new MochiFamilyService($this->db);
            foreach ($profiles as $profile) $family->child($owner,$profile);
            $used=array_column($lists,'mascot');
            $mascot=$mascot??$current['mascot']??(array_values(array_diff(self::MASCOTS,$used))[0]??'rana');
            $color=$color??$current['color']??'mint';
            if (!in_array($mascot,self::MASCOTS,true) || !in_array($color,self::COLORS,true)) throw new DomainException('list');
            if ($current) {
                $this->db->prepare('UPDATE mochi_video_lists SET title=?,mascot=?,color=? WHERE id=? AND owner_id=?')
                    ->execute([$title,$mascot,$color,$id,$owner]);
                $this->db->prepare('DELETE FROM mochi_video_list_items WHERE list_id=?')->execute([$id]);
                $this->db->prepare('DELETE FROM mochi_video_list_profiles WHERE list_id=?')->execute([$id]);
            } else {
                $this->db->prepare('INSERT INTO mochi_video_lists(owner_id,title,mascot,color) VALUES(?,?,?,?)')
                    ->execute([$owner,$title,$mascot,$color]);
                $id=(int)$this->db->lastInsertId();
            }
            $q=$this->db->prepare('INSERT INTO mochi_video_list_profiles(list_id,profile_id) VALUES(?,?)');
            foreach ($profiles as $profile) $q->execute([$id,$profile]);
            $q=$this->db->prepare('INSERT INTO mochi_video_list_items(list_id,video_key,position) VALUES(?,?,?)');
            foreach (array_values($keys) as $n=>$key) $q->execute([$id,$key,$n]);
            $this->syncAccess($owner);
            $this->db->exec('COMMIT');
            return $id;
        } catch (\Throwable $error) {
            $this->db->exec('ROLLBACK');
            throw $error;
        }
    }

    public function deleteList(int $owner,int $id): void
    {
        $this->db->beginTransaction();
        try {
            $q=$this->db->prepare('DELETE FROM mochi_video_lists WHERE owner_id=? AND id=? AND default_profile IS NULL');
            $q->execute([$owner,$id]);
            if (!$q->rowCount()) throw new DomainException('list');
            $this->syncAccess($owner);
            $this->db->commit();
        } catch (\Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    public function toggleList(int $owner,int $profile,int $id,bool $enabled): void
    {
        $list=$this->lists($owner)[$id]??null;
        if (!$list) throw new DomainException('list');
        $profiles=array_diff($list['profiles'],[$profile]);
        if ($enabled) $profiles[]=$profile;
        $this->saveList($owner,$id,$list['title'],$list['items'],$profiles);
    }

    public function pin(int $owner,int $profile,string $key,bool $enabled): void
    {
        (new MochiFamilyService($this->db))->child($owner,$profile);
        if (!isset($this->catalog($owner)[$key])) throw new DomainException('Video unavailable.');
        $this->db->beginTransaction();
        try {
            if ($enabled) {
                $this->db->prepare('UPDATE mochi_video_options SET pinned=0 WHERE profile_id=? AND pinned=1')->execute([$profile]);
                if (!$this->visible($owner,$profile,$key)) $this->setEnabled($profile,$key,true);
            }
            $this->db->prepare('UPDATE mochi_video_options SET pinned=? WHERE profile_id=? AND video_key=?')
                ->execute([(int)$enabled,$profile,$key]);
            $this->db->commit();
        } catch (\Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }

    public function order(int $owner,array $episodes,array $options): array
    {
        $positions=[];
        foreach ($this->lists($owner) as $list) {
            foreach ($list['items'] as $key) $positions[$key]??=count($positions);
        }
        foreach ($episodes as &$video) {
            $video['pinned']=!empty($options[$video['id']]['pinned']);
            $video['position']=$positions[$video['id']]??PHP_INT_MAX;
        }
        unset($video);
        usort($episodes,fn($a,$b)=>[$b['pinned'],$a['position']]<=>[$a['pinned'],$b['position']]);
        return $episodes;
    }
}
