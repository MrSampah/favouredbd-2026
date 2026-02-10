<?php
/**
 * Mission Critical: Guest Registry API
 * Handles synchronization between frontend and local JSON storage.
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

$filename = 'registry.json';

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Return existing registry or empty array
    if (file_exists($filename)) {
        echo file_get_contents($filename);
    } else {
        echo json_encode([]);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Synchronize new entry
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!$input || !isset($input['id'])) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => 'Invalid Transmission Data']);
        exit;
    }

    $currentData = [];
    if (file_exists($filename)) {
        $json = file_get_contents($filename);
        $currentData = json_decode($json, true) ?: [];
    }

    // Verify if entry already exists to prevent duplicates
    $isDuplicate = false;
    foreach ($currentData as $entry) {
        if ($entry['id'] === $input['id']) {
            $isDuplicate = true;
            break;
        }
    }

    if (!$isDuplicate) {
        $currentData[] = $input;
        // Lock file for atomic write
        file_put_contents($filename, json_encode($currentData, JSON_PRETTY_PRINT), LOCK_EX);
    }

    echo json_encode(['status' => 'success', 'registry_count' => count($currentData)]);
    exit;
}

http_response_code(405);
echo json_encode(['status' => 'error', 'message' => 'Method Not Allowed']);
?>