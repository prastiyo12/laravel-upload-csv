# CSV Upload Background Processing (Laravel 10)

A mini project demonstrating:

- Upload CSV file
- Idempotent import (no duplicate inserts)
- UPSERT by UNIQUE_KEY
- File processing in background queue (Redis)
- Real-time upload status (polling)
- SQLite database (simple & portable)

---

## ✅ Tech Stack

| Component   | Usage                      |
|-------------|-----------------------------|
| Laravel 10  | Main application framework  |
| Redis       | Queue driver (background job) |
| Predis      | Redis client for PHP        |
| SQLite      | Database                    |
| Tailwind-free / Vanilla JS | Simple UI |

---

## ✅ Features

- Upload CSV through UI
- Processing executed in background via queue
- UI shows history of upload (filename, timestamp, status, processed rows)
- CSV cleaned (non-UTF-8 removed)
- Idempotent upload (hash check using SHA256)
- UPSERT (update if UNIQUE_KEY exists)
- Feedback UI updates every 1.5s without refresh

---

## 📁 CSV Format

| Column Name             |
|-------------------------|
| `UNIQUE_KEY`            |
| `PRODUCT_TITLE`         |
| `PRODUCT_DESCRIPTION`   |
| `STYLE#`                |
| `SANMAR_MAINFRAME_COLOR`|
| `SIZE`                  |
| `COLOR_NAME`            |
| `PIECE_PRICE`           |

Headers are automatically normalized — case-insensitive and whitespace-safe.

---

## 🚀 Run locally

### 1. Clone project

```sh
git clone <repo-url>
cd laravel-upload-csv
