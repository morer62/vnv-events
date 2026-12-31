<?php
declare(strict_types=1);

namespace App\Services;

use PDO;
use DomainException;

final class MochiPath
{
    private const LAST_LEVEL = 10;
    private const READY = 10;
    private const GOALS = 14;

    public function __construct(private PDO $db) {}

    public static function curriculum(): array
    {
        static $data;
        return $data ??= json_decode(file_get_contents(dirname(__DIR__,2).'/content/mochi/path-levels.json'),true,32,JSON_THROW_ON_ERROR);
    }

    private function query(string $sql, array $args): \PDOStatement
    {
        $q=$this->db->prepare($sql);
        $q->execute($args);
        return $q;
    }

    private function read(int $profile): array
    {
        $row=$this->query('SELECT * FROM mochi_path_state WHERE profile_id=?',[$profile])->fetch(PDO::FETCH_ASSOC);
        if (!$row) return ['level'=>1,'placement'=>1,'finished'=>0,'review_day'=>null,'missed'=>[],'run'=>null,'celebration'=>null,'revision'=>0];
        $row['run']=json_decode($row['run']??'null',true,16,JSON_THROW_ON_ERROR);
        $row['missed']=json_decode($row['missed'],true,8,JSON_THROW_ON_ERROR);
        return $row;
    }

    private function write(int $profile,array $row): void
    {
        $this->query('INSERT INTO mochi_path_state(profile_id,level,placement,finished,review_day,missed,run,celebration,revision)
            VALUES(?,?,?,?,?,?,?,?,?) ON CONFLICT(profile_id) DO UPDATE SET level=excluded.level,placement=excluded.placement,
            finished=excluded.finished,review_day=excluded.review_day,missed=excluded.missed,run=excluded.run,
            celebration=excluded.celebration,revision=excluded.revision',[$profile,$row['level'],$row['placement'],$row['finished'],
            $row['review_day'],json_encode($row['missed'],JSON_THROW_ON_ERROR),$row['run']?json_encode($row['run'],JSON_THROW_ON_ERROR):null,
            $row['celebration'],$row['revision']+1]);
    }

    public static function percent(array $fractions): int
    {
        return min(min($fractions)>=1?100:99,(int)round(100*array_sum($fractions)/count($fractions)));
    }

    public function progress(int $profile,?int $level=null): array
    {
        $state=$this->read($profile);
        $level??=(int)$state['level'];
        $levels=self::curriculum()['N'];
        $start=$levels[$level-2]['w']??0;
        $end=$levels[$level-1]['w'];
        $words=$this->wordCount($profile);
        $scores=array_fill(0,self::GOALS,0.0);
        $scores[0]=min(1,max(0,($words-$start)/($end-$start)));
        $days=$this->query('SELECT goal,COUNT(*) AS days FROM mochi_path_days WHERE profile_id=? AND level=? GROUP BY goal',
            [$profile,$level])->fetchAll(PDO::FETCH_KEY_PAIR);
        foreach ($days as $goal=>$count) $scores[$goal]=min(1,$count/3);
        if ($level<$state['level'] || $state['finished']) $scores=array_fill(0,self::GOALS,1.0);
        return ['level'=>$level,'scores'=>$scores,'percent'=>self::percent($scores),'words'=>$words,
            'ready'=>self::READY,'placed'=>!$state['placement'],'finished'=>(bool)$state['finished'],
            'missed'=>$state['missed'],'review_day'=>$state['review_day']];
    }

    public function mark(int $profile,int $level,int $goal,string $day): void
    {
        if ($level<1 || $level>self::LAST_LEVEL || $goal<1 || $goal>=self::GOALS) throw new DomainException('Invalid goal.');
        $this->query('INSERT OR IGNORE INTO mochi_path_days(profile_id,level,goal,day) VALUES(?,?,?,?)',[$profile,$level,$goal,$day]);
    }

    public function parent(int $owner,int $profile,array $input): void
    {
        (new MochiFamilyService($this->db))->child($owner,$profile);
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $state=$this->read($profile);
            $level=(int)$state['level'];
            if (($input['operation']??'')==='check') {
                $item=(string)($input['item']??'');
                $data=self::milestones();
                $age=(int)date('Y')-(int)$this->query('SELECT birth_year FROM mochi_child_profiles WHERE id=?',[$profile])->fetchColumn();
                if (!preg_match('/^([345])-([0-5])$/D',$item,$m) || !isset($data[$m[1]][0][$m[2]]) || $age>5 || $age<3) {
                    throw new DomainException('Unavailable action.');
                }
                $sql=($input['checked']??'')==='1'?'INSERT OR IGNORE INTO mochi_path_checks(profile_id,item) VALUES(?,?)':'DELETE FROM mochi_path_checks WHERE profile_id=? AND item=?';
                $this->query($sql,[$profile,$item]);
            } elseif (($input['operation']??'')==='place' && !$state['finished']) {
                $state['placement']=1;
                $state['run']=null;
                $state['celebration']=null;
                $this->write($profile,$state);
            } elseif (($input['operation']??'')==='mark' && !$state['finished'] && (int)($input['level']??0)===$level) {
                $this->mark($profile,$level,(int)($input['goal']??0),MochiTimeService::day(time()));
            } else throw new DomainException('Unavailable action.');
            $this->db->exec('COMMIT');
        } catch (\Throwable $e) {
            $this->db->exec('ROLLBACK');
            throw $e;
        }
    }

    public static function milestones(): array
    {
        return json_decode(file_get_contents(dirname(__DIR__,2).'/content/mochi/milestones.json'),true,8,JSON_THROW_ON_ERROR);
    }

    public function checks(int $profile): array
    {
        return $this->query('SELECT item FROM mochi_path_checks WHERE profile_id=?',[$profile])->fetchAll(PDO::FETCH_COLUMN);
    }

    public static function concept(string $word,string $language): string
    {
        static $pairs;
        if ($pairs===null) {
            $pairs=['es'=>[],'en'=>[]];
            foreach (MochiPrograms::episodes() as $episode) {
                foreach ($episode['words'][0] as $i=>$es) {
                    $en=$episode['words'][1][$i];
                    $pairs['es'][mb_strtolower(trim($es))]=$es;
                    $pairs['en'][mb_strtolower(trim($en))]=$es;
                }
            }
        }
        $word=mb_strtolower(trim($word));
        return $pairs[$language][$word]??$word;
    }

    public function word(int $profile,string $lang,string $word,int $step,string $day): void
    {
        $word=mb_strtolower(trim($word));
        if ($word==='' || !in_array($lang,['es','en'],true) || $step<1 || $step>4) throw new DomainException('Invalid word.');
        $this->query('INSERT OR IGNORE INTO mochi_path_words(profile_id,language,word,concept,step,day) VALUES(?,?,?,?,?,?)',
            [$profile,$lang,$word,self::concept($word,$lang),$step,$day]);
    }

    public function ladder(int $profile): array
    {
        $entries=[];
        $rows=$this->query('SELECT language,word,concept,step,day FROM mochi_path_words WHERE profile_id=? ORDER BY day',
            [$profile])->fetchAll(PDO::FETCH_ASSOC);
        $first=$rows[0]['day']??null;
        foreach ($rows as $row) {
            $id=$row['language'].':'.$row['word'];
            $entries[$id]??=['word'=>$row['word'],'lang'=>$row['language'],'concept'=>$row['concept'],'step'=>0,'days'=>[],'date'=>null];
            $entry=&$entries[$id];
            $step=(int)$row['step'];
            $entry['days'][$step][]=$row['day'];
            if (count($entry['days'][$step])>=3) {
                $entry['step']=max($entry['step'],$step);
                $entry['date']??=$row['day'];
            }
            unset($entry);
        }
        $approved=$this->query('SELECT word FROM mochi_word_review WHERE profile_id=? AND result=2',[$profile])->fetchAll(PDO::FETCH_COLUMN);
        foreach ($approved as $word) {
            $word=mb_strtolower(trim($word));
            $concept=self::concept($word,'en');
            $lang=$word===$concept?'es':'en';
            $id=$lang.':'.$word;
            $entries[$id]??=['word'=>$word,'lang'=>$lang,'concept'=>$concept,'days'=>[],'date'=>null,'step'=>0];
            $entries[$id]['step']=max(2,$entries[$id]['step']);
        }
        $concepts=[];
        $dates=[];
        foreach ($entries as $item) {
            if (!$item['step']) continue;
            $key=$item['concept'];
            $concepts[$key]=max($concepts[$key]??0,$item['step']);
            if ($item['date'] && (!isset($dates[$key]) || $item['date']<$dates[$key])) $dates[$key]=$item['date'];
        }
        $counts=[];
        foreach (range(1,4) as $n) $counts[]=count(array_filter($concepts,static fn($step)=>$step>=$n));
        uasort($entries,static fn($a,$b)=>$b['step']<=>$a['step'] ?: strcmp($a['word'],$b['word']));
        return compact('entries','concepts','counts','first','dates');
    }

    private function wordCount(int $profile): int
    {
        return $this->ladder($profile)['counts'][0];
    }

    public function activity(int $profile,string $event,string $day): void
    {
        $level=(int)$this->read($profile)['level'];
        $goal=match ($event) {
            'book-complete'=>$level===1?8:null,
            'ncontar'=>$level<=3?6:null,
            'nmas'=>$level===2?7:null,
            'njunta','nquita'=>$level===3?7:null,
            'name'=>$level===3?4:null,
            'pal'=>$level===4?4:null,
            'ntrazar'=>$level===4?5:null,
            default=>null
        };
        if ($goal!==null) $this->mark($profile,$level,$goal,$day);
    }

    private function plan(string $mode,int $level,array $goals,int $profile): array
    {
        if (!$goals) {
            $goals=[];
            foreach (range(0,6) as $area) $goals[]=$area*2+random_int(0,1);
            $extra=array_values(array_diff(range(0,13),$goals));
            shuffle($extra);
            $goals=array_merge($goals,array_slice($extra,0,3));
            shuffle($goals);
        }
        $items=[];
        $done=$this->query('SELECT goal,count(*) FROM mochi_path_days WHERE profile_id=? AND level=? GROUP BY goal',[$profile,$level])->fetchAll(PDO::FETCH_KEY_PAIR);
        $revision=(int)$this->read($profile)['revision'];
        foreach ($goals as $goal) {
            $variant=$mode==='practice' && $goal>0 ? (($done[$goal]??0)+$revision)%12 : random_int(0,11);
            if ($mode==='practice' && $goal===0) {
                $entries=$this->ladder($profile)['entries'];
                $pictures=MochiPathActivities::pictures();
                $labels=array_column($pictures,0);
                $history=[];
                foreach ($entries as $entry) {
                    $history[$entry['concept']]=max($history[$entry['concept']]??0,count($entry['days'][1]??[]));
                }
                $least=PHP_INT_MAX;
                foreach (range(0,11) as $i) {
                    $index=($i+($level-1)*3)%count($pictures);
                    $count=$history[$labels[$index]]??0;
                    if ($count<$least) {
                        $least=$count;
                        $variant=$i;
                    }
                }
            }
            $items[]=['goal'=>$goal,'variant'=>$variant,'seed'=>random_int(1,1000000)];
        }
        return ['mode'=>$mode,'level'=>$level,'items'=>$items,'index'=>0,'tries'=>0,'help'=>false,'missed'=>[],'best'=>0,'low'=>1,'high'=>self::LAST_LEVEL];
    }

    private function start(array $state,array $profile,string $day,array $input): array
    {
        $level=(int)$state['level'];
        $id=(int)$profile['profile_id'];
        if ($state['run'] || $state['celebration']) return $state;
        $mode=$input['mode']??'';
        if ($mode==='placement' && $state['placement']) {
            $age=(int)substr($day,0,4)-(int)($profile['birth_year']??0);
            $first=$age>=3 && $age<=15?max(1,min(10,$age-2)):$level;
            $state['run']=$this->plan('placement',$first,[],$id);
        } elseif ($mode==='review' && !$state['placement'] && !$state['finished'] && $state['review_day']!==$day
            && $this->progress((int)$profile['profile_id'])['percent']===100) {
            $state['run']=$this->plan('review',$level,[],$id);
        } elseif ($mode==='practice') {
            $goal=(int)($input['goal']??-1);
            $target=(int)($input['level']??$level);
            if ($goal<0 || $goal>=self::GOALS || $target<$level || $target>max($level,min($level+1,self::READY))) throw new DomainException('Unavailable practice.');
            $progress=$this->progress((int)$profile['profile_id']);
            if ($target>$level && min(array_slice($progress['scores'],intdiv($goal,2)*2,2))<1) throw new DomainException('Unavailable practice.');
            if ($state['missed'] && ($target!==$level || !in_array($goal,$state['missed'],true))) throw new DomainException('Unavailable practice.');
            $state['run']=$this->plan('practice',$target,[$goal],$id);
        } else throw new DomainException('Unavailable activity.');
        return $state;
    }

    private function finish(array $state,string $day,int $id): array
    {
        $run=$state['run'];
        $level=$run['level'];
        $state['run']=null;
        if ($run['mode']==='practice') {
            $state['celebration']='practice';
            return $state;
        }
        $passed=count($run['missed'])<=2;
        if ($run['mode']==='placement') {
            $best=$passed?$level:$run['best'];
            $low=$passed?$level+1:$run['low'];
            $high=$passed?$run['high']:$level-1;
            if ($low<=$high) {
                $next=$this->plan('placement',intdiv($low+$high,2),[],$id);
                $state['run']=array_replace($next,compact('low','high','best'));
                return $state;
            }
            $state['level']=max(1,$best);
            $state['placement']=0;
            $state['missed']=[];
            $state['review_day']=null;
            $state['celebration']='placed';
        } elseif (!$passed) {
            $state['review_day']=$day;
            $state['missed']=array_values(array_unique($run['missed']));
            $state['celebration']='again';
        } else {
            $state['missed']=[];
            $state['review_day']=null;
            $state['finished']=(int)($level===self::LAST_LEVEL);
            $state['level']=min(self::LAST_LEVEL,$level+1);
            $state['celebration']=$state['finished']?'finished':'up';
        }
        return $state;
    }

    public function child(array $profile,array $input,string $day): array
    {
        $id=(int)$profile['profile_id'];
        $state=$this->read($id);
        if ((int)($input['revision']??-1)!==$state['revision']) return $this->screen($profile,$day);
        $op=$input['operation']??'';
        if ($op==='start') {
            $state=$this->start($state,$profile,$day,$input);
        } elseif ($op==='close') {
            $state['celebration']=null;
        } elseif ($state['run'] && in_array($op,['answer','help','skip'],true)) {
            $run=$state['run'];
            $item=$run['items'][$run['index']];
            $question=MochiPathActivities::question($run['level'],$item,$profile);
            if ($op==='help') {
                $run['help']=true;
            } else {
                $answer=trim((string)($input['answer']??''));
                $correct=$op==='answer' && mb_strtolower($answer)===mb_strtolower((string)$question['answer']);
                $creative=$question['creative'] && $run['mode']==='practice';
                if ($creative) $correct=$op==='answer' && $answer!=='' && mb_strlen($answer)<=1800;
                if ($creative && $question['compose'] && $correct) {
                    if (!preg_match('/^[1-7]{2,32}$/D',$answer)) throw new DomainException('Invalid notes.');
                    $keys=[0,2,4,5,7,9,11];
                    $notes=[];
                    foreach (str_split($answer) as $i=>$key) $notes[]=[$i*400,$keys[(int)$key-1],370,0];
                    $song=['version'=>2,'duration'=>count($notes)*400,'notes'=>$notes];
                    (new MochiAlbum($this->db))->addMix($id,json_encode($song,JSON_THROW_ON_ERROR));
                }
                $run['tries']++;
                if ($correct || $run['tries']>=2 || $op==='skip') {
                    if (!$correct || $run['help']) $run['missed'][]=$item['goal'];
                    elseif (!$creative && $run['mode']!=='placement') {
                        if ($item['goal']===0) $this->word($id,$profile['language'],$question['word'],1,$day);
                        else $this->mark($id,$run['level'],$item['goal'],$day);
                    }
                    $run['index']++;
                    $run['tries']=0;
                    $run['help']=false;
                }
            }
            $state['run']=$run;
            if ($run['index']===count($run['items'])) $state=$this->finish($state,$day,$id);
        } else throw new DomainException('Unavailable activity.');
        $this->write($id,$state);
        return $this->screen($profile,$day);
    }

    public function screen(array $profile,string $day): array
    {
        $id=(int)$profile['profile_id'];
        $state=$this->read($id);
        $level=(int)$state['level'];
        $progress=$this->progress($id);
        $lang=(int)($profile['language']==='en');
        $curriculum=self::curriculum();
        $view=['level'=>$level,'revision'=>$state['revision'],'placement'=>(bool)$state['placement'],
            'finished'=>(bool)$state['finished'],'celebration'=>$state['celebration'],
            'review'=>!$state['finished'] && !$state['placement'] && $progress['percent']===100 && $state['review_day']!==$day,
            'worlds'=>array_map(fn($n)=>$n['m'][$lang],$curriculum['N']),'practice'=>[]];
        if ($state['run']) {
            $run=$state['run'];
            $item=$run['items'][$run['index']];
            $question=MochiPathActivities::question($run['level'],$item,$profile);
            $view['activity_level']=$run['level'];
            $view['mode']=$run['mode'];
            $view['retry']=$run['tries']>0;
            $view['help']=$run['help'];
            if ($question['creative'] && $run['mode']!=='practice') {
                $question['creative']=false;
                $question['compose']=false;
                $question['prompt']=$lang?'Copy the sentence':'Copia la frase';
            }
            $view['question']=$question;
            $view['area']=$curriculum['A'][intdiv($item['goal'],2)][$lang];
            $view['world']=$curriculum['N'][$run['level']-1]['m'][$lang];
            if (!$run['help']) unset($view['question']['answer']);
            return $view;
        }
        foreach ($curriculum['A'] as $area=>$title) {
            foreach ([0,1] as $j) {
                $goal=$area*2+$j;
                if ($state['missed'] && !in_array($goal,$state['missed'],true)) continue;
                $target=$level;
                if (!$state['missed'] && $level<self::READY && min(array_slice($progress['scores'],$area*2,2))>=1) $target++;
                $view['practice'][]=['goal'=>$goal,'level'=>$target,'area'=>$title[$lang],'label'=>$curriculum['N'][$target-1]['g'][$area][$j][$lang]];
            }
        }
        return $view;
    }
}
