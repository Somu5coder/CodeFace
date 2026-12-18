# Codeface — Real-Time Coding Practice, Learning & Engineering Collaboration Platform

**Practice · Learn · Pair · Compete · Go Pro**

Codeface is a full-stack coding practice, structured learning, and real-time pair-programming platform built with **zero external framework or package dependencies** — **Vanilla HTML/CSS/JS** on the frontend and **PHP 8+ with PDO (SQLite & MySQL)** on the backend.

It bridges the gap between algorithm-only puzzle sites and real-world software engineering by combining **526+ coding problems**, **240 scenario-driven lessons**, **real-time collaborative rooms over Server-Sent Events**, **skill-based matchmaking**, and **Pro Mode** (multi-file debugging labs, refactoring gyms with complexity metrics, and automated senior-engineer static code reviews).

---

## Executive Highlights

| Capability | Scale & Implementation | Engineering Value |
|---|---|---|
| **Practice Engine** | 526+ problems across 12 topics & 12 languages | Sandboxed in-browser execution (JS/TS Web Worker + Python Pyodide WASM) with zero server-side RCE risk |
| **Structured Learn Tracks** | 15 languages × 16 lessons (240 total), 4 sequential levels | Server-side progression gates (`Beginner → Intermediate → Advance → Pro`) anchored in real-world scenarios |
| **Real-Time Collaboration** | Shared 12-language pads, live chat & presence | Server-Sent Events (SSE) with optimistic versioning (`409` conflict resolution) & automatic polling fallback |
| **Skill Matchmaking & Compete** | Rating-based pairing (`1200 + points`) & leaderboard | Pairs waiting developers with the closest-rated partner into a private room with a matched problem |
| **Pro Mode (Job-Ready Layer)** | 6 Pro Labs + 6 Refactor Gym repos + Static Reviewer | Multi-file debugging, cyclomatic complexity/duplication scoring, and 15+ automated code review heuristics |
| **Zero-Dependency Stack** | Vanilla PHP 8+, PDO, SQLite / MySQL, Vanilla JS | Runs immediately on PHP CLI, XAMPP/Apache, or Docker with automatic schema creation & idempotent seeding |

---

## Core Platform Pillars

### 1. Practice (`frontend/problems.php`, `frontend/problem.php`)
- **526+ curated problems** across 12 categories (Arrays, Strings, Dynamic Programming, Math, Hash Maps, Real-World Mini-Apps, Search, Greedy, Stack, Bit Manipulation, Two Pointers, Matrix).
- **12 languages** with idiomatic starter templates (`JavaScript`, `TypeScript`, `Python`, `Java`, `C`, `C++`, `C#`, `Go`, `Ruby`, `PHP`, `Kotlin`, `Rust`), `localStorage` auto-drafting, and Monaco Editor (with automatic offline textarea fallback).
- **Safe Client-Side Execution:** JavaScript & TypeScript (type-stripped) execute inside an isolated Web Worker with infinite-loop termination; Python executes via Pyodide (WebAssembly). Other languages run in Reference Mode with full starters and test suites.

### 2. Learn (`frontend/learn.php`, `frontend/learn-track.php`)
- **15 tracks × 16 lessons (240 lessons):** All 12 practice languages plus **SQL**, **Bash (Shell)**, and **HTML & CSS**.
- **Sequential Level Unlocks:** `🌱 Beginner → 🌿 Intermediate → 🌳 Advance → 🏆 Pro` (4 lessons per level). Completing all 4 lessons unlocks the next level, enforced server-side across UI routes and APIs.
- **Interactive & Applied:** Every lesson uses real-world scenarios (shopping carts, expense reports, server logs, backups) and links to a matching practice problem. JavaScript and Python lessons run live in the page.

### 3. Live Rooms & Matchmaking (`frontend/rooms.php`, `frontend/room.php`)
- **Real-Time Shared Pads:** Switch across 12 language pads per room with 6-character join codes (e.g., `DEMO42`), live chat, and heartbeat-driven member presence.
- **SSE + Polling Fallback:** Streams state snapshots and 600ms diffs via `backend/api/rooms/stream.php` (calling `session_write_close()` immediately so long-lived streams never block concurrent requests), and seamlessly falls back to polling if a proxy blocks SSE.
- **Matchmaking:** Matches users by language, difficulty, and closest rating into an auto-provisioned private room.

### 4. Pro Mode (`frontend/labs.php`, `frontend/refactor.php`)
Unlocks after solving **10 practice problems** (enforced server-side):
- **Pro Labs:** 6 multi-file debugging & API-integration environments (floating-point currency drift, timezone double-conversion, pagination, `NaN` inventory bugs, auth token expiry) with readonly test/vendor files and behavioral task checks.
- **Refactor Gym:** 6 messy-but-working codebases evaluated on `Tests × Cleanup Quality`. Measures cyclomatic complexity, duplication %, nesting depth, and long-function counts against a baseline.
- **Senior-Engineer Code Review (`👨‍💻`):** Rule-based static analyzer checking 15+ heuristics (`eval`/`innerHTML`, loose equality, empty `catch`, magic numbers, deep nesting, Python mutable defaults/bare `except`) with actionable fixes and a `0–100` score.
- **Endless Content Engine (`backend/lib/aibank.php`):** Deterministically mints private, per-user sets of 10 new problems, labs, or refactor challenges once canonical sets are completed.

---

## Architecture & Tech Stack

```text
codeface/
├── index.php                  # Entry redirect to frontend/index.php
├── frontend/                  # Browser-accessible PHP pages & static assets
│   ├── *.php                  # 19 pages (auth, practice, learn, labs, refactor, rooms, profile, leaderboard)
│   └── assets/
│       ├── css/app.css        # Custom dark/light responsive design system
│       └── js/                # Monaco loader, Web Worker & Pyodide runners, SSE client, metrics & reviewer
├── backend/
│   ├── config/config.php      # Single-file DB driver switch (sqlite | mysql)
│   ├── lib/                   # Bootstrap, PDO factory, seeders, language emitters, content banks, AI engine
│   ├── partials/              # Shared layout, auth/pro/learn lock walls, 404
│   └── api/                   # REST JSON & SSE endpoints (rooms, matchmaking, submissions, learn, labs, refactor, profile)
├── database/
│   ├── schema.sqlite.sql      # 13-table SQLite schema
│   ├── schema.mysql.sql       # 13-table InnoDB MySQL schema
│   └── data/                  # SQLite DB & uploaded avatars (web-protected)
└── docs/                      # Problem statement, database design, ER diagrams, Viva Q&A, presentation deck
```

### Security & Reliability Highlights
- **Authentication:** `password_hash()` (bcrypt), `session_regenerate_id(true)` on login, `HttpOnly` / `SameSite=Lax` session cookies.
- **Injection & XSS Prevention:** 100% PDO prepared statements; strict output escaping (`e()`) and tag allowlisting (`allow_html()`).
- **CSRF Protection:** Per-session CSRF token verified via `hash_equals()` on every state-changing endpoint.
- **Zero Server-Side Code Execution:** User code never touches `eval()` or `exec()` on the PHP server.

---

## Quick Start

### Option A — Instant Run (SQLite, Zero Config)
Requires PHP 8.0+:
```bash
cd codeface
PHP_CLI_SERVER_WORKERS=10 php -S localhost:8000
```
Windows (XAMPP):
```cmd
set PHP_CLI_SERVER_WORKERS=10 && C:\xampp\php\php.exe -S localhost:8000
```
Open `http://localhost:8000`. The SQLite database (`database/data/codeface.sqlite`) is created and seeded automatically on the first request.

### Option B — XAMPP / Apache (MySQL)
1. Copy `codeface/` into `xampp/htdocs/`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Set `'driver' => 'mysql'` in `backend/config/config.php` (or set `CODEFACE_DB_DRIVER=mysql`).
4. Open `http://localhost/codeface/` — schema and seed data initialize automatically.

### Demo Accounts (Password: `password123`)
| Username | Profile | Status |
|---|---|---|
| `alice` | Top of leaderboard | 12 solves — Pro Labs & Refactor Gym unlocked |
| `bob` | Pair-programming partner | 7/10 solves — 3 solves away from Pro Mode |
| `carol` | Pro Mode regular | 10/10 solves — Pro Mode unlocked |
| `dev_mike` | Beginner | 3/10 solves — demonstrates the Pro Mode gate |

> **Live Pairing Demo:** Open `frontend/room.php?code=DEMO42` in two browser windows logged in as `alice` and `bob`.

---

## Documentation & Presentation Assets
- [Problem Statement](docs/PROBLEM_STATEMENT.md)
- [Database Design](docs/DATABASE_DESIGN.md) & [ER Diagram](docs/er-diagram.svg)
- [Technical Viva Q&A](docs/VIVA-QA.md)
- [Presentation Deck (PPTX)](docs/Codeface-Presentation.pptx)
