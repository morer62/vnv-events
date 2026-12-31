<?php
declare(strict_types=1);

namespace App\Services;

use DomainException;
use PDO;

final class MochiTalk
{
    public function __construct(private PDO $db) {}

    private function query(string $sql,array $params): \PDOStatement
    {
        $q=$this->db->prepare($sql);
        $q->execute($params);
        return $q;
    }

    private function settings(int $profile): array
    {
        $q=$this->query('SELECT * FROM mochi_talk_settings WHERE profile_id=?',[$profile]);
        $row=$q->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            $this->query('INSERT OR IGNORE INTO mochi_talk_settings(profile_id,scope) VALUES(?,?)',[$profile,bin2hex(random_bytes(24))]);
            $row=$this->query('SELECT * FROM mochi_talk_settings WHERE profile_id=?',[$profile])->fetch(PDO::FETCH_ASSOC);
        }
        $row['home_words']=json_decode($row['home_words'],true,12,JSON_THROW_ON_ERROR);
        return $row;
    }

    public function save(int $owner,int $profile,array $input): void
    {
        (new MochiFamilyService($this->db))->child($owner,$profile);
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $settings=$this->settings($profile);
            if (isset($input['word'])) {
                $word=trim((string)$input['word']);
                if ($word==='' || mb_strlen($word)>40 || (!isset($input['result']) && !preg_match('/^[\p{L}\p{M}][\p{L}\p{M} \x{2019}\x{0027}-]{0,23}$/uD',$word))) throw new DomainException('Invalid word.');
                $word=mb_strtolower($word);
                if (isset($input['result'])) {
                    $result=(int)$input['result'];
                    if (!in_array($result,[0,1,2],true)) throw new DomainException('Invalid review.');
                    $this->query('INSERT INTO mochi_word_review(profile_id,word,result) VALUES(?,?,?) ON CONFLICT(profile_id,word) DO UPDATE SET result=excluded.result',[$profile,$word,$result]);
                } else {
                    $words=array_values(array_unique([...$settings['home_words'],$word]));
                    $this->query('UPDATE mochi_talk_settings SET home_words=? WHERE profile_id=?',[json_encode($words,JSON_THROW_ON_ERROR),$profile]);
                }
            } else {
                $limit=(int)($input['limit']??$settings['words_per_day']);
                if (!in_array($limit,[3,5,10,20],true)) throw new DomainException('Invalid goal.');
                $first=(int)($input['first']??$settings['first']);
                $recording=(int)($input['recording']??$settings['recording']);
                $this->query('UPDATE mochi_talk_settings SET words_per_day=?,first=?,recording=? WHERE profile_id=?',[$limit,(int)($first===1),(int)($recording===1),$profile]);
            }
            $this->db->exec('COMMIT');
        } catch (\Throwable $e) {
            $this->db->exec('ROLLBACK');
            throw $e;
        }
    }

    public function today(int $profile,string $language,array $episodes,array $familyVideos=[],bool $full=false): array
    {
        $settings=$this->settings($profile);
        $day=MochiTimeService::day(time());
        $lang=(int)($language==='en');
        $pool=[];
        $art=[];
        $audio=[];
        foreach ($settings['home_words'] as $word) $pool[$word]=0;
        foreach ([...array_slice($episodes,-5),...$familyVideos] as $episode) {
            foreach ($episode['words'][$lang]??[] as $i=>$label) {
                $word=mb_strtolower(trim($label));
                if ($word==='') continue;
                $pool[$word]??=1;
                $art[$word]=$episode['art'][$i]??'';
                if (isset($episode['audio'][$i])) $audio[$word]=$episode['audio'][$i];
            }
        }
        foreach (MochiPrograms::episodes() as $episode) {
            foreach ($episode['words'][$lang] as $i=>$label) {
                $word=mb_strtolower($label);
                $pool[$word]??=2;
                $art[$word]??=$episode['art'][$i]??'';
                if (isset($episode['audio'][$i])) $audio[$word]??=$episode['audio'][$i];
            }
        }
        foreach ($audio as $word=>$clip) {
            if (!preg_match('/^word-\d+-\d+$/D',$clip)) unset($audio[$word]);
        }
        $reviews=$this->query('SELECT word,result FROM mochi_word_review WHERE profile_id=?',[$profile])->fetchAll(PDO::FETCH_KEY_PAIR);
        $recent=$this->query('SELECT word,max(day) FROM mochi_talk_practice WHERE profile_id=? GROUP BY word',[$profile])->fetchAll(PDO::FETCH_KEY_PAIR);
        $done=$this->query('SELECT word,result FROM mochi_talk_practice WHERE profile_id=? AND day=?',[$profile,$day])->fetchAll(PDO::FETCH_KEY_PAIR);
        $saved=$this->query('SELECT words FROM mochi_talk_days WHERE profile_id=? AND day=? AND language=?',[$profile,$day,$language])->fetchColumn();
        $list=$saved?json_decode($saved,true,12,JSON_THROW_ON_ERROR):[];
        $limit=(int)$settings['words_per_day'];
        $rank=[];
        foreach ($pool as $word=>$priority) {
            $last=$recent[$word]??null;
            $known=(int)($reviews[$word]??0)===2;
            $age=$last?(int)((strtotime($day)-strtotime($last))/86400):365;
            $rank[$word]=[$known && $age<6?4:($age<2?3:($known?1:0)),$priority,$last??'',hash('sha256',$day.$word)];
        }
        asort($rank);
        $candidates=array_map('strval',array_keys($rank));
        $path=new MochiPath($this->db);
        $level=$path->progress($profile)['level'];
        $ladder=$path->ladder($profile)['entries'];
        $known=[];
        $fresh=[];
        foreach ($candidates as $word) {
            if (($ladder[$language.':'.$word]['step']??0)>0) $known[]=$word;
            elseif (!isset($recent[$word])) $fresh[]=$word;
        }
        $chosen=array_values(array_filter($list,static fn($word)=>isset($done[$word])));
        $newWords=array_diff($settings['home_words'],$list,array_keys($recent));
        $newWords=array_values($newWords);
        $mix=$list || !$candidates?[]:[$known[0]??$newWords[0]??$candidates[0],$fresh[0]??$candidates[0],$known[1]??$candidates[0]];
        foreach ([...$mix,...$newWords,...$list,...$candidates] as $word) {
            if (count($chosen)>=$limit) break;
            if (!in_array($word,$chosen,true)) $chosen[]=$word;
        }
        if ($chosen!==$list) {
            $this->query('INSERT INTO mochi_talk_days(profile_id,day,language,words) VALUES(?,?,?,?)
                ON CONFLICT(profile_id,day,language) DO UPDATE SET words=excluded.words',
                [$profile,$day,$language,json_encode($chosen,JSON_THROW_ON_ERROR)]);
        }
        $words=[];
        $pictures=[];
        foreach (MochiPathActivities::pictures() as $picture) $pictures[$picture[$lang]]=$picture[2];
        foreach (MochiPrograms::episodes() as $episode) {
            foreach ($episode['words'][$lang] as $i=>$label) {
                $pictures[mb_strtolower($label)]??=$episode['art'][$i];
            }
        }
        foreach ($chosen as $word) {
            $step=$ladder[$language.':'.$word]['step']??0;
            $image=$pictures[$word]??$art[$word]??'';
            $visual=isset($pictures[$word]);
            $spelling=preg_match('/^[\p{L}]{1,24}$/uD',$word);
            $task=$step===0 && $visual ? 1 : ($visual && $level>=3 && $step>=2 ? min($spelling?4:3,$step+1) : 2);
            $choices=[];
            if ($task===1 || $task===3) {
                $others=array_values(array_diff($pictures,[$image]));
                $order=static fn($a,$b)=>strcmp(hash('sha256',$day.$word.$a),hash('sha256',$day.$word.$b));
                usort($others,$order);
                $choices=[$image,$others[0],$others[1]];
                usort($choices,$order);
            }
            $words[]=['word'=>$word,'art'=>$image,'choices'=>$choices,'step'=>$task,'audio'=>$audio[$word]??null,'done'=>isset($done[$word])];
        }
        $reading='';
        if ($level>=4) {
            $episode=MochiPrograms::episodes()[(int)substr($day,-2)%count(MochiPrograms::episodes())];
            $reading=trim($episode['phrase'][$lang]).'.';
            if ($level>=5) $reading.=$lang?' Mochi listens. A friend comes over and they sit together. What will they do next?':
                ' Mochi escucha. Se acerca un amigo y se sientan juntos. ¿Qué harán ahora?';
        }
        $writing=$this->query("SELECT p.word FROM mochi_talk_practice p JOIN mochi_talk_days d ON d.profile_id=p.profile_id AND d.day=p.day
            WHERE p.profile_id=? AND d.language=? AND p.result='written' AND p.day<? ORDER BY p.day DESC LIMIT 1",[$profile,$language,$day])->fetchColumn();
        $result=['day'=>$day,'words'=>$words,'reading'=>$reading,'writing'=>$writing?:null,'first'=>(bool)$settings['first'],'recording'=>(bool)$settings['recording'],
            'scope'=>$settings['scope'],'complete'=>!array_filter($words,static fn($w)=>!$w['done'])];
        if ($full) {
            $result['audio']=$audio;
            $result['reviews']=$reviews;
            $result['all']=array_map('strval',array_unique([...array_keys($pool),...array_keys($recent)]));
            $result['today']=array_map('strval',array_keys($done));
            $result['practiced']=$recent;
        }
        return $result;
    }

    public function practice(int $profile,string $language,string $day,string $word,string $result,int $seconds): void
    {
        if (!in_array($result,['practice','heard','together','recognized','read','written'],true) || $seconds<0 || $seconds>180) throw new DomainException('Invalid practice.');
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $saved=$this->query('SELECT words FROM mochi_talk_days WHERE profile_id=? AND day=? AND language=?',[$profile,$day,$language])->fetchColumn();
            if (!$saved || !in_array($word,json_decode($saved,true,12,JSON_THROW_ON_ERROR),true)) throw new DomainException('Unknown word.');
            $insert=$this->query('INSERT OR IGNORE INTO mochi_talk_practice(profile_id,day,word,result,seconds) VALUES(?,?,?,?,?)',[$profile,$day,$word,$result,$seconds]);
            $step=['recognized'=>1,'heard'=>2,'read'=>3,'written'=>4][$result]??0;
            if ($insert->rowCount() && $step) {
                $path=new MochiPath($this->db);
                $current=$path->ladder($profile)['entries'][$language.':'.$word]['step']??0;
                if ($step<=2 || ($path->progress($profile)['level']>=3 && $current>=$step-1)) {
                    $path->word($profile,$language,$word,$step,$day);
                }
            }
            if ($insert->rowCount()) {
                $count=(int)$this->query('SELECT count(*) FROM mochi_talk_practice WHERE profile_id=? AND day=?',[$profile,$day])->fetchColumn();
                if ($count%5===0) (new MochiTimeService($this->db))->awardLearning($profile,$day);
            }
            $this->db->exec('COMMIT');
        } catch (\Throwable $e) {
            $this->db->exec('ROLLBACK');
            throw $e;
        }
    }
}
