# ✅ TaskFlow — Containerized Task Manager

> **Topic 10 — Containerization & Orchestration (Docker)**
> Web Programming & Applications — 503073 | Semester 2, AY 2025–2026

---

## 📐 System Architecture

```
Browser
  │
  ▼
┌─────────────────────────────────────────────────────────┐
│                    Docker Network                         │
│                                                           │
│  ┌──────────────────┐     ┌──────────────────────────┐  │
│  │    Frontend       │────▶│       Backend            │  │
│  │  HTML + CSS + JS  │     │    PHP 8.2 + Apache      │  │
│  │  Nginx :80        │     │    Apache :80             │  │
│  │  (Port 3000 host) │     └────────┬─────────────────┘  │
│  └──────────────────┘              │                      │
│                              ┌─────┴──────┐              │
│                              │            │              │
│                    ┌─────────▼──┐   ┌─────▼──────┐      │
│                    │ PostgreSQL  │   │   Redis     │      │
│                    │   :5432     │   │   :6379     │      │
│                    └────────────┘   └────────────┘      │
└─────────────────────────────────────────────────────────┘
```

### Services

| Service    | Technology       | Vai trò                              |
|------------|-----------------|---------------------------------------|
| `frontend` | HTML/CSS/JS + Nginx | Giao diện người dùng + reverse proxy |
| `backend`  | PHP 8.2 + Apache   | REST API, xử lý logic                |
| `postgres` | PostgreSQL 16      | Lưu trữ dữ liệu                      |
| `redis`    | Redis 7            | Cache kết quả API (TTL 30 giây)      |

---

## 🚀 Chạy dự án (1 lệnh duy nhất)

### Yêu cầu
- [Docker](https://docs.docker.com/get-docker/) ≥ 24.0
- [Docker Compose](https://docs.docker.com/compose/) ≥ 2.0

```bash
docker compose up --build
```

Truy cập: **http://localhost:3000**

### Dừng
```bash
docker compose down
```

### Dừng và xóa dữ liệu
```bash
docker compose down -v
```

---

## 🔑 Tài khoản demo

| Trường   | Giá trị               |
|----------|-----------------------|
| Email    | admin@taskflow.com    |
| Password | password123           |

---

## 🌍 Environment Variables

| Variable      | Default           | Mô tả                   |
|---------------|-------------------|--------------------------|
| `DB_HOST`     | `postgres`        | Host PostgreSQL          |
| `DB_NAME`     | `taskflow`        | Tên database             |
| `DB_USER`     | `taskflow_user`   | User database            |
| `DB_PASSWORD` | `taskflow_pass`   | Mật khẩu database        |
| `REDIS_HOST`  | `redis`           | Host Redis               |
| `JWT_SECRET`  | *(xem compose)*   | Khóa ký JWT              |

---

## 🔌 API Endpoints

| Method | Endpoint             | Auth | Mô tả                |
|--------|----------------------|------|----------------------|
| GET    | `/api/health`        | ✗    | Kiểm tra server      |
| POST   | `/api/auth/register` | ✗    | Đăng ký tài khoản    |
| POST   | `/api/auth/login`    | ✗    | Đăng nhập, lấy JWT   |
| GET    | `/api/tasks`         | ✓    | Danh sách task       |
| POST   | `/api/tasks`         | ✓    | Tạo task mới         |
| PUT    | `/api/tasks/:id`     | ✓    | Cập nhật task        |
| DELETE | `/api/tasks/:id`     | ✓    | Xóa task             |
| GET    | `/api/stats`         | ✓    | Thống kê             |

---

## 🐳 Docker Concepts Demonstrated

| Khái niệm                     | Ứng dụng trong dự án                              |
|-------------------------------|---------------------------------------------------|
| **Dockerfile**                | Backend (PHP/Apache), Frontend (Nginx)            |
| **docker-compose.yml**        | Orchestrate 4 services bằng 1 file               |
| **Named Volumes**             | `postgres_data`, `redis_data` — data bền vững    |
| **Custom Bridge Network**     | `taskflow-net` — services giao tiếp bằng tên     |
| **Health Checks**             | Mỗi service có `HEALTHCHECK`                     |
| **depends_on + condition**    | Backend chờ DB + Redis healthy mới khởi động     |
| **Environment Variables**     | Cấu hình qua `environment:` trong compose        |
| **Reverse Proxy**             | Nginx proxy `/api/*` → PHP backend               |
| **Redis Caching**             | Cache response API, giảm tải DB                  |

---

## 📁 Cấu trúc dự án

```
taskflow/
├── docker-compose.yml           ← Orchestration chính
├── README.md
├── frontend/
│   ├── Dockerfile               ← Nginx static server
│   ├── nginx.conf               ← Proxy /api/ → backend
│   ├── index.html               ← Single Page App
│   ├── css/
│   │   └── style.css
│   └── js/
│       ├── api.js               ← Fetch wrapper
│       └── app.js               ← UI logic
├── backend/
│   ├── Dockerfile               ← PHP 8.2 + Apache
│   ├── index.php                ← Router chính
│   ├── config/
│   │   ├── database.php         ← PostgreSQL PDO
│   │   ├── redis.php            ← Redis cache helper
│   │   └── jwt.php              ← JWT encode/decode
│   └── routes/
│       ├── auth.php             ← Register / Login
│       ├── tasks.php            ← CRUD tasks
│       └── stats.php            ← Thống kê
└── postgres/
    └── init.sql                 ← Seed dữ liệu demo
```

---

## 👥 Thành viên nhóm

| Họ tên | MSSV | Phân công |
|--------|------|-----------|
| [Thành viên 1] | [...] | Frontend (HTML/CSS/JS) + Docker |
| [Thành viên 2] | [...] | Backend (PHP) + Database |
| [Thành viên 3] | [...] | Báo cáo + Presentation |
