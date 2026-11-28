
<?php
session_start();

require_once __DIR__ . '/../../db_connect.php';
require_once __DIR__ . '/api/helpers/auth.php';

revloRequireLogin($conn);

// Generate CSRF token if needed.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$userName = htmlspecialchars(
    $_SESSION['user_name'] ?? 'there',
    ENT_QUOTES,
    'UTF-8'
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Create Organisation | Revlo</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 40px 20px;
            min-height: 100vh;
            font-family: Arial, sans-serif;
            background: #f5f2eb;
            color: #142b49;
        }

        .container {
            max-width: 720px;
            margin: 30px auto;
        }

        .heading {
            text-align: center;
            margin-bottom: 30px;
        }

        .heading h1 {
            margin-bottom: 10px;
            font-size: 30px;
        }

        .heading p {
            color: #697789;
            line-height: 1.6;
        }

        .form-card {
            background: #fff;
            padding: 30px;
            border: 1px solid #e5e1d8;
            border-radius: 16px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        label {
            font-size: 14px;
            font-weight: 600;
        }

        input, select {
            width: 100%;
            padding: 13px;
            border: 1px solid #d9dee5;
            border-radius: 8px;
            font-size: 14px;
            color: #142b49;
            background: #fff;
        }

        input:focus, select:focus {
            outline: none;
            border-color: #2563eb;
        }

        button {
            width: 100%;
            margin-top: 25px;
            padding: 14px;
            border: none;
            border-radius: 9px;
            background: #142b49;
            color: white;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
        }

        button:hover {
            background: #24466d;
        }

        @media (max-width: 600px) {
            .form-grid {
                grid-template-columns: 1fr;
            }

            .full-width {
                grid-column: auto;
            }

            .form-card {
                padding: 22px;
            }
        }
    </style>
</head>

<body>

<main class="container">

    <header class="heading">
        <h1>Create Your Organisation</h1>
        <p>
            Welcome, <?= $userName ?>.
            Set up your organisation to manage your fleet with Revlo.
        </p>
    </header>

    <section class="form-card">

        <form method="POST" action="api/create-organisation.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(
                    $_SESSION['csrf_token'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
            >

            <div class="form-grid">

                <div class="form-group full-width">
                    <label for="organization_name">
                        Organisation Name
                    </label>
                    <input
                        type="text"
                        id="organization_name"
                        name="organization_name"
                        maxlength="150"
                        placeholder="Enter organisation name"
                        required
                    >
                </div>

                <div class="form-group full-width">
                    <label for="organization_type">
                        Organisation Type
                    </label>
                    <select
                        id="organization_type"
                        name="organization_type"
                        required
                    >
                        <option value="">Select type</option>
                        <option value="company">Company</option>
                        <option value="transport_operator">
                            Transport Operator
                        </option>
                        <option value="school">School
                        </option>
                        <option value="other">Other</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="email">Contact Email</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        maxlength="150"
                        placeholder="company@example.com"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="phone">Contact Number</label>
                    <input
                        type="tel"
                        id="phone"
                        name="phone"
                        maxlength="20"
                        placeholder="Contact number"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="city">City</label>
                    <input
                        type="text"
                        id="city"
                        name="city"
                        maxlength="100"
                        placeholder="Enter city"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="state">State</label>
                    <input
                        type="text"
                        id="state"
                        name="state"
                        maxlength="100"
                        placeholder="Enter state"
                        required
                    >
                </div>

                <div class="form-group full-width">
                    <label for="country">Country</label>
                    <input
                        type="text"
                        id="country"
                        name="country"
                        value="India"
                        maxlength="100"
                        required
                    >
                </div>

            </div>

            <button type="submit">
                Create Organisation
            </button>

        </form>

    </section>

</main>

</body>
</html>
