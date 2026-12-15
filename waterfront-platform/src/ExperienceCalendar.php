<?php
declare(strict_types=1);

/** The VNV weekly calendar pattern, using only Waterfront experience dates. */
final class ExperienceCalendar
{
    public const STATUSES=['published'=>'Published','review'=>'Awaiting review','draft'=>'Draft','cancelled'=>'Cancelled'];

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

    public static function group(array $week, array $events): array
    {
        $zone=new DateTimeZone('America/New_York');
        $days=$week['days'];
        foreach ($events as $event) {
            $key=(new DateTimeImmutable('@'.(int)$event['starts_at']))->setTimezone($zone)->format('Y-m-d');
            if (isset($days[$key])) $days[$key]['events'][]=$event;
        }
        return $days;
    }
}
