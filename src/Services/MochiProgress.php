<?php
declare(strict_types=1);

namespace App\Services;

use PDO;
use DomainException;
use DateTimeImmutable;
use DateTimeZone;

final class MochiProgress
{
    public function __construct(private PDO $db) {}

    public function summary(int $owner,int $profile): array
    {
        (new MochiFamilyService($this->db))->child($owner,$profile);
        $now=new DateTimeImmutable('now',new DateTimeZone('America/New_York'));
        $day=$now->format('Y-m-d');
        $start=$now->modify('-6 days')->setTime(0,0);
        $days=[];
        for($i=0;$i<7;$i++) {
            $key=$start->modify("+$i days")->format('Y-m-d');
            $days[$key]=['minutes'=>0,'voice'=>0,'words'=>[],'usage'=>[],'stars'=>0];
        }
        $q=$this->db->prepare('SELECT day,seconds_used,videos,games,studio,draw,stories,music,learning_bonus,refills,extra_seconds,mission_stars FROM mochi_usage_days WHERE profile_id=? AND day>=?');
        $q->execute([$profile,$start->format('Y-m-d')]);
        $today=null;
        foreach ($q as $row) {
            if (!isset($days[$row['day']])) continue;
            $days[$row['day']]['minutes']=round($row['seconds_used']/60,1);
            $days[$row['day']]['usage']=$row;
            $days[$row['day']]['stars']=(int)$row['mission_stars'];
            if ($row['day']===$day) $today=$row;
        }
        $q=$this->db->prepare('SELECT started,stars FROM mochi_rounds WHERE profile_id=? AND started>=?');
        $q->execute([$profile,$start->getTimestamp()]);
        foreach ($q as $round) {
            $key=MochiTimeService::day((int)$round['started']);
            if (isset($days[$key])) $days[$key]['stars']+=(int)$round['stars'];
        }
        $q=$this->db->prepare('SELECT word,spoken,happened_at FROM mochi_voice_turns WHERE profile_id=? ORDER BY happened_at DESC');
        $q->execute([$profile]);
        $practiced=[];$latest=null;
        foreach ($q as $turn) {
            $key=MochiTimeService::day((int)$turn['happened_at']);
            $practiced[$turn['word']]=true;
            if (!isset($days[$key])) continue;
            $days[$key]['words'][$turn['word']]=true;
            $days[$key]['voice']+=(int)$turn['spoken'];
            if ($key===$day) $latest??=$turn['word'];
        }
        $q=$this->db->prepare('SELECT word,result FROM mochi_word_review WHERE profile_id=?');
        $q->execute([$profile]);
        $reviews=$q->fetchAll(PDO::FETCH_KEY_PAIR);
        $q=$this->db->prepare('SELECT * FROM mochi_child_profiles WHERE id=? AND owner_id=?');
        $q->execute([$profile,$owner]);
        $child=$q->fetch(PDO::FETCH_ASSOC);
        $plan=json_decode($child['time_plan'],true);
        $limited=($plan['enabled']??false)===true;
        $limits=$limited?MochiTimeService::limits($plan,$day,(int)($today['refills']??0),(int)($today['extra_seconds']??0)):[];
        $limit=array_sum($limits);
        if ($limited && !empty($plan['maximum'])) $limit=$plan['maximum']*60;
        $remaining=0;
        foreach ($limits as $module=>$seconds) {
            $remaining+=max(0,$seconds-($today[$module]??0));
        }
        if ($limited && !empty($plan['maximum'])) $remaining=max(0,$limit-(int)($today['seconds_used']??0));
        $progress=(new MochiTimeService($this->db))->progress($profile);
        $bank=(new MochiFamilyVideos($this->db))->weekly($profile,$progress);
        $language=$child['language']==='en'?1:0;
        $words=[];$phrase=$bank[0]['phrase'][$language]??'';
        $found=false;
        foreach ($bank as $episode) {
            $labels=$episode['words'][$language];
            if (!$labels || empty($episode['phrase'][$language])) continue;
            if ($episode['id']==='episode-10') {
                $labels[0]=MochiFamilyVideos::familyWord($child['family_word'],$child['language']);
                $episode['phrase'][$language]=ucfirst($labels[0]).($language?', come play':', ven a jugar');
            }
            foreach ($labels as $word) $words[$word]=['review'=>$reviews[$word]??null,'practiced'=>isset($practiced[$word])];
            if (!$found && ($latest!==null ? in_array($latest,$labels,true):($progress[$episode['id']]??0)<100)) {
                $phrase=$episode['phrase'][$language];
                $found=true;
            }
        }
        $q=$this->db->prepare('SELECT word,day,seconds FROM mochi_talk_practice WHERE profile_id=? ORDER BY day DESC');
        $q->execute([$profile]);
        foreach ($q as $turn) {
            $word=$turn['word'];
            $words[$word]=['review'=>$reviews[$word]??null,'practiced'=>true];
            if (!isset($days[$turn['day']])) continue;
            $days[$turn['day']]['words'][$word]=true;
            $days[$turn['day']]['talk'][]=$word;
            $days[$turn['day']]['usage']['talk']=($days[$turn['day']]['usage']['talk']??0)+$turn['seconds'];
            $days[$turn['day']]['voice']++;
        }
        $missions=(new MochiMissions($this->db))->summary($profile,$day);
        return ['missions'=>$missions,'child'=>$child,'days'=>$days,'day'=>$day,'usage'=>$today,'plan'=>$plan,'today'=>$days[$day],'limited'=>$limited,'remaining'=>$limited?$remaining:null,'limit'=>$limit,'words'=>$words,'phrase'=>$phrase];
    }

    public function review(int $owner,int $profile,string $word,int $result): void
    {
        $summary=$this->summary($owner,$profile);
        if (!isset($summary['today']['words'][$word]) || !in_array($result,[0,1,2],true)) throw new DomainException('Invalid review.');
        $this->db->prepare('INSERT INTO mochi_word_review(profile_id,word,result) VALUES(?,?,?)
            ON CONFLICT(profile_id,word) DO UPDATE SET result=excluded.result')->execute([$profile,$word,$result]);
    }

    public function pdf(int $owner,int $profile,string $language='es',bool $diploma=false): never
    {
        $stats=$this->summary($owner,$profile);
        $english=$language==='en';
        $pdf=new \TCPDF();
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(18,18,18);
        $pdf->AddPage();
        $pdf->SetTextColor(27,58,75);
        $path=(new MochiPath($this->db))->progress($profile);
        if ($diploma) {
            if (!$path['finished']) throw new DomainException('Diploma unavailable.');
            $pdf->SetFillColor(251,247,239);
            $pdf->Rect(15,15,180,265,'DF',['width'=>2,'color'=>[246,201,74]]);
            $pdf->SetFillColor(93,187,125);
            $pdf->Circle(105,78,23,0,360,'F');
            $pdf->SetTextColor(255,255,255);
            $pdf->SetFont('dejavusans','B',22);
            $pdf->SetY(70);
            $pdf->MultiCell(0,12,'Mochi',0,'C');
            $pdf->SetTextColor(27,58,75);
            $pdf->SetY(117);
            $pdf->SetFont('dejavusans','B',22);
            $pdf->MultiCell(0,16,$english?'Mochi Diploma':'Diploma de Mochi',0,'C');
            $pdf->SetFont('dejavusans','B',32);
            $pdf->MultiCell(0,20,$stats['child']['display_name'],0,'C');
            $pdf->SetFont('dejavusans','',17);
            $pdf->MultiCell(0,15,$english?'Completed all 10 levels':'Completó los 10 niveles',0,'C');
            for ($i=0;$i<10;$i++) {
                $pdf->SetFillColor(93,187,125);
                $pdf->Circle(42+$i*14,211,5,0,360,'F');
            }
            $pdf->Output('mochi-diploma.pdf','D');
            exit;
        }
        $pdf->SetFont('dejavusans','B',20);
        $pdf->MultiCell(0,12,'Mochi · '.$stats['child']['display_name']);
        $pdf->SetFont('dejavusans','',11);
        $pdf->MultiCell(0,9,($english?'Level ':'Nivel ').$path['level'].($english?' of 10':' de 10').' · '.$path['percent'].'% · '.MochiPath::curriculum()['N'][$path['level']-1]['m'][(int)$english]);
        $pdf->MultiCell(0,9,$stats['day'].' · '.$stats['phrase']);
        $pdf->Ln(4);
        $pdf->SetFillColor(220,235,225);
        $headers=$english?['Date','Minutes','Speaking turns']:['Fecha','Minutos','Turnos de voz'];
        foreach ($headers as $header) $pdf->Cell(55,9,$header,0,0,'L',true);
        $pdf->Ln();
        foreach ($stats['days'] as $date=>$day) {
            foreach ([$date,$day['minutes'],$day['voice']] as $value) $pdf->Cell(55,8,(string)$value);
            $pdf->Ln();
        }
        $pdf->Ln(5);
        $pdf->SetFont('dejavusans','B',13);
        $pdf->Cell(0,12,$english?'Words practiced':'Palabras practicadas',0,1);
        $pdf->SetFont('dejavusans','',11);
        $labels=$english?['Not yet','With help','Independently']:['Todavía no','Con ayuda','La dijo solo'];
        foreach ($stats['days'] as $date=>$values) {
            if (!empty($values['talk'])) $pdf->MultiCell(0,8,$date.' · '.($english?'Talk Time':'Hora de hablar').' · '.implode(', ',$values['talk']));
        }
        foreach ($stats['words'] as $word=>$status) {
            if ($status['practiced']) $pdf->MultiCell(0,8,$word.' · '.($labels[$status['review']]??($english?'To review':'Por confirmar')));
        }
        $file=$english?'mochi-progress.pdf':'mochi-avance.pdf';
        $bytes=$pdf->Output($file,'S');
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="'.$file.'"');
        header('Content-Length: '.strlen($bytes));
        echo $bytes;
        exit;
    }
}
