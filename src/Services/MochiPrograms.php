<?php
declare(strict_types=1);

namespace App\Services;

use DomainException;
use PDO;

final class MochiPrograms
{
    public function __construct(private PDO $db) {}

    public static function episodes(): array
    {
        return json_decode(file_get_contents(dirname(__DIR__,2).'/content/mochi/episodes.json'),true,512,JSON_THROW_ON_ERROR);
    }

    public function catalog(): array
    {
        $videos=json_decode(file_get_contents(dirname(__DIR__,2).'/content/mochi/speech-videos.json'),true,512,JSON_THROW_ON_ERROR);
        foreach ($videos as &$video) {
            // Each recording has its own approval, playback position and title, independent of the UI language.
            $video['title']=[$video['title'],$video['title']];
            $video['art']=[$video['id']];
            $video['words']=[[],[]];
        }
        unset($video);
        $custom=$this->db->query("SELECT data FROM mochi_programs WHERE type='episode' ORDER BY id");
        foreach ($custom as $row) $videos[]=json_decode($row['data'],true,512,JSON_THROW_ON_ERROR);
        return $videos;
    }

    public function available(array $progress,array $hidden=[]): array
    {
        $videos=array_values(array_filter(self::episodes(),fn($video)=>!in_array($video['id'],$hidden,true)));
        $available=[];
        foreach (array_chunk($videos,5) as $week) {
            if (count($week)<5 && !$hidden) break;
            array_push($available,...$week);
            if (array_filter($week,fn($item)=>($progress[$item['id']]??0)<100)) break;
        }
        return $available;
    }

    public static function upload(string $field,string $type): string
    {
        $file=$_FILES[$field]??null;
        if (!$file || $file['error']!==UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            throw new DomainException('Revisa el archivo.');
        }
        $source=$file['tmp_name'];
        $ext=$type==='video'?'mp4':'webp';
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($source);
        if ($type==='video') {
            if ($mime!=='video/mp4' || $file['size']>80*1024*1024) throw new DomainException('Usa un video MP4 de hasta 80 MB.');
            $cmd='/usr/bin/ffprobe -v error -select_streams v:0 -show_entries stream=codec_name,duration -of json '.escapeshellarg($source);
            $data=json_decode((string)shell_exec($cmd),true);
            $stream=$data['streams'][0]??[];
            $duration=(float)($stream['duration']??0);
            if (($stream['codec_name']??'')!=='h264'||$duration<120||$duration>180) {
                throw new DomainException('Usa un video H.264 de 2 a 3 minutos.');
            }
        } elseif (!in_array($mime,['image/jpeg','image/png','image/webp'],true) || $file['size']>4*1024*1024) {
            throw new DomainException('Usa una imagen de hasta 4 MB.');
        }
        $dir=dirname(__DIR__,3).'/private/learning-media';
        if (!is_dir($dir) && !mkdir($dir,0700,true)) throw new DomainException('No se pudo guardar.');
        $id=bin2hex(random_bytes(16)).'.'.$ext;
        $dest=$dir.'/'.$id;
        if ($type==='video') {
            if (!move_uploaded_file($source,$dest)) throw new DomainException('No se pudo guardar.');
        } else {
            $info=getimagesize($source);
            if (!$info||$info[0]*$info[1]>12000000) throw new DomainException('Revisa la imagen.');
            $image=imagecreatefromstring(file_get_contents($source));
            if (!$image || !imagewebp($image,$dest,90)) throw new DomainException('Revisa la imagen.');
        }
        return $id;
    }

    public function saveEpisode(int $adult,array $input): void
    {
        if ((new MochiFamilyService($this->db))->adult($adult)!==1) throw new DomainException('Administrator required.');
        $row=[];
        foreach (['title','phrase'] as $name) {
            $row[$name]=[trim($input[$name.'_es']??''),trim($input[$name.'_en']??'')];
            if (in_array('', $row[$name],true) || max(array_map('mb_strlen',$row[$name]))>90) throw new DomainException('Revisa los textos.');
        }
        $row['words']=[];$row['art']=[];
        foreach (['es','en'] as $lang) {
            $words=array_map('trim',$input['words_'.$lang]??[]);
            if (count(array_unique($words))!==5 || array_filter($words,fn($w)=>$w===''||mb_strlen($w)>25)) throw new DomainException('Escribe cinco palabras diferentes.');
            $row['words'][]=$words;
        }
        foreach ($input['art']??[] as $art) {
            if (!preg_match('/^word-(?:[1-9]|[1-4][0-9]|50)$/D',$art)) throw new DomainException('Selecciona un dibujo.');
            $row['art'][]=$art;
        }
        if (count(array_unique($row['art']))!==5) throw new DomainException('Selecciona cinco dibujos distintos.');
        $row['file']=self::upload('film','video');
        $row['id']='custom-'.substr($row['file'],0,16);
        $this->db->prepare("INSERT INTO mochi_programs(type,data,approved) VALUES('episode',?,1)")
            ->execute([json_encode($row,JSON_THROW_ON_ERROR)]);
    }

    public function books(): array
    {
        $books=json_decode(file_get_contents(dirname(__DIR__,2).'/content/mochi/books.json'),true,512,JSON_THROW_ON_ERROR);
        $custom=$this->db->query("SELECT data FROM mochi_programs WHERE type='book' AND approved=1 ORDER BY id");
        foreach ($custom as $row) $books[]=json_decode($row['data'],true,512,JSON_THROW_ON_ERROR);
        return $books;
    }

    public function saveBook(int $admin,array $input): void
    {
        if ((new MochiFamilyService($this->db))->adult($admin)!==1) throw new DomainException('Administrator required.');
        $title=[trim($input['book_es']??''),trim($input['book_en']??'')];
        if (in_array('',$title,true) || max(array_map('mb_strlen',$title))>90) throw new DomainException('Revisa el título.');
        $pages=[];
        $es=$input['page_es']??[];
        $en=$input['page_en']??[];
        if (!is_array($es)||!is_array($en)||count($es)<8||count($es)>16||count($es)%2||count($en)!==count($es)) throw new DomainException('Revisa las páginas.');
        foreach ([$es,$en] as $scenes) {
            foreach (array_chunk($scenes,2) as $pair) {
                if (count(preg_split('/\s+/u',trim(implode(' ',$pair))))>16) {
                    throw new DomainException('Usa como máximo 16 palabras por hoja.');
                }
            }
        }
        foreach ($es as $i=>$spanish) {
            $text=[trim($spanish),trim($en[$i]??'')];
            if (in_array('',$text,true) || max(array_map('mb_strlen',$text))>150) throw new DomainException('Revisa el texto.');
            $pages[]=['text'=>$text,'file'=>self::upload('picture_'.$i,'image')];
        }
        $book=['id'=>'story-'.bin2hex(random_bytes(8)),'title'=>$title,'pages'=>$pages];
        $this->db->prepare("INSERT INTO mochi_programs(type,data,approved) VALUES('book',?,0)")
            ->execute([json_encode($book,JSON_THROW_ON_ERROR)]);
    }

    public function publishBook(int $admin,int $id): void
    {
        if ((new MochiFamilyService($this->db))->adult($admin)!==1) throw new DomainException('Administrator required.');
        $this->db->prepare("UPDATE mochi_programs SET approved=1 WHERE type='book' AND id=?")->execute([$id]);
    }

    public function serve(string $file): never
    {
        $dir=dirname(__DIR__,3).'/private/learning-media';
        if (!preg_match('/^[a-f0-9]{32}\.(mp4|webp)$/D',$file) || !is_file($dir.'/'.$file)) {
            http_response_code(404);
            exit;
        }
        self::stream($dir.'/'.$file);
    }

    public static function stream(string $path): never
    {
        $handle=@fopen($path,'rb');
        if (!$handle) {http_response_code(404);exit;}
        $length=fstat($handle)['size'];
        $from=0;$to=$length-1;
        header('Content-Type: '.(str_ends_with($path,'.mp4')?'video/mp4':'image/webp'));
        header('Accept-Ranges: bytes');
        if (isset($_SERVER['HTTP_RANGE']) && preg_match('/^bytes=(\d+)-(\d*)$/D',$_SERVER['HTTP_RANGE'],$range)) {
            $from=(int)$range[1];
            if ($range[2]!=='') $to=min($to,(int)$range[2]);
            if ($to<$from) {http_response_code(416);exit;}
            header("Content-Range: bytes $from-$to/$length");
            http_response_code(206);
        }
        header('Content-Length: '.($to-$from+1));
        fseek($handle,$from);
        session_write_close();
        while ($from<=$to && !feof($handle)) {
            $part=fread($handle,min(65536,$to-$from+1));
            echo $part;
            $from+=strlen($part);
        }
        fclose($handle);
        exit;
    }
}
