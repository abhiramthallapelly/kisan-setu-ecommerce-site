<?php
// includes/notification-helper.php

/**
 * Creates a system notification for a specific user.
 * @param PDO $pdo
 * @param int $user_id
 * @param string $message
 * @return bool
 */
function create_notification($pdo, $user_id, $message) {
    try {
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, message, is_read) VALUES (?, ?, 0)");
        return $stmt->execute([$user_id, $message]);
    } catch (PDOException $e) {
        // Fail silently or log error
        error_log("Failed to insert notification: " . $e->getMessage());
        return false;
    }
}
?>
