<?php
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

require_once 'includes/db.php'; // $conn should be a valid mysqli object

date_default_timezone_set('Asia/Kolkata');
$today = date('dmY');
$backupDir = __DIR__ . "/backups/$today";

if (!is_dir($backupDir)) {
    mkdir($backupDir, 0777, true);
}

$currentTime = date('Y-m-d H:i:s');

// Get all tables
$tablesResult = $conn->query("SHOW TABLES");

if ($tablesResult) {
    while ($row = $tablesResult->fetch_array()) {
        $table = $row[0];
        $timestampField = null;

        // Decide which field to use
        if ($table === 'udhari_records') {
            $timestampField = 'date_of_entry';
        } elseif ($table === 'krishikendra') {
            $timestampField = 'date_of_joining';
        } else {
            // Try to detect created_at or create_at
            $checkCreatedAt = $conn->query("SHOW COLUMNS FROM `$table` LIKE 'created_at'");
            if ($checkCreatedAt->num_rows > 0) {
                $timestampField = 'created_at';
            } else {
                $checkCreateAt = $conn->query("SHOW COLUMNS FROM `$table` LIKE 'create_at'");
                if ($checkCreateAt->num_rows > 0) {
                    $timestampField = 'create_at';
                }
            }
        }

        // Skip table if no valid timestamp field found
        if (!$timestampField) {
            continue;
        }

        // Get last backup time from backupinfo
        $lastBackupQuery = $conn->prepare("SELECT last_backup FROM backupinfo WHERE table_name = ?");
        $lastBackupQuery->bind_param("s", $table);
        $lastBackupQuery->execute();
        $lastBackupResult = $lastBackupQuery->get_result();

        if ($lastBackupResult && $lastBackupResult->num_rows > 0) {
            $lastBackup = $lastBackupResult->fetch_assoc()['last_backup'];
        } else {
            $lastBackup = date('Y-m-d 00:00:00');
        }
        $lastBackupQuery->close();

        // Get new data since last backup
        $query = $conn->prepare("SELECT * FROM `$table` WHERE `$timestampField` > ? ORDER BY `$timestampField` ASC");
        $query->bind_param("s", $lastBackup);
        $query->execute();
        $dataResult = $query->get_result();

       if ($dataResult && $dataResult->num_rows > 0) {
    $filename = "$backupDir/{$table}.csv";
    $fileExists = file_exists($filename);
    $existingRows = [];

    if ($fileExists) {
        // Load existing rows to avoid duplicates
        $existingRows = array_map('str_getcsv', file($filename));
        $existingRows = array_map('serialize', $existingRows); // serialize to match complete rows
    }

    $file = fopen($filename, 'a');

    if (!$fileExists) {
        // Write headers
        $columns = [];
        while ($fieldInfo = $dataResult->fetch_field()) {
            $columns[] = $fieldInfo->name;
        }
        fputcsv($file, $columns);
    }

    // Write only new unique rows
    while ($rowData = $dataResult->fetch_assoc()) {
        $rowSerialized = serialize(array_values($rowData));
        if (!in_array($rowSerialized, $existingRows)) {
            fputcsv($file, $rowData);
        }
    }

    fclose($file);

            // Update backupinfo
            $upsert = $conn->prepare("
                INSERT INTO backupinfo (table_name, last_backup)
                VALUES (?, ?)
                ON DUPLICATE KEY UPDATE last_backup = VALUES(last_backup)
            ");
            $upsert->bind_param("ss", $table, $currentTime);
            $upsert->execute();
            $upsert->close();

        }

        $query->close();
    }

   
}
?>
