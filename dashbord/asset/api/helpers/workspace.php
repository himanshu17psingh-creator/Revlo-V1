<?php
/**
 * REVLO — Workspace Helper
 *
 * Individual Workspace:
 *   Uses the logged-in user's ID.
 *
 * Organisation Workspace:
 *   Uses fleet_organizations.id.
 */

if (!function_exists('revloGetAvailableWorkspaces')) {

    function revloGetAvailableWorkspaces(
        mysqli $conn,
        int $userId
    ): array {

        $workspaces = [];

        // Every user has one Individual Workspace.
        $workspaces[] = [
            'workspace_type' => 'individual',
            'workspace_id'   => $userId,
            'workspace_name' => 'Individual Workspace',
            'role'            => 'owner'
        ];

        // Get organisations created by or joined by this user.
        $stmt = $conn->prepare(
            "SELECT
                o.id,
                o.organization_name,
                CASE
                    WHEN o.created_by_user_id = ? THEN 'owner'
                    ELSE ou.role
                END AS workspace_role
             FROM fleet_organizations AS o
             LEFT JOIN fleet_organization_users AS ou
                ON ou.organization_id = o.id
                AND ou.user_id = ?
                AND ou.status = 'active'
             WHERE o.status = 'active'
               AND (
                    o.created_by_user_id = ?
                    OR ou.user_id IS NOT NULL
               )
             ORDER BY o.organization_name ASC"
        );

        if (!$stmt) {
            error_log(
                'Revlo workspace query failed: ' . $conn->error
            );

            return $workspaces;
        }

        $stmt->bind_param(
            "iii",
            $userId,
            $userId,
            $userId
        );

        if (!$stmt->execute()) {
            error_log(
                'Revlo workspace query execution failed: '
                . $stmt->error
            );

            $stmt->close();
            return $workspaces;
        }

        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {

            $workspaces[] = [
                'workspace_type' => 'organisation',
                'workspace_id'   => (int) $row['id'],
                'workspace_name' => $row['organization_name'],
                'role'            => $row['workspace_role']
            ];
        }

        $stmt->close();

        return $workspaces;
    }
}