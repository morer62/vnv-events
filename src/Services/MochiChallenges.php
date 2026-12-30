<?php
declare(strict_types=1);

namespace App\Services;

use PDO;
use DomainException;

final class MochiChallenges
{
    public const JUMP_MS=160;
    private const DELTAS=['U'=>[0,-1],'D'=>[0,1],'L'=>[-1,0],'R'=>[1,0]];

    public function __construct(private PDO $db) {}

    public static function levels(): array
    {
        static $levels;
        return $levels??=json_decode(file_get_contents(dirname(__DIR__,2).'/content/mochi/niveles.json'),true,512,JSON_THROW_ON_ERROR)['niveles'];
    }

    public function flight(int $profile): array
    {
        $q=$this->db->prepare('SELECT checkpoint,record,points FROM mochi_flight WHERE profile_id=?');
        $q->execute([$profile]);
        $saved=$q->fetch(PDO::FETCH_ASSOC)?:['checkpoint'=>0,'record'=>0,'points'=>0];
        return $saved+['distance'=>$saved['checkpoint'],'score'=>0,'crashed'=>false];
    }

    public function fly(int $profile,array &$state,string $key,int $points): void
    {
        $flight=&$state['flight'];
        if ($key==='flight-retry' && $flight['crashed']) {
            $flight=$this->flight($profile);
            (new MochiActivities($this->db))->begin($state,$profile,'flight',true);
            return;
        }
        if ($flight['crashed']) return;
        if ($key==='flight-crash') {
            $flight['crashed']=true;
            (new MochiActivities($this->db))->finish($state,$profile,min(300,$flight['score']));
            return;
        }
        if ($key==='flight-voice' && $state['settings']['microphone'] && !$state['voice_used']) {
            $state['voice_used']=true;
            $this->db->prepare('UPDATE mochi_rounds SET spoke=1 WHERE profile_id=? AND id=?')
                ->execute([$profile,$state['round_id']]);
            return;
        }
        if ($key!=='flight-pass' || $points<1 || $points>10) throw new DomainException('Invalid flight.');
        $flight['distance']++;
        $flight['score']+=$points;
        $flight['record']=max($flight['record'],$flight['distance']);
        $flight['checkpoint']=max($flight['checkpoint'],intdiv($flight['distance'],20)*20);
        $this->db->prepare('INSERT INTO mochi_flight(profile_id,checkpoint,record,points) VALUES(?,?,?,?)
            ON CONFLICT(profile_id) DO UPDATE SET checkpoint=MAX(checkpoint,excluded.checkpoint),
            record=MAX(record,excluded.record),points=MAX(points,excluded.points)')
            ->execute([$profile,$flight['checkpoint'],$flight['record'],$flight['score']]);
    }

    public function parent(int $owner,int $profile): array
    {
        (new MochiFamilyService($this->db))->child($owner,$profile);
        $progress=$this->progress($profile);
        $q=$this->db->prepare("SELECT level,COUNT(*) AS falls FROM mochi_leap_attempts
            WHERE profile_id=? AND result='fall' GROUP BY level ORDER BY falls DESC,level DESC LIMIT 1");
        $q->execute([$profile]);
        return $progress+['hardest'=>$q->fetch(PDO::FETCH_ASSOC),'flight'=>$this->flight($profile)];
    }

    public function skip(int $owner,int $profile,int $level): void
    {
        (new MochiFamilyService($this->db))->child($owner,$profile);
        $q=$this->db->prepare('INSERT OR IGNORE INTO mochi_leap_progress(profile_id,level,skipped)
            SELECT ?,?,1 WHERE CAST(? AS INTEGER)=1+(SELECT COUNT(*) FROM mochi_leap_progress WHERE profile_id=?)');
        $q->execute([$profile,$level,$level,$profile]);
        if (!$q->rowCount()) throw new DomainException('The level has changed.');
    }

    public function aggregate(int $owner): array
    {
        if ((new MochiFamilyService($this->db))->adult($owner)!==1) throw new DomainException('Administrator required.');
        $q=$this->db->query("SELECT level,COUNT(*) AS attempts,SUM(result='fall') AS falls,SUM(result='win') AS wins,
            SUM(retried) AS retries FROM mochi_leap_attempts GROUP BY level ORDER BY level");
        $rows=$q->fetchAll(PDO::FETCH_ASSOC);
        $open=[];
        foreach ($this->db->query('SELECT COUNT(*)+1 AS level FROM mochi_leap_progress GROUP BY profile_id') as $row) {
            $open[$row['level']]=($open[$row['level']]??0)+1;
        }
        foreach ($rows as &$row) $row['current']=$open[$row['level']]??0;
        return $rows;
    }

    public function progress(int $profile): array
    {
        $q=$this->db->prepare('SELECT level,star,best_ms,skipped FROM mochi_leap_progress WHERE profile_id=? ORDER BY level');
        $q->execute([$profile]);
        $won=$q->fetchAll(PDO::FETCH_ASSOC);
        return ['level'=>count($won)+1,'stars'=>array_sum(array_column($won,'star')),'won'=>$won];
    }

    public function board(int $profile,int $level): array
    {
        if ($level<=60) return self::levels()[$level-1];
        // An infinite pond has its own repeatable layout per child and level.
        $seed=hash('sha256',$profile.':'.$level,true);
        $width=5+ord($seed[0])%6;
        $height=4+ord($seed[1])%5;
        $row=str_repeat('H',$width);
        $grid=array_fill(0,$height,$row);
        $grid[0][0]='S';
        $grid[$height-1][$height%2?$width-1:0]='F';
        $path='';
        for ($y=0;$y<$height;$y++) {
            if ($y) $path.='D';
            $path.=str_repeat($y%2?'L':'R',$width-1);
            for ($i=0;$i<$width;$i++) {
                $x=$y%2?$width-$i-1:$i;
                if ($grid[$y][$x]!=='H') continue;
                $time=($y*$width+$i-1)*self::JUMP_MS;
                $tile=ord($seed[($y*$width+$i)%32])%13;
                if ($tile===0) $grid[$y][$x]='P';
                if ($tile===1 && $time%4000<2100) $grid[$y][$x]='T';
                if ($tile===2 && $time<4000) $grid[$y][$x]='I';
            }
        }
        if (ord($seed[2])%2) {
            $grid=array_map('strrev',$grid);
            $path=strtr($path,'LR','RL');
        }
        if (ord($seed[3])%2) {
            $grid=array_reverse($grid);
            $path=strtr($path,'UD','DU');
        }
        $board=['nivel'=>$level,'tablero'=>$grid,'solucion'=>$path,'hielo_seg'=>5.5,'estrella_seg'=>ceil(strlen($path)*.46)];
        $this->validate($board,self::route($board),false);
        return $board;
    }

    public static function route(array $board): array
    {
        $grid=$board['tablero'];
        foreach ($grid as $y=>$row) {
            $x=strpos($row,'S');
            if ($x!==false) break;
        }
        $tiles=[];
        foreach (str_split($board['solucion']) as $direction) {
            [$dx,$dy]=self::DELTAS[$direction];
            $x+=$dx;
            $y+=$dy;
            $tiles[]=$grid[$y][$x];
        }
        $moves=[];
        $time=0;
        foreach ($tiles as $i=>$tile) {
            if ($tile==='T' && ($tiles[$i-1]??null)!=='T') {
                $j=$i;
                while (($tiles[$j]??null)==='T') $j++;
                if ($time%4000+($j-$i)*self::JUMP_MS>=2600) $time+=4000-$time%4000;
            }
            $moves[]=[$board['solucion'][$i],$time];
            $time+=self::JUMP_MS;
        }
        return $moves;
    }

    public function validate(array $board,array $moves,bool $easy): int
    {
        $grid=$board['tablero'];
        $leaves=substr_count(implode('',$grid),'H');
        foreach ($grid as $y=>$row) {
            $x=strpos($row,'S');
            if ($x!==false) break;
        }
        $last=-self::JUMP_MS;
        $previous=null;
        $current='S';
        if (!$moves || count($moves)>450) throw new DomainException('Invalid path.');
        foreach ($moves as $index=>$move) {
            if (!is_array($move) || !array_is_list($move) || count($move)!==2 || !is_string($move[0])
                || !isset(self::DELTAS[$move[0]]) || !is_int($move[1]) || $move[1]<0 || $move[1]>7200000
                || $move[1]<$last+self::JUMP_MS || (!$index && $move[1]!==0)) throw new DomainException('Invalid jump.');
            [$dx,$dy]=self::DELTAS[$move[0]];
            $time=$move[1];
            $nx=$x+$dx;
            $ny=$y+$dy;
            $target=$grid[$ny][$nx]??'.';
            if ($easy && $previous===[$nx,$ny]) $target='H';
            if (!in_array($target,['H','P','I','T','F'],true) || ($target==='F' && ($leaves || $index!==count($moves)-1))
                || (($current==='T'||$target==='T') && ($time%4000>=2600 || ($current==='T' && intdiv($last,4000)!==intdiv($time,4000))))
                || (!$easy && ($current==='I'||$target==='I') && $time>=$board['hielo_seg']*1000)) {
                throw new DomainException('Invalid landing.');
            }
            if ($current==='H') $grid[$y][$x]='.';
            $previous=$current==='H'?[$x,$y]:null;
            if ($target==='H' && $grid[$ny][$nx]==='H') $leaves--;
            $x=$nx;
            $y=$ny;
            $last=$time;
            $current=$target;
        }
        if ($leaves || $current!=='F') throw new DomainException('Unfinished path.');
        return $last;
    }

    public function open(int $profile,int $level=0): array
    {
        $progress=$this->progress($profile);
        $level=$level?:$progress['level'];
        if ($level<1 || $level>$progress['level']) throw new DomainException('Locked level.');
        $q=$this->db->prepare("SELECT COUNT(*) FROM mochi_leap_attempts WHERE profile_id=? AND level=? AND result='fall'");
        $q->execute([$profile,$level]);
        $falls=(int)$q->fetchColumn();
        $q=$this->db->prepare('SELECT 1 FROM mochi_leap_help WHERE profile_id=? AND level=?');
        $q->execute([$profile,$level]);
        return ['board'=>$this->board($profile,$level),'falls'=>$falls,'help'=>(bool)$q->fetchColumn()]+$progress;
    }

    public function attempt(int $profile,array &$state,string $key,string $sequence): void
    {
        $game=&$state['challenge'];
        $level=$game['board']['nivel'];
        if ($key==='leap-help') {
            if (!$state['settings']['microphone'] || $game['falls']<5) throw new DomainException('Voice unavailable.');
            $this->db->prepare('INSERT OR IGNORE INTO mochi_leap_help(profile_id,level) VALUES(?,?)')->execute([$profile,$level]);
            $game['help']=true;
            return;
        }
        if ($key==='leap-retry') {
            $this->db->prepare("UPDATE mochi_leap_attempts SET retried=1 WHERE id=(SELECT MAX(id) FROM mochi_leap_attempts
                WHERE profile_id=? AND level=? AND result='fall') AND happened_at>=?")->execute([$profile,$level,time()-2]);
            return;
        }
        $won=$key==='leap-win';
        $easy=$state['settings']['mode']==='easy';
        if ($won) {
            $moves=json_decode($sequence,true);
            if (!is_array($moves) || !array_is_list($moves)) throw new DomainException('Invalid path.');
            $ms=$this->validate($game['board'],$moves,$easy);
            $star=(int)(!$easy && $ms<=$game['board']['estrella_seg']*1000);
            $this->db->prepare('INSERT INTO mochi_leap_progress(profile_id,level,best_ms,star) VALUES(?,?,?,?)
                ON CONFLICT(profile_id,level) DO UPDATE SET best_ms=MIN(COALESCE(best_ms,excluded.best_ms),excluded.best_ms),
                star=MAX(star,excluded.star),skipped=0')->execute([$profile,$level,$easy?null:$ms,$star]);
            $game=$this->open($profile,min($level+1,$this->progress($profile)['level']));
            $state['awards']['leap']=$game['stars'];
            $state['rounds']++;
            $this->db->prepare('UPDATE mochi_rounds SET completed=1,stars=MAX(stars,?) WHERE profile_id=? AND id=?')
                ->execute([$star,$profile,$state['round_id']]);
        } else {
            $game['falls']++;
        }
        $this->db->prepare('INSERT INTO mochi_leap_attempts(profile_id,level,result,happened_at) VALUES(?,?,?,?)')
            ->execute([$profile,$level,$won?'win':'fall',time()]);
    }
}
