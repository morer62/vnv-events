<?php
declare(strict_types=1);

/** The VNV weekly calendar pattern, using only Waterfront experience dates. */
final class ExperienceCalendar
{
    public const STATUSES=['published'=>'Published','proposals'=>'All sponsor proposals','review'=>'Awaiting review','draft'=>'Draft','cancelled'=>'Cancelled'];

    public static function localTime(int|string $timestamp): DateTimeImmutable
    {
        return (new DateTimeImmutable('@'.$timestamp))->setTimezone(new DateTimeZone('America/New_York'));
    }

    public static function localDate(int|string $timestamp): string
    {
        return self::localTime($timestamp)->format('M j, Y · g:i A');
    }

    public static function durationLabel(int $minutes): string
    {
        $hours=intdiv($minutes,60);
        $rest=$minutes%60;
        return trim(($hours ? $hours.($hours===1?' hour':' hours') : '').($rest ? ' '.$rest.' min' : ''));
    }

    public static function week(string $requested, ?DateTimeImmutable $now=null): array
    {
        $zone=new DateTimeZone('America/New_York');
        $today=($now ?? new DateTimeImmutable('now',$zone))->setTimezone($zone);
        $date=preg_match('/\A20\d{2}-\d{2}-\d{2}\z/D',$requested)
            ? DateTimeImmutable::createFromFormat('!Y-m-d',$requested,$zone) : false;
        if (!$date || $date->format('Y-m-d')!==$requested) $date=$today;
        $start=$date->modify('monday this week')->setTime(0,0);
        $end=$start->modify('+7 days');
        $days=[];
        for ($day=$start; $day<$end; $day=$day->modify('+1 day')) {
            $key=$day->format('Y-m-d');
            $days[$key]=['date'=>$key,'label'=>$day->format('D, M j'),'today'=>$key===$today->format('Y-m-d'),'events'=>[]];
        }
        return ['date'=>$start->format('Y-m-d'),'today'=>$today->format('Y-m-d'),
            'previous'=>$start->modify('-7 days')->format('Y-m-d'),'next'=>$end->format('Y-m-d'),
            'first'=>$start->getTimestamp(),'until'=>$end->getTimestamp(),'days'=>$days,
            'label'=>$start->format('M j').' – '.$end->modify('-1 day')->format('M j, Y')];
    }

    /** Day-based arithmetic in Eastern time avoids off-by-one weeks across DST switches. */
    public static function offsetFor(int $timestamp, ?DateTimeImmutable $now=null): int
    {
        $zone=new DateTimeZone('America/New_York');
        $today=($now ?? new DateTimeImmutable('now',$zone))->setTimezone($zone)->modify('monday this week')->setTime(0,0);
        $eventWeek=$today->setTimestamp($timestamp)->modify('monday this week')->setTime(0,0);
        return intdiv((int)$today->diff($eventWeek)->format('%r%a'),7);
    }

    /** A member may have both a private note and an organizer reservation. The reservation takes precedence. */
    public static function upcomingPlans(array $home, int $now): array
    {
        $plans=array_column(array_filter($home['reservations'],static fn(array $r): bool =>
            (int)$r['ends_at']>$now && $r['experience_status']==='published' && $r['status']!=='cancelled'),null,'experience_id');
        foreach ($home['experiences'] as $item) {
            $ticket=$item['method']==='organizer' && in_array($item['id'],$home['external_tickets'],true);
            if ((int)$item['ends_at']>$now && ($ticket || in_array($item['id'],$home['calendar_plans']??[],true))) {
                $plans[$item['id']] ??= ['experience_id'=>$item['id'],'experience_status'=>'published','status'=>'personal','checked_in_at'=>null]+$item;
            }
        }
        usort($plans,static fn($a,$b)=>[(int)$a['starts_at'],$a['experience_id']]<=>[(int)$b['starts_at'],$b['experience_id']]);
        return $plans;
    }

    public static function group(array $week, array $events): array
    {
        $days=$week['days'];
        foreach ($events as $event) {
            $key=self::localTime($event['starts_at'])->format('Y-m-d');
            if (isset($days[$key])) $days[$key]['events'][]=$event;
        }
        return $days;
    }
}
