<?php
declare(strict_types=1);

namespace App\Services;

final class MochiPathActivities
{
    private const PICTURES = [
        ['manzana','apple','word-1'],['banana','banana','word-2'],['agua','water','word-3'],
        ['pan','bread','word-11'],['leche','milk','word-12'],['vaso','cup','word-13'],
        ['mesa','table','word-26'],['plato','plate','word-27'],['cuchara','spoon','word-28'],
        ['pelota','ball','word-32'],['perro','dog','word-36'],['gato','cat','word-37'],
        ['pájaro','bird','word-38'],['pez','fish','word-39'],['caballo','horse','word-40'],
        ['mano','hand','word-41'],['boca','mouth','word-42'],['ojos','eyes','word-43'],
        ['casa','home','word-48'],['parque','park','word-31'],['baño','bathroom','word-44'],['mamá','mom','word-47']
    ];

    public static function pictures(): array
    {
        return self::PICTURES;
    }

    private static function task(int $level,int $goal,int $i,int $en,string $name): ?array
    {
        static $data=[];
        if (!isset($data[$level])) {
            $file=dirname(__DIR__,2).'/content/mochi/path-'.$level.'.json';
            $data[$level]=is_file($file)?json_decode(file_get_contents($file),true,16,JSON_THROW_ON_ERROR):[];
        }
        $task=$data[$level][$goal][$i][$en]??null;
        if (!$task) return null;
        $substitute=static fn(string $value):string=>strtr($value,['{name}'=>$name,'{initial}'=>mb_strtoupper(mb_substr($name,0,1))]);
        foreach (['prompt','reading','answer'] as $key) $task[$key]=$substitute($task[$key]);
        $task['options']=array_map($substitute,$task['options']);
        if ($task['options'] && count(array_unique($task['options']))<3) {
            $task['options']=array_values(array_unique([...$task['options'],'Mochi','Sol','Leo','Luna']));
        }
        return $task;
    }

    public static function question(int $level,array $item,array $profile): array
    {
        $en=(int)($profile['language']==='en');
        $goal=$item['goal'];
        $i=$item['variant'];
        $t=static fn(string $es,string $english):string=>$en?$english:$es;
        $picture=self::PICTURES[($i+($level-1)*3)%count(self::PICTURES)];
        $word=$picture[$en];
        $prompt=$word;
        $kind='choice';
        $reading='';
        $art='';
        $sound='';
        $options=[];
        $answer='';
        $name=$profile['display_name'];
        $vowels=['A','E','I','O','U'];
        $letters=$en?'ABCDEFGHIJKLMNOPQRSTUVWXYZ':'ABCDEFGHIJKLMNÑOPQRSTUVWXYZ';
        $abc=preg_split('//u',$letters,-1,PREG_SPLIT_NO_EMPTY);
        $letter=$abc[($i*7+2)%count($abc)];
        $pick=static function (array $items,int $offset,int $lang):array {
            $set=[];
            for ($j=0;$j<3;$j++) $set[]=$items[($offset+$j)%count($items)][$lang];
            return $set;
        };
        $task=self::task($level,$goal,$i,$en,$name);
        if ($task) {
            $kind=$task['kind']??'choice';
            $prompt=$task['prompt'];
            $options=$task['options'];
            $reading=$task['reading'];
            $answer=$task['answer'];
            $art=$task['art']??'';
            $sound=$task['sound']??'';
            $word=$task['word']??$word;
        } else switch ($goal) {
            case 0:
                $kind='pictures';
                $options=$pick(self::PICTURES,($i+($level-1)*3)%count(self::PICTURES),$en);
                $answer=$word;
                break;
            case 1:
                $art=$picture[2];
                if ($level===1) {
                    $prompt=$t('¿Qué quieres?','What would you like?');
                    $options=$pick(self::PICTURES,$i,$en);
                    $answer=$word;
                } elseif ($level===2) {
                    $prompt=$t('¿Cómo lo pides?','How would you ask?');
                    $answer=$t('Quiero '.$word,'I want '.$word);
                    $options=[$answer,$t('Aquí','Here'),$t('Más','More')];
                } else {
                    $prompt=$t('¿Qué frase cuenta lo que ves?','Which sentence describes what you see?');
                    $answer=$t('Aquí hay '.$word.' para mí.','I can see '.$word.' here.');
                    $options=[$answer,$t('No hay nada.','There is nothing here.'),$t('Veo una estrella.','I see a star.')];
                }
                break;
            case 2:
                if ($level===1) {
                    $prompt=$t('¿Dónde está tu nombre?','Where is your name?');
                    $answer=$name;
                    $options=[$name,'Mochi','Luna','Sol','Leo','Nina'];
                } elseif ($level===2) {
                    $answer=$vowels[$i%5];
                    $prompt=$t('Busca la vocal','Find the vowel').' '.$answer;
                    $options=[$answer,'M','P','R'];
                } else {
                    $answer=$letter;
                    $prompt=$t('Busca la letra','Find the letter').' '.$letter;
                    $options=[$letter,$abc[($i+1)%count($abc)],'H','Y','V'];
                }
                break;
            case 3:
                if ($level===1) {
                    $prompt=$t('Señala el dibujo','Point to the picture');
                    $kind='pictures';
                    $options=$pick(self::PICTURES,$i,$en);
                    $answer=$word;
                    $reading=$word;
                    $prompt=$t('Señala el dibujo de','Point to the picture of').' '.$word;
                } elseif ($level===2) {
                    $rhymes=$en?['cat hat','dog frog','moon spoon','fish dish','tree bee','star car','ball tall','red bed','sun bun','cake lake','light night','boat coat']:
                        ['gato pato','luna cuna','ratón botón','flor color','silla ardilla','casa taza','pan flan','pez vez','pato zapato','conejo espejo','manzana campana','canción avión'];
                    [$first,$answer]=explode(' ',$rhymes[$i]);
                    $prompt=$t('¿Qué rima con','What rhymes with').' '.$first.'?';
                    $options=[$answer,$t('mesa','house'),$t('pelota','orange')];
                } else {
                    $prompt=$t('¿Con qué letra empieza','Which letter starts').' '.$word.'?';
                    $answer=mb_strtoupper(mb_substr($word,0,1));
                    $options=[$answer,'D','S','F','G'];
                }
                break;
            case 4:
            case 5:
                $kind='trace';
                $answer=match ($level) {
                    1=>$goal===4?'line':($i%2?'circle':'cross'),
                    2=>$goal===4?$vowels[$i%5]:mb_strtoupper(mb_substr($name,0,1)),
                    3=>$goal===4?$name:$letter,
                    4=>$goal===4?$word:(string)(($i*5)%21),
                    default=>$goal===4?$t('Veo '.$word.'.','I see '.$word.'.'):$t('Mi lista','My list')
                };
                $prompt=$t('Sigue el trazo','Follow the line');
                $reading=$answer;
                break;
            case 6:
            case 7:
                $max=[5,10,20,100,120,99,1000,1000,100,1000][$level-1];
                $a=1+(($i*7+$level*3)%$max);
                $b=1+(($i*3+2)%max(2,min($max,10)));
                if ($level===1 && $goal===7) {
                    $kind='shape';
                    $options=['○','□','△'];
                    $answer=$options[$i%3];
                    $prompt=$t('Busca el ','Find the ').$t(['círculo','cuadrado','triángulo'][$i%3],['circle','square','triangle'][$i%3]);
                } elseif ($level<=3 && $goal===6) {
                    $prompt=$t('¿Cuántos hay?','How many are there?');
                    $kind='dots';
                    $reading=str_repeat('●',$a);
                    $answer=(string)$a;
                    $options=[$a,$a+1,$a+2];
                } elseif ($level===2) {
                    $prompt=$t('¿Dónde hay más?','Which one has more?');
                    $answer=str_repeat('●',$i%6+3);
                    $options=[$answer,str_repeat('●',$i%6+1),str_repeat('●',$i%6+2)];
                } elseif ($level<=5) {
                    $sum=$level<=3?5:($level===4?10:20);
                    $a=1+($i%($sum-1));
                    $b=1+(($i+1)%($sum-$a));
                    $plus=$i%2===0;
                    $answer=(string)($plus?$a+$b:$a);
                    $reading=$plus?"$a + $b":"".($a+$b)." − $b";
                    $prompt=$t('¿Cuántos quedan?','How many are left?');
                    if ($plus) $prompt=$t('¿Cuántos son en total?','How many in all?');
                    $options=[$answer,$answer+1,$answer+2];
                } else {
                    $prompt=$t('¿Qué número sigue?','Which number comes next?');
                    $step=$level<8?10:$level;
                    $reading="$a, ".($a+$step).", …";
                    $answer=(string)($a+2*$step);
                    $options=[$answer,$answer+1,$answer+2];
                }
                break;
            case 8:
            case 9:
                $animal=self::PICTURES[10+($i%5)][$en];
                $reading=$t("Mochi y un $animal fueron al jardín. Allí vieron una flor.","Mochi and a $animal went to the garden. They saw a flower.");
                $prompt=$goal===8?$t('¿Quién fue con Mochi?','Who went with Mochi?'):$t('¿Qué vieron?','What did they see?');
                $answer=$goal===8?$animal:$t('Una flor','A flower');
                $options=[$answer,$t('Una nube','A cloud'),$t('Una estrella','A star')];
                break;
            case 10:
            case 11:
                if ($goal===10) {
                    $prompt=$t('¿Con qué puedes oír?','What do you hear with?');
                    $answer=$t('Oídos','Ears');
                    $options=[$answer,$t('Ojos','Eyes'),$t('Manos','Hands')];
                } else {
                    $animals=$en?['dog','cat','bird']:['perro','gato','pájaro'];
                    $answer=$animals[$i%3];
                    $prompt=$t('¿Quién hace ','Who says ').$t(['guau','miau','pío'][$i%3],['woof','meow','tweet'][$i%3]).'?';
                    $options=$animals;
                }
                break;
            case 12:
            case 13:
                $kind='music';
                $sound=$goal===12?($i%2?'slow':'fast'):($i%2?'soft':'loud');
                $options=$goal===12?[$t('Rápido','Fast'),$t('Lento','Slow')]:[$t('Fuerte','Loud'),$t('Suave','Soft')];
                $answer=$options[$i%2];
                $prompt=$t('Escucha','Listen');
                break;
        }
        $options=array_values(array_unique(array_map('strval',$options)));
        if ($options) $options=array_values(array_unique([(string)$answer,...$options]));
        if (count($options)>3) $options=array_slice($options,0,3);
        if ($options) {
            $shift=$item['seed']%count($options);
            $options=array_merge(array_slice($options,$shift),array_slice($options,0,$shift));
            $answer=array_search((string)$answer,$options,true);
        }
        $images=[];
        if ($kind==='pictures') {
            foreach ($options as $choice) $images[]=self::PICTURES[array_search($choice,array_column(self::PICTURES,$en),true)][2];
        }
        $variant=$task['variant']??$i;
        $page=$task['page']??false;
        $creative=$task['creative']??false;
        $context=$task['context']??'';
        $clock=$task['clock']??null;
        $staff=$task['staff']??null;
        $compose=($goal===13 && $level===8 || $goal===12 && $level===10) && $creative;
        $cursive=$task['cursive']??false;
        $bass=$task['bass']??false;
        return compact('cursive','bass','compose','staff','clock','creative','context','variant','page','kind','prompt','options','answer','word','art','reading','images','sound');
    }
}
