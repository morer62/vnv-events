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

    public const MODULES=['videos','games','studio','draw'];

    public static function plan(array $input): array
    {
        $enabled=$input['enabled']??false;
        if (!in_array($enabled,[true,false,0,1,'0','1'],true)) throw new DomainException('Invalid daily plan.');
        $plan=['enabled'=>(bool)$enabled];
        foreach (['weekdays','weekend'] as $period) {
            $input[$period]['draw']??=10;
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
        return $plan;
    }

    public static function limits(array $plan,string $day,int $refills): array
    {
        $period=(new DateTimeImmutable($day))->format('N')>=6?'weekend':'weekdays';
        $plan[$period]['draw']??=10;
        $limits=array_map(static fn(int $value): int=>$value*60,$plan[$period]);
        $limits['games']+=300*$refills;
        return $limits;
    }

    /** Account for the last active module once per profile, even with several open screens. */
    public function tick(array $row,bool $touch,?string $module,string $action='',bool $finishVideo=false,bool $racing=false): array
    {
        $now=($this->clock)();
        $profile=(int)$row['profile_id'];
        $session=(int)$row['id'];
        $day=self::day($now);
        $plan=json_decode($row['time_plan'],true,512,JSON_THROW_ON_ERROR);
        // Plans created before the switch stay available, but are opt-in.
        $limited=($plan['enabled']??false)===true;
        $this->db->prepare('INSERT OR IGNORE INTO mochi_usage_days(profile_id,day) VALUES(?,?)')->execute([$profile,$day]);
        $q=$this->db->prepare('SELECT * FROM mochi_usage_days WHERE profile_id=? AND day=?');
        $q->execute([$profile,$day]);
        $d=$q->fetch(PDO::FETCH_ASSOC);
        $limits=self::limits($plan,$day,(int)$d['refills']);
        $mission=$module==='mission';
        $previous=$d['active_module'];
        $charged=0;
        $last=(int)$d['last_tick'];
        $idleAt=(int)$d['last_activity']+120;
        if (isset($limits[$previous]) && $last && $row['status']==='ACTIVE') {
            $left=$limited?max(0,$limits[$previous]-(int)$d[$previous]):PHP_INT_MAX;
            $charged=max(0,min($left,min($now,$idleAt)-$last));
            $d[$previous]+=$charged;
            if ($limited && $previous!=='draw' && ($previous!=='videos' || $finishVideo) && $left>0 && $charged===$left && ($module===$previous || ($mission && $previous==='studio')) && $action!=='home') {
                $d['grace_until']=$last+$left+($previous==='videos'?1800:($previous==='games' && $racing?90:60));
                $d['grace_session']=$session;
                $d['grace_module']=$module;
            }
        }
        if ($mission) {
            $module=!$limited || $limits['games']>$d['games']?'games':($plan['refills']>$d['refills']?null:'studio');
        }
        $ownGrace=(int)$d['grace_session']===$session;
        if (!$limited || $d['grace_until']<=$now || ($ownGrace && ($module!==$d['grace_module'] || $action==='home'))) {
            $d['grace_until']=0;
            $d['grace_session']=$d['grace_module']=null;
        }
        $grace=$ownGrace && $d['grace_until']>$now && ($module!=='videos' || $finishVideo);
        $bedtime=$limited && (int)$d['bedtime_session']===$session && $row['bedtime'] && $module==='stories' && $action!=='home';
        if ((int)$d['bedtime_session']===$session && !$bedtime) $d['bedtime_session']=null;
        if ($limited && ($action==='resume-book' || ($action==='start' && !$d['bedtime_used'])) && $module==='stories' && $row['bedtime']) {
            $bedtime=true;
            $d['bedtime_used']=1;
            $d['bedtime_session']=$session;
        }
        $modules=[];
        foreach ($limits as $key=>$limit) {
            $modules[$key]=['seconds'=>$limited?max(0,$limit-$d[$key]):null,'duration'=>$limited?$limit:null];
        }
        $canSleep=(bool)$row['bedtime'] && !$d['bedtime_used'];
        $modules['stories']=['seconds'=>$limited?(int)($canSleep || $bedtime):null,'duration'=>$limited?1:null];
        $seconds=$limited?($modules[$module]['seconds']??0):null;
        $expired=$limited && $module!==null && !$seconds && !$grace && !$bedtime;
        $active=$action!=='home' && !$expired && isset($limits[$module]) && (!$limited || $seconds>0);
        $idle=$limited && $active && !$touch && $previous===$module && $now>=$idleAt;
        if ($touch || !$last || $previous!==$module) $d['last_activity']=$now;
        if ($active || (int)$d['active_session']===$session || $previous===null) {
            $d['active_module']=$active?$module:null;
            $d['active_session']=$active?$session:null;
        }
        $this->db->prepare('UPDATE mochi_usage_days SET seconds_used=seconds_used+?,videos=?,games=?,studio=?,draw=?,
            last_tick=?,last_activity=?,active_module=?,active_session=?,bedtime_used=?,bedtime_session=?,grace_until=?,grace_session=?,grace_module=?
            WHERE profile_id=? AND day=?')->execute([
            $charged,$d['videos'],$d['games'],$d['studio'],$d['draw'],$now,$d['last_activity'],$d['active_module'],$d['active_session'],
            $d['bedtime_used'],$d['bedtime_session'],$d['grace_until'],$d['grace_session'],$d['grace_module'],$profile,$day
        ]);
        $remainingRefills=$limited?max(0,$plan['refills']-(int)$d['refills']):0;
        return [
            'day'=>$day,'limited'=>$limited,'modules'=>$modules,'charged'=>$charged,'seconds'=>$seconds,
            'duration'=>$limited?($modules[$module]['duration']??1):null,'idle'=>$idle,'grace'=>$grace,'bedtime'=>$bedtime,
            'expired'=>$expired,'refills'=>$remainingRefills,'refillLimit'=>$limited?$plan['refills']:0,
            'finished'=>$limited && !$grace && !$bedtime && !$remainingRefills && !array_sum(array_column($modules,'seconds')),
        ];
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
        if (!preg_match('/^(paint|letters|write|book-(?:[1-9]|1[0-2])|story-[a-f0-9]{16}|episode-(?:[1-9]|10)|custom-[a-f0-9]{16}|family-[a-f0-9]{16}|day-[1-7]|animales(-muestra)?|semana-[1-7]|flight|leap|cars|stars|blocks|bouncing-ball|jumping-car|color-balloons|lane-run)$/D',$key)
            || $percent<0 || $percent>100) throw new DomainException('Invalid activity.');
        $this->db->prepare('INSERT INTO mochi_content_progress(profile_id,content_key,percent,updated_at)
            VALUES(?,?,?,?) ON CONFLICT(profile_id,content_key) DO UPDATE SET
            percent=max(percent,excluded.percent), updated_at=excluded.updated_at')
            ->execute([$profile,$key,$percent,($this->clock)()]);
    }
}
