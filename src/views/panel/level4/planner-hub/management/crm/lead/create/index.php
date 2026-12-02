<?php

use App\Repositories\CrmCategoryRepository;
use App\Repositories\CrmLeadRepository;
use App\Services\AssignedCrmLeads;
use App\Utils\LocationUtils;
use App\Utils\MessageUtil;
use App\Utils\TemplateResponse;
use App\Utils\Router;

$router = new Router();

$router->get(function () {
    $scope = AssignedCrmLeads::scope();
    $categories = (new CrmCategoryRepository())->getAllByInstitutionOwner($scope['id_owner']);

    return TemplateResponse::render(__DIR__ . "/index.twig", [
        "categories" => $categories
    ]);
});

$router->post(function () {
    $scope = AssignedCrmLeads::scope();
    $repo = new CrmLeadRepository();

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $address = $_POST["address"] ?? "";
    $categoryId = $_POST["category_id"] ?? null;

    // Nuevos campos
    $languaje = strtolower(trim($_POST["languaje"] ?? "english"));
    $comments = trim($_POST["comments"] ?? "");

    // Normalización/seguridad simple
    $allowedLangs = ["english","spanish","portuguese","french","other"];
    if (!in_array($languaje, $allowedLangs, true)) {
        $languaje = "english";
    }
    if (mb_strlen($comments) > 240) {
        $comments = mb_substr($comments, 0, 240);
    }

    if (empty($name) || empty($email) || empty($phone) || !$categoryId) {
        MessageUtil::setMessage("All fields are required.");
        LocationUtils::reload();
    }

    if (!(new CrmCategoryRepository())->getOneByIdAndOwner((int)$categoryId, $scope['id_owner'])) {
        MessageUtil::setMessage('Select a category from your CRM.');
        LocationUtils::reload();
    }
    $existing = $repo->getOneWithoutOwnership($scope + ['email' => $email]);

    if ($existing) {
        MessageUtil::setMessage("A lead with this email already exists.");
        LocationUtils::reload();
    }

    $dataToInsert = [
        "name"        => $name,
        "email"       => $email,
        "phone"       => $phone,
        "address"     => $address,
        "languaje"    => $languaje,
        "comments"    => $comments,
        "id_category" => $categoryId,
        "id_status"   => 1,
    ] + $scope;

    if (!$repo->addWithExplicitOwner($dataToInsert)) {
        MessageUtil::setMessage('The CRM could not save the lead.');
        LocationUtils::reload();
    }

    MessageUtil::setMessage("Lead created successfully.");
    LocationUtils::redirectInternal("panel/planner-hub/management/crm/lead");
});

$router->run();
