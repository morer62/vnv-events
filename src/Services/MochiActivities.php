<?php
declare(strict_types=1);

namespace App\Services;

use DomainException;
use PDO;

final class MochiActivities
{
    public const GAMES = [
        'tubos'=>['¡Ayuda!','Help!'], 'autobuses'=>['¡Ayuda!','Help!'], 'vuelta'=>['¡Ayuda!','Help!'],
        'pandilla'=>['¡Vamos!',"Let's go!"], 'memoria'=>['¡Mira!','Look!'], 'lengua'=>['¡Pum!','Pop!'],
        'arcoiris'=>['¡Color!','Color!'], 'fruit'=>['¡Pum!','Pop!'], 'buddies'=>['¡Pum!','Pop!'],
        'neon'=>['¡YA!','Go!'], 'aventura'=>['¡Vuela!','Fly!'], 'encierra'=>['¡Para!','Stop!'],
        'brinca'=>['¡Salta!','Jump!'], 'fila'=>['¡Vamos!','Go!'],
        'leap'=>['¡Ayuda!','Help!'],
        'cars'=>['¡Vamos!','Go!'], 'blocks'=>['¡Más!','More!'],
        'flight'=>['¡Arriba!','Up!'], 'bouncing-ball'=>['¡Salta!','Jump!'],
        'color-balloons'=>['¡Pum!','Pop!'], 'stars'=>['¡Fuego!','Fire!'],
    ];

    public function __construct(private PDO $db) {}

    private const PUZZLES=['tubos','autobuses','vuelta','color-balloons'];
    public const ENDLESS=['tubos','autobuses','vuelta','pandilla','memoria','lengua','brinca','fila','neon','aventura','encierra','arcoiris','flight','fruit','buddies','blocks','color-balloons'];
    public const LAPS=['cars','bouncing-ball','leap','stars'];
    private const ACCESSORY_STARS=[0,60,120,220,350,500,700,1000,1400,2000,3000,4500,6500,9000,12000];
    private const FRIEND_STARS=[0,30,80,150,250,400,600,850,1200,1600,0];

    public const LEVELS = [
        'tubos'=>0,'autobuses'=>0,'vuelta'=>0,
        'pandilla'=>0,'memoria'=>0,'lengua'=>0,
        'brinca'=>0,'fila'=>0,'neon'=>0,'aventura'=>0,'encierra'=>0,'arcoiris'=>0,'fruit'=>0,'buddies'=>0,
        'cars'=>20,'leap'=>0,'flight'=>0,'blocks'=>0,
        'bouncing-ball'=>20,'color-balloons'=>0,'stars'=>0,
    ];

    public function progress(int $profile): array
    {
        $q=$this->db->prepare('SELECT game,COUNT(*) AS completed,SUM(stars) AS stars
            FROM mochi_game_levels WHERE profile_id=? AND stars>0 GROUP BY game');
        $q->execute([$profile]);
        $result=[];
        foreach ($q as $row) {
            $game=$row['game'];
            if (!in_array($game,self::LAPS,true)) continue;
            $completed=(int)$row['completed'];
            $result[$game]=['percent'=>($completed%20)*5,'stars'=>(int)$row['stars'],'levels'=>$completed,'total'=>null];
        }
        $q=$this->db->prepare('SELECT game,level,stars FROM mochi_endless WHERE profile_id=?');
        $q->execute([$profile]);
        foreach ($q as $row) {
            $completed=(int)$row['level']-1;
            $stars=(int)$row['stars'];
            if (in_array($row['game'],['flight','blocks','color-balloons'],true)) {
                $legacy=$this->db->prepare('SELECT SUM(stars) FROM mochi_game_levels WHERE profile_id=? AND game=?');
                $legacy->execute([$profile,$row['game']]);
                $stars+=(int)$legacy->fetchColumn();
            }
            $result[$row['game']]=['percent'=>($completed%20)*5,'stars'=>$stars,
                'levels'=>$completed,'total'=>null,'played'=>true];
        }
        foreach ((new MochiGameLevels($this->db))->overrides($profile) as $game=>$level) {
            $result[$game]??=['stars'=>0,'total'=>null];
            $result[$game]['levels']=(int)$level-1;
            $result[$game]['percent']=((int)$level-1)%20*5;
        }
        $recent=$this->db->prepare("SELECT e.game_key,MAX(e.id) AS last_play
            FROM mochi_play_events e JOIN mochi_play_sessions s ON s.id=e.session_id
            WHERE s.profile_id=? AND e.event_type='round_start'
            GROUP BY e.game_key ORDER BY last_play DESC LIMIT 3");
        $recent->execute([$profile]);
        foreach ($recent as $row) {
            $game=$row['game_key'];
            if (!isset(self::LEVELS[$game])) continue;
            $result[$game]??=['stars'=>0,'levels'=>0,'total'=>null,'percent'=>0];
            $result[$game]['recent']=(int)$row['last_play'];
        }
        return $result;
    }

    private function friends(int $profile): array
    {
        $q=$this->db->prepare('SELECT
            COALESCE((SELECT accessory FROM mochi_friends WHERE profile_id=?),0) AS accessory,
            COALESCE((SELECT choice FROM mochi_friends WHERE profile_id=?),0) AS choice,
            COALESCE((SELECT SUM(stars) FROM mochi_endless WHERE profile_id=?),0)
            +COALESCE((SELECT SUM(stars) FROM mochi_game_levels WHERE profile_id=?),0) AS stars');
        $q->execute([$profile,$profile,$profile,$profile]);
        $row=$q->fetch(PDO::FETCH_ASSOC);
        return ['s'=>(int)$row['stars'],'k'=>(int)$row['choice'],'a'=>(int)$row['accessory'],'costs'=>self::FRIEND_STARS];
    }

    public function endlessMap(int $profile,string $game): array
    {
        $q=$this->db->prepare('SELECT level,record,checkpoint,playing,details FROM mochi_endless WHERE profile_id=? AND game=?');
        $q->execute([$profile,$game]);
        $row=$q->fetch(PDO::FETCH_ASSOC);
        $levels=(new MochiGameLevels($this->db))->overrides($profile);
        $details=json_decode($row['details']??'{}',true,512,JSON_THROW_ON_ERROR);
        $map=['n'=>(int)($levels[$game]??$row['level']??1),'e'=>(object)($details['e']??[]),'f'=>(object)[],
            'r'=>(int)($row['record']??0),'checkpoint'=>(int)($row['checkpoint']??0),
            'playing'=>(int)($row['playing']??0)]+$this->friends($profile);
        if (isset($levels[$game])) {
            $map['e']=(object)array_filter((array)$map['e'],static fn(int $level): bool=>$level<$map['n'],ARRAY_FILTER_USE_KEY);
        }
        if (in_array($game,['flight','blocks','color-balloons'],true)) {
            // Keep older wins on the map without adding their stars to the new balance.
            $legacy=$this->db->prepare('SELECT level,stars FROM mochi_game_levels WHERE profile_id=? AND game=? AND stars>0');
            $legacy->execute([$profile,$game]);
            foreach ($legacy as $win) {
                $level=(int)$win['level'];
                if ($level<$map['n']) $map['e']->{$level}=max($map['e']->{$level}??0,(int)$win['stars']);
            }
        }
        if (in_array($game,self::PUZZLES,true)) {
            $map['bo']=$details['bo']??['a'=>2,'b'=>2,'c'=>2];
        } elseif ($game==='neon') {
            $map['sf']=$details['sf']??0;
        } elseif ($game==='arcoiris') {
            $map['p']=(object)($details['p']??[]);
            $map['sf']=$details['sf']??0;
        }
        return $map;
    }

    public function saveEndless(array &$state,int $profile,string $action,int $level,int $stars,string $sequence): void
    {
        $game=$state['content'];
        $shared=$action==='choose' && in_array($game,self::LAPS,true);
        $puzzle=in_array($game,self::PUZZLES,true);
        $accessory=null;
        if ($action==='choose' && preg_match('/^(.+):a(1[0-4]|[0-9])$/D',$sequence,$wear)) {
            $sequence=$wear[1];
            $accessory=(int)$wear[2];
        }
        $extra=$accessory!==null ? '' : ($puzzle ? ':([0-3]):([0-9]{1,4}):([0-9]{1,4}):([0-9]{1,4})'
            : ($game==='neon' ? '(?::([0-9]{1,9}))?' : ($game==='arcoiris' ? '(?::([0-3]):(100|[0-9]{1,2}):([0-9]{1,9}))?' : '')));
        if ((!$shared && !in_array($game,self::ENDLESS,true)) ||
            !preg_match('/^(10|[0-9]):([0-9]{1,2}):([0-3])'.$extra.'$/D',$sequence,$m)) {
            throw new DomainException('Invalid game progress.');
        }
        [$choice,$record,$flag]=array_map('intval',array_slice($m,1));
        $map=$this->map($profile,$game);
        if ($level<1 || $level>$map['n'] || $stars<0 || $stars>100 || $record>12 ||
            (in_array($game,['fila','encierra'],true) && $flag!==0) || ($game!=='fila' && $record!==0)) {
            throw new DomainException('Invalid game progress.');
        }
        if ($action==='choose') {
            $accessory??=$map['a'];
            if ($stars || $map['s']<self::FRIEND_STARS[$choice] || $map['s']<self::ACCESSORY_STARS[$accessory]) {
                throw new DomainException('Friend unavailable.');
            }
            $this->db->prepare('INSERT INTO mochi_friends(profile_id,choice,accessory) VALUES(?,?,?)
                ON CONFLICT(profile_id) DO UPDATE SET choice=excluded.choice,accessory=excluded.accessory')
                ->execute([$profile,$choice,$accessory]);
        } else {
            $advance=$action==='advance';
            if ($advance && ($state['map_level']??null)!==$level) throw new DomainException('Invalid level.');
            $next=max($map['n'],$level+(int)$advance);
            $active=$action==='map' ? 0 : $level+(int)$advance;
            $flag=$advance?0:$flag;
            $details=['e'=>(array)$map['e']];
            if ($advance) $details['e'][$level]=max(1,$details['e'][$level]??0);
            if ($game==='neon') $details['sf']=max($map['sf'],(int)($m[4]??0));
            if ($puzzle || $game==='arcoiris') {
                if (isset($m[4]) && (int)$m[4]>0) {
                    $details['e'][$level]=max($details['e'][$level]??0,(int)$m[4]);
                }
                if ($puzzle) {
                    $details['bo']=['a'=>(int)$m[5],'b'=>(int)$m[6],'c'=>(int)$m[7]];
                } else {
                    $details['p']=(array)$map['p'];
                    if (isset($m[5])) $details['p'][$level]=max($details['p'][$level]??0,(int)$m[5]);
                    $details['sf']=max($map['sf'],(int)($m[6]??0));
                }
            }
            $q=$this->db->prepare('INSERT INTO mochi_endless(profile_id,game,level,stars,record,checkpoint,playing,details)
                VALUES(?,?,?,?,?,?,?,?) ON CONFLICT(profile_id,game) DO UPDATE SET
                level=MAX(level,excluded.level), stars=stars+excluded.stars, record=MAX(record,excluded.record),
                checkpoint=excluded.checkpoint,playing=excluded.playing,details=excluded.details');
            $q->execute([$profile,$game,$next,$stars,$record,$flag,$active,json_encode((object)$details,JSON_THROW_ON_ERROR)]);
            if ($advance) {
                $this->finish($state,$profile,$stars);
                $this->begin($state,$profile,$game,false);
                $state['map_level']=$level+1;
                (new MochiGameLevels($this->db))->advance($profile,$game,$level+1);
            }
        }
        $state['game_map']=$this->map($profile,$game);
    }

    public function map(int $profile,string $game): array
    {
        if (in_array($game,self::ENDLESS,true)) return $this->endlessMap($profile,$game);
        $q=$this->db->prepare('SELECT level,stars,losses FROM mochi_game_levels WHERE profile_id=? AND game=?');
        $q->execute([$profile,$game]);
        $stars=$losses=[];
        $next=1;
        foreach ($q as $row) {
            $level=(int)$row['level'];
            $stars[$level]=(int)$row['stars'];
            $losses[$level]=(int)$row['losses'];
            if ($stars[$level]>0) $next=max($next,$level+1);
        }
        if ($game==='leap') {
            $q=$this->db->prepare('SELECT COUNT(*) FROM mochi_leap_progress WHERE profile_id=?');
            $q->execute([$profile]);
            $next=max($next,1+(int)$q->fetchColumn());
        }
        $positions=(new MochiGameLevels($this->db))->overrides($profile);
        if (isset($positions[$game])) {
            // A parent reset starts a new run. Keep earned stars for friends and undo,
            // but show only the levels completed in this run on the map.
            $next=(int)$positions[$game];
            $stars=array_filter($stars,static fn(int $level): bool=>$level<$next,ARRAY_FILTER_USE_KEY);
            $losses=array_filter($losses,static fn(int $level): bool=>$level<=$next,ARRAY_FILTER_USE_KEY);
        }
        $laps=in_array($game,self::LAPS,true);
        $map=['n'=>$next,'e'=>(object)$stars,'f'=>(object)$losses];
        if ($laps) $map+=['laps'=>true]+$this->friends($profile);
        if ($game==='bouncing-ball') {
            $q=$this->db->prepare("SELECT substr(content_key,8),percent FROM mochi_content_progress WHERE profile_id=? AND content_key LIKE 'height-%'");
            $q->execute([$profile]);
            $map['heights']=(object)$q->fetchAll(PDO::FETCH_KEY_PAIR);
        }
        return $map;
    }

    public function startLevel(array &$state,int $profile,int $level): void
    {
        $game=$state['content'];
        if ($level<1 || $level>$this->map($profile,$game)['n'] || $state['time']['seconds']===0) {
            throw new DomainException('Level unavailable.');
        }
        if (in_array($game,self::ENDLESS,true)) {
            $this->db->prepare('INSERT INTO mochi_endless(profile_id,game,playing) VALUES(?,?,?)
                ON CONFLICT(profile_id,game) DO UPDATE SET playing=excluded.playing,checkpoint=0')
                ->execute([$profile,$game,$level]);
        }
        $this->begin($state,$profile,$game,isset($state['map_level']));
        $state['map_level']=$level;
    }

    public function finishLevel(array &$state,int $profile,int $level,int $stars,int $falls): void
    {
        $game=$state['content'];
        if (in_array($game,self::ENDLESS,true) || ($state['map_level']??null)!==$level || $stars<0 || $stars>3 || $falls<0 || $falls>1000 ||
            ($game==='leap' && $stars===0) || ($game==='cars' && $falls!==0)) {
            throw new DomainException('Invalid result.');
        }
        $this->finish($state,$profile,$stars);
        $this->db->prepare('INSERT INTO mochi_game_levels(profile_id,game,level,stars,losses)
            VALUES(?,?,?,?,?) ON CONFLICT(profile_id,game,level) DO UPDATE SET
            stars=MAX(stars,excluded.stars), losses=CASE WHEN excluded.stars>0 THEN 0 ELSE losses+1 END')
            ->execute([$profile,$game,$level,$stars,(int)($stars===0)]);
        if ($game==='leap') {
            // Keep family reports, administrator skips and earlier saves on the same progression.
            $this->db->prepare('INSERT INTO mochi_leap_progress(profile_id,level,star) VALUES(?,?,1)
                ON CONFLICT(profile_id,level) DO UPDATE SET star=1,skipped=0')->execute([$profile,$level]);
            $q=$this->db->prepare('INSERT INTO mochi_leap_attempts(profile_id,level,result,happened_at) VALUES(?,?,?,?)');
            for ($i=0;$i<$falls;$i++) $q->execute([$profile,$level,'fall',time()]);
            $q->execute([$profile,$level,'win',time()]);
        }
        if ($game==='bouncing-ball') {
            (new MochiTimeService($this->db))->record($profile,'height-'.$level,min(14+$level,$falls));
        }
        if ($stars>0) (new MochiGameLevels($this->db))->advance($profile,$game,$level+1);
        $state['game_map']=$this->map($profile,$game);
    }

    public function stats(int $adult, ?int $profile=null): array
    {
        $family = new MochiFamilyService($this->db);
        if ($profile !== null) {
            $family->child($adult,$profile);
        } elseif ($family->adult($adult)!==1) {
            throw new DomainException('Administrator required.');
        }
        $query=$this->db->prepare('SELECT game, COUNT(*) AS opened, SUM(seconds) AS seconds,
            SUM(completed) AS completed, SUM(repeated) AS repeated, SUM(spoke) AS spoke, SUM(stars) AS stars, SUM(voluntary) AS voluntary
            FROM mochi_rounds '.($profile===null?'':'WHERE profile_id=?').' GROUP BY game');
        $query->execute($profile===null?[]:[$profile]);
        $keys=['dj',...array_keys(self::GAMES),...array_keys((new MochiMissions($this->db))->games())];
        $data=array_fill_keys($keys,array_fill_keys(['opened','seconds','completed','repeated','spoke','stars','voluntary'],0));
        foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $game=$row['game'];
            unset($row['game']);
            if (isset($data[$game])) $data[$game]=array_map('intval',$row);
        }
        uasort($data,fn($a,$b)=>[$b['seconds'],$b['repeated']]<=>[$a['seconds'],$a['repeated']]);
        return $data;
    }

    public function begin(array &$state,int $profile,string $game,bool $repeat): void
    {
        $this->db->prepare('INSERT INTO mochi_rounds(profile_id,game,started,repeated) VALUES(?,?,?,?)')
            ->execute([$profile,$game,time(),(int)$repeat]);
        $state['round_id']=(int)$this->db->lastInsertId();
        $state['round_started']=time();
        $state['voice_used']=false;
        $state['round_finished']=false;
    }

    public function measure(array $state,int $profile,int $seconds): void
    {
        if ($seconds<=0 || !$state['round_id'] || !empty($state['round_finished'])) return;
        $limit=in_array($state['content']??'',['dj',...self::ENDLESS,...self::LAPS],true)?7200:120;
        $this->db->prepare("UPDATE mochi_rounds SET seconds=MIN($limit,seconds+?) WHERE id=? AND profile_id=? AND completed=0")
            ->execute([$seconds,$state['round_id'],$profile]);
    }

    public function finish(array &$state,int $profile,int $stars): void
    {
        $id=$state['round_id']??0;
        if (!$id || !empty($state['round_finished']) || $stars<0 || $stars>300) throw new DomainException('Invalid round.');
        $this->db->prepare('UPDATE mochi_rounds SET completed=1,stars=? WHERE id=? AND profile_id=? AND completed=0')
            ->execute([$stars,$id,$profile]);
        $state['round_finished']=true;
    }

    public function voice(array &$state,int $profile,string $word,bool $spoken): void
    {
        $game=$state['content']??'';
        if ($state['phase']==='ARCADE') {
            if (empty($state['can_listen']) || !empty($state['voice_used']) || !isset(self::GAMES[$game])) {
                throw new DomainException('Voice turn unavailable.');
            }
            $word=self::GAMES[$game][$state['language']==='en'?1:0];
            $state['voice_used']=true;
            if ($spoken) $this->db->prepare('UPDATE mochi_rounds SET spoke=1 WHERE id=? AND profile_id=?')
                ->execute([$state['round_id'],$profile]);
        }
        $this->db->prepare('INSERT INTO mochi_voice_turns(profile_id,activity,word,spoken,happened_at) VALUES(?,?,?,?,?)')
            ->execute([$profile,$game,$word,(int)$spoken,time()]);
    }
}
