<?php
declare(strict_types=1);

namespace App\Services;

use DomainException;
use PDO;

final class MochiFamilyVideos
{
    public function __construct(private PDO $db) {}

    public function options(int $profile): array
    {
        $q=$this->db->prepare('SELECT video_key,enabled,finish,seconds,pinned FROM mochi_video_options WHERE profile_id=?');
        $q->execute([$profile]);
        return $q->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
    }

    public function totals(): array
    {
        return $this->db->query("SELECT owner_id,COUNT(*) AS total,SUM(bytes) AS bytes
            FROM mochi_family_videos WHERE status!='failed' GROUP BY owner_id")
            ->fetchAll(PDO::FETCH_UNIQUE | PDO::FETCH_ASSOC);
    }

    public function catalog(int $owner): array
    {
        $items=[];
        foreach ((new MochiPrograms($this->db))->catalog() as $episode) {
            $items[$episode['id']]=$episode;
        }
        $q=$this->db->prepare("SELECT * FROM mochi_family_videos WHERE owner_id=? AND status='saved' ORDER BY created_at DESC");
        $q->execute([$owner]);
        foreach ($q as $row) $items[$row['id']]=$row;
        return $items;
    }

    public function toggle(int $owner,int $profile,string $key,bool $enabled): void
    {
        (new MochiFamilyService($this->db))->child($owner,$profile);
        if (!isset($this->catalog($owner)[$key])) throw new DomainException('Video unavailable.');
        $this->db->prepare('INSERT INTO mochi_video_options(profile_id,video_key,enabled) VALUES(?,?,?)
            ON CONFLICT(profile_id,video_key) DO UPDATE SET enabled=excluded.enabled')
            ->execute([$profile,$key,(int)$enabled]);
    }

    public function weekly(int $profile,array $progress): array
    {
        $hidden=array_keys(array_filter($this->options($profile),fn($option)=>!$option['enabled']));
        return (new MochiPrograms($this->db))->available($progress,$hidden);
    }
}
