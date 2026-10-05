<?php
/**
 * REST API for Entries
 *
 * Endpoints:
 * GET    /api/entries.php              - Get all entries (with filters)
 * GET    /api/entries.php?id=1         - Get single entry
 * GET    /api/entries.php?summary=1    - Get statistics
 * GET    /api/entries.php?tags=1       - Get all tags
 * POST   /api/entries.php              - Create entry
 * PUT    /api/entries.php?id=1         - Update entry
 * DELETE /api/entries.php?id=1         - Delete entry
 */

header('Content-Type: application/json');

// Front-end and API are served same-origin (Apache in prod, Vite proxy in dev),
// so no CORS headers are required.

require_once __DIR__ . '/../models/Entry.php';

$entry = new Entry();
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            handleGet($entry);
            break;

        case 'POST':
            handlePost($entry);
            break;

        case 'PUT':
            handlePut($entry);
            break;

        case 'DELETE':
            handleDelete($entry);
            break;

        default:
            sendResponse(405, ['error' => 'Method not allowed']);
    }
} catch (Exception $e) {
    error_log('API Error: ' . $e->getMessage());
    sendResponse(500, ['error' => 'Internal server error']);
}

/**
 * Handle GET requests
 */
function handleGet(Entry $entry): void {
    // Get statistics
    if (isset($_GET['summary'])) {
        $filters = [
            'dateFrom' => $_GET['dateFrom'] ?? null,
            'dateTo' => $_GET['dateTo'] ?? null,
        ];
        $stats = $entry->getStatistics($filters);
        sendResponse(200, ['statistics' => $stats]);
        return;
    }

    // Get all tags with usage counts (only if tags parameter is exactly "1" or "all")
    if (isset($_GET['getTags']) || (isset($_GET['tags']) && $_GET['tags'] === 'all')) {
        $tagCounts = $entry->getTagCounts();
        sendResponse(200, ['tagCounts' => $tagCounts]);
        return;
    }

    // Get single entry by ID
    if (isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $result = $entry->getById($id);

        if ($result === false) {
            sendResponse(404, ['error' => 'Entry not found']);
        } else {
            sendResponse(200, ['entry' => $result]);
        }
        return;
    }

    // Get all entries with filters
    $filters = [
        'type' => $_GET['type'] ?? null,
        'dateFrom' => $_GET['dateFrom'] ?? null,
        'dateTo' => $_GET['dateTo'] ?? null,
        'tags' => $_GET['tags'] ?? null,
        'tagExact' => $_GET['tagExact'] ?? null,
        'search' => $_GET['search'] ?? null,
    ];

    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 100;
    $offset = isset($_GET['offset']) ? (int)$_GET['offset'] : 0;

    $entries = $entry->getAll($filters, $limit, $offset);
    $total = $entry->getCount($filters);
    sendResponse(200, ['entries' => $entries, 'count' => count($entries), 'total' => $total]);
}

/**
 * Handle POST requests (create)
 */
function handlePost(Entry $entry): void {
    $data = json_decode(file_get_contents('php://input'), true);

    if ($data === null) {
        sendResponse(400, ['error' => 'Invalid JSON data']);
        return;
    }

    $id = $entry->create($data);

    if ($id === false) {
        sendResponse(400, ['error' => 'Invalid data or creation failed']);
    } else {
        $newEntry = $entry->getById($id);
        sendResponse(201, ['entry' => $newEntry, 'message' => 'Entry created successfully']);
    }
}

/**
 * Handle PUT requests (update)
 */
function handlePut(Entry $entry): void {
    if (!isset($_GET['id'])) {
        sendResponse(400, ['error' => 'ID parameter required']);
        return;
    }

    $id = (int)$_GET['id'];
    $data = json_decode(file_get_contents('php://input'), true);

    if ($data === null) {
        sendResponse(400, ['error' => 'Invalid JSON data']);
        return;
    }

    $success = $entry->update($id, $data);

    if ($success) {
        $updatedEntry = $entry->getById($id);
        sendResponse(200, ['entry' => $updatedEntry, 'message' => 'Entry updated successfully']);
    } else {
        sendResponse(400, ['error' => 'Update failed or entry not found']);
    }
}

/**
 * Handle DELETE requests
 */
function handleDelete(Entry $entry): void {
    if (!isset($_GET['id'])) {
        sendResponse(400, ['error' => 'ID parameter required']);
        return;
    }

    $id = (int)$_GET['id'];
    $success = $entry->delete($id);

    if ($success) {
        sendResponse(200, ['message' => 'Entry deleted successfully']);
    } else {
        sendResponse(404, ['error' => 'Entry not found or deletion failed']);
    }
}

/**
 * Send JSON response
 */
function sendResponse(int $code, array $data): void {
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}
