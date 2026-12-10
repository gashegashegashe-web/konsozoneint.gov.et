<?php

function getServiceRequestDirectorates(): array
{
    return [
        1 => 'Software and Web Development and Administration Directorate',
        2 => 'ICT Infrastructure Development and Management Directorate',
        3 => 'Science and Technology Innovation Support, Monitoring and Capacity Building Directorate',
    ];
}

function getUserActiveLeadershipDirectorateIds(
    PDO $db,
    int $userId,
    ?int $fallbackDirectorateId = null
): array {
    $directorates = getServiceRequestDirectorates();
    $statement = $db->prepare(
        'SELECT directorate_id
         FROM directorate_leadership_assignments
         WHERE user_id = :user_id AND ended_at IS NULL
         ORDER BY directorate_id ASC'
    );
    $statement->execute([':user_id' => $userId]);
    $directorateIds = array_values(array_unique(array_map(
        'intval',
        $statement->fetchAll(PDO::FETCH_COLUMN)
    )));
    $directorateIds = array_values(array_filter(
        $directorateIds,
        static fn (int $directorateId): bool => isset($directorates[$directorateId])
    ));

    if (!$directorateIds && $fallbackDirectorateId !== null && isset($directorates[$fallbackDirectorateId])) {
        return [$fallbackDirectorateId];
    }

    return $directorateIds;
}

function getExpertDepartmentsForServiceDirectorate(int $directorateId): array
{
    $directorates = getServiceRequestDirectorates();
    if (!isset($directorates[$directorateId])) {
        return [];
    }

    $departmentNames = [$directorates[$directorateId]];
    return array_values(array_unique($departmentNames));
}

function getExpertPositionsForServiceDirectorate(int $directorateId): array
{
    $positionsByDepartment = require __DIR__ . '/directorate_positions.php';
    foreach (getExpertDepartmentsForServiceDirectorate($directorateId) as $departmentName) {
        if (isset($positionsByDepartment[$departmentName])) {
            return $positionsByDepartment[$departmentName];
        }
    }

    return [];
}

function getServiceRequestRouting(?string $serviceSlug): ?array
{
    static $routingByServiceSlug = [
        'institutional-website-digital-systems-support' => [1, 0],
        'website-and-web-application-development' => [1, 1],
        'ict-equipment-troubleshooting-maintenance' => [2, 3],
        'computer-hardware-maintenance-troubleshooting' => [2, 3],
        'network-communication-infrastructure-support' => [2, 2],
        'networking-infrastructure-design-installation' => [2, 2],
        'electronics-equipment-specification-evaluation' => [2, 1],
        'radiation-protection-medical-imaging-assessment' => [2, null],
        'local-inventor-support-prototyping' => [3, 0],
        'renewable-energy-solar-consultation' => [3, null],
        'digital-skills-ict-capacity-building' => [3, 1],
        'digital-literacy-ict-skills-training' => [3, 1],
        'emerging-technology-ai-awareness' => [3, 1],
        'applied-research-technology-transfer-guidance' => [3, 0],
        'digital-entrepreneurship-startup-guidance' => [3, 0],
        'patent-and-ip-guidance-referral' => [3, 0],
        'digital-service-access-use-guidance' => [1, 2],
        'software-application-development-support' => [1, 1],
        'digital-transformation-egovernment-guidance' => [1, 1],
        'digital-solutions-development-sectors' => [1, 1],
    ];

    if ($serviceSlug === null) {
        return null;
    }

    if (!isset($routingByServiceSlug[$serviceSlug])) {
        return null;
    }

    [$directorateId, $positionIndex] = $routingByServiceSlug[$serviceSlug];
    $positions = getExpertPositionsForServiceDirectorate($directorateId);

    return [
        'directorate_id' => $directorateId,
        'expert_position' => $positionIndex === null ? null : ($positions[$positionIndex] ?? null),
    ];
}

function findServiceRequestExpertAccountId(
    PDO $db,
    int $directorateId,
    ?string $expertPosition
): ?int {
    if ($expertPosition === null || $expertPosition === '') {
        return null;
    }

    $statement = $db->prepare(
        "SELECT u.id
         FROM users u
         JOIN user_roles ur ON ur.user_id = u.id
         JOIN roles r ON r.id = ur.role_id
         JOIN expert_account_position_assignments eapa ON eapa.user_id = u.id
         JOIN expert_position_assignments epa ON epa.id = eapa.position_assignment_id
         WHERE r.role_name = 'expert_contributor'
           AND u.status = 'active'
           AND eapa.ended_at IS NULL
           AND epa.directorate_id = :directorate_id
           AND epa.position_name = :position_name
         ORDER BY (
             SELECT COUNT(*)
             FROM service_requests sr
             WHERE sr.assigned_expert_account_id = u.id
               AND sr.status NOT IN ('Completed', 'Rejected')
         ) ASC, u.id ASC
         LIMIT 1"
    );
    $statement->execute([
        ':directorate_id' => $directorateId,
        ':position_name' => $expertPosition,
    ]);
    $accountId = $statement->fetchColumn();

    return $accountId === false ? null : (int) $accountId;
}
