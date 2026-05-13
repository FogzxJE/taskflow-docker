<?php
$body = json_decode(file_get_contents('php://input'), true) ?? [];

// POST /api/auth/register
if ($uri === '/auth/register' && $method === 'POST') {
    $name     = trim($body['name'] ?? '');
    $email    = filter_var($body['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $password = $body['password'] ?? '';

    if (!$name || !$email || strlen($password) < 6) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid input. Password must be at least 6 characters.']);
        exit;
    }

    $db = getDB();
    $stmt = $db->prepare('SELECT id FROM users WHERE email = ?');
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        http_response_code(409);
        echo json_encode(['error' => 'Email already registered']);
        exit;
    }

    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $stmt = $db->prepare('INSERT INTO users (email, password, name) VALUES (?, ?, ?) RETURNING id, email, name');
    $stmt->execute([$email, $hash, $name]);
    $user  = $stmt->fetch();
    $token = jwtEncode(['id' => $user['id'], 'email' => $user['email']]);

    http_response_code(201);
    echo json_encode(['token' => $token, 'user' => $user]);
    exit;
}

// POST /api/auth/login
if ($uri === '/auth/login' && $method === 'POST') {
    $email    = filter_var($body['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $password = $body['password'] ?? '';

    if (!$email || !$password) {
        http_response_code(400);
        echo json_encode(['error' => 'Email and password required']);
        exit;
    }

    $db   = getDB();
    $stmt = $db->prepare('SELECT * FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid credentials (User not found)']);
        exit;
    }

    if (!password_verify($password, $user['password'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Invalid credentials (Password mismatch)']);
        exit;
    }

    $token = jwtEncode(['id' => $user['id'], 'email' => $user['email']]);
    echo json_encode([
        'token' => $token,
        'user'  => ['id' => $user['id'], 'email' => $user['email'], 'name' => $user['name']],
    ]);
    exit;
}

http_response_code(404);
echo json_encode(['error' => 'Auth route not found']);
