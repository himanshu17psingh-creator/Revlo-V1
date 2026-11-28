<?php

session_start();

echo '<pre>';

echo "Active Workspace Type: ";
print_r($_SESSION['active_workspace_type'] ?? 'Not set');

echo "\nActive Workspace ID: ";
print_r($_SESSION['active_workspace_id'] ?? 'Not set');

echo '</pre>';