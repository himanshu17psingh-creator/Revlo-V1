<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../../db_connect.php";

$user = null;

if (isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("
        SELECT name, email, profile_image
        FROM users
        WHERE id = ?
    ");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
}
?>
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . "/../../db_connect.php";

$user = null;

if (isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("
        SELECT name, profile_image
        FROM users
        WHERE id = ?
    ");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
}
?>

<div class="user-header">
  <div class="user-info">
    <img
      src="<?= (!empty($user['profile_image']))
            ? '/rev/' . $user['profile_image']
            : '/rev/assets/images/default-user.png' ?>"
      class="user-avatar"
      alt="User"
    />
    <span class="user-name">
      <?= htmlspecialchars($user['name'] ?? 'User') ?>
    </span>
  </div>
</div>


