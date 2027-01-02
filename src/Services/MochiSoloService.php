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
    // Renew the browser credential on use. Device access ends only on explicit revocation.
    public const DEVICE_SECONDS = 400 * 86400;
    private ?PDO $db = null;

    private function family(): bool
    {
        return class_exists(MochiFamilyService::class) && MochiFamilyService::enabled();
    }

    /** Resume a level 5 login after browser restart or PHP session expiry. */
    public function restore(string $token): bool
    {
        if (!$this->family() || !preg_match('/^[a-f0-9]{64}$/D',$token)) return false;
        $q=$this->db()->prepare('SELECT s.id,s.profile_id,p.owner_id,p.language,s.expires_at,s.status,s.device_access,s.checkpoint FROM mochi_play_sessions s
            JOIN mochi_child_profiles p ON p.id=s.profile_id
            WHERE s.screen_token_hash=? AND s.code_expires_at=0');
        $q->execute([hash('sha256',$token)]);
        $row=$q->fetch(PDO::FETCH_ASSOC);
        if (!$row) return false;
        $now=time();
        if (!$row['device_access'] || !in_array($row['status'],['ACTIVE','PAUSED'],true)) {
            $_SESSION['mochi_recover_id']=(int)$row['id'];
            return false;
        }
        $owner=(int)$row['owner_id'];
        $profile=(int)$row['profile_id'];
        $child=(new MochiFamilyService($this->db()))->child($owner,$profile);
        // Keep the timestamp used by the family dashboard up to date without writing on every poll.
        if ((int)$row['expires_at']<$now+self::DEVICE_SECONDS-86400) {
            $renew=$this->db()->prepare("UPDATE mochi_play_sessions SET expires_at=?
                WHERE id=? AND device_access=1 AND status IN ('ACTIVE','PAUSED')");
            $renew->execute([$now+self::DEVICE_SECONDS,$row['id']]);
            if (!$renew->rowCount()) return false;
        }
        $current=$_SESSION['mochi_solo']??null;
        if (isset($current['session_id']) && $current['session_id']===(int)$row['id']
            && $current['adult_id']===$owner && $current['child_id']===$child) {
            // A frame or media request can arrive before the next player refresh.
            $_SESSION['mochi_solo']['language']=$row['language'];
            return true;
        }
        LoginService::logout();
        $_SESSION=['mochi_solo'=>['adult_id'=>$owner,'child_id'=>$child]];
        session_regenerate_id(true);
        $day=(new MochiParentService($this->db()))->learning($owner,$profile)['day'];
        $_SESSION['mochi_solo']+=$this->initial($this->session($token),$day,false);
        $this->resume($row['checkpoint']);
        return true;
    }

    // Retain only the activity itself. Permissions, settings and the library are read afresh.
    private function saveCheckpoint(array $state): void
    {
        $fields=['phase','content','game','rounds','hints','expected','lesson_state','last_key','last_time',
            'last_input','round_id','round_started','round_finished','map_level','map_resume','studio_saved','mission',
            'offers','reward','favorite','rest_module','book','episode','challenge','flight','run',
            'crashed','last_points','last_mix'];
        $snapshot=json_encode(array_intersect_key($state,array_flip($fields)),JSON_THROW_ON_ERROR);
        $q=$this->db()->prepare('UPDATE mochi_play_sessions SET checkpoint=? WHERE id=? AND device_access=1 AND checkpoint IS NOT ?');
        $q->execute([$snapshot,$state['session_id'],$snapshot]);
    }

    private function resume(?string $snapshot): void
    {
        $saved=json_decode($snapshot??'',true);
        if (is_array($saved)) $_SESSION['mochi_solo']=array_replace($_SESSION['mochi_solo'],$saved);
    }

    public function path(string $token,array $input): array
    {
        if (!$this->family() || empty($_SESSION['mochi_solo']) || $_SESSION['mochi_solo']['demo']) throw new DomainException('Session unavailable.');
        $db=$this->db();
        $db->exec('BEGIN IMMEDIATE');
        try {
            $row=$this->session($token);
            $state=$this->current($token,true,true);
            if (!empty($state['pause']) || $state['status']!=='ACTIVE' || $state['phase']!=='HOME' || $state['time']['finished'] || $state['time']['bedtime']) {
                throw new DomainException('Session unavailable.');
            }
            $view=(new MochiPath($db))->child($row,$input,$state['time']['day']);
            $db->exec('COMMIT');
            return $view;
        } catch (\Throwable $e) {
            $db->exec('ROLLBACK');
            throw $e;
        }
    }

    public function practiceWord(string $token,array $input): void
    {
        $row=$this->session($token);
        if ((new MochiRoutines($this->db()))->pause((int)$row['profile_id'])) throw new DomainException('Paused.');
        (new MochiTalk($this->db()))->practice((int)$row['profile_id'],(string)($input['language']??''),
            (string)($input['day']??''),(string)($input['word']??''),(string)($input['result']??''),(int)($input['seconds']??0));
    }

    public function confirmRoutine(string $token,string $password): void
    {
        $row=$this->session($token);
        (new MochiFamilyService($this->db()))->confirmAdult((int)$row['owner_id'],$password);
    }

    public function adultAction(string $token,string $password): void
    {
        $row=$this->session($token);
        $owner=(int)$row['owner_id'];
        $family=new MochiFamilyService($this->db());
        $family->confirmAdult($owner,$password);
        $this->db()->prepare("UPDATE mochi_play_sessions SET device_access=0,status='ENDED',ended_at=?,end_reason='SIGNOUT'
            WHERE id=? AND device_access=1")->execute([time(),$row['id']]);
        $_SESSION=[];
        session_regenerate_id(true);
        MochiPlaySite::forgetChild();
    }

    public function platformVideo(string $token,string $id): never
    {
        $state=$_SESSION['mochi_solo']??null;
        if (!$state || $state['demo']) throw new DomainException('Video unavailable.');
        $row=$this->session($token);
        if ($row['status']!=='ACTIVE') throw new DomainException('Video unavailable.');
        (new MochiFamilyVideos($this->db()))->platformMedia((int)$row['owner_id'],$id,(int)($row['language']==='en'),(int)$row['profile_id']);
    }

    public function familyMedia(string $token,string $id,string $part): never
    {
        $state=$_SESSION['mochi_solo']??null;
        if (!$state || $state['demo']) throw new DomainException('Video unavailable.');
        $row=$this->session($token);
        if ($row['status']!=='ACTIVE' || ($part!=='cover' && ($state['phase']!=='VIDEO' || $state['content']!==$id))) {
            throw new DomainException('Video unavailable.');
        }
        (new MochiFamilyVideos($this->db()))->childMedia((int)$row['owner_id'],(int)$row['profile_id'],$id,$part);
    }

    public function drawing(string $token,int $id): never
    {
        $row=$this->session($token);
        (new MochiAlbum($this->db()))->display((int)$row['owner_id'],(int)$row['profile_id'],$id,false);
    }

    public function workshop(string $token,string $action,array $data): array
    {
        $state=$_SESSION['mochi_solo']??null;
        if (!$this->family() || !$state || $state['demo']) throw new DomainException('Session unavailable.');
        $row=$this->session($token);
        if ($row['status']!=='ACTIVE') throw new DomainException('Session unavailable.');
        $service=new MochiWorkshop($this->db());
        $profile=(int)$row['profile_id'];
        if ($action==='view' && $state['phase']==='STUDIO' && $state['content']==='science') $service->photo($profile,(int)($data['id']??0));
        $allowed=['paint'=>['paint'],'write'=>['practice'],'numbers'=>['practice']];
        if ($state['phase']!=='STUDIO' || ($action!=='open' && !in_array($action,$allowed[$state['content']]??[],true))) {
            throw new DomainException('Workshop unavailable.');
        }
        if ($action!=='open' && (new MochiRoutines($this->db()))->pause($profile)) throw new DomainException('Paused.');
        $result=$service->action($profile,$action,$data);
        if ($action==='open') {
            $result['name']=$row['display_name'];
            $result['volume']=(int)$row['volume'];
            $result['templates']=$state['content']==='paint'?(new MochiDrawingTemplates($this->db()))->all():[];
        }
        return $result;
    }

    public function drawingData(string $token,string $action,array $data): array
    {
        if (!$this->family() || !isset($_SESSION['mochi_solo']) || $_SESSION['mochi_solo']['demo']) {
            throw new DomainException('Session unavailable.');
        }
        $row=$this->session($token);
        if ($row['status']!=='ACTIVE' || !hash_equals(MochiDrawings::scope($row),(string)($data['scope']??''))) {
            throw new DomainException('Drawing unavailable.');
        }
        $drawings=new MochiDrawings($this->db());
        $profile=(int)$row['profile_id'];
        if ($action==='draw-save' && (new MochiRoutines($this->db()))->pause($profile)) throw new DomainException('Paused.');
        return $action==='draw-read'
            ? $drawings->read($profile,(string)($data['drawing_id']??''))
            : $drawings->save($profile,$data);
    }

    private function db(): PDO
    {
        return $this->db ??= (new Connection())->pdo();
    }

    private function session(string $token, bool $lock=false): array
    {
        if (!preg_match('/^[a-f0-9]{64}$/D',$token)) throw new DomainException('Session unavailable.');
        $fields=$this->family()?',p.avatar,p.communication,p.time_plan,p.challenge_mode,p.show_arrows,p.bedtime,p.calm,p.microphone,p.guide_voice,p.read_aloud,p.bedtime_music,p.family_word,p.writing_level,p.birth_year':'';
        $sql = 'SELECT s.*,p.language,p.step,p.brightness,p.motion,p.volume,p.display_name,p.owner_id'.$fields.' FROM mochi_play_sessions s
            JOIN mochi_child_profiles p ON p.id=s.profile_id WHERE s.screen_token_hash=?
            AND s.code_expires_at=0 AND s.tablet_token_hash IS NULL AND p.owner_id=?';
        if ($this->family()) $sql.=" AND s.device_access=1 AND s.status IN ('ACTIVE','PAUSED')";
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
        $family = $this->family();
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
            if (!$family) {
                $q=$db->prepare("UPDATE mochi_play_sessions SET status='ENDED',ended_at=?,end_reason='REPLACED'
                    WHERE profile_id=? AND status IN ('PAIRING','ACTIVE','PAUSED')");
                $q->execute([$now,$profile]);
            }
            // Zero code expiry distinguishes a local session from a pairable remote without a schema change.
            $q=$db->prepare("INSERT INTO mochi_play_sessions
                (profile_id,screen_token_hash,code_hash,code_expires_at,status,started_at,paired_at,expires_at)
                VALUES (?,?,?,0,'ACTIVE',?,?,?)");
            $q->execute([$profile,hash('sha256',$secret),hash('sha256',random_bytes(32)),$now,$now,
                $now+($family?self::DEVICE_SECONDS:60*max(5,min(30,(int)$minutes)))]);
            if ($family) $db->prepare('UPDATE mochi_play_sessions SET device_access=1 WHERE id=?')->execute([$db->lastInsertId()]);
            $db->commit();
            $_SESSION['mochi_solo']=['adult_id'=>$owner,'child_id'=>$child];
            $_SESSION['mochi_solo']+=$this->initial($this->session($secret),$day,false);
            if ($family && isset($_SESSION['mochi_recover_id'])) {
                $q=$db->prepare('SELECT checkpoint FROM mochi_play_sessions WHERE id=? AND profile_id=?');
                $q->execute([$_SESSION['mochi_recover_id'],$profile]);
                $this->resume($q->fetchColumn() ?: null);
                $this->saveCheckpoint($_SESSION['mochi_solo']);
                unset($_SESSION['mochi_recover_id']);
            }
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
        $state['seconds_remaining']=isset($state['time'])?$state['time']['seconds']:max(0,$state['expires']-time());
        $state['lesson']=MochiLesson::view($state['lesson_state'],$state['step'],$state['language']);
        if (($state['content']??'')!=='paint') unset($state['drawing_templates']);
        unset($state['run'],$state['round_id'],$state['round_started'],$state['lesson_state'],$state['session_id'],$state['last_key'],$state['last_time'],$state['last_input'],$state['expires'],$state['adult_id'],$state['child_id']);
        if (isset($state['game_map'],$state['map_resume'])) {
            $state['game_map']['resume']=$state['map_resume'];
        }
        unset($state['map_resume']);
        // Only the open book needs its full text and word timings on the device.
        foreach ($state['books']??[] as $i=>$book) {
            $state['books'][$i]['pages']=[array_intersect_key($book['pages'][0],['art'=>true,'file'=>true])];
        }
        return $state;
    }

    private function current(string $token, bool $lock=false, bool $touch=false, string $action='',?array $state=null): ?array
    {
        $state??=$_SESSION['mochi_solo']??null;
        if (!$state) return null;
        if (!$state['demo']) {
            $row=$this->session($token,$lock);
            if ((int)$row['id']!==$state['session_id']) throw new DomainException('Session unavailable.');
            $state['status']=$row['status'];
            $state['expires']=(int)$row['expires_at'];
            $state['revision']=max((int)$row['state_revision'],$state['revision']);
            if ($this->family()) {
                $clock=new MochiTimeService($this->db());
                $library=new MochiFamilyVideos($this->db());
                $profile=(int)$row['profile_id'];
                $options=$library->options($profile);
                if ($state['phase']!=='ARCADE') (new MochiGameLevels($this->db()))->pending($profile);
                $module=$action==='home'?null:match ($state['phase']) {
                    'MISSION'=>'mission',
                    'VIDEO'=>'videos',
                    'STUDIO'=>($state['content']??'')==='dj'?'music':'studio',
                    'BOOK'=>'stories',
                    'ARCADE','GAME','LESSON','CONTINUE'=>'games',
                    default=>null,
                };
                if ($module==='stories' && $action==='start' && !empty($state['progress']['bookmark-'.$state['content']])) {
                    $action='resume-book';
                }
                $inActivity=match ($state['phase']) {
                    'ARCADE'=>!empty($state['map_level']) && empty($state['round_finished']),
                    'VIDEO','BOOK'=>true,
                    'STUDIO'=>empty($state['studio_saved']),
                    default=>false,
                };
                $routines=new MochiRoutines($this->db());
                $state['pause']=$routines->pause($profile);
                $state['routines']=$routines->list($profile);
                $paused=$state['pause']!==null || !empty($state['routine_pause']) && isset($state['routines'][$state['routine_pause']])
                    && $state['routines'][$state['routine_pause']]['on'];
                $state['time']=$clock->tick($row,$touch,$paused?null:$module,$action,$inActivity);
                $state['settings']['both']=(bool)(json_decode($row['time_plan'],true)['both']??false);
                // Return a saved Station session to the games shelf on the next poll or login.
                $state['return_to_games']=in_array($state['phase'],['STATION','MISSION','REWARD'],true);
                if ($state['return_to_games']
                    || ($state['phase']==='REST' && ($state['time']['modules'][$state['rest_module']]['seconds']??null)!==0)) {
                    $action='home';
                }
                $state['time']['stars']=(int)$this->db()->query("SELECT COALESCE(SUM(mission_stars),0) FROM mochi_usage_days WHERE profile_id=".$profile)->fetchColumn();
                $state['avatar']=$row['avatar'];
                $state['phrases']=$row['communication']==='sentences';
                $state['settings']['mode']=$row['challenge_mode'];
                if ($state['phase']==='ARCADE' && isset(MochiActivities::LEVELS[$state['content']])) {
                    $state['game_map']=(new MochiActivities($this->db()))->map($profile,$state['content']);
                }
                if ($state['phase']==='ARCADE' && $state['content']==='leap' && isset($state['challenge']) && !isset($state['map_level'])) {
                    $profileId=(int)$row['profile_id'];
                    $challenge=new MochiChallenges($this->db());
                    $next=$challenge->progress($profileId)['level'];
                    if ($state['challenge']['level']<$next && $state['challenge']['board']['nivel']===$state['challenge']['level']) {
                        $state['challenge']=$challenge->open($profileId);
                    }
                }
                $state['settings']['arrows']=(bool)$row['show_arrows'];
                $state['settings']['calm']=(bool)$row['calm'];
                $state['settings']['microphone']=(bool)$row['microphone'];
                $state['settings']['volume']=(int)$row['volume']/($row['calm']?2:1);
                $state['settings']['motion']=$row['calm']?0:(int)$row['motion'];
                $state['settings']['guide_voice']=(bool)$row['guide_voice'];
                $state['settings']['read_aloud']=(int)$row['read_aloud'];
                $state['settings']['bedtime_music']=(bool)$row['bedtime_music'];
                $state['settings']['family_word']=MochiFamilyVideos::familyWord($row['family_word'],$row['language']);
                $state['settings']['writing_level']=(int)$row['writing_level'];
                if (in_array($state['phase'],['ARCADE','STUDIO'],true) && !empty($state['round_id'])) {
                    (new MochiActivities($this->db()))->measure($state,$profile,$state['time']['charged']);
                }
                $q=$this->db()->prepare('SELECT COUNT(*) FROM mochi_usage_days WHERE profile_id=?');
                $q->execute([$profile]);
                $state['can_listen']=(int)$q->fetchColumn()>3;
                $q=$this->db()->prepare('SELECT game,SUM(stars) FROM mochi_rounds WHERE profile_id=? GROUP BY game');
                $q->execute([$profile]);
                $state['awards']=$q->fetchAll(PDO::FETCH_KEY_PAIR);
                if ($state['phase']==='ARCADE' && in_array($state['content'],['cars','blocks','bouncing-ball'],true)) {
                    $q=$this->db()->prepare("SELECT MAX(stars) FROM mochi_rounds WHERE profile_id=? AND game=? AND completed=1");
                    $q->execute([$profile,$state['content']]);
                    $state['car_best']=(int)$q->fetchColumn();
                }
                $state['language']=$row['language'];
                $state['step']=$row['step'];
                $state['display_name']=$row['display_name'];
                $state['progress']=$clock->progress($profile);
                $state['map_progress']=(new MochiActivities($this->db()))->progress($profile);
                foreach (MochiActivities::LEVELS as $key=>$total) {
                    $state['progress'][$key]=$state['map_progress'][$key]['percent']??0;
                }
                $state['open_books']=[];
                foreach ($state['progress'] as $key=>$mark) {
                    if (str_starts_with($key,'bookmark-') && $mark>0) $state['open_books'][]=substr($key,9);
                }
                $state['books']=(new MochiPrograms($this->db()))->books();
                $bookIds=array_column($state['books'],'id');
                $state['open_books']=array_values(array_intersect($state['open_books'],$bookIds));
                $state['return_to_stories']=$state['phase']==='BOOK' && !in_array($state['content']??'', $bookIds,true);
                if ($state['return_to_stories']) $action='home';
                $state['episodes']=(new MochiFamilyVideos($this->db()))->weekly($profile,$state['progress']);
                $locale=(int)($row['language']==='en');
                foreach ($state['episodes'] as &$episode) {
                    if ($episode['id']==='episode-10') {
                        $word=$state['settings']['family_word'];
                        if ($episode['words'][$locale][0]!==$word) $episode['audio'][0]=null;
                        $episode['words'][$locale][0]=$word;
                    }
                    $episode['resume']=(int)($options[$episode['id']]['seconds']??0);
                }
                unset($episode);
                $owner=(int)$row['owner_id'];
                $state['family_videos']=$library->order($owner,$library->familyForChild($owner,$options),$options);
                $state['episodes']=$library->order($owner,$state['episodes'],$options);
                $state['collections']=$library->collections($owner,$profile,$row['language'],
                    array_merge($state['episodes'],$state['family_videos']));
                if ($state['phase']==='VIDEO') {
                    $videos=array_column(array_merge($state['episodes'],$state['family_videos']),null,'id');
                    if (isset($videos[$state['content']])) {
                        $state['episode']=$videos[$state['content']];
                    } else {
                        $action='home';
                        $state['revision']++;
                    }
                }
                $state['drawing_scope']=MochiDrawings::scope($row);
                if (($state['content']??'')==='paint') $state['drawing_templates']??=(new MochiDrawingTemplates($this->db()))->all();
                unset($state['album']);
                if (($state['content']??'')==='album') $action='home';
                if (($state['content']??'')==='science') {
                    $state['science']=(new MochiWorkshop($this->db()))->open($profile);
                } else unset($state['science']);
                $state['words']=[];
                foreach (array_slice($state['episodes'],-5) as $episode) {
                    foreach ($episode['words'][$locale] as $i=>$word) {
                        $state['words'][]=['label'=>$word,'art'=>$episode['art'][$i]];
                    }
                }
                $state['path']=(new MochiPath($this->db()))->screen($row,$state['time']['day']);
                $state['talk']=(new MochiTalk($this->db()))->today($profile,$row['language'],$state['episodes'],$state['family_videos']);
                $state['suggestion']=(new MochiParentService($this->db()))->learning((int)$row['owner_id'],(int)$row['profile_id'])['day'];
                if ($state['time']['expired'] || $action==='home') {
                    $state['phase']=$state['time']['expired']?'REST':'HOME';
                    if ($state['time']['expired']) $state['rest_module']=$module;
                    else unset($state['rest_module']);
                    $state['game']=null;
                    unset($state['game_map'],$state['map_level'],$state['map_resume'],$state['flight'],$state['car_best'],$state['crashed'],$state['last_points'],$state['challenge'],$state['content'],$state['book'],$state['episode'],$state['round_id'],$state['round_finished'],$state['mission'],$state['run'],$state['offers'],$state['reward']);
                }
                return $state;
            }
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

    private function rememberPosition(string $token,?int $seconds): void
    {
        $state=$_SESSION['mochi_solo']??null;
        if ($seconds===null || !$state || $state['phase']!=='VIDEO' || $state['demo'] || !empty($state['word_index'])) return;
        $profile=(int)$this->session($token)['profile_id'];
        (new MochiFamilyVideos($this->db()))->position($profile,$state['content'],$seconds);
    }

    public function familyPause(string $token): ?array
    {
        if (!$this->family() || empty($_SESSION['mochi_solo']['child_id']) || $_SESSION['mochi_solo']['demo']) {
            throw new DomainException('Session unavailable.');
        }
        $row=$this->session($token);
        return (new MochiRoutines($this->db()))->pause((int)$row['profile_id']);
    }

    public function playPauseVideo(string $token,string $id): array
    {
        if (!$this->family() || empty($_SESSION['mochi_solo']) || $_SESSION['mochi_solo']['demo']) {
            throw new DomainException('Session unavailable.');
        }
        $row=$this->session($token);
        return (new MochiRoutines($this->db()))->playPauseVideo((int)$row['profile_id'],$id);
    }

    public function state(string $token,bool $playing=false,bool $activity=false,?int $position=null,bool $library=false,string $routine=''): ?array
    {
        if (!$this->family() || empty($_SESSION['mochi_solo']) || $_SESSION['mochi_solo']['demo']) {
            $s=$this->current($token);
            return $s?$this->view($s):null;
        }
        $this->db()->beginTransaction();
        try {
            $this->rememberPosition($token,$position);
            $touch=$activity || ($playing && ($_SESSION['mochi_solo']['phase']??'')==='VIDEO');
            $_SESSION['mochi_solo']['routine_pause']=$routine;
            $s=$this->current($token,true,$touch);
            if ($s['phase']!==$_SESSION['mochi_solo']['phase']) $this->saveCheckpoint($s);
            $this->db()->commit();
            $_SESSION['mochi_solo']=$s;
            $view=$this->view($s);
            if ($library && $s['status']==='ACTIVE') {
                $activities=new MochiActivities($this->db());
                $profile=(int)$this->session($token)['profile_id'];
                foreach (MochiActivities::LEVELS as $game=>$level) {
                    $view['maps'][$game]=$activities->map($profile,$game);
                }
                $view['books']=$s['books'];
                if (!$s['time']['limited']) {
                    $practice=(new MochiWorkshop($this->db()))->open($profile);
                    $view['practice']=[
                        'e'=>(object)array_filter((array)$practice['e'],'is_int'),
                        's'=>$practice['s'],
                        'templates'=>(new MochiDrawingTemplates($this->db()))->all(),
                    ];
                }
            }
            return $view;
        } catch (\Throwable $e) {
            if ($this->db()->inTransaction()) $this->db()->rollBack();
            throw $e;
        }
    }

    public function input(string $token,string $key,int $revision,string $id,int $percent=0,string $label='',string $image='',string $sequence='',?int $position=null,string $gameKey=''): ?array
    {
        if (!preg_match('/^[a-f0-9-]{36}$/D',$id) || !preg_match('/^[a-z0-9-]{1,32}$/D',$key)) {
            throw new DomainException('Invalid input.');
        }
        $persist=isset($_SESSION['mochi_solo']) && !$_SESSION['mochi_solo']['demo'];
        if ($persist) $this->db()->beginTransaction();
        try {
            if ($persist && $this->family()) $this->rememberPosition($token,$position);
            $state=$this->current($token,true,true);
            if (!$state) throw new DomainException('Session unavailable.');
            if ($state['demo'] && $key==='reset') {
                unset($_SESSION['mochi_solo']);
                return null;
            }
            // An interrupted response may already have committed, even in a previous session.
            $needsReceipt=$gameKey!=='' || ($this->family() && (isset(MochiActivities::LEVELS[$key])
                || in_array($key,['numbers','write','paint'],true)));
            if ($persist && $needsReceipt) {
                $q=$this->db()->prepare('SELECT 1 FROM mochi_play_events e
                    JOIN mochi_play_sessions s ON s.id=e.session_id
                    WHERE s.profile_id=(SELECT profile_id FROM mochi_play_sessions WHERE id=?) AND e.input_id=? LIMIT 1');
                $q->execute([$state['session_id'],$id]);
                if ($q->fetchColumn()) {
                    $this->db()->commit();
                    return $this->view($state)+['receipt'=>$id];
                }
            }
            if (!empty($state['pause']) || $state['status']!=='ACTIVE' || $revision!==$state['revision'] || $id===$state['last_input']) {
                if ($persist) $this->db()->commit();
                return $this->view($state);
            }
            if ($state['phase']==='HOME' && !empty($state['talk']['first']) && !$state['talk']['complete'] && isset(MochiActivities::LEVELS[$key])) {
                throw new DomainException('Talk first.');
            }
            $workshopTurn=$state['phase']==='STUDIO' && (
                ($key==='practice' && in_array($gameKey,['numbers','write'],true))
                || ($gameKey==='paint' && $key==='paint-preview')
                || ($key==='home' && in_array($gameKey,['numbers','write','paint'],true))
            );
            if ($gameKey!=='' && ((!$workshopTurn && $state['phase']!=='ARCADE') || ($state['content']??'')!==$gameKey)) {
                throw new DomainException('Game no longer active.');
            }
            if ($persist && $gameKey==='') {
                $q=$this->db()->prepare('SELECT id FROM mochi_play_events WHERE session_id=? AND input_id=?');
                $q->execute([$state['session_id'],$id]);
                if ($q->fetchColumn()) {
                    $this->db()->commit();
                    return $this->view($state);
                }
            }
            if ($this->family() && $key==='switch-language' && $state['phase']==='HOME' && $state['settings']['both']) {
                $language=$state['language']==='es'?'en':'es';
                $this->db()->prepare('UPDATE mochi_child_profiles SET language=? WHERE id=? AND owner_id=?')
                    ->execute([$language,$this->session($token)['profile_id'],$state['adult_id']]);
                $state=$this->current($token,true,true);
                $this->db()->commit();
                $_SESSION['mochi_solo']=$state;
                return $this->view($state);
            }
            if ($state['phase']==='REWARD' && $key===($state['favorite']??null)) {
                $state['phase']='HOME';
                unset($state['reward'],$state['mission'],$state['run']);
            }
            if (isset($state['time']) && $state['phase']==='REST' && !in_array($key,['home','station'],true)) {
                $this->db()->commit();
                $_SESSION['mochi_solo']=$state;
                return $this->view($state);
            }
            $now=(int)round(microtime(true)*1000);
            $event=['type'=>'home_navigation','requested'=>null,'correct'=>null,'assisted'=>null];
            if (isset($state['time']) && $key==='break-done' && $state['time']['break_due']) {
                $state=$this->current($token,true,true,'break-done',$state);
                $event['type']='break_done';
            } elseif (isset($state['time']) && $key==='rest' && $state['time']['seconds']===0) {
                $event['type']='rest';
            } elseif (isset($state['time']) && $state['phase']==='ARCADE' && $state['content']==='flight' && str_starts_with($key,'flight-')) {
                $profile=(int)$this->session($token)['profile_id'];
                (new MochiChallenges($this->db()))->fly($profile,$state,$key,$percent);
                $event['type']=$key;
            } elseif ($key==='crew-gate') {
                if (!$persist || $gameKey!=='pandilla' || !isset($state['map_level']) ||
                    !in_array($label,['sum','res','mul','div'],true) || !in_array($percent,[0,1],true)) {
                    throw new DomainException('Invalid gate result.');
                }
                $event=['type'=>'crew_gate','requested'=>$label,'correct'=>$percent,'assisted'=>null];
            } elseif (isset($state['time']) && $state['phase']==='ARCADE' && (
                ($key==='friend-choose' && in_array($state['content'],MochiActivities::LAPS,true))
                || (in_array($state['content'],MochiActivities::ENDLESS,true)
                    && in_array($key,['friend-choose','friend-map','friend-advance','friend-save'],true)))) {
                $profile=(int)$this->session($token)['profile_id'];
                if (!preg_match('/^[1-9][0-9]{0,8}$/D',$label)) throw new DomainException('Invalid level.');
                $activities=new MochiActivities($this->db());
                $activities->saveEndless($state,$profile,substr($key,7),(int)$label,$percent,$sequence);
                if ($key==='friend-map') unset($state['map_resume']);
                if ($key==='friend-advance') {
                    $state['map_resume']=['screen'=>(int)$label%5===0?'pause':'level','level'=>(int)$label+1];
                }
                if ($key==='friend-save') $state['map_resume']=['screen'=>'level','level'=>(int)$label];
                $state['map_progress']=$activities->progress($profile);
                $event['type']=$key;
            } elseif (isset($state['time']) && $state['phase']==='ARCADE' && $key==='map-exit'
                && in_array($state['content'],MochiActivities::LAPS,true)) {
                unset($state['map_resume'],$state['map_level']);
                $event['type']='map_exit';
            } elseif (isset($state['time']) && $state['phase']==='ARCADE' && isset(MochiActivities::LEVELS[$state['content']]) &&
                in_array($key,['map-start','map-result'],true)) {
                $profile=(int)$this->session($token)['profile_id'];
                $activities=new MochiActivities($this->db());
                if (!preg_match('/^[1-9][0-9]{0,8}$/D',$label)) throw new DomainException('Invalid level.');
                if ($key==='map-start' && $state['time']['seconds']===0) {
                    $event['type']='rest';
                } elseif ($key==='map-start') {
                    $activities->startLevel($state,$profile,(int)$label);
                    if (!empty($state['game_map']['laps']) || in_array($state['content'],MochiActivities::ENDLESS,true)) {
                        $state['map_resume']=['screen'=>'level','level'=>(int)$label];
                    }
                    $event['type']='round_start';
                } else {
                    $activities->finishLevel($state,$profile,(int)$label,$percent,(int)$sequence);
                    unset($state['map_resume']);
                    if (!empty($state['game_map']['laps']) && $percent>0) {
                        $state['map_resume']=['screen'=>(int)$label%5===0?'pause':'level','level'=>(int)$label+1,'completed'=>true];
                    }
                    $event['type']=$percent>0 ? 'round_complete' : 'round_lost';
                    $content=$state['content'];
                    $state['map_progress']=$activities->progress($profile);
                    $percent=$state['map_progress'][$content]['percent']??0;
                }
            } elseif (isset($state['time']) && $state['phase']==='ARCADE' && $state['content']==='leap' && str_starts_with($key,'leap-')) {
                $profile=(int)$this->session($token)['profile_id'];
                $challenge=new MochiChallenges($this->db());
                if (preg_match('/^leap-level-(\d+)$/D',$key,$match)) {
                    if (!$state['time']['grace']) $state['challenge']=$challenge->open($profile,(int)$match[1]);
                } elseif (in_array($key,['leap-fall','leap-win','leap-help','leap-retry'],true)) {
                    $challenge->attempt($profile,$state,$key,$sequence);
                }
                $event['type']=$key;
            } elseif (isset($state['time']) && $key==='rest' && $state['phase']==='HOME'
                && ($state['time']['modules'][$label]['seconds']??null)===0) {
                $state['phase']='REST';
                $state['rest_module']=$label;
                $event['type']='rest';
            } elseif (isset($state['time']) && $key==='station' && in_array($state['phase'],['HOME','MISSION','REWARD','STATION','REST'],true)) {
                $profile=(int)$this->session($token)['profile_id'];
                if ($state['phase']==='REST' && !$state['time']['refills']) throw new DomainException('No refills available.');
                $state['offers']=(new MochiMissions($this->db()))->offers($profile);
                $state['phase']='STATION';
                unset($state['reward']);
                $event['type']='station';
            } elseif (isset($state['time']) && $state['phase']==='STATION' && str_starts_with($key,'mission-start-')) {
                $profile=(int)$this->session($token)['profile_id'];
                (new MochiMissions($this->db()))->start($state,$profile,substr($key,14));
                $state=$this->current($token,true,true,'start',$state);
                $event['type']='mission_start';
            } elseif (isset($state['time']) && $state['phase']==='MISSION' && $key!=='home') {
                $profile=(int)$this->session($token)['profile_id'];
                (new MochiMissions($this->db()))->move($state,$profile,$key);
                if ($state['phase']==='REWARD') {
                    $state=$this->current($token,true,true,'reward',$state);
                    $event['type']='mission_complete';
                } else {
                    $event['type']='mission_move';
                }
            } elseif ($workshopTurn && $key==='paint-preview') {
                if ($percent<0 || $percent>1 || strlen($image)>200000) throw new DomainException('Invalid preview.');
                $profile=(int)$this->session($token)['profile_id'];
                (new MochiWorkshop($this->db()))->paint($profile,[
                    'drawing_id'=>$sequence,'preview'=>$image,'label'=>$label,'done'=>(string)$percent
                ]);
                $event['type']='paint_preview';
            } elseif ($workshopTurn && $key==='practice') {
                $number=$gameKey==='numbers';
                if ($number ? (!str_starts_with($label,'n') || $label==='name' || $percent>MochiWorkshop::NUMBER_LEVELS)
                    : (!preg_match('/^(l[A-ZÑ]|pal|name)$/uD',$label) || $percent>3)) {
                    throw new DomainException('Invalid practice.');
                }
                $profile=(int)$this->session($token)['profile_id'];
                (new MochiWorkshop($this->db()))->practice($profile,['key'=>$label,'value'=>$percent,'label'=>$sequence]);
                if ($percent>0) (new MochiPath($this->db()))->activity($profile,$label,$state['time']['day']);
                $event['type']=$number?'number_practice':'writing_practice';
                $event['requested']=$sequence;
                if ($number) (new MochiTimeService($this->db()))->awardLearning($profile,$state['time']['day']);
            } elseif (isset($state['time']) && $state['phase']==='STUDIO' && $state['content']==='dj' && $key==='save-dj') {
                $profile=(int)$this->session($token)['profile_id'];
                $mix=hash('sha256',$sequence);
                if (empty($state['studio_saved']) || ($state['last_mix']??null)!==$mix) {
                    (new MochiAlbum($this->db()))->addMix($profile,$sequence);
                    $activities=new MochiActivities($this->db());
                    if (!empty($state['studio_saved'])) $activities->begin($state,$profile,'dj',true);
                    $activities->finish($state,$profile,0);
                    $state['last_mix']=$mix;
                    $state['studio_saved']=true;
                }
                $event['type']='mix_saved';
            } elseif (isset($state['time']) && $state['phase']==='STUDIO' && in_array($key,['save-paint','save-letters','save-write','studio-voice'],true)) {
                $profile=(int)$this->session($token)['profile_id'];
                $content=$state['content'];
                $words=array_column($state['words'],'label');
                $valid=match ($content) {
                    'paint'=>in_array($label,['Pez','Fish','Carrito','Carro','Car','Mochi','Cohete','Rocket','Sol','Sun','Flor','Flower','Perro','Dog'],true),
                    'letters'=>mb_strlen($label)===1 && str_contains(mb_strtoupper($state['display_name']),$label),
                    'write'=>in_array($label,$words,true),
                    default=>false,
                };
                if (!$valid || !empty($state['studio_saved'])) throw new DomainException('Invalid creation.');
                if ($key==='studio-voice') {
                    if (!empty($state['voice_used'])) throw new DomainException('Invalid voice turn.');
                    (new MochiActivities($this->db()))->voice($state,$profile,$label,(bool)$percent && $state['settings']['microphone']);
                    $state['voice_used']=true;
                    $event['type']='voice_turn';
                } else {
                    if ($key!=='save-'.$content) throw new DomainException('Invalid creation.');
                    (new MochiAlbum($this->db()))->add($profile,$content,$label,$image);
                    $state['studio_saved']=true;
                    $event['type']='studio_complete';
                    $percent=100;
                }
            } elseif ($key==='book-complete' && isset($state['time']) && $state['phase']==='BOOK') {
                $profile=(int)$this->session($token)['profile_id'];
                $clock=new MochiTimeService($this->db());
                $clock->bookmark($profile,$state['content'],0);
                $clock->record($profile,$state['content'],100);
                unset($state['progress']['bookmark-'.$state['content']]);
                $state['progress'][$state['content']]=100;
                (new MochiPath($this->db()))->activity($profile,'book-complete',$state['time']['day']);
                $event['type']='book_complete';
            } elseif ($key==='bookmark' && isset($state['time']) && $state['phase']==='BOOK') {
                if ($percent<1 || $percent>count($state['book']['pages'])) throw new DomainException('Invalid bookmark.');
                $profile=(int)$this->session($token)['profile_id'];
                (new MochiTimeService($this->db()))->bookmark($profile,$state['content'],$percent);
                $state['progress']['bookmark-'.$state['content']]=$percent;
                $event['type']='book_marked';
            } elseif (isset($state['time']) && str_starts_with($key,'progress-')) {
                $content=substr($key,9);
                if (($state['content']??'')!==$content || !in_array($state['phase'],['VIDEO','ARCADE','BOOK'],true)) {
                    throw new DomainException('Invalid activity.');
                }
                $event['type']='content_progress';
                if ($state['phase']==='VIDEO') $percent=min(45,$percent);
            } elseif ($key==='video-complete' && isset($state['time']) && $state['phase']==='VIDEO'
                && (empty($state['episode']['words'][0]) || $state['time']['seconds']===0)) {
                $event['type']='content_progress';
                $content=$state['content'];
                $percent=100;
            } elseif (isset($state['time']) && $state['phase']==='VIDEO' && preg_match('/^word-([1-5])$/D',$key,$match)) {
                $index=(int)$match[1];
                if ($index!==($state['word_index']??0)+1 || !in_array($percent,[0,1],true)) {
                    throw new DomainException('Invalid word.');
                }
                $video=$state['episode'];
                $words=$video['words'][$state['language']==='en'?1:0];
                if (!isset($words[$index-1])) throw new DomainException('Invalid word.');
                $word=$words[$index-1];
                $profile=(int)$this->session($token)['profile_id'];
                (new MochiActivities($this->db()))->voice($state,$profile,$word,(bool)$percent && $state['settings']['microphone']);
                $state['word_index']=$index;
                $content=$state['content'];
                $event['type']='word_turn';
                $percent=50+intdiv($index*50,count($words));
            } elseif (isset($state['time']) && $state['phase']==='ARCADE' && in_array($key,['round-end','again','voice-yes','voice-no'],true)) {
                $activities=new MochiActivities($this->db());
                $profile=(int)$this->session($token)['profile_id'];
                if ($key==='round-end') {
                    $activities->finish($state,$profile,$percent);
                    $state['last_points']=$percent;
                    $state['crashed']=$label==='crash';
                    $event['type']='round_complete';
                    $content=$state['content'];
                    $percent=100;
                } elseif ($key==='again') {
                    if (empty($state['round_finished']) || $state['time']['grace']) throw new DomainException('Round unavailable.');
                    $activities->begin($state,$profile,$state['content'],true);
                    $event['type']='round_repeat';
                } else {
                    $activities->voice($state,$profile,'',$key==='voice-yes');
                    $event['type']='voice_turn';
                }
            } elseif ($key===$state['last_key'] && $now-$state['last_time']<450 && !in_array($key,['next','home'],true)) {
                $event['type']=$state['phase']==='LESSON'?'lesson_explore':'free_explore';
            } else {
                $event=$this->advance($state,$key);
                if (isset($state['time']) && ($event['type']==='content_start' || in_array($state['phase'],['GAME','LESSON','CONTINUE'],true))) {
                    $state=$this->current($token,true,true,'start',$state);
                    if ($state['time']['expired']) $event['type']='home_navigation';
                }
            }
            $state['revision']++;
            $state['last_time']=$now;
            $state['last_key']=$key;
            $state['last_input']=$id;
            if ($persist) {
                $game=$state['game']['key']??MochiLesson::UNIT;
                if (isset($state['time'])) {
                    $clock=new MochiTimeService($this->db());
                    $profile=(int)$this->session($token)['profile_id'];
                    $progressKey=null;
                    if (in_array($event['type'],['content_progress','round_complete','word_turn','studio_complete'],true)) $progressKey=$content;
                    if ($event['type']==='content_start' && ($state['phase']==='ARCADE' || ($state['content']??'')==='dj')) {
                        if (isset(MochiActivities::LEVELS[$state['content']])) {
                            $state['game_map']=(new MochiActivities($this->db()))->map($profile,$state['content']);
                        } else {
                            (new MochiActivities($this->db()))->begin($state,$profile,$state['content'],false);
                        }
                        if ($state['content']==='leap') $state['challenge']=(new MochiChallenges($this->db()))->open($profile);
                    }
                    if (isset($state['content'])) $game=$state['content'];
                    elseif ($state['phase']==='LESSON' || $event['type']==='lesson_complete') {
                        $progressKey='day-'.$state['lesson_state']['day'];
                        $percent=$event['type']==='lesson_complete'?100:(int)floor(100*$state['rounds']/3);
                    } elseif ($state['game']) {
                        $progressKey=$game;
                        $percent=min(100,$state['rounds']*20);
                    }
                    if ($progressKey && $state['phase']==='VIDEO' && $percent===100) {
                        (new MochiFamilyVideos($this->db()))->position($profile,$progressKey,0);
                    }
                    if ($progressKey) {
                        if ($state['phase']==='BOOK' && $percent===100) {
                            $clock->bookmark($profile,$progressKey,0);
                            unset($state['progress']['bookmark-'.$progressKey]);
                        }
                        $clock->record($profile,$progressKey,$percent);
                        $state['progress'][$progressKey]=$key==='map-result'?$percent:max($percent,$state['progress'][$progressKey]??0);
                    }
                    $levelFinished=$key==='friend-advance' && ((int)$label%5===0 || (in_array($game,MochiActivities::ENDLESS,true) && !in_array($game,['brinca','fila'],true)));
                    $atBoundary=$event['type']==='rest' || $levelFinished
                        || in_array($key,['map-result','video-complete','save-paint','save-write','save-letters','save-dj','book-complete'],true)
                        || ($state['phase']==='VIDEO' && $percent===100);
                    if ($atBoundary && $state['time']['seconds']===0) {
                        $state=$this->current($token,true,true,'start',$state);
                    } elseif ($key==='home' || (($key==='map-result' || $key==='flight-crash' || $key==='flight-pass' || $key==='leap-win' || $state['phase']==='DONE' || ($progressKey && $percent===100))
                        && ($state['time']['grace'] || $state['time']['bedtime']))) {
                        $state=$this->current($token,true,true,'home',$state);
                    }
                }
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
                if ($this->family()) {
                    $this->saveCheckpoint($state);
                    if ($state['phase']!=='ARCADE') {
                        (new MochiGameLevels($this->db()))->pending($profile);
                        $state['map_progress']=(new MochiActivities($this->db()))->progress($profile);
                    }
                }
                $this->db()->commit();
            }
            $_SESSION['mochi_solo']=$state;
            return $this->view($state)+($needsReceipt?['receipt'=>$id]:[]);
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
            unset($s['content'],$s['episode'],$s['word_index'],$s['book'],$s['drawing_templates']);
            $s['game']=null;
            $s['expected']=null;
            return $event;
        }
        if (isset($s['time']) && $s['phase']==='HOME') {
            if ($key==='bedtime') $key=$s['books'][0]['id'];
            if (in_array($key,['paint','letters','write','dj','science','numbers'],true)) {
                $s['phase']='STUDIO';
                $s['content']=$key;
                $s['voice_used']=false;
                $s['studio_saved']=false;
                $event['type']='content_start';
                return $event;
            }
            foreach ($s['books'] as $book) {
                if ($book['id']!==$key) continue;
                $s['phase']='BOOK';
                $s['book']=$book;
                $s['content']=$key;
                $event['type']='content_start';
                return $event;
            }
            foreach (array_merge($s['episodes'],$s['family_videos']??[]) as $video) {
                if ($video['id']!==$key) continue;
                $s['phase']='VIDEO';
                $s['word_index']=0;
                $s['episode']=$video;
                $s['content']=$key;
                $event['type']='content_start';
                return $event;
            }
            if (preg_match('/^day-([1-7])$/D',$key,$match)) {
                $s['lesson_state']=MochiLesson::start((int)$match[1]);
                $key='lesson';
            } elseif (isset(MochiActivities::GAMES[$key])) {
                $s['phase']='ARCADE';
                $s['content']=$key;
                $event['type']='content_start';
                return $event;
            }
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
