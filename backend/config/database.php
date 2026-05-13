<?php
function getDB() {
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    $retries = 10;
    while ($retries > 0) {
        try {
            $pdo = new PDO(
                sprintf(
                    'pgsql:host=%s;port=%s;dbname=%s',
                    getenv('DB_HOST') ?: 'postgres',
                    getenv('DB_PORT') ?: '5432',
                    getenv('DB_NAME') ?: 'taskflow'
                ),
                getenv('DB_USER') ?: 'taskflow_user',
                getenv('DB_PASSWORD') ?: 'taskflow_pass',
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
            initSchema($pdo);
            return $pdo;
        } catch (PDOException $e) {
            $retries--;
            error_log("DB connect failed, retries left: $retries. Error: " . $e->getMessage());
            sleep(3);
        }
    }
    throw new Exception("Cannot connect to PostgreSQL");
}

function initSchema(PDO $pdo) {
    // 1. Create Tables
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS users (
            id SERIAL PRIMARY KEY,
            email VARCHAR(255) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            name VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT NOW()
        );

        CREATE TABLE IF NOT EXISTS tasks (
            id SERIAL PRIMARY KEY,
            user_id INTEGER REFERENCES users(id) ON DELETE CASCADE,
            title VARCHAR(500) NOT NULL,
            description TEXT,
            status VARCHAR(50) DEFAULT 'todo' CHECK (status IN ('todo','in_progress','done')),
            priority VARCHAR(50) DEFAULT 'medium' CHECK (priority IN ('low','medium','high')),
            due_date DATE,
            created_at TIMESTAMP DEFAULT NOW(),
            updated_at TIMESTAMP DEFAULT NOW()
        );

        CREATE INDEX IF NOT EXISTS idx_tasks_user_id ON tasks(user_id);
        CREATE INDEX IF NOT EXISTS idx_tasks_status   ON tasks(status);
    ");

    // 2. Seed Admin User if not exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = 'admin@taskflow.com'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        // Generate fresh hash for 'password123'
        $hash = password_hash('password123', PASSWORD_BCRYPT, ['cost' => 12]);
        $stmt = $pdo->prepare("INSERT INTO users (email, password, name) VALUES (?, ?, ?)");
        $stmt->execute(['admin@taskflow.com', $hash, 'Admin User']);
    }
}
