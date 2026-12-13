
<?php

require_once "../config/database.php";
require_once "../includes/auth.php";

require_role("candidate");

$user_id = $_SESSION["user_id"];

$success = "";
$error = "";

// Mark notification as read
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        exit("Invalid request.");
    }

    $notification_id = filter_input(
        INPUT_POST,
        "notification_id",
        FILTER_VALIDATE_INT
    );

    if ($notification_id && $notification_id > 0) {

        $stmt = $conn->prepare(
            "UPDATE notifications
             SET is_read = 1
             WHERE id = ? AND user_id = ?"
        );

        $stmt->execute([
            $notification_id,
            $user_id
        ]);

        $success = "Notification marked as read.";

    } else {
        $error = "Invalid notification.";
    }
}

// Fetch candidate notifications
$stmt = $conn->prepare(
    "SELECT id, message, is_read, created_at
     FROM notifications
     WHERE user_id = ?
     ORDER BY created_at DESC"
);

$stmt->execute([$user_id]);

$notifications = $stmt->fetchAll();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Notifications</title>

    <link rel="stylesheet" href="../assets/css/dashboard.css">

    <style>

        .content {
            padding: 25px;
        }

        .notification-card {
            background: white;
            padding: 18px;
            margin-bottom: 15px;
            border-radius: 8px;
            border-left: 5px solid #243b55;
        }

        .unread {
            background: #eef5ff;
            border-left-color: #007bff;
        }

        .notification-date {
            color: #777;
            font-size: 13px;
        }

        .notification-card button {
            padding: 8px 14px;
            margin-top: 10px;
            background: #243b55;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .empty-message {
            background: white;
            padding: 20px;
            border-radius: 8px;
        }

        .success {
            color: green;
        }

        .error {
            color: red;
        }

    </style>

</head>

<body>

<?php include "../includes/sidebar.php"; ?>

<main class="main-content">

    <h2>My Notifications</h2>

    <p>View updates about your job applications.</p>

    <?php if ($success): ?>
        <p class="success">
            <?= htmlspecialchars($success) ?>
        </p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="error">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>

    <?php if (count($notifications) > 0): ?>

        <?php foreach ($notifications as $notification): ?>

            <div class="notification-card
                <?= $notification["is_read"] ? "" : "unread" ?>">

                <p>
                    <?= htmlspecialchars($notification["message"]) ?>
                </p>

                <p class="notification-date">
                    <?= htmlspecialchars($notification["created_at"]) ?>
                </p>

                <?php if (!$notification["is_read"]): ?>

                    <form method="POST">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
                        >

                        <input
                            type="hidden"
                            name="notification_id"
                            value="<?= (int)$notification["id"] ?>"
                        >

                        <button type="submit">
                            Mark as Read
                        </button>

                    </form>

                <?php else: ?>

                    <strong>Read</strong>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="empty-message">
            <h3>No Notifications</h3>
            <p>You currently have no notifications.</p>
        </div>

    <?php endif; ?>

</main>

</body>
</html>
