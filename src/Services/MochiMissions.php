<?php
declare(strict_types=1);

namespace App\Services;

use DomainException;
use PDO;

final class MochiMissions
{
    private array $config;
    private \Closure $clock;

    public function __construct(private PDO $db,?\Closure $clock=null)
    {
        $this->clock=$clock??static fn(): int=>time();
        $this->config=json_decode(file_get_contents(dirname(__DIR__,2).'/content/mochi/missions.json'),true,512,JSON_THROW_ON_ERROR);
    }

    public function games(): array
    {
        return $this->config['games'];
    }

    public function offers(int $profile): array
    {
        $result=[];
        foreach (['reading','math'] as $skill) {
            $options=array_filter($this->games(),static fn($game)=>$game['skill']===$skill);
            $query=$this->db->prepare('SELECT game FROM mochi_rounds WHERE profile_id=? AND game IN (?,?,?) ORDER BY id DESC LIMIT 1');
            $query->execute([$profile,...array_keys($options)]);
            unset($options[$query->fetchColumn()]);
            $id=array_rand($options);
            $result[$id]=$options[$id]['title'];
        }
        return $result;
    }

    public function start(array &$state,int $profile,string $game): void
    {
        if (!isset($state['offers'][$game])) throw new DomainException('Unknown mission.');
        $skill=$this->games()[$game]['skill'];
        $query=$this->db->prepare("INSERT OR IGNORE INTO mochi_skills(profile_id,skill,level)
            SELECT id,?,{$skill}_level FROM mochi_child_profiles WHERE id=?");
        $query->execute([$skill,$profile]);
        $now=($this->clock)();
        $this->db->prepare('INSERT INTO mochi_rounds(profile_id,game,started,voluntary) VALUES(?,?,?,?)')
            ->execute([$profile,$game,$now,(int)($state['time']['modules']['games']['seconds']!==0)]);
        $state['phase']='MISSION';
        $state['content']=$game;
        $state['run']=['id'=>(int)$this->db->lastInsertId(),'skill'=>$skill,'number'=>0,'voice'=>false,'shelf'=>[]];
        unset($state['offers']);
        $this->round($state,$profile,$now);
    }

    private function round(array &$state,int $profile,int $now): void
    {
        $run=&$state['run'];
        $query=$this->db->prepare('SELECT level FROM mochi_skills WHERE profile_id=? AND skill=?');
        $query->execute([$profile,$run['skill']]);
        $level=(int)$query->fetchColumn();
        $en=(int)($state['language']==='en');
        $id=$state['content'];
        $n=$run['number'];
        $round=$run['skill']==='math' ? $this->math($id,$level,$n,$en) : $this->reading($id,$level,$n,$en,$state);
        $run['answer']=$round['answer'];
        unset($round['answer']);
        $run['errors']=0;
        $run['assisted']=false;
        $run['start']=$now;
        $run['unlock']=$now;
        $run['step']=0;
        $state['mission']=$round+[
            'round'=>$n,'total'=>$this->config['rounds'],'game'=>$id,'step'=>0,'hint'=>null,
            'placed'=>[],'help'=>false,'voice'=>$run['voice'],'shelf'=>$run['shelf'],
            'done'=>false,'wrong'=>null,'wait'=>0,'sound'=>$this->games()[$id]['sound']
        ];
    }

    private function amount(int $count,int $en): string
    {
        $numbers=$en
            ? ['zero','one','two','three','four','five','six','seven','eight','nine','ten','eleven','twelve','thirteen','fourteen','fifteen','sixteen','seventeen','eighteen','nineteen','twenty']
            : ['cero','un','dos','tres','cuatro','cinco','seis','siete','ocho','nueve','diez','once','doce','trece','catorce','quince','dieciséis','diecisiete','dieciocho','diecinueve','veinte'];
        return $numbers[$count]??(string)$count;
    }

    private function topping(int $count,string $ingredient,int $en): string
    {
        $name=$ingredient==='tomato'?($en?'tomato':'tomate'):($en?'cheese':'queso');
        if ($count>1) $name.=$en && $ingredient==='tomato'?'es':'s';
        return $this->amount($count,$en).' '.$name;
    }

    private function math(string $id,int $level,int $n,int $en): array
    {
        $max=$this->config['numbers'][$level-1];
        $count=1+($n*3+intdiv($n,2))%$max;
        $options=[];
        $answer=[];
        $target=(string)$count;
        if ($id==='pizza') {
            $a=$level<3?$count:1+$n%5;
            $b=$level<3?0:1+intdiv($n,5);
            if ($level>=4) {
                $a=1+($n*3)%($max-1);
                $b=1+($n%($max-$a));
            }
            if ($n<2) {
                $a=$n+1;
                $b=1;
            }
            $topping=($n%2 && !$b)?'cheese':'tomato';
            $options=['tomato','cheese'];
            $answer=array_fill(0,$a,$topping);
            if ($b) $answer=array_merge($answer,array_fill(0,$b,'cheese'));
            $target=$this->topping($a,$topping,$en);
            if ($b) $target.=($en?' and ':' y ').$this->topping($b,'cheese',$en);
            $prompt=$en?"I want $target!":"¡Quiero $target!";
            if ($level>=4 && $n>1 && $n%2) {
                $extra=min($max-$a,1+$n%3);
                $start=$this->topping($a+$extra,'tomato',$en);
                $remove=$this->topping($extra,'tomato',$en);
                $prompt.=$en?" Start with $start and take away $remove.":" Empieza con $start y quita $remove.";
            }
        } elseif ($id==='monster') {
            $mode=$level<2?$n%2:($level<4?$n%4:4);
            $a=1+($n*3)%($max-1);
            $b=$a+1;
            $c=$a===1?3:$a-1;
            $options=[$a,$b,$c];
            if ($mode===2) $options[1]=$a;
            if ($mode===4) {
                $a=max(2,$count);
                $b=min($a-1,1+$n%5);
                $subtract=$n%2===1;
                $value=$subtract?$a-$b:$a;
                $target=$subtract?"$a − $b":($a-$b)." + $b";
                $options=[$value,$value+1,$value===1?3:$value-1];
                $operation=$subtract?($en?' minus ':' menos '):($en?' plus ':' más ');
                $phrase=$this->amount($subtract?$a:$a-$b,$en).$operation.$this->amount($b,$en);
                $prompt=$en?"Feed me $phrase!":"¡Dame $phrase!";
            } else {
                $value=[max($options),min($options),$a,$b][$mode];
                $fruit=$b===1?($en?'one strawberry':'una fresa'):$this->amount($b,$en).($en?' strawberries':' fresas');
                $prompt=($en?["I'm hungry! Give me more!",'Give me less!',"Two plates alike!", "Give me $fruit!"]
                    :['¡Tengo hambre! ¡Dame más!','¡Dame menos!','¡Dos platos iguales!',"¡Dame $fruit!"])[$mode];
                $target=(string)$value;
            }
            $answer=[$value];
        } else {
            $length=min(3+$level,$max);
            $first=1+$n%($max-$length+1);
            $answer=range($first,$first+$length-1);
            $options=$answer;
            $target=implode(' · ',$answer);
            $prompt=$en?'Which car comes next?':'¿Qué vagón sigue?';
        }
        shuffle($options);
        return compact('options','answer','prompt','target');
    }

    private function reading(string $id,int $level,int $n,int $en,array $state): array
    {
        if ($id==='scene') {
            $scene=$this->config['scenes'][$n];
            $target=$scene[$en].' '.$scene[3+$en];
            if ($level>=5) $target.=' '.$scene[5+$en];
            $prompt=($en?'The ':($n===1 || $n===11?'La ':'El ')).$target;
            $options=[$scene[2],$this->config['scenes'][($n+1)%12][2],$this->config['scenes'][($n+5)%12][2]];
            shuffle($options);
            return ['prompt'=>$prompt,'target'=>$prompt,'answer'=>[$scene[2]],'options'=>$options,'quiet'=>$level>=4];
        }
        $bank=[];
        if ($level>=3) {
            foreach ($state['episodes'] as $episode) {
                if (($state['progress'][$episode['id']]??0)<100) continue;
                foreach ($episode['words'][$en] as $i=>$word) {
                    if (preg_match('/^[\p{L}]{2,9}$/uD',$word)) $bank[$word]=$episode['art'][$i];
                }
            }
        }
        $learned=count($bank);
        foreach ($this->config['words'] as $word) {
            if ($level!==2 || mb_strlen($word[$en])<=4) $bank[$word[$en]]??=$word[2];
        }
        $words=array_keys($bank);
        $word=$words[$n%($learned?:count($words))];
        $art=$bank[$word];
        $target=$word;
        if ($id==='factory') {
            $answer=mb_str_split(mb_strtoupper($word));
            if ($level===1) $answer=array_slice($answer,0,1);
            $options=array_unique([...$answer,'A','O','M']);
            $prompt=$en?"Let's make: $word!":"¡Vamos a fabricar: $word!";
        } else {
            $others=array_values(array_diff($words,[$word]));
            $options=[$word,$others[($n+1)%count($others)],$others[($n+4)%count($others)]];
            $answer=[$word];
            $prompt=$en?"Catch the word $word!":"¡Pesca la palabra $word!";
        }
        if ($level>=4) {
            $prompt=($en?'Find ':'Busca ').$word;
            if ($level===5) $prompt.=$id==='factory'?($en?' in the factory':' en la fábrica'):($en?' in the water':' en el agua');
        }
        $options=array_values(array_unique($options));
        shuffle($options);
        $pictures=$level<=2?array_intersect_key($bank,array_flip($options)):[];
        return compact('options','answer','prompt','target','art','pictures')+['quiet'=>$level>=4];
    }

    public function move(array &$state,int $profile,string $key): void
    {
        $now=($this->clock)();
        $run=&$state['run'];
        $view=&$state['mission'];
        $view['wait']=max(0,$run['unlock']-$now);
        if ($key==='mission-voice' && !$run['voice'] && $state['settings']['microphone']) {
            $view['voice']=$run['voice']=true;
            $this->db->prepare('UPDATE mochi_rounds SET spoke=1 WHERE id=? AND profile_id=?')->execute([$run['id'],$profile]);
            return;
        }
        if ($now<$run['unlock']) return;
        if ($key==='mission-next' && $view['done']) {
            $run['number']++;
            if ($run['number']===$this->config['rounds']) {
                $this->finish($state,$profile);
            } else {
                $this->round($state,$profile,$now);
            }
            return;
        }
        if ($view['done']) return;
        if ($key==='mission-help') {
            $run['assisted']=$view['help']=true;
            return;
        }
        if (!preg_match('/^piece-(\d+)-(\d+)-(\d+)$/D',$key,$match)
            || (int)$match[1]!==$run['number'] || (int)$match[2]!==$run['step']
            || !isset($view['options'][$match[3]])) return;
        $index=(int)$match[3];
        $expected=$run['answer'][$run['step']];
        $piece=$view['options'][$index];
        $view['wrong']=null;
        if ($piece!==$expected) {
            $run['errors']++;
            $view['wrong']=$index;
            $view['wait']=1;
            $run['unlock']=$now+1;
            if ($run['errors']>=2) {
                $view['hint']=array_search($expected,$view['options'],true);
                $run['assisted']=true;
            }
            if ($run['errors']<3) return;
        }
        $run['errors']=0;
        $view['hint']=null;
        $view['placed'][]=$expected;
        $view['step']=++$run['step'];
        if ($run['step']<count($run['answer'])) return;
        $view['done']=true;
        $run['unlock']=max($now+2,$run['start']+$this->config['secondsPerRound']);
        $view['wait']=$run['unlock']-$now;
        if ($state['content']==='factory') {
            $run['shelf'][]=$view['art'];
            $view['shelf']=$run['shelf'];
        }
        $this->db->prepare('INSERT INTO mochi_mission_results(round_id,number,assisted,target) VALUES(?,?,?,?)')
            ->execute([$run['id'],$run['number'],(int)$run['assisted'],$view['target']]);
        $this->db->prepare('UPDATE mochi_rounds SET seconds=seconds+? WHERE id=? AND profile_id=?')
            ->execute([min(15,$run['unlock']-$run['start']),$run['id'],$profile]);
        $this->adapt($profile,$run['skill'],$run['assisted']);
    }

    private function adapt(int $profile,string $skill,bool $help): void
    {
        $q=$this->db->prepare('SELECT level,streak,assisted FROM mochi_skills WHERE profile_id=? AND skill=?');
        $q->execute([$profile,$skill]);
        $stats=$q->fetch(PDO::FETCH_ASSOC);
        $streak=$help?0:$stats['streak']+1;
        $assisted=$stats['assisted']+(int)$help;
        $level=(int)$stats['level'];
        if ($streak===5 || $assisted===3) {
            $level=max(1,min(5,$level+($streak===5?1:-1)));
            $streak=$assisted=0;
        }
        $this->db->prepare('UPDATE mochi_skills SET level=?,streak=?,assisted=? WHERE profile_id=? AND skill=?')
            ->execute([$level,$streak,$assisted,$profile,$skill]);
    }

    private function finish(array &$state,int $profile): void
    {
        $id=$state['run']['id'];
        $q=$this->db->prepare('UPDATE mochi_rounds SET completed=1 WHERE profile_id=? AND id=? AND completed=0
            AND (SELECT COUNT(*) FROM mochi_mission_results WHERE round_id=?)=CAST(? AS INTEGER)');
        $q->execute([$profile,$id,$id,$this->config['rounds']]);
        if (!$q->rowCount()) throw new DomainException('Incomplete mission.');
        $this->db->prepare("UPDATE mochi_usage_days SET mission_stars=mission_stars+1 WHERE profile_id=? AND day=?")
            ->execute([$profile,$state['time']['day']]);
        $extra=isset($state['rest_module']) && $state['rest_module']!=='games'?300:0;
        $q=$this->db->prepare("UPDATE mochi_usage_days SET refills=refills+1,extra_seconds=extra_seconds+? WHERE profile_id=? AND day=?
            AND refills < (SELECT json_extract(time_plan,'$.refills') FROM mochi_child_profiles
                WHERE id=? AND json_extract(time_plan,'$.enabled')=1)");
        $q->execute([$extra,$profile,$state['time']['day'],$profile]);
        $state['reward']=(bool)$q->rowCount();
        unset($state['rest_module']);
        $state['phase']='REWARD';
        $slots=implode(',',array_fill(0,count(MochiActivities::GAMES),'?'));
        $q=$this->db->prepare('SELECT game FROM mochi_rounds WHERE profile_id=? AND game IN ('.$slots.')
            GROUP BY game ORDER BY COUNT(*) DESC,MAX(id) DESC LIMIT 1');
        $q->execute([$profile,...array_keys(MochiActivities::GAMES)]);
        $state['favorite']=$q->fetchColumn()?:'cars';
        unset($state['run'],$state['mission'],$state['content']);
    }

    public function summary(int $profile,string $day): array
    {
        $games=$this->games();
        $q=$this->db->prepare('SELECT game,COUNT(*) AS plays FROM mochi_rounds WHERE profile_id=? AND game IN (?,?,?,?,?,?)
            GROUP BY game ORDER BY plays DESC,MAX(id) DESC LIMIT 1');
        $q->execute([$profile,...array_keys($games)]);
        $favorite=$q->fetchColumn();
        $q=$this->db->prepare("SELECT r.game,m.target,m.assisted FROM mochi_mission_results m JOIN mochi_rounds r ON r.id=m.round_id
            WHERE r.profile_id=? AND r.started>=? ORDER BY r.id DESC,m.number DESC");
        $q->execute([$profile,(new \DateTimeImmutable($day,new \DateTimeZone('America/New_York')))->getTimestamp()]);
        $recent=$q->fetchAll(PDO::FETCH_ASSOC);
        $skills=[];
        foreach ($recent as $item) {
            $key=$games[$item['game']]['skill'];
            $skills[$key][$item['assisted']]??=$item['target'];
        }
        return ['games'=>$games,'skills'=>$skills,'favorite'=>$games[$favorite]??null,'latest'=>$recent[0]??null];
    }
}
