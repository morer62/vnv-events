<?php

use App\Repositories\CrmLeadRepository;
use App\Repositories\CrmCategoryRepository;
use App\Repositories\CrmStatusRepository;
use App\Services\AssignedCrmLeads;
use App\Services\LoginService;
use App\Utils\LocationUtils;
use App\Utils\MessageUtil;
use App\Utils\TemplateResponse;
use App\Utils\Router;
use App\Utils\UserContext;

$router = new Router();

$router->get(function () {
    $context = UserContext::get();

    $user         = LoginService::getSession();
    $leadRepo     = new CrmLeadRepository();
    $categoryRepo = new CrmCategoryRepository();
    $statusRepo   = new CrmStatusRepository();
    $scope = AssignedCrmLeads::scope();

    if (isset($_GET["export_template"]) && $_GET["export_template"] === "1") {
        header("Content-Type: text/csv");
        header("Content-Disposition: attachment; filename=crm_leads_template.csv");
        $output = fopen("php://output", "w");
        
        fputcsv($output, ["Name", "Email", "Phone", "Address", "Status", "Category", "Language", "Comments"]);
        
        fclose($output);
        exit;
    }

    if (isset($_GET["export"]) && $_GET["export"] === "1") {
        $filters = ['id_user' => $scope['id_user']];
        foreach (['name', 'email'] as $field) {
            if (is_string($_GET[$field] ?? null) && $_GET[$field] !== '') {
                $filters[$field] = $_GET[$field];
            }
        }
        if ((int)($_GET['status'] ?? 0) > 0) {
            $filters['id_status'] = (int)$_GET['status'];
        }
        $filters['archived'] = ($_GET['archived'] ?? 'NO') === 'YES' ? 'YES' : 'NO';

        header('Content-Type: text/csv');
        header('Content-Disposition: attachment; filename=crm_leads_export.csv');
        $output = fopen('php://output', 'w');
        $statuses = array_column($statusRepo->getAll(), 'name', 'id');
        $categories = array_column($categoryRepo->getAllByInstitutionOwner($scope['id_owner']), 'name', 'id');
        fputcsv($output, ['Name', 'Email', 'Phone', 'Address', 'Status', 'Category', 'Language', 'Comments']);

        for ($page = 1; ; $page++) {
            $result = $leadRepo->paginateAndFilterByInstitutionOwner($scope['id_owner'], $filters, $page, 250);
            foreach ($result['data'] as $lead) {
                fputcsv($output, [
                    $lead->name, $lead->email, $lead->phone, $lead->address,
                    $statuses[$lead->id_status] ?? 'N/A', $categories[$lead->id_category] ?? 'N/A',
                    $lead->languaje ?? 'english', $lead->comments ?? '',
                ]);
            }
            if ($page >= $result['last_page']) {
                break;
            }
        }
        fclose($output);
        exit;
    }

    $searchName   = $_GET["name"]  ?? null;
    $searchEmail  = $_GET["email"] ?? null;
    $filterStatus = $_GET["status"] ?? null;
    $filterArchived = $_GET["archived"] ?? "NO";

    $filterArchived = $filterArchived === 'YES' ? 'YES' : 'NO';
    $activeLeads = $leadRepo->paginateAndFilter($scope + ['archived' => 'NO'], 1, 1);
    $archivedLeads = $leadRepo->paginateAndFilter($scope + ['archived' => 'YES'], 1, 1);
    $displayFilters = $scope + ['archived' => $filterArchived];
    if (is_string($searchName) && $searchName !== '') $displayFilters['name'] = $searchName;
    if (is_string($searchEmail) && $searchEmail !== '') $displayFilters['email'] = $searchEmail;
    if ((int)$filterStatus > 0) $displayFilters['id_status'] = (int)$filterStatus;
    $page = max(1, (int)($_GET['page'] ?? 1));
    $leadsToShow = $leadRepo->paginateAndFilterByInstitutionOwner(
        $scope['id_owner'], array_diff_key($displayFilters, ['id_owner' => true]), $page, 100
    );
    $categories = $categoryRepo->getAllByInstitutionOwner($scope['id_owner']);

    $statuses   = $statusRepo->getAll();

    return TemplateResponse::render(__DIR__ . "/index.twig", [
        ...$context,
        "leads"         => $leadsToShow["data"],
        "active_leads_count" => $activeLeads["total"],
        "archived_leads_count" => $archivedLeads["total"],
        "categories"    => $categories,
        "statuses"      => $statuses,
        "team_users"    => [],
        "users"         => [],
        "filter_name"   => $searchName,
        "filter_email"  => $searchEmail,
        "filter_status" => $filterStatus,
        "filter_archived" => $filterArchived,
        "session_level" => $user->getLevel(),
        "session_user"  => $user,
        "session_message" => $_SESSION['message'] ?? null
    ]);
    
    if (isset($_SESSION['message'])) {
        unset($_SESSION['message']);
    }
});

$router->post(function () {
    $scope = AssignedCrmLeads::scope();
    $repo = new CrmLeadRepository();

    if (isset($_POST['action'])) {
        http_response_code(403);
        exit('This action is available to administrators only.');
    }

            if (isset($_FILES["csv_file"]) && $_FILES["csv_file"]["tmp_name"]) {
            $file = $_FILES["csv_file"]["tmp_name"];
            $handle = fopen($file, "r");

            $header = fgetcsv($handle, 1000, ",");
            $errors = [];
            $rows   = [];

        $categories = (new CrmCategoryRepository())->getAllByInstitutionOwner($scope["id_owner"]);
        $statuses   = (new CrmStatusRepository())->getAll();

        $catIndex = [];
        foreach ($categories as $c) $catIndex[strtolower(trim($c->name))] = $c->id;

        $statusIndex = [];
        foreach ($statuses as $s) $statusIndex[strtolower(trim($s->name))] = $s->id;

        $rowNumber = 0;
        while (($data = fgetcsv($handle, 1000, ",")) !== false) {
            $rowNumber++;
            $fieldCount = count($data);
            
            if ($fieldCount < 6) {
                $errors[] = "Row $rowNumber: Invalid format - expected at least 6 fields, got $fieldCount";
                continue;
            }
            
            [$name, $email, $phone, $address, $statusName, $categoryName] = $data;
            
            // Validar campos obligatorios
            $rowErrors = [];
            
            if (empty(trim($name))) {
                $rowErrors[] = "Name is empty";
            }
            if (empty(trim($email))) {
                $rowErrors[] = "Email is empty";
            }
            if (empty(trim($phone))) {
                $rowErrors[] = "Phone is empty";
            }
            if (empty(trim($address))) {
                $rowErrors[] = "Address is empty";
            }
            
            if (!empty($rowErrors)) {
                $errors[] = "Row $rowNumber: " . implode(", ", $rowErrors);
                continue;
            }
            
            $language = $fieldCount > 6 ? trim($data[6] ?? 'english') : 'english';
            $comments = $fieldCount > 7 ? trim($data[7] ?? '') : '';

            if (empty(trim($statusName))) {
                $statusName = "To Be Contacted";
            }
            
            if (empty(trim($categoryName))) {
                $categoryName = "General";
            }

            $normalizedStatus   = strtolower(trim($statusName));
            $normalizedCategory = strtolower(trim($categoryName));

            $id_status   = $statusIndex[$normalizedStatus] ?? null;
            $id_category = $catIndex[$normalizedCategory] ?? null;

            if (!$id_status)   $errors[] = "Row $rowNumber: Status not found: '$statusName'";
            if (!$id_category) $errors[] = "Row $rowNumber: Category not found: '$categoryName'";

            $allowedLangs = ["english", "spanish", "portuguese", "french", "other"];
            if (!in_array(strtolower($language), $allowedLangs)) {
                $language = 'english';
            }

            $rows[] = [
                "name"        => trim($name),
                "email"       => trim($email),
                "phone"       => trim($phone),
                "address"     => trim($address),
                "id_status"   => $id_status,
                "id_category" => $id_category,
                "languaje"    => strtolower($language),
                "comments"    => mb_substr($comments, 0, 240)
            ];
        }

        fclose($handle);
        
        if (count($errors)) {
            $errorMessage = "CSV Import Failed!\n\n";
            $errorMessage .= "Please fix the following errors:\n";
            $errorMessage .= implode("\n", $errors);
            $errorMessage .= "\n\nTip: Make sure all required fields are filled and status/category names match exactly with your system.";
            
            $_SESSION['message'] = [
                "message" => $errorMessage,
                "title" => "CSV Import Failed",
                "type" => "error"
            ];
            
            MessageUtil::setMessage($errorMessage, "CSV Import Failed", "error");
            
            header("Location: " . $_SERVER['REQUEST_URI']);
            exit;
        }

        $repo->db->beginTransaction();
        try {
            foreach ($rows as $row) {
                if (!$repo->addWithExplicitOwner($row + $scope)) {
                    throw new RuntimeException('Could not import the CSV.');
                }
            }
            $repo->db->commit();
        } catch (Throwable $e) {
            $repo->db->rollback();
            MessageUtil::setMessage('The CRM could not import the CSV. No leads were added.');
            LocationUtils::reload();
        }

        MessageUtil::setMessage("Leads imported successfully.");
        LocationUtils::reload();
    }

    if (isset($_POST['id'])) {
        $id = (int)$_POST['id'];
        $changed = $repo->releaseAssignment($id, $scope['id_owner'], $scope['id_user']);
        MessageUtil::setMessage($changed ? 'Lead returned to the CRM owner.' : 'Lead not found.');
        LocationUtils::reload();
    }
});

$router->run();
