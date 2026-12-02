<?php

use App\Repositories\CrmLeadRepository;
use App\Repositories\CrmCategoryRepository;
use App\Repositories\CrmStatusRepository;
use App\Services\AssignedCrmLeads;
use App\Utils\LocationUtils;
use App\Utils\MessageUtil;
use App\Utils\Router;
use App\Utils\TemplateResponse;
use App\Utils\UserContext;

$router = new Router();

$router->get(function () {
    $scope = AssignedCrmLeads::scope();
    $leadRepo = new CrmLeadRepository();
    $context = UserContext::get();

    $categoryRepo = new CrmCategoryRepository();
    $statusRepo   = new CrmStatusRepository();

    $id = $_GET["id"] ?? null;
    if (!$id) {
        LocationUtils::redirectInternal("panel/planner-hub/management/crm");
    }

    $lead = $leadRepo->getOneByIdAndOwner((int)$id, $scope['id_owner'], $scope['id_user']);
    $categories = $categoryRepo->getAllByInstitutionOwner($scope['id_owner']);

    if (!$lead) {
        MessageUtil::setMessage("Lead not found.");
        LocationUtils::redirectInternal("panel/planner-hub/management/crm/lead");
    }

    return TemplateResponse::render(__DIR__ . "/index.twig", [
        ...$context,
        "lead"       => $lead,
        "categories" => $categories,
        "statuses"   => $statusRepo->getAll()
    ]);
});

$router->post(function () {
    $scope = AssignedCrmLeads::scope();
    $leadRepo = new CrmLeadRepository();
    $context = UserContext::get();

    $id         = $_POST["id"] ?? null;
    $name       = trim($_POST["name"] ?? "");
    $email      = trim($_POST["email"] ?? "");
    $phone      = trim($_POST["phone"] ?? "");
    $address    = $_POST["address"] ?? "";
    $idCategory = $_POST["id_category"] ?? null;

    $languaje = strtolower(trim($_POST["languaje"] ?? "english"));
    $comments = trim($_POST["comments"] ?? "");

    $allowedLangs = ["english","spanish","portuguese","french","other"];
    if (!in_array($languaje, $allowedLangs, true)) {
        $languaje = "english";
    }
    if (mb_strlen($comments) > 240) {
        $comments = mb_substr($comments, 0, 240);
    }

    if (!$id || $name === "") {
        MessageUtil::setMessage("Name is required.");
        LocationUtils::reload();
    }

    $lead = $leadRepo->getOneByIdAndOwner((int)$id, $scope['id_owner'], $scope['id_user']);
    if (!$lead) {
        MessageUtil::setMessage('Lead not found.');
        LocationUtils::redirectInternal('panel/planner-hub/management/crm/lead');
    }
    if (!(new CrmCategoryRepository())->getOneByIdAndOwner((int)$idCategory, $scope['id_owner'])) {
        MessageUtil::setMessage('Select a category from your CRM.');
        LocationUtils::reload();
    }

    $saved = $leadRepo->update([
        "name"        => $name,
        "email"       => $email,
        "phone"       => $phone,
        "address"     => $address,
        "languaje"    => $languaje,
        "comments"    => $comments,
        "id_category" => $idCategory
    ], ["id" => (int)$id] + $scope);
    if (!$saved) {
        MessageUtil::setMessage('The CRM could not save the lead.');
        LocationUtils::reload();
    }

    MessageUtil::setMessage("Lead updated successfully.");
    LocationUtils::redirectInternal("panel/planner-hub/management/crm/lead");
});

$router->run();
