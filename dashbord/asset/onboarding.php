
<?php
session_start();


require_once __DIR__ . '/../../db_connect.php';

require_once __DIR__ . '/api/helpers/auth.php';

// Restore login from the persistent cookie if necessary.
revloRequireLogin($conn);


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

    <title>Set Up Your Revlo | Revlo</title>

    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --navy: #172D49;
            --blue: #356CA5;
            --ivory: #F6F5F0;
            --white: #FFFFFF;
            --muted: #758092;
            --border: #E5E8EC;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            min-height: 100vh;
            background: var(--ivory);
            color: var(--navy);
            font-family: 'Outfit', sans-serif;
        }

        .page {
            width: min(1120px, 92%);
            margin: auto;
            padding: 38px 0 55px;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 75px;
        }

        .brand {
            font-size: 27px;
            font-weight: 800;
            letter-spacing: 1.5px;
            color: var(--navy);
        }

        .brand span {
            color: var(--blue);
        }

        .welcome {
            color: var(--muted);
            font-size: 14px;
        }

        .intro {
            max-width: 680px;
            margin: 0 auto 45px;
            text-align: center;
        }

        .eyebrow {
            display: inline-block;
            margin-bottom: 16px;
            color: var(--blue);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        h1 {
            margin-bottom: 15px;
            font-size: clamp(32px, 5vw, 47px);
            line-height: 1.12;
            font-weight: 700;
            letter-spacing: -1.5px;
        }

        .intro p {
            color: var(--muted);
            font-size: 16px;
            line-height: 1.7;
        }

        .options {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .option {
            display: flex;
            flex-direction: column;
            min-height: 235px;
            padding: 28px;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 17px;
            text-decoration: none;
            color: inherit;
            transition: transform .2s ease, border-color .2s ease,
                        box-shadow .2s ease;
        }

        .option:hover {
            transform: translateY(-4px);
            border-color: #A8BED4;
            box-shadow: 0 14px 35px rgba(23, 45, 73, .08);
        }

        .option-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 48px;
            height: 48px;
            margin-bottom: 22px;
            border-radius: 13px;
            background: #EDF2F7;
            color: var(--blue);
            font-size: 22px;
        }

        .option h2 {
            margin-bottom: 9px;
            font-size: 22px;
            font-weight: 700;
        }

        .option p {
            max-width: 390px;
            margin-bottom: 22px;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.65;
        }

        .action {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: auto;
            color: var(--blue);
            font-size: 14px;
            font-weight: 700;
        }

        .action span:last-child {
            font-size: 20px;
        }

        .enterprise {
            background: var(--navy);
            color: var(--white);
            border-color: var(--navy);
        }

        .enterprise .option-icon {
            background: rgba(255,255,255,.12);
            color: #FFFFFF;
        }

        .enterprise p {
            color: #D0D8E2;
        }

        .enterprise .action {
            color: #FFFFFF;
        }

        .coming {
            display: inline-block;
            margin-left: 8px;
            padding: 4px 8px;
            border-radius: 20px;
            background: rgba(255,255,255,.13);
            color: #FFFFFF;
            font-size: 10px;
            font-weight: 600;
            letter-spacing: .5px;
        }

        .notice {
            display: none;
            margin-top: 25px;
            padding: 15px 18px;
            border: 1px solid #D9E2EB;
            border-radius: 12px;
            background: #EDF2F7;
            color: var(--navy);
            text-align: center;
            font-size: 14px;
            line-height: 1.6;
        }

        .footer {
            margin-top: 45px;
            color: var(--muted);
            text-align: center;
            font-size: 12px;
        }

        @media (max-width: 650px) {
            .page {
                padding-top: 25px;
            }

            .topbar {
                margin-bottom: 55px;
            }

            .options {
                grid-template-columns: 1fr;
                gap: 14px;
            }

            .option {
                min-height: 215px;
                padding: 23px;
            }

            .intro {
                margin-bottom: 32px;
            }

            .welcome {
                font-size: 12px;
            }
        }
    </style>
</head>

<body>

<div class="page">

    <header class="topbar">
        <div class="brand">REV<span>LO</span></div>
        <div class="welcome">
            Welcome, <?= $userName ?>
        </div>
    </header>

    <section class="intro">
        <span class="eyebrow">Let's get started</span>

        <h1>How would you like to use Revlo?</h1>

        <p>
            Whether you own one vehicle or manage an entire fleet,
            Revlo brings your vehicle operations together.
            Choose the experience that best describes you.
        </p>
    </section>

    <main class="options">

        <!-- PERSONAL -->
        <a class="option" href="add-vehicle.php?segment=personal">
            <div class="option-icon">🚗</div>

            <h2>Personal</h2>

            <p>
                Manage your personal vehicles, track mileage,
                monitor maintenance and understand your ownership costs.
            </p>

            <div class="action">
                <span>Continue as Personal</span>
                <span>→</span>
            </div>
        </a>

        <!-- COMMERCIAL -->
        <a class="option" href="add-vehicle.php?segment=commercial">
            <div class="option-icon">🚕</div>

            <h2>Commercial</h2>

            <p>
                Manage vehicles that earn for you.
                Track running costs, driver activity, usage
                and vehicle performance.
            </p>

            <div class="action">
                <span>Continue as Commercial</span>
                <span>→</span>
            </div>
        </a>

        <!-- FLEET -->
         <a class="option" href="create-organisation.php">
        
            <div class="option-icon">🚚</div>

            <h2>Fleet</h2>

            <p>
                Manage multiple vehicles, drivers and operations
                from one organisation workspace.
            </p>

            <div class="action">
                <span>Set up a Fleet</span>
                <span>→</span>
            </div>
        </a>

        <!-- ENTERPRISE -->
        <a class="option enterprise" href="#" onclick="showNotice(event, 'Enterprise enquiry and assisted setup will be connected in a later implementation stage.');">
            <div class="option-icon">🏢</div>

            <h2>Enterprise</h2>

            <p>
                A tailored mobility management experience
                for large organisations and complex operations.
            </p>

            <div class="action">
                <span>Explore Enterprise <span class="coming">ASSISTED SETUP</span></span>
                <span>→</span>
            </div>
        </a>

    </main>

    <div class="notice" id="onboardingNotice" role="status"></div>

    <footer class="footer">
        REVLO · Intelligent Vehicle Ownership Ecosystem
    </footer>

</div>

<script>
function showNotice(event, message) {
    event.preventDefault();

    const notice = document.getElementById('onboardingNotice');

    notice.textContent = message;
    notice.style.display = 'block';

    notice.scrollIntoView({
        behavior: 'smooth',
        block: 'nearest'
    });
}
</script>

</body>
</html>
