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
        'color-balloons'=>['¡Pum!','Pop!'], 'stars'=>['¡Luz!','Light!'],
    ];

    public function __construct(private PDO $db) {}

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
