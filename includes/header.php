<header class="site-header">

    <div class="container">

        <nav class="navbar">

            <!-- ==========================
                    BRAND
            =========================== -->

            <a href="<?= BASE_URL ?>/index.php" class="brand">

                <div class="brand-logo">

                    <span>R</span>

                </div>

                <div class="brand-content">

                    <h2>
                        Revlo
                    </h2>

                    <span>
                        Vehicle Intelligence Platform
                    </span>

                </div>

            </a>


            <!-- ==========================
                DESKTOP NAVIGATION
            =========================== -->

            <ul class="nav-links">


                <!-- ==========================
                        HOME
                =========================== -->

                <li>

                    <a href="<?= BASE_URL ?>/index.php">
                        Home
                    </a>

                </li>


                <!-- ==========================
                        PRODUCTS
                =========================== -->

                <li class="has-dropdown">

                    <a href="#">

                        Products

                        <i class="fa-solid fa-chevron-down"></i>

                    </a>


                    <div class="dropdown-menu">


                        <!-- REVLO DRIVE -->

                        <a href="<?= BASE_URL ?>/drive.php">

                            <i class="fa-solid fa-gas-pump"></i>

                            <div>

                                <strong>
                                    Revlo Drive™
                                </strong>

                                <small>
                                    Fuel, mileage & vehicle intelligence
                                </small>

                            </div>

                        </a>


                        <!-- REVLO CARE -->

                        <a href="<?= BASE_URL ?>/care.php">

                            <i class="fa-solid fa-screwdriver-wrench"></i>

                            <div>

                                <strong>
                                    Revlo Care™
                                </strong>

                                <small>
                                    Maintenance, service & trusted partners
                                </small>

                            </div>

                        </a>


                        <!-- REVLO GARAGE -->

                        <a href="<?= BASE_URL ?>/garage-pub.php">

                            <i class="fa-solid fa-wallet"></i>

                            <div>

                                <strong>
                                    Revlo Garage™
                                </strong>

                                <small>
                                    Your Vehicle Vault and Ownership
                                </small>

                            </div>

                        </a>


                        <!-- REVLO PULSE -->

                        <a href="<?= BASE_URL ?>/revlo-pulse.php">

                            <i class="fa-solid fa-chart-line"></i>

                            <div>

                                <strong>
                                    Revlo Pulse™
                                </strong>

                                <small>
                                    Vehicle analytics, insights & performance
                                </small>

                            </div>

                        </a>


                        <!-- REVLO FLEET -->

                        <a href="<?= BASE_URL ?>/finance.php">

                            <i class="fa-solid fa-wallet"></i>

                            <div>

                                <strong>
                                    Revlo Fleet™
                                </strong>

                                <small>
                                    Running cost, expenses & profitability
                                </small>

                            </div>

                        </a>


                        <!-- REVLO INTELLIGENCE -->

                        <a href="<?= BASE_URL ?>/intelligence.php">

                            <i class="fa-solid fa-brain"></i>

                            <div>

                                <strong>
                                    Revlo Intelligence™
                                </strong>

                                <small>
                                    Intelligent recommendations & smarter decisions
                                </small>

                            </div>

                        </a>


                    </div>

                </li>


                <!-- ==========================
                        SOLUTIONS
                =========================== -->

                <li class="has-dropdown">

                    <a href="#">

                        Solutions

                        <i class="fa-solid fa-chevron-down"></i>

                    </a>


                    <div class="dropdown-menu">


                        <a href="<?= BASE_URL ?>/index-sol.php">

                            Own Your Vehicle Smarter

                        </a>


                        <a href="<?= BASE_URL ?>/mobility.php">

                            Grow Your Mobility Business

                        </a>


                        <a href="<?= BASE_URL ?>/fleet.php">

                            Fleet Solutions (Coming Soon)

                        </a>


                    </div>

                </li>


                <!-- ==========================
                        COMPANY
                =========================== -->

                <li class="has-dropdown">

                    <a href="#">

                        Company

                        <i class="fa-solid fa-chevron-down"></i>

                    </a>


                    <div class="dropdown-menu">


                        <!-- ABOUT -->

                        <a href="<?= BASE_URL ?>/about.php">

                            About

                        </a>


                        <!-- CONTACT -->

                        <a href="mailto:support@revlo.cc">

                            Contact

                        </a>


                    </div>

                </li>


            </ul>


            <!-- ==========================
                ACTION BUTTONS
            =========================== -->

            <div class="nav-actions">


                <a href="<?= BASE_URL ?>/login.php" class="btn btn-outline">

                    Sign In

                </a>


                <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary">

                    Start Tracking

                    <i class="fa-solid fa-arrow-right"></i>

                </a>


            </div>


            <!-- ==========================
                MOBILE TOGGLE
            =========================== -->

            <button
                class="menu-toggle"
                type="button"
                aria-label="Open navigation menu"
                aria-expanded="false"
            >

                <i class="fa-solid fa-bars"></i>

            </button>


        </nav>

    </div>

</header>



<!-- ==========================================================
                    MOBILE NAVIGATION
========================================================== -->

<div class="mobile-overlay"></div>


<aside class="mobile-menu">


    <!-- CLOSE BUTTON -->

    <button
        class="close-menu"
        type="button"
        aria-label="Close navigation menu"
    >

        <i class="fa-solid fa-xmark"></i>

    </button>


    <!-- MOBILE BRAND -->

    <div class="mobile-brand">

        <div class="brand-logo">

            <span>R</span>

        </div>

        <div>

            <h2>
                Revlo
            </h2>

            <span>
                Vehicle Intelligence Platform
            </span>

        </div>

    </div>


    <!-- ======================================================
                        MOBILE LINKS
    ======================================================= -->

    <nav class="mobile-links">


        <!-- HOME -->

        <a href="<?= BASE_URL ?>/index.php">

            Home

        </a>


        <!-- PRODUCTS -->

        <span class="mobile-links-heading">
            Products
        </span>


        <a href="<?= BASE_URL ?>/drive.php">

            Revlo Drive™

        </a>


        <a href="<?= BASE_URL ?>/care.php">

            Revlo Care™

        </a>


        <a href="<?= BASE_URL ?>/garage-pub.php">

            Revlo Garage™

        </a>


        <a href="<?= BASE_URL ?>/revlo-pulse.php">

            Revlo Pulse™

        </a>


        <a href="<?= BASE_URL ?>/finance.php">

            Revlo Fleet™

        </a>


        <a href="<?= BASE_URL ?>/intelligence.php">

            Revlo Intelligence™

        </a>



        <!-- SOLUTIONS -->

        <span class="mobile-links-heading">
            Solutions
        </span>


        <a href="<?= BASE_URL ?>/index-sol.php">

            Own Your Vehicle Smarter

        </a>


        <a href="<?= BASE_URL ?>/mobility.php">

            Grow Your Mobility Business

        </a>


        <a href="<?= BASE_URL ?>/fleet.php">

            Fleet Solutions (Coming Soon)

        </a>



        <!-- COMPANY -->

        <span class="mobile-links-heading">
            Company
        </span>


        <a href="<?= BASE_URL ?>/about.php">

            About

        </a>


        <a href="mailto:support@revlo.cc">

            Contact

        </a>


    </nav>


    <!-- ======================================================
                        MOBILE ACTIONS
    ======================================================= -->

    <div class="mobile-actions">


        <a href="<?= BASE_URL ?>/login.php" class="btn btn-outline">

            Sign In

        </a>


        <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary">

            Start Tracking

        </a>


    </div>


</aside>