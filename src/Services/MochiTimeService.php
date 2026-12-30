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

    public function gift(int $owner, int $profile): void
    {
        (new MochiFamilyService($this->db))->child($owner,$profile);
        $day=self::day(($this->clock)());
        $q=$this->db->prepare('INSERT INTO mochi_usage_days (profile_id,day,bonus) VALUES(?,?,300)
            ON CONFLICT(profile_id,day) DO UPDATE SET bonus=300, bonus_slot=slot, grace_until=0 WHERE bonus=0');
        $q->execute([$profile,$day]);
        if (!$q->rowCount()) throw new DomainException('Bonus already used.');
    }

    public function tick(array $row, bool $touch, bool $playing, string $action=''): array
    {
        $now=($this->clock)();
        $profile=(int)$row['profile_id'];
        $session=(int)$row['id'];
        $day=self::day($now);
        $this->db->prepare('INSERT OR IGNORE INTO mochi_usage_days(profile_id,day) VALUES(?,?)')->execute([$profile,$day]);
        $q=$this->db->prepare('SELECT * FROM mochi_usage_days WHERE profile_id=? AND day=?');
        $q->execute([$profile,$day]);
        $d=$q->fetch(PDO::FETCH_ASSOC);
        $limit=(int)$row['session_minutes']*60+($d['bonus_slot']===$d['slot']?(int)$d['bonus']:0);
        $before=max(0,$limit-(int)$d['spent']);
        $charged=0;
        $last=(int)$d['last_tick'];
        $idleAt=(int)$d['last_activity']+120;
        $bedtime=(int)$d['bedtime_session']===$session;
        if ($last && !$bedtime && $before>0 && $row['status']==='ACTIVE') {
            $until=min($now,$idleAt);
            $charged=max(0,min($before,$until-$last));
            $d['spent']+=$charged;
        }
        $remaining=max(0,$limit-(int)$d['spent']);
        if ($before>0 && !$remaining) {
            $d['grace_until']=$playing ? min($now,$last+$before)+60 : 1;
            $d['grace_session']=$playing?$session:null;
        }
        $ownGrace=(int)$d['grace_session']===$session;
        if ($d['grace_until'] && ($now>=$d['grace_until'] || ($ownGrace && (!$playing || $action==='home')))) {
            $d['grace_until']=1;
        }
        $grace=$ownGrace && $d['grace_until']>$now;
        $exhausted=$remaining===0 && !$grace;
        $ready=$exhausted && $d['grace_until']<=$now;
        $more=(int)$d['slot']<(int)$row['sessions_per_day'];
        if ($action==='next-session' && $ready && $more && !$bedtime) {
            $d['slot']++;
            $d['spent']=0;
            $d['grace_until']=0;
            $d['warnings']=0;
            $remaining=$limit=(int)$row['session_minutes']*60;
            $exhausted=false;
            $ready=false;
            $more=$d['slot']<(int)$row['sessions_per_day'];
        }
        if ($action==='bedtime' && $ready && !$more && $row['bedtime'] && !$d['bedtime_used']) {
            $d['bedtime_used']=1;
            $d['bedtime_session']=$session;
            $bedtime=true;
        }
        if ($bedtime && ($action==='home' || $action==='finish-bedtime' || !$row['bedtime'])) {
            $d['bedtime_session']=null;
            $bedtime=false;
        }
        $warning=0;
        if (!$bedtime && !$exhausted && $remaining>0) {
            foreach ([300=>1,60=>2] as $seconds=>$flag) {
                if ($before>$seconds && $remaining<=$seconds && !($d['warnings'] & $flag)) {
                    $d['warnings']|=$flag;
                    $warning=$seconds;
                }
            }
        }
        $idle=$last && $now>=$idleAt && !$touch;
        if (!$last || $touch) $d['last_activity']=$now;
        $d['last_tick']=$now;
        $this->db->prepare('UPDATE mochi_usage_days SET seconds_used=seconds_used+?,slot=?,spent=?,last_tick=?,last_activity=?,bedtime_used=?,
            bedtime_session=?,grace_until=?,grace_session=?,warnings=? WHERE profile_id=? AND day=?')->execute([
            $charged,$d['slot'],$d['spent'],$d['last_tick'],$d['last_activity'],$d['bedtime_used'],$d['bedtime_session'],
            $d['grace_until'],$d['grace_session'],$d['warnings'],$profile,$day
        ]);
        return [
            'charged'=>$charged,'day'=>$day,'slot'=>(int)$d['slot'],'seconds'=>$remaining,'duration'=>$limit,
            'grace'=>$grace,'idle'=>(bool)$idle,'warning'=>$warning,'bedtime'=>$bedtime,
            'canSleep'=>$ready && !$more && !$d['bedtime_used'] && (bool)$row['bedtime'],
            'canContinue'=>$ready && $more,'canGift'=>!$d['bonus'],
            'finished'=>$exhausted && !$bedtime,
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

    public function record(int $profile,string $key,int $percent): void
    {
        if (!preg_match('/^(paint|letters|write|book-(?:[1-9]|10)|story-[a-f0-9]{16}|episode-(?:[1-9]|10)|custom-[a-f0-9]{16}|day-[1-7]|animales(-muestra)?|semana-[1-7]|flight|cars|stars|blocks|bouncing-ball|jumping-car|color-balloons|lane-run)$/D',$key)
            || $percent<0 || $percent>100) throw new DomainException('Invalid activity.');
        $this->db->prepare('INSERT INTO mochi_content_progress(profile_id,content_key,percent,updated_at)
            VALUES(?,?,?,?) ON CONFLICT(profile_id,content_key) DO UPDATE SET
            percent=max(percent,excluded.percent), updated_at=excluded.updated_at')
            ->execute([$profile,$key,$percent,($this->clock)()]);
    }
}
