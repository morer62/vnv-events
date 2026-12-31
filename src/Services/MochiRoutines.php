<?php
declare(strict_types=1);

namespace App\Services;

use DomainException;
use PDO;

final class MochiRoutines
{
    public function __construct(private PDO $db) {}

    public function list(int $profile): array
    {
        $items=[];
        foreach (['des'=>'07:30','alm'=>'12:30','cen'=>'18:30','ban'=>'10:00','hab'=>'17:00','dor'=>'20:00'] as $key=>$hour) {
            $items[$key]=['k'=>$key,'on'=>false,'h'=>[$hour],'d'=>array_fill(0,7,1),'c'=>false,'ense'=>true,'cuentos'=>true,'hasta'=>'07:00','t'=>''];
        }
        $query=$this->db->prepare('SELECT id,settings FROM mochi_routines WHERE profile_id=? ORDER BY id');
        $query->execute([$profile]);
        foreach ($query->fetchAll(PDO::FETCH_ASSOC) as $row) {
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
