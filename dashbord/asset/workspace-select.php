
<?php
session_start();

require_once __DIR__ . '/../../db_connect.php';
require_once __DIR__ . '/api/helpers/auth.php';

// Ensure the user is logged in.
revloRequireLogin($conn);

// Get workspaces prepared during login.
$workspaces = $_SESSION['available_workspaces'] ?? [];

if (!is_array($workspaces) || empty($workspaces)) {
    header('Location: onboarding.php');
    exit;
}

// If the user has only one workspace, no selection is needed.
if (count($workspaces) === 1) {
    $_SESSION['active_workspace_type'] = $workspaces[0]['workspace_type'];
    $_SESSION['active_workspace_id'] = (int) $workspaces[0]['workspace_id'];

    header('Location: dashboard.php');
    exit;
}

function escapeWorkspaceText($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Choose Workspace | Revlo</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            padding: 40px 20px;
            font-family: Arial, sans-serif;
            background: #f5f2eb;
            color: #142b49;
        }

        .container {
            width: 100%;
            max-width: 850px;
            margin: 50px auto;
        }

        .heading {
            text-align: center;
            margin-bottom: 35px;
        }

        .heading h1 {
            margin-bottom: 10px;
            font-size: 32px;
        }

        .heading p {
            color: #697789;
            line-height: 1.6;
        }

        .workspace-list {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 18px;
        }

        .workspace-card {
            background: #fff;
            border: 1px solid #e5e1d8;
            border-radius: 16px;
            padding: 25px;
        }

        .workspace-card h2 {
            font-size: 20px;
            margin: 0 0 10px;
        }

        .workspace-type {
            display: inline-block;
            padding: 6px 10px;
            margin-bottom: 16px;
            border-radius: 20px;
            background: #edf2f7;
            color: #344b68;
            font-size: 12px;
            text-transform: capitalize;
        }

        .role {
            color: #697789;
            font-size: 14px;
            margin-bottom: 22px;
        }

        button {
            width: 100%;
            padding: 13px;
            border: 0;
            border-radius: 9px;
            background: #142b49;
            color: white;
            font-size: 15px;
            cursor: pointer;
        }

        button:hover {
            background: #24466d;
        }
    </style>
</head>

<body>
    <main class="container">

        <header class="heading">
            <h1>Choose Your Workspace</h1>
            <p>Select the workspace you want to continue with.</p>
        </header>

        <section class="workspace-list">

            <?php foreach ($workspaces as $workspace): ?>

                <article class="workspace-card">

                    <span class="workspace-type">
                        <?= escapeWorkspaceText($workspace['workspace_type']) ?>
                    </span>

                    <h2>
                        <?= escapeWorkspaceText($workspace['workspace_name']) ?>
                    </h2>

                    <p class="role">
                        Role: <?= escapeWorkspaceText($workspace['role']) ?>
                    </p>

                    <form method="POST" action="api/select-workspace.php">
                        <?php
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<input
    type="hidden"
    name="csrf_token"
    value="<?= escapeWorkspaceText($_SESSION['csrf_token']) ?>"
>
                        <input
                            type="hidden"
                            name="workspace_type"
                            value="<?= escapeWorkspaceText($workspace['workspace_type']) ?>"
                        >

                        <input
                            type="hidden"
                            name="workspace_id"
                            value="<?= (int) $workspace['workspace_id'] ?>"
                        >

                        <button type="submit">Open Workspace</button>
                    </form>

                </article>

            <?php endforeach; ?>

        </section>

    </main>
</body>
</html>
