<?php

use App\Repositories\CrmLeadRepository;
use App\Repositories\CrmLeadStatusHistoryRepository;
use App\Repositories\CrmStatusRepository;
use App\Repositories\UserRepository;
use App\Services\AssignedCrmLeads;
use App\Utils\LocationUtils;
use App\Utils\MessageUtil;
use App\Utils\Router;
use App\Utils\TemplateResponse;
use App\Utils\UserContext;

$router = new Router();

$router->get(function () {
    $scope = AssignedCrmLeads::scope();
    $leadId = (int)($_GET['id'] ?? 0);
    $lead = (new CrmLeadRepository())->getOneByIdAndOwner($leadId, $scope['id_owner'], $scope['id_user']);
    if (!$lead) {
        MessageUtil::setMessage('Lead not found.');
        LocationUtils::redirectInternal('panel/planner-hub/management/crm/lead');
    }

    $history = (new CrmLeadStatusHistoryRepository())->getByLeadId($leadId, $scope['id_owner']);
    $userRepo = new UserRepository();
    foreach ($history as $record) {
        $person = $record->id_user ? $userRepo->getOne(['id' => (int)$record->id_user]) : null;
        $record->user_name = $person->name ?? '—';
    }

    return TemplateResponse::render(__DIR__ . '/index.twig', [
        ...UserContext::get(),
        'history' => $history,
        'lead_id' => $leadId,
        'statuses' => (new CrmStatusRepository())->getAll(),
        'lead_name' => $lead->name,
    ]);
});

$router->post(function () {
    $scope = AssignedCrmLeads::scope();
    $leadId = (int)($_GET['id'] ?? 0);
    $newStatusId = (int)($_POST['new_status'] ?? 0);
    $status = $newStatusId > 0 ? (new CrmStatusRepository())->getOne(['id' => $newStatusId]) : null;
    if (!$status || $leadId <= 0) {
        MessageUtil::setMessage('Select a valid lead status.');
        LocationUtils::reload();
    }

    $repo = new CrmLeadRepository();
    $history = new CrmLeadStatusHistoryRepository();
    $history->db = $repo->db;
    $archive = ($_POST['archive_automatically'] ?? '') === '1';
    $repo->db->beginTransaction();
    try {
        $lead = $repo->getOneByIdAndOwner($leadId, $scope['id_owner'], $scope['id_user'], true);
        if (!$lead) {
            $repo->db->rollback();
            MessageUtil::setMessage('Lead not found.');
            LocationUtils::redirectInternal('panel/planner-hub/management/crm/lead');
        }

        $comment = is_string($_POST['comment'] ?? null) ? trim($_POST['comment']) : '';
        $history->recordForOwner([
            'id_lead' => $leadId, 'old_status' => $lead->id_status, 'new_status' => $status->name,
            'comment' => $comment, 'id_user' => $scope['id_user'], 'id_owner' => $scope['id_owner'],
        ]);

        $changes = ['id_status' => $newStatusId];
        if ($archive) {
            $changes['archived'] = 'YES';
        }
        if (!$repo->update($changes, ['id' => $leadId] + $scope)) {
            throw new RuntimeException('Unable to update lead status.');
        }
        $repo->db->commit();
        MessageUtil::setMessage($archive ? 'Lead status updated and archived.' : 'Lead status updated.');
    } catch (Throwable $e) {
        $repo->db->rollback();
        MessageUtil::setMessage('The CRM could not update this lead.');
    }
    LocationUtils::reload();
});

$router->run();
