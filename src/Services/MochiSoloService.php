<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\Connection;
use App\Utils\SiteContext;
use PDO;
use DomainException;

/** A local screen is bound to a single profile by an adult. Demo rounds never reach SQL. */
final class MochiSoloService
{
    private ?PDO $db = null;

    private function db(): PDO
    {
        return $this->db ??= (new Connection())->pdo();
    }

    private function session(string $token, bool $lock=false): array
    {
        if (!preg_match('/^[a-f0-9]{64}$/D',$token)) throw new DomainException('Session unavailable.');
        $sql = 'SELECT s.*,p.language,p.step,p.brightness,p.motion,p.volume,p.display_name FROM mochi_play_sessions s
            JOIN mochi_child_profiles p ON p.id=s.profile_id WHERE s.screen_token_hash=?
            AND s.code_expires_at=0 AND s.tablet_token_hash IS NULL AND p.owner_id=?';
        if ($lock && $this->db()->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql') $sql .= ' FOR UPDATE';
        $q = $this->db()->prepare($sql);
        $owner = (int)($_SESSION['mochi_solo']['adult_id']??SiteContext::businessOwnerId());
        $q->execute([hash('sha256',$token),$owner]);
        $row=$q->fetch(PDO::FETCH_ASSOC);
        if (!$row) throw new DomainException('Session unavailable.');
        if (class_exists(MochiFamilyService::class) && MochiFamilyService::enabled()) {
            $child=(new MochiFamilyService($this->db()))->child($owner,(int)$row['profile_id']);
            if ($child!==(int)($_SESSION['mochi_solo']['child_id']??0)) throw new DomainException('Session unavailable.');
        }
        return $row;
    }

    public function launch(int $owner,int $profile): string
    {
        $family = class_exists(MochiFamilyService::class) && MochiFamilyService::enabled();
        if (!$family && $owner!==SiteContext::businessOwnerId()) throw new DomainException('Profile unavailable.');
        $child=$family?(new MochiFamilyService($this->db()))->child($owner,$profile):0;
        $db=$this->db();
        $db->beginTransaction();
        try {
            $sql='SELECT session_minutes FROM mochi_child_profiles WHERE id=? AND owner_id=?';
            if ($db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql') $sql.=' FOR UPDATE';
            $q=$db->prepare($sql);
            $q->execute([$profile,$owner]);
            $minutes=$q->fetchColumn();
            if (!$minutes) throw new DomainException('Profile unavailable.');
            $day=(new MochiParentService($db))->learning($owner,$profile)['day'];
            $now=time();
            $secret=bin2hex(random_bytes(32));
            $q=$db->prepare("UPDATE mochi_play_sessions SET status='ENDED',ended_at=?,end_reason='REPLACED'
                WHERE profile_id=? AND status IN ('PAIRING','ACTIVE','PAUSED')");
            $q->execute([$now,$profile]);
            // Zero code expiry distinguishes a local session from a pairable remote without a schema change.
            $q=$db->prepare("INSERT INTO mochi_play_sessions
                (profile_id,screen_token_hash,code_hash,code_expires_at,status,started_at,paired_at,expires_at)
                VALUES (?,?,?,0,'ACTIVE',?,?,?)");
            $q->execute([$profile,hash('sha256',$secret),hash('sha256',random_bytes(32)),$now,$now,
                $now+60*max(5,min(30,(int)$minutes))]);
            $db->commit();
            $_SESSION['mochi_solo']=['adult_id'=>$owner,'child_id'=>$child];
            $_SESSION['mochi_solo']+=$this->initial($this->session($secret),$day,false);
            return $secret;
        } catch (\Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            throw $e;
        }
    }

    private function initial(array $row, int $day, bool $demo): array
    {
        return ['demo'=>$demo,'status'=>'ACTIVE','language'=>$row['language'],'step'=>$row['step'],
            'display_name'=>$demo?'':(string)($row['display_name']??''),
            'settings'=>['brightness'=>(int)$row['brightness'],'motion'=>(int)$row['motion'],'volume'=>(int)$row['volume']],
            'revision'=>0,'phase'=>'HOME','game'=>null,'rounds'=>0,'hints'=>false,'expected'=>null,
            'games'=>MochiPlayEngine::GAMES,'expires'=>(int)$row['expires_at'],'lesson_state'=>MochiLesson::start($day),
            'last_key'=>'','last_time'=>0,'last_input'=>'','session_id'=>(int)($row['id']??0)];
    }

    public function demo(string $step, string $language): array
    {
        if (!in_array($step,['M1','M3'],true) || !in_array($language,['es','en'],true) ||
            (!empty($_SESSION['mochi_solo']) && !$_SESSION['mochi_solo']['demo'])) {
            throw new DomainException('Select a practice level.');
        }
        $state=$this->initial(['step'=>$step,'language'=>$language,'brightness'=>80,'volume'=>60,'motion'=>50,
            'expires_at'=>time()+900],1,true);
        $_SESSION['mochi_solo']=$state;
        return $this->view($state);
    }

    private function view(array $state): array
    {
        $state['seconds_remaining']=max(0,$state['expires']-time());
        $state['lesson']=MochiLesson::view($state['lesson_state'],$state['step'],$state['language']);
        unset($state['lesson_state'],$state['session_id'],$state['last_key'],$state['last_time'],$state['last_input'],$state['expires'],$state['adult_id'],$state['child_id']);
        return $state;
    }

    private function current(string $token, bool $lock=false): ?array
    {
        $state=$_SESSION['mochi_solo']??null;
        if (!$state) return null;
        if (!$state['demo']) {
            $row=$this->session($token,$lock);
            if ((int)$row['id']!==$state['session_id']) throw new DomainException('Session unavailable.');
            $state['status']=$row['status'];
            $state['expires']=(int)$row['expires_at'];
            $state['revision']=max((int)$row['state_revision'],$state['revision']);
            if ($row['status']==='PAUSED') $state['expires']+=time()-(int)$row['paused_at'];
        }
        if ($state['status']==='ACTIVE' && $state['expires']<=time()) {
            $state['status']='ENDED';
            if (!$state['demo']) {
                $q=$this->db()->prepare("UPDATE mochi_play_sessions SET status='ENDED',ended_at=?,end_reason='TIME'
                    WHERE id=? AND status='ACTIVE' AND expires_at<=?");
                $q->execute([$state['expires'],$state['session_id'],time()]);
            }
        }
        return $state;
    }

    public function state(string $token): ?array
    {
        $s=$this->current($token);
        return $s?$this->view($s):null;
    }

    public function input(string $token,string $key,int $revision,string $id): ?array
    {
        if (!preg_match('/^[a-f0-9-]{36}$/D',$id) || !preg_match('/^[a-z-]{1,32}$/D',$key)) {
            throw new DomainException('Invalid input.');
        }
        $persist=isset($_SESSION['mochi_solo']) && !$_SESSION['mochi_solo']['demo'];
        if ($persist) $this->db()->beginTransaction();
        try {
            $state=$this->current($token,true);
            if (!$state) throw new DomainException('Session unavailable.');
            if ($state['demo'] && $key==='reset') {
                unset($_SESSION['mochi_solo']);
                return null;
            }
            if ($state['status']!=='ACTIVE' || $revision!==$state['revision'] || $id===$state['last_input']) {
                if ($persist) $this->db()->commit();
                return $this->view($state);
            }
            if ($persist) {
                $q=$this->db()->prepare('SELECT id FROM mochi_play_events WHERE session_id=? AND input_id=?');
                $q->execute([$state['session_id'],$id]);
                if ($q->fetchColumn()) {
                    $this->db()->commit();
                    return $this->view($state);
                }
            }
            $now=(int)round(microtime(true)*1000);
            $event=['type'=>'home_navigation','requested'=>null,'correct'=>null,'assisted'=>null];
            if ($key===$state['last_key'] && $now-$state['last_time']<450 && !in_array($key,['next','home'],true)) {
                $event['type']=$state['phase']==='LESSON'?'lesson_explore':'free_explore';
            } else {
                $event=$this->advance($state,$key);
            }
            $state['revision']++;
            $state['last_time']=$now;
            $state['last_key']=$key;
            $state['last_input']=$id;
            if ($persist) {
                $game=$state['game']['key']??MochiLesson::UNIT;
                $pressed=$event['type']==='lesson_complete'?'day-'.$state['lesson_state']['day']:$key;
                $q=$this->db()->prepare('INSERT INTO mochi_play_events
                    (session_id,input_id,event_type,game_key,requested,pressed,correct,assisted,happened_at)
                    VALUES (?,?,?,?,?,?,?,?,?)');
                $q->execute([$state['session_id'],$id,$event['type'],$game,$event['requested'],$pressed,
                    $event['correct'],$event['assisted'],time()]);
                $q=$this->db()->prepare('UPDATE mochi_play_sessions SET game_key=?,rounds_completed=?,
                    last_input_at=?,state_revision=? WHERE id=? AND status=?');
                $q->execute([$game,$state['rounds'],time(),$state['revision'],$state['session_id'],'ACTIVE']);
                if ($q->rowCount()!==1) throw new DomainException('Session unavailable.');
                $this->db()->commit();
            }
            $_SESSION['mochi_solo']=$state;
            return $this->view($state);
        } catch (\Throwable $e) {
            if ($persist && $this->db()->inTransaction()) $this->db()->rollBack();
            throw $e;
        }
    }

    private function advance(array &$s,string $key): array
    {
        $event=['type'=>'home_navigation','requested'=>null,'correct'=>null,'assisted'=>null];
        if ($key==='home') {
            $s['phase']='HOME';
            $s['game']=null;
            $s['expected']=null;
            return $event;
        }
        if (in_array($s['phase'],['HOME','DONE'],true) && $key==='lesson') {
            if ($s['lesson_state']['number']===4) {
                $s['lesson_state']=MochiLesson::start(min(7,$s['lesson_state']['day']+1));
            }
            $s['phase']='LESSON';
            $s['game']=null;
            $s['rounds']=max(0,$s['lesson_state']['number']-1)+(int)$s['lesson_state']['correct'];
            $event['type']='lesson_start';
            return $event;
        }
        if ($s['phase']==='LESSON') {
            $event=MochiLesson::input($s['lesson_state'],$s['step'],$s['language'],$key);
            if ($event['correct']===1) $s['rounds']++;
            if ($event['type']==='lesson_complete') $s['phase']='DONE';
            return $event;
        }
        if ($s['phase']==='HOME') {
            foreach (MochiPlayEngine::GAMES as $game) {
                if ($key!==$game['key']) continue;
                $s['phase']='GAME';
                $s['game']=$game;
                $s['rounds']=0;
                $s['hints']=true;
                $s['expected']=MochiPlayEngine::expectedKey($key,0);
                $event['type']='game_start';
                return $event;
            }
        } elseif ($s['phase']==='CONTINUE' && $key==='green') {
            $s['phase']='GAME';
            $s['expected']=MochiPlayEngine::expectedKey($s['game']['key'],$s['rounds']);
            $event['type']='continue';
            return $event;
        } elseif ($s['phase']==='GAME' && in_array($key,['green','blue','yellow','red','left','right'],true)) {
            $event['type']='free_play';
            $event['requested']=$s['expected'];
            $event['correct']=(int)($s['expected']===$key);
            if ($event['correct']) $s['rounds']++;
            $s['expected']=MochiPlayEngine::expectedKey($s['game']['key'],$s['rounds']);
            if ($s['rounds'] && $s['rounds']%5===0) $s['phase']='CONTINUE';
            return $event;
        }
        throw new DomainException('Choose a game or a lesson.');
    }
}
