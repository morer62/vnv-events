<?php
declare(strict_types=1);

namespace App\Services;

use DomainException;
use PDO;

final class MochiRoutines
{
    public function __construct(private PDO $db) {}

    // A family pause is a command for one child, independent of local time and scheduled routines.
    private const PAUSE_ID = 'family-pause';
    public const CAREGIVERS = [
        'grandma'=>['Abuelita', 'Grandma'],
        'grandpa'=>['Abuelito', 'Grandpa'],
        'dad'=>['Papá', 'Dad'],
        'mom'=>['Mamá', 'Mom'],
        'teacher'=>['Maestra', 'Teacher'],
        'nanny'=>['Nanny', 'Nanny'],
    ];
    private const PRESETS = ['diaper', 'meal', 'bath', 'bed', 'break', 'toys', 'pee-boy', 'poop-boy', 'pee-girl', 'poop-girl', 'park', 'walk', 'pool', 'school'];

    public function pause(int $profile): ?array
    {
        $query=$this->db->prepare('SELECT settings FROM mochi_routines WHERE profile_id=? AND id=?');
        $query->execute([$profile,self::PAUSE_ID]);
        $value=$query->fetchColumn();
        return $value===false ? null : json_decode($value,true,4,JSON_THROW_ON_ERROR);
    }

    public function setPause(int $owner,int $profile,array $input): void
    {
        (new MochiFamilyService($this->db))->child($owner,$profile);
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $active=$this->pause($profile);
            if (($input['command']??'')==='resume') {
                if (!$active || !hash_equals($active['id'],(string)($input['pause_id']??''))) {
                    throw new DomainException('Pause changed.');
                }
                $this->db->prepare('DELETE FROM mochi_routines WHERE profile_id=? AND id=?')
                    ->execute([$profile,self::PAUSE_ID]);
            } else {
                if ($active || ($input['command']??'')!=='pause') throw new DomainException('Pause changed.');
                $caregiver=$input['caregiver']??null;
                if ($caregiver!==null && (!is_string($caregiver) || !isset(self::CAREGIVERS[$caregiver]))) {
                    throw new DomainException('Invalid pause caregiver.');
                }
                $preset=(string)($input['preset']??'');
                $message=trim((string)($input['message']??''));
                if ($message!=='') {
                    if (mb_strlen($message)>120 || preg_match('/[\x00-\x1f\x7f]/u',$message)) {
                        throw new DomainException('Invalid pause message.');
                    }
                    $preset='custom';
                } elseif (!in_array($preset,self::PRESETS,true)) {
                    throw new DomainException('Invalid pause message.');
                }
                $video=($input['clip']??'')==='1' && $preset!=='custom' && $preset!=='break';
                $item=['caregiver'=>$caregiver, 'video'=>$video,'plays'=>0,'id'=>bin2hex(random_bytes(16)), 'preset'=>$preset, 'message'=>$message];
                $this->db->prepare('INSERT INTO mochi_routines(profile_id,id,settings) VALUES(?,?,?)')
                    ->execute([$profile,self::PAUSE_ID,json_encode($item,JSON_THROW_ON_ERROR)]);
            }
            $this->db->exec('COMMIT');
        } catch (\Throwable $e) {
            $this->db->exec('ROLLBACK');
            throw $e;
        }
    }

    public function playPauseVideo(int $profile,string $id): array
    {
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $item=$this->pause($profile);
            if (!$item || !hash_equals($item['id'],$id) || !$item['video'] || $item['plays']>=2) {
                throw new DomainException('Video unavailable.');
            }
            $item['plays']++;
            $this->db->prepare('UPDATE mochi_routines SET settings=? WHERE profile_id=? AND id=?')
                ->execute([json_encode($item,JSON_THROW_ON_ERROR),$profile,self::PAUSE_ID]);
            $this->db->exec('COMMIT');
            return $item;
        } catch (\Throwable $e) {
            $this->db->exec('ROLLBACK');
            throw $e;
        }
    }

    public function list(int $profile): array
    {
        $items=[];
        foreach (['des'=>'07:30','alm'=>'12:30','cen'=>'18:30','ban'=>'10:00','hab'=>'17:00','dor'=>'20:00'] as $key=>$hour) {
            $items[$key]=['k'=>$key,'on'=>false,'h'=>[$hour],'d'=>array_fill(0,7,1),'c'=>false,'ense'=>true,'cuentos'=>true,'hasta'=>'07:00','t'=>''];
        }
        $query=$this->db->prepare('SELECT id,settings FROM mochi_routines WHERE profile_id=? ORDER BY id');
        $query->execute([$profile]);
        foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if ($row['id']===self::PAUSE_ID) continue;
            $items[$row['id']]=json_decode($row['settings'],true,12,JSON_THROW_ON_ERROR);
        }
        return $items;
    }

    public function save(int $owner,int $profile,array $input): string
    {
        (new MochiFamilyService($this->db))->child($owner,$profile);
        $id=(string)($input['routine']??'');
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $items=$this->list($profile);
            if ($id==='new') {
                $id='otro-'.bin2hex(random_bytes(8));
                $item=$items['des'];
                $item['k']='otro';
                $item['h']=['19:00'];
            } else $item=$items[$id]??throw new DomainException('Unknown routine.');
            if (isset($input['remove'])) {
                if ($item['k']!=='otro') throw new DomainException('Invalid routine.');
                $this->db->prepare('DELETE FROM mochi_routines WHERE profile_id=? AND id=?')->execute([$profile,$id]);
            } else {
                foreach (['on','c','ense','cuentos'] as $field) {
                    if (isset($input[$field])) $item[$field]=$input[$field]==='1';
                }
                if (isset($input['days'])) {
                    $item['d']=array_map(static fn($n)=>(int)in_array((string)$n,$input['days'],true),range(0,6));
                }
                if (isset($input['t'])) {
                    $item['t']=trim((string)$input['t']);
                    if (mb_strlen($item['t'])>40) throw new DomainException('Invalid text.');
                }
                if (isset($input['hours'])) {
                    $hours=array_values(array_unique($input['hours']));
                    sort($hours);
                    if (!$hours || ($item['k']==='dor' && count($hours)!==1) || count($hours)>24) throw new DomainException('Invalid schedule.');
                    $item['h']=$hours;
                    if (!isset($input['on'])) $item['on']=true;
                }
                if (isset($input['hasta'])) $item['hasta']=(string)$input['hasta'];
                foreach ([...$item['h'],$item['hasta']] as $hour) {
                    if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$hour)) throw new DomainException('Invalid time.');
                }
                if ($item['k']==='dor' && $item['h'][0]===$item['hasta']) throw new DomainException('Choose a different wake-up time.');
                $this->db->prepare('INSERT INTO mochi_routines(profile_id,id,settings) VALUES(?,?,?) ON CONFLICT(profile_id,id) DO UPDATE SET settings=excluded.settings')
                    ->execute([$profile,$id,json_encode($item,JSON_THROW_ON_ERROR)]);
            }
            $this->db->exec('COMMIT');
            return $id;
        } catch (\Throwable $e) {
            $this->db->exec('ROLLBACK');
            throw $e;
        }
    }
}
