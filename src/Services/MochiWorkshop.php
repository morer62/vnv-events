<?php
declare(strict_types=1);

namespace App\Services;

use PDO;
use DomainException;
use DateTimeImmutable;

final class MochiWorkshop
{
    public const NUMBER_LEVELS = 10;

    public function __construct(private PDO $db) {}

    private function run(string $sql,array $args=[]): \PDOStatement
    {
        $query=$this->db->prepare($sql);
        $query->execute($args);
        return $query;
    }

    private function monday(): string
    {
        return (new DateTimeImmutable(MochiTimeService::day(time())))->modify('monday this week')->format('Y-m-d');
    }

    public function projects(): array
    {
        $projects=json_decode(file_get_contents(dirname(__DIR__,2).'/content/mochi/science.json'),true,512,JSON_THROW_ON_ERROR);
        foreach ($this->db->query('SELECT id,data FROM mochi_science_projects ORDER BY id') as $row) {
            $project=json_decode($row['data'],true,512,JSON_THROW_ON_ERROR);
            $project['k']='extra-'.$row['id'];
            $project['f']='#DDF3E4';
            $projects[]=$project;
        }
        return $projects;
    }

    public function addProject(array $fields): void
    {
        $p=[];
        $required=static function(string $value): string {
            $value=trim($value);
            if ($value==='' || mb_strlen($value)>1800) throw new DomainException('Incomplete project.');
            return $value;
        };
        foreach (['t','r','a','q','x'] as $key) {
            $p[$key]=[$required($fields[$key]['es']??''),$required($fields[$key]['en']??'')];
        }
        foreach (['es','en'] as $lang) {
            $p['n'][]=array_map($required,preg_split('/\R/',trim($fields['n'][$lang]??'')));
            $lines[$lang]=preg_split('/\R/',trim($fields['p'][$lang]??''));
        }
        if (count($lines['es'])!==count($lines['en']) || count($lines['es'])>24) throw new DomainException('Check the steps.');
        foreach ($lines['es'] as $i=>$step) {
            $adult=str_starts_with($step,'*');
            $p['p'][]=[(int)$adult,$required(ltrim($step,'* ')),$required(ltrim($lines['en'][$i],'* '))];
        }
        $p['d']=array_unique(array_map('intval',preg_split('/[,\s]+/',trim($fields['days']??''))));
        if (min($p['d'])<1 || max($p['d'])>365 || count($p['d'])>14) throw new DomainException('Invalid days.');
        sort($p['d']);
        $this->run('INSERT INTO mochi_science_projects(data) VALUES(?)',[json_encode($p,JSON_THROW_ON_ERROR)]);
    }

    public function open(int $profile): array
    {
        $week=$this->monday();
        $this->run('INSERT OR IGNORE INTO mochi_workshop(profile_id,week_start) VALUES(?,?)',[$profile,$week]);
        $record=$this->run('SELECT * FROM mochi_workshop WHERE profile_id=?',[$profile])->fetch(PDO::FETCH_ASSOC);
        $projects=$this->projects();
        $index=intdiv((new DateTimeImmutable($record['week_start']))->diff(new DateTimeImmutable($week))->days,7)%count($projects);
        $e=json_decode($record['practice'],true,512,JSON_THROW_ON_ERROR);
        $runs=[];
        foreach ($this->run('SELECT project,attempt,steps,started,finished,observation FROM mochi_experiments WHERE profile_id=? ORDER BY attempt',[$profile]) as $row) {
            $row['steps']=json_decode($row['steps'],true);
            $runs[$row['project']]=$row;
            $e['p'.$row['project']]=$row['steps'];
            $e['c'.$row['project']]=(int)$row['finished'];
        }
        $photos=$this->run('SELECT id,project,attempt,day,comment FROM mochi_science_photos WHERE profile_id=? ORDER BY attempt,day',[$profile])->fetchAll(PDO::FETCH_ASSOC);
        return ['e'=>(object)$e,'s'=>(int)$record['stars'],'week'=>$index,'projects'=>$projects,'runs'=>(object)$runs,'photos'=>$photos];
    }

    public function commentsAvailable(): bool
    {
        return ($_ENV['MOCHI_OPENAI_ZDR']??'')==='1' && !empty($_ENV['OPENAI_API_KEY']);
    }

    public function settings(int $profile,array $input): void
    {
        $this->open($profile);
        $this->run('UPDATE mochi_workshop SET reminders=?,comments=? WHERE profile_id=?',
            [(int)($input['reminders']??0)===1?1:0,$this->commentsAvailable() && ($input['comments']??'')==='1'?1:0,$profile]);
    }

    public function deletePhoto(int $profile,int $id): void
    {
        $this->run('DELETE FROM mochi_science_photos WHERE profile_id=? AND id=?',[$profile,$id]);
    }

    public function report(int $profile): array
    {
        $summary=$this->open($profile);
        $week=new DateTimeImmutable($this->monday(),new \DateTimeZone('America/New_York'));
        $summary['crew']=$this->run("SELECT e.requested AS operation, SUM(e.correct) AS hits, COUNT(*) AS attempts
            FROM mochi_play_events e JOIN mochi_play_sessions s ON s.id=e.session_id
            WHERE s.profile_id=? AND e.game_key='pandilla' AND e.event_type='crew_gate'
              AND e.happened_at>=? AND e.happened_at<? GROUP BY e.requested",
            [$profile,$week->getTimestamp(),$week->modify('+1 week')->getTimestamp()])->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);
        $summary['practice']=$this->run('SELECT activity,SUM(stars) AS stars FROM mochi_workshop_log WHERE profile_id=? AND day>=? GROUP BY activity ORDER BY activity',[$profile,$this->monday()])->fetchAll(PDO::FETCH_ASSOC);
        $summary['seconds']=(int)$this->run('SELECT SUM(studio) FROM mochi_usage_days WHERE profile_id=? AND day>=?',[$profile,$this->monday()])->fetchColumn();
        $summary['settings']=$this->run('SELECT reminders,comments FROM mochi_workshop WHERE profile_id=?',[$profile])->fetch(PDO::FETCH_ASSOC);
        return $summary;
    }

    private function log(int $profile,string $label,int $stars): void
    {
        $this->run('UPDATE mochi_workshop SET stars=stars+? WHERE profile_id=?',[$stars,$profile]);
        $this->run('INSERT INTO mochi_workshop_log(profile_id,day,activity,stars) VALUES(?,?,?,?)
            ON CONFLICT(profile_id,day,activity) DO UPDATE SET stars=stars+excluded.stars',
            [$profile,MochiTimeService::day(time()),$label,$stars]);
    }

    public function practice(int $profile,array $data): void
    {
        $key=(string)($data['key']??'');
        $value=(int)($data['value']??0);
        $label=(string)($data['label']??'');
        if (!preg_match('/^(l[A-ZÑ]|pal|name|n(contar|trazar|mas|junta|quita|diez))$/uD',$key) ||
            !preg_match('/^[\p{L}0-9 ]{1,44}$/uD',$label) || $value<0 || $value>1000000) throw new DomainException('Invalid activity.');
        $practice=json_decode($this->run('SELECT practice FROM mochi_workshop WHERE profile_id=?',[$profile])->fetchColumn(),true);
        $old=(int)($practice[$key]??0);
        $practice[$key]=max($old,$value);
        $this->run('UPDATE mochi_workshop SET practice=? WHERE profile_id=?',[json_encode($practice,JSON_THROW_ON_ERROR),$profile]);
        $stars=$key==='pal'?1:($key[0]==='n' && $key!=='name' && $key!=='ntrazar' && $value>$old?3:2);
        $this->log($profile,$label,$stars);
    }

    public function paint(int $profile,array $data): void
    {
        $label=trim((string)($data['label']??''));
        $id=(string)($data['drawing_id']??'');
        if (!preg_match('/^[a-f0-9-]{36}$/D',$id) || $label==='' || mb_strlen($label)>70) throw new DomainException('Invalid drawing.');
        $preview=base64_decode((string)($data['preview']??''),true);
        $size=$preview?getimagesizefromstring($preview):false;
        if (!$size || $size[0]!==180 || $size[1]!==180 || $size[2]!==IMAGETYPE_PNG) throw new DomainException('Invalid preview.');
        $now=time();
        $this->run("INSERT INTO mochi_album(profile_id,kind,label,drawing,created_at,drawing_id,template,strokes,version,completed,updated_at)
            VALUES(?,'paint',?,?,?,?,'workshop','[]',1,1,?) ON CONFLICT(profile_id,drawing_id) DO UPDATE
            SET drawing=excluded.drawing,updated_at=excluded.updated_at WHERE template='workshop' AND kind='paint'",
            [$profile,$label,$preview,$now,$id,$now]);
        if (($data['done']??'')==='1') $this->log($profile,$label,1);
    }

    private function experiment(int $profile,array $data,string $action): void
    {
        $key=(string)($data['project']??'');
        $projects=array_column($this->projects(),null,'k');
        $p=$projects[$key]??throw new DomainException('Unknown project.');
        $run=$this->run('SELECT * FROM mochi_experiments WHERE profile_id=? AND project=? ORDER BY attempt DESC LIMIT 1',[$profile,$key])->fetch(PDO::FETCH_ASSOC);
        $attempt=(int)($run['attempt']??0);
        if ($action==='start' && $run) return;
        if (!$run && in_array($action,['note','reopen'],true)) throw new DomainException('Start the experiment first.');
        if ($action==='restart' || !$run) {
            $attempt++;
            $this->run('INSERT INTO mochi_experiments(profile_id,project,attempt,started) VALUES(?,?,?,?)',[$profile,$key,$attempt,MochiTimeService::day(time())]);
            if (in_array($action,['start','restart'],true)) return;
        }
        if ($action==='note') {
            $note=trim((string)($data['observation']??''));
            if (mb_strlen($note)>300) throw new DomainException('Too long.');
            $this->run('UPDATE mochi_experiments SET observation=? WHERE profile_id=? AND project=? AND attempt=?',[$note,$profile,$key,$attempt]);
        } elseif ($action==='reopen') {
            $this->run('UPDATE mochi_experiments SET finished=0 WHERE profile_id=? AND project=? AND attempt=?',[$profile,$key,$attempt]);
        } elseif ($action==='steps') {
            $steps=json_decode($data['steps']??'[]',true,8,JSON_THROW_ON_ERROR);
            if (!is_array($steps) || !array_is_list($steps)) throw new DomainException('Invalid steps.');
            foreach ($steps as $i) if (!is_int($i) || !isset($p['p'][$i])) throw new DomainException('Invalid step.');
            $this->run('UPDATE mochi_experiments SET steps=? WHERE profile_id=? AND project=? AND attempt=?',
                [json_encode($steps),$profile,$key,$attempt]);
        } elseif ($action==='finish') {
            $done=$this->run('UPDATE mochi_experiments SET finished=1 WHERE profile_id=? AND project=? AND attempt=? AND finished=0',[$profile,$key,$attempt]);
            if ($done->rowCount()) $this->log($profile,$p['t'][0],3);
        } elseif ($action==='photo') {
            $day=(int)($data['day']??0);
            if (!in_array($day,$p['d'],true)) throw new DomainException('Invalid day.');
            $file=$_FILES['picture']??null;
            if (!$file || $file['error']!==UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) throw new DomainException('Missing photo.');
            $raw=file_get_contents($file['tmp_name']);
            $size=@getimagesizefromstring($raw);
            if (!$size || $size[0]*$size[1]>24000000 || !in_array($size[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true)) throw new DomainException('Invalid photo.');
            $image=@imagecreatefromstring($raw);
            if (!$image) throw new DomainException('Invalid photo.');
            $scale=min(1,1600/max($size[0],$size[1]));
            $out=imagecreatetruecolor(max(1,(int)($size[0]*$scale)),max(1,(int)($size[1]*$scale)));
            imagecopyresampled($out,$image,0,0,0,0,imagesx($out),imagesy($out),$size[0],$size[1]);
            ob_start();
            imagejpeg($out,null,87);
            $jpeg=ob_get_clean();
            $this->run('INSERT INTO mochi_science_photos(profile_id,project,attempt,day,photo) VALUES(?,?,?,?,?)
                ON CONFLICT(profile_id,project,attempt,day) DO UPDATE SET photo=excluded.photo,comment=NULL',
                [$profile,$key,$attempt,$day,$jpeg]);
        } else throw new DomainException('Unknown activity.');
    }

    private function comment(int $profile,string $key,int $day): void
    {
        if (!$this->commentsAvailable()) return;
        $row=$this->run("SELECT p.id,p.photo,c.language FROM mochi_science_photos p JOIN mochi_workshop w ON w.profile_id=p.profile_id
            JOIN mochi_child_profiles c ON c.id=p.profile_id WHERE w.comments=1 AND p.profile_id=? AND p.project=? AND p.day=? ORDER BY p.attempt DESC LIMIT 1",
            [$profile,$key,$day])->fetch(PDO::FETCH_ASSOC);
        if (!$row) return;
        $language=$row['language']==='en'?'English':'Español';
        $project=array_column($this->projects(),null,'k')[$key]['t'][(int)($language==='English')];
        $instruction="Eres Mochi, una ranita amable que hace experimentos con niños de 5 y 6 años. Mira solo el experimento de la foto. Proyecto: {$project}. Día: {$day}. Di en una o dos frases cortas algo que de verdad se vea en la foto y termina con una sola pregunta que invite a mirar mejor. Palabras sencillas. No inventes lo que no se ve. Si no se distingue el experimento, pide otra foto más de cerca. No hables de personas, caras, ropa ni de la casa. No digas que algo salió mal: si no hay cambios, di que las semillas a veces tardan y pregunta qué falta. Idioma: {$language}.";
        $payload=['model'=>$_ENV['MOCHI_VISION_MODEL']??'gpt-4.1-mini','store'=>false,'max_output_tokens'=>120,
            'input'=>[['role'=>'user','content'=>[['type'=>'input_text','text'=>$instruction],
                ['type'=>'input_image','image_url'=>'data:image/jpeg;base64,'.base64_encode($row['photo']),'detail'=>'low']]]]];
        $curl=curl_init('https://api.openai.com/v1/responses');
        curl_setopt_array($curl,[CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT_MS=>7500,
            CURLOPT_CONNECTTIMEOUT_MS=>2000,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$_ENV['OPENAI_API_KEY'],'Content-Type: application/json'],
            CURLOPT_POSTFIELDS=>json_encode($payload,JSON_THROW_ON_ERROR)]);
        $response=curl_exec($curl);
        if (!$response || curl_getinfo($curl,CURLINFO_HTTP_CODE)!==200) return;
        $result=json_decode($response,true,24,JSON_THROW_ON_ERROR);
        $text=trim($result['output'][0]['content'][0]['text']??'');
        if (mb_strlen($text)>220 || !str_ends_with($text,'?') || substr_count($text,'?')!==1) return;
        $this->run('UPDATE mochi_science_photos SET comment=? WHERE id=? AND profile_id=? AND photo=?',[$text,$row['id'],$profile,$row['photo']]);
    }

    public function seedReminders(): void
    {
        $today=new DateTimeImmutable(MochiTimeService::day(time()));
        $runs=$this->db->query("SELECT e.profile_id,e.attempt,e.started,p.display_name,p.language,u.email FROM mochi_experiments e
            JOIN mochi_workshop w ON w.profile_id=e.profile_id JOIN mochi_child_profiles p ON p.id=e.profile_id
            JOIN users u ON u.id=p.owner_id WHERE e.project='frasco' AND e.finished=0 AND w.reminders=1 AND u.is_active=1
            AND e.attempt=(SELECT MAX(a.attempt) FROM mochi_experiments a WHERE a.project=e.project AND a.profile_id=e.profile_id)");
        foreach ($runs->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $day=1+(int)(new DateTimeImmutable($row['started']))->diff($today)->format('%r%a');
            if (!in_array($day,[3,5,7],true) || !filter_var($row['email'],FILTER_VALIDATE_EMAIL)) continue;
            $name=str_replace(["\r","\n"],' ',$row['display_name']);
            $en=$row['language']==='en';
            $subject=$en?"Time to check {$name}'s seed jar":"Hoy toca mirar el semillero de {$name}";
            $message=$en?"It's day {$day}. Look at the jar together, ask what's different and take the photo.":"Es el día {$day}. Miren el vaso juntos, pregúntale qué ve diferente y tomen la foto.";
            $args=[$row['profile_id'],$row['attempt'],$day];
            $claim=$this->run("INSERT OR IGNORE INTO mochi_seed_reminders(profile_id,project,attempt,day) VALUES(?,'frasco',?,?)",$args);
            if (!$claim->rowCount()) continue;
            $sent=mail($row['email'],'=?UTF-8?B?'.base64_encode($subject).'?=',$message,
                "From: Mochi <info@vnvevents.com>\r\nContent-Type: text/plain; charset=UTF-8");
            if (!$sent) $this->run("DELETE FROM mochi_seed_reminders WHERE profile_id=? AND project='frasco' AND attempt=? AND day=?",$args);
        }
    }

    public function action(int $profile,string $action,array $data): array
    {
        if ($action==='open') return $this->open($profile);
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            if ($action==='practice') $this->practice($profile,$data);
            elseif ($action==='paint') $this->paint($profile,$data);
            else $this->experiment($profile,$data,$action);
            $this->db->exec('COMMIT');
        } catch (\Throwable $e) {
            $this->db->exec('ROLLBACK');
            throw $e;
        }
        if ($action==='photo' && ($data['comment']??false)) {
            try {
                $this->comment($profile,(string)$data['project'],(int)$data['day']);
            } catch (\Throwable) {
                // Keep the family photo and use the project's own question.
            }
        }
        return $this->open($profile);
    }

    public function photo(int $profile,int $id): never
    {
        $bytes=$this->run('SELECT photo FROM mochi_science_photos WHERE profile_id=? AND id=?',[$profile,$id])->fetchColumn();
        if (!$bytes) {http_response_code(404);exit;}
        header('Content-Type: image/jpeg');
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        echo $bytes;
        exit;
    }
}
