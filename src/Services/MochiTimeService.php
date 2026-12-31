<?php
declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use PDO;

/** One daily clock per profile, shared across every device. Writes run inside the caller's transaction. */
final class MochiTimeService
{
    private \Closure $clock;

    public function __construct(private PDO $db, ?\Closure $clock=null)
    {
        $this->clock=$clock ?? static fn(): int => time();
    }

    public static function day(int $now): string
    {
        return (new DateTimeImmutable('@'.$now))->setTimezone(new DateTimeZone('America/New_York'))->format('Y-m-d');
    }

    public const MODULES=['videos','games','stories','studio','draw'];
    public const MINUTES=[0,10,15,20,30,45,60];

    public static function plan(array $input): array
    {
        $enabled=$input['enabled']??false;
        if (!in_array($enabled,[true,false,0,1,'0','1'],true)) throw new DomainException('Invalid daily plan.');
        $plan=['enabled'=>(bool)$enabled];
        foreach (['weekdays','weekend'] as $period) {
            $input[$period]['draw']??=10;
            $input[$period]['stories']??=0;
            foreach (self::MODULES as $module) {
                $minutes=filter_var($input[$period][$module]??null,FILTER_VALIDATE_INT);
                if ($minutes===false || $minutes<0 || $minutes>120 || $minutes%5!==0) {
                    throw new DomainException('Invalid daily plan.');
                }
                $plan[$period][$module]=$minutes;
            }
        }
        $refills=filter_var($input['refills']??null,FILTER_VALIDATE_INT);
        if ($refills===false || $refills<0 || $refills>6) throw new DomainException('Invalid refill limit.');
        $plan['refills']=$refills;
        foreach (['maximum'=>[0,30,45,60,90,120], 'break'=>[0,15,20,30], 'earn'=>[0,1], 'both'=>[0,1]] as $key=>$values) {
            if (!isset($input[$key])) continue;
            $value=filter_var($input[$key],FILTER_VALIDATE_INT);
            if (!in_array($value,$values,true)) throw new DomainException('Invalid daily plan.');
            $plan[$key]=$value;
        }
        return $plan;
    }

    public static function limits(array $plan,string $day,int $refills,int $extra=0): array
    {
        $period=(new DateTimeImmutable($day))->format('N')>=6?'weekend':'weekdays';
        $limits=[];
        foreach (self::MODULES as $key) {
            $minutes=$plan[$period][$key]??($key==='draw'?10:0);
            $limits[$key]=$minutes>0?$minutes*60+$extra+($key==='games'?300*$refills:0):0;
        }
        return $limits;
    }

    /** Account for the last active module once per profile, even with several open screens. */
    public function tick(array $row,bool $touch,?string $module,string $action='',bool $inActivity=false): array
    {
        $now=($this->clock)();
        $profile=(int)$row['profile_id'];
        $session=(int)$row['id'];
        $day=self::day($now);
        $plan=json_decode($row['time_plan'],true,512,JSON_THROW_ON_ERROR);
        $limited=($plan['enabled']??false)===true;
        $this->db->prepare('INSERT OR IGNORE INTO mochi_usage_days(profile_id,day) VALUES(?,?)')->execute([$profile,$day]);
        $q=$this->db->prepare('SELECT * FROM mochi_usage_days WHERE profile_id=? AND day=?');
        $q->execute([$profile,$day]);
        $d=$q->fetch(PDO::FETCH_ASSOC);
        $limits=self::limits($plan,$day,(int)$d['refills']+(int)$d['learning_bonus'],(int)$d['extra_seconds']);
        $limits['music']=$limits['studio'];
        $previous=$d['active_module'];
        $charged=0;
        $last=(int)$d['last_tick'];
        if (isset($limits[$previous]) && $last && $row['status']==='ACTIVE') {
            $charged=max(0,min($now,(int)$d['last_activity']+120)-$last);
            $d[$previous]+=$charged;
        }

        $total=(int)$d['seconds_used']+$charged;
        $maximum=(int)($plan['maximum']??0);
        $remaining=$limited && $maximum ? max(0,$maximum*60-$total) : null;
        $modules=[];
        foreach ($limits as $key=>$limit) {
            $hasLimit=$limited && $limit>0;
            $used=$key==='studio'||$key==='music' ? $d['studio']+$d['music'] : $d[$key];
            $available=$hasLimit?max(0,$limit-$used):null;
            if ($remaining!==null) $available=min($available??$remaining,$remaining);
            $modules[$key]=[
                'seconds'=>$available,
                'duration'=>$hasLimit?$limit:($remaining!==null?$maximum*60:null),
            ];
        }
        $refills=$limited?max(0,$plan['refills']-(int)$d['refills']):0;
        $mission=$module==='mission';
        if ($mission) $module='games';
        $seconds=$modules[$module]['seconds']??null;
        $interval=$limited?(int)($plan['break']??0)*60:0;
        $due=$interval && $total>=$interval+(int)$d['next_break'];
        if ($action==='break-done') {
            $d['next_break']=$total;
            $due=false;
        }
        $exhausted=$seconds===0 && !$mission;
        // A live activity can finish even if a parent enables limits while it is running.
        $grace=$exhausted && $inActivity && $action!=='start' && $action!=='home';
        $expired=$exhausted && !$grace && $action==='start';
        $active=$action!=='home' && $action!=='break-done' && isset($limits[$module]) && !$exhausted;
        if ($touch || !$last || $previous!==$module) $d['last_activity']=$now;
        if ($active || (int)$d['active_session']===$session || $previous===null) {
            $d['active_module']=$active?$module:null;
            $d['active_session']=$active?$session:null;
        }
        $this->db->prepare('UPDATE mochi_usage_days SET seconds_used=seconds_used+?,videos=?,games=?,studio=?,draw=?,stories=?,music=?,next_break=?,
            last_tick=?,last_activity=?,active_module=?,active_session=? WHERE profile_id=? AND day=?')->execute([
            $charged,$d['videos'],$d['games'],$d['studio'],$d['draw'],$d['stories'],$d['music'],$d['next_break'],$now,$d['last_activity'],$d['active_module'],$d['active_session'],$profile,$day
        ]);
        return [
            'day'=>$day,'limited'=>$limited,'break_due'=>$due,'modules'=>$modules,'charged'=>$charged,'seconds'=>$seconds,
            'duration'=>$modules[$module]['duration']??null,'idle'=>false,'grace'=>$grace,'bedtime'=>false,
            'expired'=>$expired,'refills'=>$refills,'refillLimit'=>$limited?$plan['refills']:0,
            'finished'=>false,'extraMinutes'=>(int)$d['extra_seconds']/60,
        ];
    }

    public function awardLearning(int $profile,string $day): void
    {
        $q=$this->db->prepare('SELECT time_plan FROM mochi_child_profiles WHERE id=?');
        $q->execute([$profile]);
        $plan=json_decode($q->fetchColumn(),true);
        if (empty($plan['enabled']) || empty($plan['earn'])) return;
        $this->db->prepare('UPDATE mochi_usage_days SET learning_bonus=learning_bonus+1 WHERE profile_id=? AND day=?')
            ->execute([$profile,$day]);
    }

    public function progress(int $profile): array
    {
        $q=$this->db->prepare('SELECT content_key,percent FROM mochi_content_progress WHERE profile_id=?');
        $q->execute([$profile]);
        $progress=$q->fetchAll(PDO::FETCH_KEY_PAIR);
        $q=$this->db->prepare("SELECT e.pressed FROM mochi_play_events e JOIN mochi_play_sessions s ON s.id=e.session_id
            WHERE s.profile_id=? AND e.event_type='lesson_complete'");
        $q->execute([$profile]);
        foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $key) $progress[$key]=100;
        return $progress;
    }

    public function bookmark(int $profile,string $book,int $scene): void
    {
        $key='bookmark-'.$book;
        if (!$scene) {
            $this->db->prepare('DELETE FROM mochi_content_progress WHERE profile_id=? AND content_key=?')->execute([$profile,$key]);
            return;
        }
        $this->db->prepare('INSERT INTO mochi_content_progress(profile_id,content_key,percent,updated_at)
            VALUES(?,?,?,?) ON CONFLICT(profile_id,content_key) DO UPDATE SET
            percent=excluded.percent,updated_at=excluded.updated_at')->execute([$profile,$key,$scene,($this->clock)()]);
    }

    public function record(int $profile,string $key,int $percent): void
    {
        if (!preg_match('/^(height-[1-9][0-9]{0,8}|paint|letters|write|book-(?:[1-9]|1[0-9]|2[0-2])|story-[a-f0-9]{16}|mochi-speech-(?:0[1-9]|1[0-2])-[01]|episode-(?:[1-9]|10)|custom-[a-f0-9]{16}|family-[a-f0-9]{16}|day-[1-7]|animales(-muestra)?|semana-[1-7]|flight|leap|cars|stars|blocks|bouncing-ball|jumping-car|color-balloons|lane-run)$/D',$key)
            || $percent<0 || $percent>100) throw new DomainException('Invalid activity.');
        $this->db->prepare('INSERT INTO mochi_content_progress(profile_id,content_key,percent,updated_at)
            VALUES(?,?,?,?) ON CONFLICT(profile_id,content_key) DO UPDATE SET
            percent=max(percent,excluded.percent), updated_at=excluded.updated_at')
            ->execute([$profile,$key,$percent,($this->clock)()]);
    }
}
