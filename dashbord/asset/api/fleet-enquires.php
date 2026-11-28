
<?php
// Prevent PHP warnings from breaking JSON responses
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Enable MySQLi exception handling
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// --------------------------------------------------
// REVLO — FLEET ENQUIRY API
// --------------------------------------------------

header('Content-Type: application/json; charset=utf-8');

try {
    require __DIR__ . '/../../../db_connect.php';

    if (!isset($conn) || !($conn instanceof mysqli)) {
        throw new RuntimeException('Database connection unavailable.');
    }

} catch (Throwable $e) {

    error_log("Fleet enquiry DB connection error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Unable to connect right now. Please try again later.'
    ]);

    exit;
}



// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);

    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed.'
    ]);

    exit;
}

// --------------------------------------------------
// 1. RECEIVE FORM DATA
// --------------------------------------------------

$companyName  = trim($_POST['company'] ?? '');
$contactPerson = trim($_POST['name'] ?? '');
$phone        = trim($_POST['phone'] ?? '');
$email        = trim($_POST['email'] ?? '');
$city         = trim($_POST['city'] ?? '');
$fleetSize    = trim($_POST['fleet_size'] ?? '');

$consent = isset($_POST['consent'])
    && $_POST['consent'] === '1';

// Honeypot field
$website = trim($_POST['website'] ?? '');

// --------------------------------------------------
// 2. SPAM PROTECTION
// --------------------------------------------------

if ($website !== '') {
    echo json_encode([
        'success' => true,
        'message' => 'Thank you! Your enquiry has been received.'
    ]);
    exit;
}

// --------------------------------------------------
// 3. SERVER-SIDE VALIDATION
// --------------------------------------------------

if (
    $companyName === '' ||
    $contactPerson === '' ||
    $phone === '' ||
    $email === '' ||
    $city === '' ||
    $fleetSize === ''
) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Please complete all required fields.'
    ]);
    exit;
}

// Validate email
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Please enter a valid email address.'
    ]);
    exit;
}

// Validate phone number
if (!preg_match('/^[0-9+\-\s()]{7,20}$/', $phone)) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Please enter a valid phone number.'
    ]);
    exit;
}

// Validate consent
if (!$consent) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Please accept the privacy consent.'
    ]);
    exit;
}

// Validate fleet size
$allowedFleetSizes = [
    'Under 10 vehicles',
    '10–25 vehicles',
    '26–50 vehicles',
    '51–100 vehicles',
    '100+ vehicles'
];

if (!in_array($fleetSize, $allowedFleetSizes, true)) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'Please select a valid fleet size.'
    ]);
    exit;
}

// Validate field lengths
if (
    strlen($companyName) > 120 ||
    strlen($contactPerson) > 100 ||
    strlen($phone) > 20 ||
    strlen($email) > 150 ||
    strlen($city) > 80
) {
    http_response_code(400);

    echo json_encode([
        'success' => false,
        'message' => 'One or more fields exceed the allowed length.'
    ]);
    exit;
}
// --------------------------------------------------
// 4. INSERT ENQUIRY INTO DATABASE
// --------------------------------------------------


 // --------------------------------------------------
 // 4. INSERT ENQUIRY INTO DATABASE
 // --------------------------------------------------

try {

    $sql = "INSERT INTO fleet_enquiries
            (
                company_name,
                contact_person,
                phone,
                email,
                city,
                fleet_size,
                consent
            )
            VALUES (?, ?, ?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);

    $stmt->bind_param(
        "ssssssi",
        $companyName,
        $contactPerson,
        $phone,
        $email,
        $city,
        $fleetSize,
        $consent
    );

    $stmt->execute();

    $stmt->close();

    http_response_code(201);

    echo json_encode([
        'success' => true,
        'message' => 'Thank you! Our team will contact you soon.'
    ]);

} catch (Throwable $e) {

    error_log("Fleet enquiry API error: " . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => 'Unable to process your enquiry right now. Please try again.'
    ]);
}

exit;

