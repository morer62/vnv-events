<?php
declare(strict_types=1);

namespace App\Services;

use PDO;
use DomainException;

final class MochiGameLevels
{
    public const NAMES=[
        'pandilla'=>['Pandilla Mochi',"Mochi's Crew"], 'memoria'=>['Memoria de Mochi','Mochi Memory'],
        'lengua'=>['La lengua de Mochi','Mochi Swing'],
        'tubos'=>['Tubos de colores','Color Tubes'], 'autobuses'=>['Autobuses locos','Crazy Buses'],
        'vuelta'=>['La vuelta de los amigos','Friends Go Round'],
        'arcoiris'=>['Bolita Arcoíris','Rainbow Ball'], 'fruit'=>['Fruta Pum','Fruit Pop'], 'buddies'=>['Bloquecitos','Block Buddies'],
        'leap'=>['Salta hojas','Lily Leap'],
        'cars'=>['Carritos','Cars'], 'brinca'=>['Brinca Mochi','Mochi Hop'], 'fila'=>['La fila de amigos','Friends in Line'],
        'neon'=>['Carritos Neón','Neon Cars'], 'aventura'=>['La aventura de Mochi',"Mochi's Adventure"],
        'encierra'=>['Encierra la bolita','Trap the Ball'], 'blocks'=>['Rompebloques','Block Buster'],
        'flight'=>['Vuelo de Mochi','Mochi Flies'], 'bouncing-ball'=>['Pelota saltarina','Bouncy Ball'],
        'color-balloons'=>['Fiesta de globos','Balloon Party'], 'stars'=>['Patrulla estelar','Star Patrol'],
    ];

    public function __construct(private PDO $db) {}

    private function run(string $sql,array $args): \PDOStatement
    {
        $q=$this->db->prepare($sql);
        $q->execute($args);
        return $q;
    }

    public function overrides(int $profile): array
    {
        return $this->run('SELECT game,level FROM mochi_level_positions WHERE profile_id=?',[$profile])->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    public function resets(int $profile): array
    {
        return $this->run('SELECT game,previous,applied FROM mochi_level_resets WHERE profile_id=? AND expires>?',[$profile,time()])
            ->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);
    }

    private function playing(int $profile,string $game): bool
    {
        $q=$this->run("SELECT 1 FROM mochi_play_sessions WHERE profile_id=? AND status IN ('ACTIVE','PAUSED') AND device_access=1
            AND expires_at>? AND json_extract(checkpoint,'$.phase')='ARCADE' AND json_extract(checkpoint,'$.content')=? LIMIT 1",
            [$profile,time(),$game]);
        return (bool)$q->fetchColumn();
    }

    private function apply(int $profile,string $game,int $level): void
    {
        $this->run('INSERT INTO mochi_level_positions(profile_id,game,level) VALUES(?,?,?)
            ON CONFLICT(profile_id,game) DO UPDATE SET level=excluded.level',[$profile,$game,$level]);
        $this->run('UPDATE mochi_endless SET checkpoint=0,playing=0 WHERE profile_id=? AND game=?',[$profile,$game]);
    }

    public function pending(int $profile): void
    {
        $pending=$this->run('SELECT game FROM mochi_level_resets WHERE profile_id=? AND applied=0',[$profile])->fetchAll(PDO::FETCH_COLUMN);
        foreach ($pending as $game) {
            if ($this->playing($profile,$game)) continue;
            $level=(new MochiActivities($this->db))->map($profile,$game)['n'];
            $this->apply($profile,$game,1);
            $this->run('UPDATE mochi_level_resets SET applied=1,previous=?,expires=? WHERE profile_id=? AND game=?',
                [$level,time()+604800,$profile,$game]);
        }
    }

    public function change(int $profile,string|array $key,bool $undo): array
    {
        $keys=$key==='all'?array_keys(self::NAMES): (is_array($key)?$key:[$key]);
        if (!$keys || count($keys)>count(self::NAMES)) throw new DomainException('Unknown game.');
        foreach ($keys as $game) {
            if (!is_string($game) || !isset(self::NAMES[$game])) throw new DomainException('Unknown game.');
        }
        $keys=array_unique($keys);
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $saved=$this->resets($profile);
            $activities=new MochiActivities($this->db);
            $deferred=false;
            foreach ($keys as $game) {
                if ($undo) {
                    if (!isset($saved[$game])) continue;
                    if ($saved[$game]['applied']) $this->apply($profile,$game,(int)$saved[$game]['previous']);
                    $this->run('DELETE FROM mochi_level_resets WHERE profile_id=? AND game=?',[$profile,$game]);
                    continue;
                }
                $level=$activities->map($profile,$game)['n'];
                $active=$this->playing($profile,$game);
                if ($level===1 && !$active) continue;
                $deferred=$deferred || $active;
                if (!$active) $this->apply($profile,$game,1);
                $this->run('INSERT INTO mochi_level_resets(profile_id,game,previous,applied,expires) VALUES(?,?,?,?,?)
                    ON CONFLICT(profile_id,game) DO UPDATE SET previous=excluded.previous,applied=excluded.applied,expires=excluded.expires',
                    [$profile,$game,$level,(int)!$active,time()+604800]);
            }
            $this->db->exec('COMMIT');
            return ['pending'=>$deferred];
        } catch (\Throwable $e) {
            $this->db->exec('ROLLBACK');
            throw $e;
        }
    }

    public function advance(int $profile,string $game,int $next): void
    {
        $this->run('UPDATE mochi_level_positions SET level=MAX(level,?) WHERE profile_id=? AND game=?',[$next,$profile,$game]);
    }
}
