<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/redis.php';
require_once __DIR__ . '/config/jwt.php';

$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri    = preg_replace('#^/api#', '', $uri);   // strip /api prefix
$method = $_SERVER['REQUEST_METHOD'];

//Health 
if ($uri === '/health' && $method === 'GET') {
    echo json_encode(['status' => 'OK', 'timestamp' => date('c'), 'service' => 'taskflow-api']);
    exit;
}

//Auth
if (str_starts_with($uri, '/auth')) {
    require_once __DIR__ . '/routes/auth.php';
    exit;
}

//Tasks 
if (str_starts_with($uri, '/tasks')) {
    require_once __DIR__ . '/routes/tasks.php';
    exit;
}

//Stats
if ($uri === '/stats' && $method === 'GET') {
    require_once __DIR__ . '/routes/stats.php';
    exit;
}

http_response_code(404);
echo json_encode(['error' => 'Route not found']);
