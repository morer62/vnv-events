<?php

use App\Services\LoginService;
use App\Utils\LocationUtils;
use App\Utils\MessageUtil;
use App\Utils\Router;
use App\Utils\TemplateResponse;
use App\Utils\UserContext;
use App\Repositories\OrdersRepository;
use App\Repositories\UserRepository;
use App\Repositories\OrdersContractRepository;
use App\Repositories\OrdersServiceRepository;
use App\Repositories\OrdersServicesAssignedRepository;
use App\Repositories\OrdersPaymentSplitRepository;
use App\Services\NotificationService;
use App\Services\ManagerAvailabilityService;
use App\Services\GourmetToGoOrder;
use App\Services\ArchivedOrderService;
use App\Repositories\Connection;



$router = new Router();

$router->get(callback: function () {
    $context = UserContext::get();

   

    $repo = new OrdersRepository();
    $usersRepo = new UserRepository();
    $contractsRepo = new OrdersContractRepository();
    $servicesRepo = new OrdersServiceRepository();
    $assignedRepo = new OrdersServicesAssignedRepository();
    $docRepo = new \App\Repositories\DocumentsLogsRepository();
    $user = LoginService::getSession();

    $id = $_GET["id"] ?? null;
    if (!$id) LocationUtils::redirectInternal("panel/orders/home");

    if ($user->getLevel() === 4) {
        $currentInstitutionId = $_SESSION['current_institution_id'] ?? null;
        
        if ($currentInstitutionId) {
            $institutionRepo = new \App\Repositories\InstitutionProfileRepository();
            $institution = $institutionRepo->getById($currentInstitutionId);
            
            if ($institution && $institution->id_owner) {
                $order = $repo->getOneByIdAndOwner($id, $institution->id_owner);
            } else {
                $order = null;
            }
        } else {
            $order = null;
        }
    } else {
        $order = $repo->getOne(["id" => $id]);
        
        if ($order && $order->id_user != $user->getId() && $order->id_owner != $user->getOwner()) {
            $order = null;
        }
    }

    if (!$order) {
        MessageUtil::setMessage("Order not found.");
        LocationUtils::redirectInternal("panel/planner-hub/management/orders/orders");
    }

    // Verificar si el contrato ya está firmado
    $docs = $docRepo->getAllBy(["id_order" => $order->id]);
    $contractSigned = false;
    foreach ($docs as $doc) {
        if ($doc->doc_type === 'contract_signed') {
            $contractSigned = true;
            break;
        }
    }

    // Verificar si la orden puede ser modificada basándose en el estado de pago
    $canModify = true;
    $modificationMessage = "";
    $limitedEdit = false; // permitir editar solo fecha, dirección, hora de inicio y contrato
    $contractEditable = !$contractSigned; // No editar contrato si ya está firmado
    
    if ($order->status_workflow === 'INVOICE_PARTIAL' || $order->status_workflow === 'INVOICE_PAID') {
        $canModify = false;
        $limitedEdit = true;
        $modificationMessage = "⚠️ This order has received payments. Administrative details and the payment schedule remain editable; services, prices, discounts, tax, client, and signed contract stay protected.";
        $contractEditable = false;
    } elseif ($contractSigned) {
        $modificationMessage = "⚠️ The contract has been signed. Contract selection cannot be modified.";
    }

    if ($user->getLevel() === 4) {
        $currentInstitutionId = $_SESSION['current_institution_id'] ?? null;
        if ($currentInstitutionId) {
            $institutionRepo = new \App\Repositories\InstitutionProfileRepository();
            $institution = $institutionRepo->getById($currentInstitutionId);
            if ($institution && $institution->id_owner) {
                $clients = $usersRepo->getAllAssociatedClients($institution->id_owner);
                $contracts = $contractsRepo->getAllByInstitutionOwner($institution->id_owner);
                $services = $servicesRepo->getAllByInstitutionOwner($institution->id_owner, 0);
            } else {
                $clients = [];
                $contracts = [];
                $services = [];
            }
        } else {
            $clients = [];
            $contracts = [];
            $services = [];
        }
    } else {
        $clients = $usersRepo->getAllAssociatedClients($user->getOwner());
        $contracts = $contractsRepo->getAllBy([...LoginService::getOwnerAsArray()]);
        $services = $servicesRepo->getAllBy([...LoginService::getOwnerAsArray(), "is_archived" => 0]);
    }

    $managerDb = new Connection();
    $managerDb->query("SELECT DISTINCT u.id,u.name,u.lastname,u.email,u.level FROM users u LEFT JOIN event_manager_profiles p ON p.manager_id=u.id AND p.id_owner=:owner WHERE u.is_active=1 AND ((u.id_owner=:owner AND u.level=4 AND p.is_event_manager=1) OR (u.level=1 AND (u.id=:owner OR LOWER(u.email)=LOWER(:fallback)))) ORDER BY u.level,u.name,u.lastname");
    $managerDb->bind(':owner', (int)$order->id_owner);
    $managerDb->bind(':fallback', $_ENV['VNV_DEFAULT_MANAGER_EMAIL'] ?? 'info@vnvevents.com');
    $managers = $managerDb->fetchAll();
    
    $canSetGourmet = GourmetToGoOrder::allowed($user->getLevel(), (int)$order->id_owner)
        && (int)$order->id_owner === (int)$user->getOwner();
    $isGourmet = $canSetGourmet && !empty($order->is_gourmet_to_go);
    $deliveryServiceIds = $canSetGourmet ? GourmetToGoOrder::deliveryServices((int)$order->id_owner)['fee_ids'] : [];
    $assigned = $assignedRepo->getAllBy(['id_order' => $order->id]);
    $deliveryFee = 0.0;
    if ($isGourmet) {
        $deliveryFee = array_sum(array_map(
            static fn ($line) => in_array((int)$line->id_service, $deliveryServiceIds, true) ? (float)$line->subtotal : 0.0,
            $assigned
        ));
        $assigned = GourmetToGoOrder::withoutDeliveryLines($assigned, $deliveryServiceIds, 'id_service');
    }

    return TemplateResponse::render(__DIR__ . "/index.twig", [
            ...$context,
            "order" => $order,
            "vnv_event_details" => \App\Services\OrderEventDetails::enabled((int)$order->id_owner),
            "clients" => $clients,
            "contracts" => $contracts,
            "services" => $services,
            "legacy_tip_percentage" => !empty($order->id_tip) ? (float)((new \App\Repositories\TipsRepository())->getOne(["id" => $order->id_tip])->percentage ?? 0) : 0,
            "assigned" => $assigned,
            "can_set_gourmet" => $canSetGourmet,
            "is_gourmet" => $isGourmet,
            "delivery_fee" => $deliveryFee,
            "delivery_service_ids" => $deliveryServiceIds,
            "payment_statuses" => OrdersRepository::PAYMENT_STATUSES,
            "canModify" => $canModify,
            "limitedEdit" => $limitedEdit,
            "contractEditable" => $contractEditable,
            "contractSigned" => $contractSigned,
            "modificationMessage" => $modificationMessage
            ,"canArchive" => $user->getLevel() === 1
            ,"managers" => $managers
        ]);

});

$router->post(function () {
    $context = UserContext::get();

    $id = $_POST["id"] ?? null;
    $repo = new OrdersRepository();
    $assignedRepo = new OrdersServicesAssignedRepository();
    $docRepo = new \App\Repositories\DocumentsLogsRepository();
    $user = LoginService::getSession();
    $splitRepo = new OrdersPaymentSplitRepository();
    $split = $splitRepo->getByOrder($id);

    // Verificar si la orden puede ser modificada
    if ($user->getLevel() === 4) {
        $currentInstitutionId = $_SESSION['current_institution_id'] ?? null;
        if ($currentInstitutionId) {
            $institutionRepo = new \App\Repositories\InstitutionProfileRepository();
            $institution = $institutionRepo->getById($currentInstitutionId);
            if ($institution && $institution->id_owner) {
                $order = $repo->getOneByIdAndOwner($id, $institution->id_owner);
            } else {
                $order = null;
            }
        } else {
            $order = null;
        }
    } else {
        $order = $repo->getOne(["id" => $id]);
        if ($order && $order->id_user != $user->getId() && $order->id_owner != $user->getOwner()) {
            $order = null;
        }
    }
    
    if (!$order) {
        MessageUtil::setMessage("Order not found.");
        LocationUtils::redirectInternal("panel/planner-hub/management/orders/orders");
    }

    // Verificar si el contrato ya está firmado
    $docs = $docRepo->getAllBy(["id_order" => $order->id]);
    $contractSigned = false;
    foreach ($docs as $doc) {
        if ($doc->doc_type === 'contract_signed') {
            $contractSigned = true;
            break;
        }
    }

    // Archiving is independent from payment state; payments and history are preserved.
    if (($_POST['action'] ?? '') === 'archive_order') {
        if ($user->getLevel() !== 1) {
            MessageUtil::setMessage('Only a Level 1 administrator can archive an order.', 'Archive not allowed', 'warning');
            LocationUtils::redirectInternal("panel/planner-hub/management/orders/orders/edit?id=" . (int)$order->id);
        }

        if (!(new ArchivedOrderService())->archive((int)$order->id, (int)$user->getOwner())) {
            MessageUtil::setMessage('The order could not be archived. It may already be archived.', 'Archive unavailable', 'warning');
            LocationUtils::redirectInternal("panel/planner-hub/management/orders/orders/edit?id=" . (int)$order->id);
        }

        MessageUtil::setMessage('Order archived. Payments, deposits and history remain available.', 'Order archived', 'success');
        LocationUtils::redirectInternal('panel/planner-hub/management/orders/orders/archived');
    }

    // Si ya se ha recibido pago, permitir edición limitada (fecha, dirección, hora inicio, contrato)
    $isLimited = ($order->status_workflow === 'INVOICE_PARTIAL' || $order->status_workflow === 'INVOICE_PAID');

    $canSetGourmet = GourmetToGoOrder::allowed($user->getLevel(), (int)$order->id_owner)
        && (int)$order->id_owner === (int)$user->getOwner();
    $wasGourmet = $canSetGourmet && !empty($order->is_gourmet_to_go);
    $isGourmet = $canSetGourmet && ($isLimited ? $wasGourmet : ($_POST['is_gourmet_to_go'] ?? null) === '1');
    $services = !$isLimited ? json_decode($_POST["selectedServices"] ?? "[]", true) : [];
    $endTime = $_POST['end_time'] ?? '';
    if ($isGourmet) {
        try {
            $endTime = GourmetToGoOrder::deliveryEnd((string)($_POST['start_time'] ?? ''));
            if (!$isLimited) {
                $services = GourmetToGoOrder::withDeliveryFee($services ?? [], (int)$order->id_owner, $_POST['delivery_fee'] ?? null);
            }
        } catch (DomainException $error) {
            MessageUtil::setMessage($error->getMessage(), 'Order details', 'warning');
            LocationUtils::redirectInternal('panel/planner-hub/management/orders/orders/edit?id=' . (int)$order->id);
        }
    }


    $totalTeamNeeded = isset($_POST["total_team_needed"]) ? (int) $_POST["total_team_needed"] : 0;

    // Calcular el descuento real si no es edición limitada
    $actual_discount_value = $_POST["discount_value"] ?? 0;
    if (!$isLimited) {
        // Calcular el subtotal de los servicios
        $subtotal = 0;
        foreach ($services as $service) {
            $subtotal += (float)$service['subtotal'];
        }

        // Calcular el descuento real basado en el tipo
        $discount_type = $_POST["discount_type"] ?? "amount";
        if ($discount_type === 'percent') {
            $actual_discount_value = $subtotal * (($actual_discount_value) / 100);
        }
    }

    $setupMinutes = max(0, (int)($_POST['setup_minutes'] ?? ($order->setup_minutes ?? 60)));
    $managerId = !empty($_POST['main_manager_id']) ? (int)$_POST['main_manager_id'] : null;
    $availabilityEngine = new ManagerAvailabilityService();
    $availability = $availabilityEngine->evaluate((int)$order->id_owner, (string)$_POST['event_date'], (string)$_POST['start_time'], (string)$endTime, $setupMinutes, $managerId, (int)$order->id);
    $checkId = $availabilityEngine->record((int)$order->id_owner, 'ORDER', (int)$order->id, $availability, $managerId, $user->getId());
    $overrideReason = trim((string)($_POST['availability_override_reason'] ?? ''));
    if (($availability['status'] ?? '') !== ManagerAvailabilityService::AVAILABLE && $overrideReason !== '') {
        $overrideDb=new Connection();$overrideDb->query("INSERT INTO manager_availability_overrides(id_owner,context_type,context_id,check_id,authorized_by,reason,conflict_snapshot_json) VALUES(:owner,'ORDER',:context,:check,:user,:reason,:snapshot)");$overrideDb->bind(':owner',(int)$order->id_owner);$overrideDb->bind(':context',(int)$order->id);$overrideDb->bind(':check',$checkId);$overrideDb->bind(':user',$user->getId());$overrideDb->bind(':reason',$overrideReason);$overrideDb->bind(':snapshot',json_encode($availability,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE));$overrideDb->execute();
    }
    
    // A completed event remains administratively editable. Existing payment
    // rows are never rewritten by this correction.
    $paymentSplitType = (int)($_POST['payment_split_type'] ?? $order->payment_split_type ?? 1);
    $paymentSplitType = $paymentSplitType === 2 ? 2 : 1;
    $paymentSplit1 = (int)($_POST['payment_split_percent_1'] ?? ($paymentSplitType === 1 ? 100 : ($order->payment_split_percent_1 ?? 50)));
    if ($paymentSplitType === 1) {
        $paymentSplit1 = 100;
        $paymentSplit2 = 0;
    } else {
        $paymentSplit1 = max(1, min(99, $paymentSplit1));
        $paymentSplit2 = 100 - $paymentSplit1;
    }

    if ($isLimited) {
        $data = [
            "event_date" => $_POST["event_date"],
            "start_time" => $_POST["start_time"],
            "end_time" => $endTime,
            "address" => $_POST["address"],
            "notes" => $_POST["notes"] ?? "",
            "proposal_requires_approval" => isset($_POST["proposal_requires_approval"]) ? 1 : 0,
            "setup_minutes" => $setupMinutes,
            "main_manager_id" => $managerId,
            "manager_assignment_status" => $managerId ? 'ASSIGNED' : 'PENDING',
            "availability_status" => ($availability['status']===ManagerAvailabilityService::AVAILABLE?'AVAILABLE':($overrideReason!==''?'OVERRIDDEN':$availability['status'])),
            "availability_checked_at" => date('Y-m-d H:i:s'),
            "payment_split_type" => $paymentSplitType,
            "payment_split_percent_1" => $paymentSplit1,
            "payment_split_percent_2" => $paymentSplit2,
        ];
    } else {
        $data = [
            "id_client" => $_POST["id_client"],
            "event_date" => $_POST["event_date"],
            "start_time" => $_POST["start_time"],
            "end_time" => $endTime,
            "address" => $_POST["address"],
            "discount_type" => \App\Services\OrderEventDetails::enabled((int)$order->id_owner) && empty($order->is_gourmet_to_go) && empty($isGourmet) ? 'amount' : ($_POST["discount_type"] ?? "amount"),
            "discount_value" => \App\Services\OrderEventDetails::enabled((int)$order->id_owner) && empty($order->is_gourmet_to_go) && empty($isGourmet) ? round((float)$actual_discount_value, 2) : ($_POST["discount_value"] ?? 0),
            "tax_percentage" => $_POST["tax_percentage"] ?? 0,
            "notes" => $_POST["notes"] ?? "",
            "proposal_requires_approval" => isset($_POST["proposal_requires_approval"]) ? 1 : 0,
            "total_team_needed" => $totalTeamNeeded,
            "setup_minutes" => $setupMinutes,
            "main_manager_id" => $managerId,
            "manager_assignment_status" => $managerId ? 'ASSIGNED' : 'PENDING',
            "availability_status" => ($availability['status']===ManagerAvailabilityService::AVAILABLE?'AVAILABLE':($overrideReason!==''?'OVERRIDDEN':$availability['status'])),
            "availability_checked_at" => date('Y-m-d H:i:s'),
            "payment_split_type" => $paymentSplitType,
            "payment_split_percent_1" => $paymentSplit1,
            "payment_split_percent_2" => $paymentSplit2,
        ];

        // Solo agregar contrato si es editable
        if (!$contractSigned) {
            $data["id_contract"] = $_POST["id_contract"];
        }
        if ($canSetGourmet && ($isGourmet || $wasGourmet)) {
            $data['is_gourmet_to_go'] = (int)$isGourmet;
            if ($isGourmet && $data['discount_type'] === 'percent') {
                $data['discount_type'] = 'percentage';
            }
        }
    }

    if (isset($_POST['event_details_present']) && \App\Services\OrderEventDetails::enabled((int)$order->id_owner) && empty($isGourmet)) {
        try {
            $data += \App\Services\OrderEventDetails::fromForm($_POST, (string)$_POST['event_date'], (string)$_POST['start_time'], (string)$endTime);
        } catch (\DomainException $error) {
            MessageUtil::setMessage($error->getMessage());
            LocationUtils::redirectInternal("panel/planner-hub/management/orders/orders/edit?id=" . (int)$id);
            return;
        }
    }
    $orderDb = !$isLimited && ($isGourmet || $wasGourmet) ? $repo->db : null;
    if ($orderDb) {
        $assignedRepo->db = $orderDb;
        $orderDb->beginTransaction();
    }
    try {
        $saved = $repo->update($data, ["id" => $id]);
        if ($orderDb && !$saved) {
            throw new RuntimeException('The delivery order could not be updated.');
        }

        if (($availability['status'] ?? '') !== ManagerAvailabilityService::AVAILABLE && $overrideReason === '') {
            $availabilityEngine->notifyLevelOne((int)$order->id_owner, 'Manager scheduling conflict on order #'.$order->id.'. Changes were saved and the assignment needs review.', 'panel/planner-hub/management/orders/orders/edit?id='.$order->id);
            MessageUtil::setMessage('Order updated. '.$availability['message'].' The conflict remains visible for Level 1 review.', 'Manager conflict: review required', 'warning');
        }

        // Actualizar servicios sólo si no es edición limitada
        if (!$isLimited) {
            // Primero, obtener los servicios existentes para preservar unit_price y description
            $existingServices = $assignedRepo->getAllBy(["id_order" => $id]);
            $existingPrices = [];
            $existingDescriptions = [];
            foreach ($existingServices as $existing) {
                // Guardar unit_price por id_service (usar el histórico si existe)
                $key = $existing->id_service;
                if (!isset($existingPrices[$key]) || $existing->unit_price > 0) {
                    $existingPrices[$key] = $existing->unit_price > 0
                        ? $existing->unit_price
                        : ($existing->subtotal / max($existing->quantity, 1));
                }
                // Guardar description histórica si existe
                if (!isset($existingDescriptions[$key]) && isset($existing->description) && $existing->description) {
                    $existingDescriptions[$key] = $existing->description;
                }
            }

            // Ahora eliminar y volver a insertar
            $removed = $assignedRepo->delete(["id_order" => $id]);
            if ($orderDb && !$removed) {
                throw new RuntimeException('The order items could not be updated.');
            }
            $serviceRepo = new OrdersServiceRepository();

            foreach ($services as $item) {
                $serviceId = $item["service"];

                // Si el servicio ya existía, usar su precio y descripción históricos
                // Si es nuevo, usar el precio y descripción actuales del servicio
                if ($isGourmet && !empty($item['is_delivery_fee'])) {
                    $unitPrice = $item['variable_price'];
                    $description = $existingDescriptions[$serviceId] ?? null;
                } elseif (isset($existingPrices[$serviceId])) {
                    $unitPrice = $existingPrices[$serviceId];
                    $description = $existingDescriptions[$serviceId] ?? null;
                } else {
                    // Servicio nuevo: obtener precio y descripción actuales
                    $service = $serviceRepo->getByIdWithoutOwnershipCheck($serviceId);
                    $unitPrice = ($item["is_variable"] ?? "NO") === "YES" && isset($item["variable_price"])
                        ? $item["variable_price"]
                        : ($service ? $service->price : 0);
                    $description = $service ? ($service->description ?? null) : null;
                }

                $lineSaved = $assignedRepo->add([
                    "id_order" => $id,
                    "id_service" => $serviceId,
                    "quantity" => $item["qty"],
                    "unit_price" => $unitPrice,
                    "description" => $description,
                    "subtotal" => $item["subtotal"],
                    "id_owner" => $user->getOwner(),
                    "is_variable" => $item["is_variable"] ?? "NO",
                    "variable_price" => $item["variable_price"] ?? null
                ]);
                if ($orderDb && !$lineSaved) {
                    throw new RuntimeException('The order items could not be saved.');
                }
            }
        }
        $orderDb?->commit();
    } catch (Throwable $error) {
        if (!$orderDb) {
            throw $error;
        }
        $orderDb->rollback();
        error_log('Gourmet To Go order edit failed: ' . $error->getMessage());
        MessageUtil::setMessage('The delivery order could not be updated. Please try again.', 'Order details', 'error');
        LocationUtils::redirectInternal('panel/planner-hub/management/orders/orders/edit?id=' . (int)$order->id);
    }

    // 🔔 Notificar al cliente y al owner sobre la edición de la orden
    $order = $repo->getOne(["id" => $id]);
    if ($order && !$isLimited && $split && $split->split_type === 'split') {
        $remaining = round($repo->calculateTotal($id) - (float)$split->first_amount, 2);
        if ($remaining > 0) {
            $splitRepo->updateSecondAmount($id, $remaining);
        }
    }
    try {
        if ($order) {
            NotificationService::sendToUsers(
                [$order->id_client, $order->id_owner],
                '🔧 Order Updated',
                'Order VNV 341' . $id . ' was updated. Please log in to your account to review the changes.'
            );
        }
    } catch (\Throwable $e) {
        error_log("Order notification failed after edit: " . $e->getMessage());
    }

    if (($availability['status'] ?? '') === ManagerAvailabilityService::AVAILABLE || $overrideReason !== '') {
        MessageUtil::setMessage("✅ Order updated successfully!");
    }
    LocationUtils::redirectInternal("panel/planner-hub/management/orders/orders");
});

$router->run();
