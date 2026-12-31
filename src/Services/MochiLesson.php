<?php
declare(strict_types=1);

namespace App\Services;

use DomainException;

/** One vocabulary bank for the story, pictures, exercises, print cards and reports. */
final class MochiLesson
{
    public const UNIT = 'snack-v1';

    private const FEEDBACK = [
        'complete'=>['Busquemos una merienda juntos.', 'Let’s find a snack together.'],
        'explore'=>['¡Vamos a explorar!', 'Let’s explore!'],
        'retry'=>['Probemos juntos.', 'Let’s try together.'],
    ];

    private const DAYS = [
        1=>['La merienda','Snack time',['apple','banana','water']],
        2=>['Colores de la mesa','Colors at the table',['red','yellow','blue']],
        3=>['Comer y beber','Eating and drinking',['eat','drink','want']],
        4=>['Pedir con cariño','Asking politely',['i','you','please']],
        5=>['Tamaños y cantidades','Sizes and amounts',['big','small','more']],
        6=>['Repaso en la cocina','Review in the kitchen',[]],
        7=>['Un picnic en el parque','A picnic in the park',[]],
    ];

    public static function stories(string $language): array
    {
        return array_map(static fn(array $day): string => $day[$language==='en'?1:0],self::DAYS);
    }

    public static function unit(string $language='es'): array
    {
        $items = [];
        foreach ([
            'apple'=>['🍎','apple','manzana'], 'banana'=>['🍌','banana','banana'],
            'water'=>['💧','water','agua'], 'red'=>['🔴','red','rojo'],
            'yellow'=>['🟡','yellow','amarillo'], 'blue'=>['🔵','blue','azul'],
            'eat'=>['🍽️','eat','comer'], 'drink'=>['🥛','drink','beber'],
            'want'=>['🤲','want','quiero'], 'i'=>['🙋','I','yo'],
            'you'=>['🫵','you','tú'], 'please'=>['🙏','please','por favor'],
            'big'=>['🐘','big','grande'], 'small'=>['🐭','small','pequeño'],
            'more'=>['➕','more','más'],
        ] as $key=>[$icon,$en,$es]) {
            $items[$key] = compact('key','icon','en','es');
        }
        $days = [];
        foreach (self::DAYS as [$spanish,$english,$keys]) {
            $title=$language==='en'?$english:$spanish;
            $days[] = ['title'=>$title,'words'=>array_map(fn($k)=>$items[$k]['en'],$keys)];
        }
        return ['title'=>$language==='en'?'Snack time':'La merienda','items'=>$items,'days'=>$days];
    }

    // Each step introduces the new words with a scene, then draws on the previous ones.
    private const SCENES = [
        1=>['En la mesa hay una manzana, una banana y agua.','On the table are an apple, a banana and water.',
            ['apple','banana','water','red']],
        2=>['La manzana es roja. La banana es amarilla. El vaso es azul.','The apple is red. The banana is yellow. The cup is blue.',
            ['red','yellow','blue','apple']],
        3=>['Tenemos hambre y sed. Podemos comer una manzana y beber agua.','We are hungry and thirsty. We can eat an apple and drink water.',
            ['eat','drink','want','water']],
        4=>['Vamos a pedir algo: «Quiero agua, por favor».','Let’s ask for something: “I want water, please.”',
            ['i','you','please','want']],
        5=>['Hay un vaso grande y uno pequeño. ¿Quieres más agua?','There is a big cup and a small cup. Do you want more water?',
            ['big','small','more','water']],
        6=>['En la cocina ponemos la fruta y el agua en la mesa.','In the kitchen we put fruit and water on the table.',
            ['banana','drink','please','apple']],
        7=>['¡Vamos de picnic! Empaca la merienda y pide lo que necesitas.','Let’s go on a picnic! Pack a snack and ask for what you need.',
            ['apple','water','more','banana']],
    ];

    private const QUESTIONS = [
        1=>[['apple','¿Dónde está la manzana?','Find the apple.'],['banana','¿Dónde está la banana?','Find the banana.'],['water','¿Qué puedes beber?','What can you drink?']],
        2=>[['red','¿De qué color es la manzana?','What color is the apple?'],['yellow','¿De qué color es la banana?','What color is the banana?'],['blue','Busca el color del vaso.','Find the color of the cup.']],
        3=>[['eat','¿Qué haces con la manzana?','What do you do with the apple?'],['drink','¿Qué haces con el agua?','What do you do with the water?'],['want','Completa: Yo ___ agua.','Complete: I ___ water.']],
        4=>[['i','¿Qué palabra usas para hablar de ti?','Which word means yourself?'],['you','¿Y para hablarle a otra persona?','Which word means the other person?'],['please','Completa: Quiero agua, ___.','Complete: I want water, ___.']],
        5=>[['big','¿Cuál es grande?','Which is big?'],['small','¿Cuál es pequeño?','Which is small?'],['more','Completa: Quiero ___ agua.','Complete: I want ___ water.']],
        6=>[['banana','Busca la fruta amarilla.','Find the yellow fruit.'],['drink','¿Qué hacemos con el agua?','What do we do with water?'],['please','Completa: Quiero una manzana, ___.','Complete: I want an apple, ___.']],
        7=>[['apple','Una fruta roja para el picnic.','Pack a red fruit for the picnic.'],['water','¿Qué llevamos para beber?','What should we pack to drink?'],['more','Pide más: Quiero ___ agua, por favor.','Ask for more: I want ___ water, please.']],
    ];

    public static function start(int $day): array
    {
        return ['day'=>max(1,min(7,$day)), 'number'=>0, 'help'=>false, 'repeat'=>false, 'misses'=>0, 'correct'=>false, 'feedback'=>''];
    }

    private static function choices(array $state, string $step): array
    {
        $day = $state['day'];
        $question = self::QUESTIONS[$day][$state['number']-1];
        $available = array_values(array_diff(self::SCENES[$day][2], [$question[0]]));
        $keys = array_slice($available,0,match ($step) {'M1'=>1,'M2'=>2,default=>3});
        array_splice($keys,($day+$state['number']+$state['misses'])%(count($keys)+1),0,[$question[0]]);
        return $keys;
    }

    public static function view(array $state, string $step, string $language): array
    {
        $day = $state['day'];
        $n = $state['number'];
        $english = $language==='en';
        $locale = $english ? 'en' : 'es';
        $items = self::unit()['items'];
        $complete = $n===4;
        $story = self::SCENES[$day][$english?1:0];
        $choices = [];
        $prompt = '';
        $hint = null;
        $feedback = $state['feedback'];
        foreach (self::FEEDBACK as $messages) {
            if (in_array($feedback,$messages,true)) {
                $feedback = $messages[$english?1:0];
                break;
            }
        }
        if ($n>0 && !$complete) {
            $q = self::QUESTIONS[$day][$n-1];
            $prompt = $q[$english?2:1];
            foreach (self::choices($state,$step) as $key) {
                $item = $items[$key];
                $choices[] = ['key'=>$key, 'icon'=>$item['icon'], 'label'=>$item[$locale]];
            }
            if ($state['help']) {
                $hint = $items[$q[0]]['icon'].' '.$items[$q[0]][$locale];
            }
            // An open session may still contain a success message from the previous build.
            if ($state['correct'] && $feedback !== '') {
                $feedback = self::successMessage($items[$q[0]][$locale], $english);
            }
        }
        $words = [];
        foreach (array_slice(self::SCENES[$day][2],0,3) as $key) {
            $words[] = ['icon'=>$items[$key]['icon'],'label'=>$items[$key][$locale]];
        }
        return ['title'=>$english?'Snack time':'La merienda','day'=>$day,'total'=>3,'number'=>min(3,$n),'words'=>$words,
            'dayTitle'=>self::DAYS[$day][$english?1:0],
            'story'=>$story,'prompt'=>$prompt,'choices'=>$choices,'hint'=>$hint,'feedback'=>$feedback,
            'canAdvance'=>!$complete && ($n===0 || $state['correct']),'complete'=>$complete];
    }

    private static function successMessage(string $label, bool $english): string
    {
        return ($english?'You found it! ':'¡Lo encontraste! ').$label;
    }

    /** An exploration never grades a question. Only a distinct answer counts as an attempt. */
    public static function input(array &$state, string $step, string $language, string $key): array
    {
        $n = $state['number'];
        $day = $state['day'];
        $english = $language==='en';
        $event = ['type'=>'lesson_story','requested'=>null,'correct'=>null,'assisted'=>null];
        $state['feedback'] = '';
        if ($key==='next' && $n<4 && ($n===0 || $state['correct'])) {
            $state = self::start($day);
            $state['number'] = $n+1;
            if ($n===3) {
                $event['type']='lesson_complete';
                $state['feedback']=self::FEEDBACK['complete'][$english?1:0];
            }
            return $event;
        }
        if ($n===4) throw new DomainException($english?'Choose another activity.':'Elige otra actividad.');
        if ($key==='explore') {
            $event['type']='lesson_explore';
            $state['feedback']=self::FEEDBACK['explore'][$english?1:0];
            return $event;
        }
        if ($key==='repeat') {
            $event['type']='lesson_repeat';
            if ($n>0 && !$state['correct']) $state['repeat']=true;
            return $event;
        }
        if (!$n || $state['correct']) throw new DomainException($english?'Tap next to continue.':'Toca Siguiente para continuar.');
        if ($key==='hint') {
            $event['type']='lesson_hint';
            $state['help']=true;
            return $event;
        }
        if (!in_array($key,self::choices($state,$step),true)) throw new DomainException($english?'Choose a picture.':'Elige una imagen.');
        $target = self::QUESTIONS[$day][$n-1][0];
        $correct = $key===$target;
        $assisted = $state['help'] || $state['misses']>0;
        $event = ['type'=>$assisted?'lesson_assisted':($state['repeat']?'lesson_repeated':'lesson_independent'),
            'requested'=>$target,'correct'=>(int)$correct,'assisted'=>(int)$assisted];
        $state['correct']=$correct;
        if ($correct) {
            $state['feedback']=self::successMessage(self::unit()['items'][$target][$english?'en':'es'], $english);
        } else {
            $state['misses']++;
            $state['help']=$state['misses']>=2 || $state['help'];
            $state['feedback']=self::FEEDBACK['retry'][$english?1:0];
        }
        return $event;
    }
}
