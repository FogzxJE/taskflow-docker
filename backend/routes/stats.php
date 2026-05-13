<?php
$user   = requireAuth();
$userId = $user['id'];

$cacheKey = "stats:{$userId}";
$cached   = cacheGet($cacheKey);
if ($cached) { echo json_encode(array_merge($cached, ['source' => 'cache'])); exit; }

$db   = getDB();
$stmt = $db->prepare("
    SELECT
        COUNT(*) FILTER (WHERE status = 'todo')                      AS todo,
        COUNT(*) FILTER (WHERE status = 'in_progress')               AS in_progress,
        COUNT(*) FILTER (WHERE status = 'done')                      AS done,
        COUNT(*) FILTER (WHERE priority = 'high' AND status != 'done') AS urgent,
        COUNT(*)                                                      AS total
    FROM tasks WHERE user_id = ?
");
$stmt->execute([$userId]);
$data = array_merge($stmt->fetch(), ['source' => 'db']);
cacheSet($cacheKey, $data, 30);
echo json_encode($data);
