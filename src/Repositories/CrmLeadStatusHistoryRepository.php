<?php

namespace App\Repositories;

class CrmLeadStatusHistoryRepository extends BaseRepository
{
    public function __construct()
    {
        $this->db = new Connection();
        $this->table = 'crm_lead_status_history';
    }

    public function getByLeadId(int $leadId, ?int $ownerId = null): array
    {
        if ($ownerId === null) {
            return $this->getAllBy(['id_lead' => $leadId]);
        }
        $this->db->query("SELECT * FROM {$this->table} WHERE id_lead = :lead AND (id_owner = :owner OR id_owner IS NULL) ORDER BY id DESC");
        $this->db->bind(':lead', $leadId);
        $this->db->bind(':owner', $ownerId);
        return $this->db->fetchAll();
    }

    public function recordForOwner(array $data): void
    {
        $this->db->query("INSERT INTO {$this->table} (id_lead, old_status, new_status, comment, id_user, id_owner)
            VALUES (:id_lead, :old_status, :new_status, :comment, :id_user, :id_owner)");
        foreach (['id_lead', 'old_status', 'new_status', 'comment', 'id_user', 'id_owner'] as $field) {
            $this->db->bind(':' . $field, $data[$field]);
        }
        $this->db->execute();
    }
}
