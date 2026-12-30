<?php
declare(strict_types=1);

namespace App\Services;

use DomainException;
use PDO;

final class MochiDrawingTemplates
{
    public function __construct(private PDO $db) {}

    public function all(bool $published=true): array
    {
        $sql='SELECT id,name_es,name_en,regions,published FROM mochi_drawing_templates';
        if ($published) $sql.=' WHERE published=1';
        $items=$this->db->query($sql.' ORDER BY id DESC')->fetchAll(PDO::FETCH_ASSOC);
        foreach ($items as &$item) $item['regions']=json_decode($item['regions'],true,512,JSON_THROW_ON_ERROR);
        return $items;
    }

    public function create(int $adult,array $input): void
    {
        if ((new MochiFamilyService($this->db))->adult($adult)!==1) throw new DomainException('Administrator required.');
        $es=trim((string)($input['name_es']??''));
        $en=trim((string)($input['name_en']??''));
        $regions=json_decode((string)($input['regions']??''),true);
        if ($es==='' || $en==='' || mb_strlen($es)>50 || mb_strlen($en)>50 || !is_array($regions)
            || !array_is_list($regions) || count($regions)<4 || count($regions)>8) {
            throw new DomainException('Invalid drawing template.');
        }
        $parts=[];
        foreach ($regions as $part) {
            $points=$part['points']??null;
            $colors=$part['colors']??null;
            $nameEs=trim((string)($part['es']??''));
            $nameEn=trim((string)($part['en']??''));
            if ($nameEs==='' || $nameEn==='' || mb_strlen($nameEs)>50 || mb_strlen($nameEn)>50
                || !is_array($points) || !array_is_list($points) || count($points)<6 || count($points)>8192 || count($points)%2
                || !is_array($colors) || !array_is_list($colors) || count($colors)!==2 || $colors[0]===$colors[1]) {
                throw new DomainException('Invalid drawing region.');
            }
            foreach ($points as $point) if (!is_int($point) || $point<0 || $point>480) throw new DomainException('Invalid point.');
            foreach ($colors as $color) if (!is_int($color) || $color<0 || $color>9) throw new DomainException('Invalid color.');
            $parts[]=['es'=>$nameEs,'en'=>$nameEn,'points'=>$points,'colors'=>$colors];
        }
        $sql='INSERT INTO mochi_drawing_templates(name_es,name_en,regions,published) VALUES(?,?,?,?)';
        $this->db->prepare($sql)->execute([$es,$en,json_encode($parts,JSON_THROW_ON_ERROR),($input['publish']??'')==='1'?1:0]);
    }

    public function publish(int $adult,int $id): void
    {
        if ((new MochiFamilyService($this->db))->adult($adult)!==1) throw new DomainException('Administrator required.');
        $this->db->prepare('UPDATE mochi_drawing_templates SET published=1 WHERE id=?')->execute([$id]);
    }
}
