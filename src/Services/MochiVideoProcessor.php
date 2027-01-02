<?php
declare(strict_types=1);

namespace App\Services;

use PDO;
use RuntimeException;

final class MochiVideoProcessor
{
    public function __construct(private PDO $db,private string $bin='/usr/bin/') {}

    private function run(array $args): string
    {
        $process=proc_open($args,[0=>['pipe','r'],1=>['pipe','w'],2=>['file',PHP_OS_FAMILY==='Windows'?'NUL':'/dev/null','w']],$pipes);
        if (!$process) throw new RuntimeException('Processor unavailable.');
        fclose($pipes[0]);
        $result=stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        if (proc_close($process)!==0) throw new RuntimeException('Invalid media.');
        return $result;
    }

    private function convert(string $file,array $args): void
    {
        $this->run(array_merge([$this->bin.'ffmpeg','-hide_banner','-loglevel','error','-nostdin','-y',
            '-protocol_whitelist','file,pipe','-threads','2','-i',$file],$args));
    }

    private function frames(string $dir,float $duration,bool $audio): int
    {
        $best=1;
        $score=-1;
        foreach ([1=>.18,2=>.47,3=>.76] as $n=>$fraction) {
            $path="$dir/frame$n.webp";
            if ($audio) {
                $image=imagecreatetruecolor(640,360);
                imagefill($image,0,0,imagecolorallocate($image,...[[33,108,91],[63,84,143],[173,89,64]][$n-1]));
                $ink=imagecolorallocate($image,255,249,230);
                foreach ([25,45,96,56,38,72,112,56,34] as $i=>$height) {
                    imagefilledrectangle($image,206+$i*26,180-$height,222+$i*26,180+$height,$ink);
                }
                imagewebp($image,$path,88);
                continue;
            }
            $temp=$dir.'/frame.jpg';
            $this->convert($dir.'/clip.mp4',['-ss',(string)($duration*$fraction),'-frames:v','1',
                '-vf','scale=640:480:force_original_aspect_ratio=decrease','-c:v','mjpeg','-q:v','2',$temp]);
            $image=@imagecreatefromjpeg($temp);
            if (is_file($temp)) unlink($temp);
            if (!$image || !imagewebp($image,$path,88)) continue;
            $sample=imagescale($image,96,54);
            $detail=0;
            $light=0;
            for ($y=0;$y<54;$y++) {
                $last=0;
                for ($x=0;$x<96;$x++) {
                    $rgb=imagecolorat($sample,$x,$y);
                    $value=(($rgb>>16)*3+(($rgb>>8)&255)*6+($rgb&255))/10;
                    $light+=$value;
                    if ($x) $detail+=abs($value-$last);
                    $last=$value;
                }
            }
            $quality=$detail/(1+abs($light/5184-135)/80);
            if ($quality>$score) {
                $best=$n;
                $score=$quality;
            }
        }
        if ($audio) return 1;
        if ($score<0) throw new RuntimeException('No usable frame.');
        foreach ([1,2,3] as $n) {
            if (!is_file("$dir/frame$n.webp")) copy("$dir/frame$best.webp","$dir/frame$n.webp");
        }
        return $best;
    }

    public function prepare(array $job): void
    {
        $id=$job['id'];
        $dir=MochiFamilyVideos::directory($id);
        $file=$dir.'/incoming';
        $limits=(new MochiFamilyVideos($this->db))->limits((int)$job['owner_id']);
        $limited=(bool)$limits['storage_limit_enabled'];
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($file);
        if (!in_array($mime,['video/mp4','video/quicktime','video/webm','audio/webm','audio/mpeg','audio/mp4','audio/x-m4a','application/mp4'],true)) {
            throw new RuntimeException('Unsupported type.');
        }
        $info=json_decode($this->run([$this->bin.'ffprobe','-v','error','-protocol_whitelist','file,pipe',
            '-show_entries','format=format_name,duration:format_tags=title:stream=codec_type,width,height:stream_disposition=attached_pic',
            '-of','json',$file]),true,16,JSON_THROW_ON_ERROR);
        $format=$info['format'];
        if (!in_array($format['format_name'],['mov,mp4,m4a,3gp,3g2,mj2','mp3','matroska,webm'],true)) {
            throw new RuntimeException('Unsupported format.');
        }
        $duration=(float)($format['duration']??0);
        $unknownLength=$duration<=0 && $format['format_name']==='matroska,webm';
        $video=null;
        $audio=false;
        foreach ($info['streams'] as $stream) {
            if ($stream['codec_type']==='audio') $audio=true;
            if ($stream['codec_type']==='video' && empty($stream['disposition']['attached_pic'])) $video=$stream;
        }
        if ((!$audio && !$video) || (!$unknownLength && $duration<=0) || ($limited && $duration>$limits['video_max_seconds'])
            || ($video && $video['width']*$video['height']>36000000)) throw new RuntimeException('Invalid duration or dimensions.');
        $args=['-map_metadata','-1','-map_chapters','-1','-map_metadata:s','-1','-sn','-dn','-map','0:a:0?',
            '-c:a','aac','-b:a','128k','-ac','2','-ar','44100'];
        if ($limited) array_push($args,'-t',(string)($limits['video_max_seconds']+1));
        if ($video) {
            array_push($args,'-map','0:V:0','-vf','scale=1280:1280:force_original_aspect_ratio=decrease:force_divisible_by=2,setsar=1',
                '-c:v','libx264','-preset','veryfast','-threads','2','-pix_fmt','yuv420p','-crf','23','-maxrate','4M','-bufsize','8M','-fpsmax','30');
        } else {
            $args[]='-vn';
        }
        array_push($args,'-movflags','+faststart',$dir.'/clip.mp4');
        $this->convert($file,$args);
        $duration=(float)$this->run([$this->bin.'ffprobe','-v','error','-show_entries','format=duration',
            '-of','csv=p=0',$dir.'/clip.mp4']);
        if ($duration<=0 || ($limited && $duration>$limits['video_max_seconds']+.05)) throw new RuntimeException('Invalid duration.');
        $cover=$this->frames($dir,$duration,!$video);
        $title=MochiFamilyVideos::title($format['tags']['title']??'') ?: $job['title'] ?: 'Mochi';
        if (!unlink($file)) throw new RuntimeException('Could not remove source.');
        $this->db->prepare("UPDATE mochi_family_videos SET title=?,duration=?,cover=?,audio_only=?,status='ready',updated_at=? WHERE id=?")
            ->execute([$title,(int)ceil($duration),$cover,(int)!$video,time(),$id]);
    }

    public function process(): void
    {
        $jobs=$this->db->prepare("SELECT * FROM mochi_family_videos WHERE status IN ('queued','processing')
            OR (status='uploading' AND updated_at<?) ORDER BY created_at");
        $jobs->execute([time()-86400]);
        foreach ($jobs->fetchAll(PDO::FETCH_ASSOC) as $job) {
            $q=$this->db->prepare("UPDATE mochi_family_videos SET status='processing' WHERE id=? AND status=? AND updated_at=?");
            $q->execute([$job['id'],$job['status'],$job['updated_at']]);
            if (!$q->rowCount()) continue;
            try {
                if ($job['status']==='uploading') throw new RuntimeException('Expired upload.');
                $this->prepare($job);
            } catch (\Throwable $error) {
                MochiFamilyVideos::purge($job['id']);
                $this->db->prepare("UPDATE mochi_family_videos SET status='failed',updated_at=? WHERE id=?")
                    ->execute([time(),$job['id']]);
                error_log('[Mochi video processing] '.get_class($error));
                continue;
            }
            try {
                (new MochiFamilyVideos($this->db))->publishUpload((int)$job['owner_id'],$job['id']);
            } catch (\Throwable $error) {
                // A completed upload is still available for manual editing if assignment fails.
                error_log('[Mochi video collection] '.get_class($error));
            }
        }
    }
}
