<?php
declare(strict_types=1);

namespace App\Services;

use DomainException;
use PDO;

final class MochiActivities
{
    public const GAMES = [
        'leap'=>['¡Ayuda!','Help!'],
        'cars'=>['¡Vamos!','Go!'], 'blocks'=>['¡Más!','More!'],
        'flight'=>['¡Arriba!','Up!'], 'bouncing-ball'=>['¡Salta!','Jump!'],
        'color-balloons'=>['¡Pum!','Pop!'], 'stars'=>['¡Fuego!','Fire!'],
    ];

    public function __construct(private PDO $db) {}

    public const LEVELS = [
        'cars'=>20,'leap'=>60,'flight'=>20,'blocks'=>20,
        'bouncing-ball'=>20,'color-balloons'=>20,'stars'=>20,
    ];

    public function progress(int $profile): array
    {
        $q=$this->db->prepare('SELECT game,COUNT(*) AS completed,SUM(stars) AS stars
            FROM mochi_game_levels WHERE profile_id=? AND stars>0 GROUP BY game');
        $q->execute([$profile]);
        $result=[];
        foreach ($q as $row) {
            $game=$row['game'];
            if (!isset(self::LEVELS[$game])) continue;
            $total=self::LEVELS[$game];
            $completed=min($total,(int)$row['completed']);
            $result[$game]=['percent'=>(int)floor(100*$completed/$total),'stars'=>(int)$row['stars'],'levels'=>$completed,'total'=>$total];
        }
        return $result;
    }

    public function map(int $profile,string $game): array
    {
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
        $map=['n'=>min(self::LEVELS[$game],$next),'e'=>(object)$stars,'f'=>(object)$losses];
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
        $this->begin($state,$profile,$game,isset($state['map_level']));
        $state['map_level']=$level;
    }

    public function finishLevel(array &$state,int $profile,int $level,int $stars,int $falls): void
    {
        $game=$state['content'];
        if (($state['map_level']??null)!==$level || $stars<0 || $stars>3 || $falls<0 || $falls>1000 ||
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
        $limit=in_array($state['content']??'',['dj','leap','flight'],true)?7200:120;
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
