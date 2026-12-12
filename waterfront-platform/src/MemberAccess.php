<?php
declare(strict_types=1);

/** Existing signed terms and courtesy terms govern access independently of checkout flags. */
final class MemberAccess
{
    public function __construct(private readonly PDO $db) {}

    public static function activeSql(string $alias, int $now): string
    {
        if (!preg_match('/\A[a-z][a-z0-9_]*\z/D',$alias)) throw new InvalidArgumentException('Bad SQL alias.');
        $member="$alias.id";
        return "($alias.role='member' AND $alias.status='active' AND $alias.verified_at IS NOT NULL AND (
            (NOT EXISTS (SELECT 1 FROM club_membership_terms ma WHERE ma.user_id=$member)
             AND NOT EXISTS (SELECT 1 FROM club_complimentary_terms ca WHERE ca.user_id=$member))
            OR EXISTS (SELECT 1 FROM club_membership_terms mb WHERE mb.user_id=$member AND mb.starts_at<=$now AND mb.ends_at>$now)
            OR EXISTS (SELECT 1 FROM club_complimentary_terms cb WHERE cb.user_id=$member AND cb.starts_at<=$now AND cb.ends_at>$now)))";
    }

    private function query(string $sql,array $args): PDOStatement
    {
        $stmt=$this->db->prepare($sql);
        $stmt->execute($args);
        return $stmt;
    }

    public function active(string $id): bool
    {
        return (bool)$this->query('SELECT 1 FROM club_users u WHERE u.id=? AND '.self::activeSql('u',time()),[$id])->fetchColumn();
    }

    /** Show a confirmed extension without presenting it as today's term. */
    public function nextExpiry(string $id, int $currentExpiry): ?int
    {
        $value=$this->query("SELECT MAX(ends_at) FROM (
            SELECT ends_at FROM club_membership_terms WHERE user_id=? AND starts_at=?
            UNION ALL
            SELECT ends_at FROM club_complimentary_terms WHERE user_id=? AND starts_at=?
        ) next_term", [$id,$currentExpiry,$id,$currentExpiry])->fetchColumn();
        return $value===null || $value===false ? null : (int)$value;
    }

    public function term(string $id, bool $sponsor=false): ?array
    {
        $paid=$sponsor
            ? "SELECT starts_at,ends_at,'agreement' AS source FROM club_sponsor_terms WHERE user_id=?"
            : "SELECT t.starts_at,t.ends_at,COALESCE(g.grant_type,'agreement') AS source FROM club_membership_terms t
               LEFT JOIN club_manual_membership_grants g ON g.term_id=t.id WHERE t.user_id=?";
        $where=$sponsor?" AND program='sponsor'":'';
        $now=time();
        $row=$this->query("SELECT starts_at,ends_at,source FROM ($paid UNION ALL
            SELECT starts_at,ends_at,'complimentary' AS source FROM club_complimentary_terms WHERE user_id=?$where) terms
            ORDER BY CASE WHEN starts_at<=? AND ends_at>? THEN 0 WHEN starts_at>? THEN 1 ELSE 2 END,
                CASE WHEN starts_at>? THEN starts_at ELSE 0 END,ends_at DESC LIMIT 1",
            [$id,$id,$now,$now,$now,$now])->fetch();
        if (!$row) return null;
        return [
            'starts_at'=>(int)$row['starts_at'],'ends_at'=>(int)$row['ends_at'],
            'state'=>(int)$row['starts_at']>$now?'scheduled':((int)$row['ends_at']<=$now?'expired':'active'),
            'complimentary'=>$row['source']==='complimentary',
        ];
    }
}
