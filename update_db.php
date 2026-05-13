<?php
require "config/database.php";
try {
    $pdo->exec("ALTER TABLE post_comments ADD COLUMN parent_id INT DEFAULT NULL");
    $pdo->exec("ALTER TABLE post_comments ADD FOREIGN KEY (parent_id) REFERENCES post_comments(id) ON DELETE CASCADE");
    echo "Successfully updated database.";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
