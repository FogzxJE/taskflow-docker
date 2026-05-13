<?php
$user   = requireAuth();
$userId = $user['id'];
$body   = json_decode(file_get_contents('php://input'), true) ?? [];

// Extract task ID from URI e.g. /tasks/42
preg_match('#^/tasks(?:/(\d+))?$#', $uri, $m);
$taskId = isset($m[1]) ? (int)$m[1] : null;

$db = getDB();

// ── GET /api/tasks ────────────────────────────────────────────────────────
if ($method === 'GET' && !$taskId) {
    $status   = $_GET['status']   ?? '';
    $priority = $_GET['priority'] ?? '';
    $page     = max(1, (int)($_GET['page']  ?? 1));
    $limit    = max(1, (int)($_GET['limit'] ?? 20));
    $offset   = ($page - 1) * $limit;

    $cacheKey = "tasks:{$userId}:{$status}:{$priority}:{$page}";
    $cached   = cacheGet($cacheKey);
    if ($cached) { echo json_encode(array_merge($cached, ['source' => 'cache'])); exit; }

    $where  = ['user_id = ?'];
    $params = [$userId];
    if ($status)   { $where[] = 'status = ?';   $params[] = $status; }
    if ($priority) { $where[] = 'priority = ?'; $params[] = $priority; }
    $whereSQL = implode(' AND ', $where);

    $stmt = $db->prepare("SELECT * FROM tasks WHERE $whereSQL ORDER BY created_at DESC LIMIT ? OFFSET ?");
    $stmt->execute([...$params, $limit, $offset]);
    $tasks = $stmt->fetchAll();

    $countStmt = $db->prepare("SELECT COUNT(*) as c FROM tasks WHERE $whereSQL");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetch()['c'];

    $data = ['tasks' => $tasks, 'total' => $total, 'page' => $page, 'limit' => $limit, 'source' => 'db'];
    cacheSet($cacheKey, $data, 30);
    echo json_encode($data);
    exit;
}

// ── POST /api/tasks ───────────────────────────────────────────────────────
if ($method === 'POST' && !$taskId) {
    $title    = trim($body['title'] ?? '');
    $desc     = $body['description'] ?? null;
    $status   = in_array($body['status']   ?? '', ['todo','in_progress','done'])   ? $body['status']   : 'todo';
    $priority = in_array($body['priority'] ?? '', ['low','medium','high'])         ? $body['priority'] : 'medium';
    $dueDate  = !empty($body['due_date']) ? $body['due_date'] : null;

    if (!$title) { http_response_code(400); echo json_encode(['error' => 'Title is required']); exit; }

    $stmt = $db->prepare('INSERT INTO tasks (user_id,title,description,status,priority,due_date) VALUES (?,?,?,?,?,?) RETURNING *');
    $stmt->execute([$userId, $title, $desc, $status, $priority, $dueDate]);
    cacheDelPattern("tasks:{$userId}:*");
    cacheDel("stats:{$userId}");
    http_response_code(201);
    echo json_encode($stmt->fetch());
    exit;
}

// ── PUT /api/tasks/:id ────────────────────────────────────────────────────
if ($method === 'PUT' && $taskId) {
    $stmt = $db->prepare('SELECT id FROM tasks WHERE id = ? AND user_id = ?');
    $stmt->execute([$taskId, $userId]);
    if (!$stmt->fetch()) { http_response_code(404); echo json_encode(['error' => 'Task not found']); exit; }

    $stmt = $db->prepare('
        UPDATE tasks SET
            title       = COALESCE(?, title),
            description = COALESCE(?, description),
            status      = COALESCE(?, status),
            priority    = COALESCE(?, priority),
            due_date    = COALESCE(?, due_date),
            updated_at  = NOW()
        WHERE id = ? AND user_id = ? RETURNING *
    ');
    $stmt->execute([
        $body['title']       ?? null,
        $body['description'] ?? null,
        $body['status']      ?? null,
        $body['priority']    ?? null,
        $body['due_date']    ?? null,
        $taskId, $userId,
    ]);
    cacheDelPattern("tasks:{$userId}:*");
    cacheDel("stats:{$userId}");
    echo json_encode($stmt->fetch());
    exit;
}

// ── DELETE /api/tasks/:id ─────────────────────────────────────────────────
if ($method === 'DELETE' && $taskId) {
    $stmt = $db->prepare('DELETE FROM tasks WHERE id = ? AND user_id = ? RETURNING id');
    $stmt->execute([$taskId, $userId]);
    if (!$stmt->fetch()) { http_response_code(404); echo json_encode(['error' => 'Task not found']); exit; }
    cacheDelPattern("tasks:{$userId}:*");
    cacheDel("stats:{$userId}");
    echo json_encode(['message' => 'Task deleted', 'id' => $taskId]);
    exit;
}

http_response_code(405);
echo json_encode(['error' => 'Method not allowed']);
