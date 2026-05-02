
# 📚 NoteShare — Notes Sharing Platform

A fully functional notes-sharing web app built with **PHP + MySQL + Vanilla JS**.

---

## 🗂 Project Structure

```
noteshare/
├── config/
│   ├── db.php          ← Database connection (PDO) + constants
│   └── session.php     ← Session management, flash messages, auth helpers
├── backend/
│   ├── auth.php        ← Register / Login / Logout handlers
│   └── notes.php       ← Upload / Edit / Delete / Download / Like / Comment
├── frontend/
│   ├── _header.php     ← Shared HTML head + navbar (included in every page)
│   ├── _footer.php     ← Shared footer + JS script tag
│   ├── _helpers.php    ← View helpers: badges, icons, formatBytes, timeAgo
│   ├── css/style.css   ← All styles (responsive, no framework)
│   ├── js/main.js      ← Drag-drop upload, form validation, AJAX like, flash dismiss
│   ├── index.php       ← Home / Browse all notes (search + filter + pagination)
│   ├── login.php       ← Login page
│   ├── register.php    ← Registration page
│   ├── dashboard.php   ← Logged-in user dashboard with stats + note table
│   ├── upload.php      ← Upload a new note (drag-drop zone)
│   ├── note.php        ← Note detail with comments, likes, related notes
│   ├── edit.php        ← Edit note metadata
│   └── profile.php     ← Update name/bio/password
├── uploads/            ← Uploaded files stored here (writable!)
│   └── .htaccess       ← Blocks direct PHP execution in uploads/
├── database.sql        ← Full schema + sample data
├── .htaccess           ← Security rules for config files
└── README.md
```

---

## ⚡ Setup Instructions (XAMPP / WAMP)

### Step 1 — Download & Place Files

1. Download / clone this project.
2. Copy the entire `noteshare/` folder into:
   - **XAMPP**: `C:\xampp\htdocs\noteshare\`
   - **WAMP**:  `C:\wamp64\www\noteshare\`
   - **Mac XAMPP**: `/Applications/XAMPP/htdocs/noteshare/`

### Step 2 — Start XAMPP/WAMP

Start both **Apache** and **MySQL** services.

### Step 3 — Import the Database

**Option A — phpMyAdmin (recommended):**
1. Open `http://localhost/phpmyadmin`
2. Click **"New"** in the left sidebar → name it `noteshare` → click **Create**
3. Select the `noteshare` database → click **Import** tab
4. Click **Choose File** → select `noteshare/database.sql` → click **Go**

**Option B — MySQL CLI:**
```bash
mysql -u root -p < C:/xampp/htdocs/noteshare/database.sql
```

### Step 4 — Configure Database Credentials

Open `config/db.php` and update if needed:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'noteshare');
define('DB_USER', 'root');   // your MySQL username
define('DB_PASS', '');       // your MySQL password (blank for XAMPP default)
define('SITE_URL', 'http://localhost/noteshare');
```

### Step 5 — Set Uploads Folder Permissions

The `uploads/` folder must be **writable** by the web server.

- **Windows (XAMPP)**: Usually works by default.
- **Mac/Linux**:
  ```bash
  chmod 755 /Applications/XAMPP/htdocs/noteshare/uploads
  ```

### Step 6 — Open the App

Visit: **http://localhost/noteshare/frontend/index.php**

---

## 🔑 Demo Login Credentials

| Name          | Email                    | Password    |
|---------------|--------------------------|-------------|
| Anjali Sharma | anjali@example.com       | Password123 |
| Rahul Verma   | rahul@example.com        | Password123 |
| Priya Patel   | priya@example.com        | Password123 |

---

## 🧱 Database Schema Explained

### `users`
| Column     | Type         | Notes                        |
|------------|--------------|------------------------------|
| id         | INT PK AI    | Auto-increment primary key   |
| name       | VARCHAR(100) | Full name                    |
| email      | VARCHAR(150) | Unique, used to log in       |
| password   | VARCHAR(255) | BCrypt hashed (cost=12)      |
| bio        | TEXT         | Optional profile bio         |
| created_at | DATETIME     | Auto timestamp               |

### `notes`
| Column      | Type          | Notes                              |
|-------------|---------------|------------------------------------|
| id          | INT PK AI     | Primary key                        |
| user_id     | INT FK        | References users.id (CASCADE DEL)  |
| title       | VARCHAR(200)  | Note title                         |
| description | TEXT          | Optional summary                   |
| file_path   | VARCHAR(500)  | Relative path: `uploads/note_xxx`  |
| file_name   | VARCHAR(255)  | Original filename shown to user    |
| file_type   | VARCHAR(50)   | Extension: pdf, docx, png…         |
| file_size   | INT           | Bytes                              |
| category    | VARCHAR(100)  | Indexed for fast filtering         |
| tags        | VARCHAR(300)  | Comma-separated keywords           |
| downloads   | INT           | Counter incremented on download    |
| is_public   | TINYINT(1)    | 1 = visible to all                 |
| created_at  | DATETIME      | Upload timestamp                   |

### `likes`
| Column   | Type       | Notes                            |
|----------|------------|----------------------------------|
| id       | INT PK AI  |                                  |
| note_id  | INT FK     | References notes.id              |
| user_id  | INT FK     | References users.id              |
| UNIQUE   | (note_id, user_id) | One like per user per note |

### `comments`
| Column    | Type      | Notes               |
|-----------|-----------|---------------------|
| id        | INT PK AI |                     |
| note_id   | INT FK    | References notes.id |
| user_id   | INT FK    | References users.id |
| content   | TEXT      | Comment body        |
| created_at| DATETIME  |                     |

---

## 🔐 Security Measures

| Threat             | Protection                                          |
|--------------------|-----------------------------------------------------|
| SQL Injection      | PDO prepared statements throughout                  |
| XSS                | `htmlspecialchars()` on all output (`clean()`)      |
| CSRF (basic)       | Session-based ownership checks on all mutations     |
| Password storage   | `password_hash()` with BCrypt cost=12               |
| File upload abuse  | Extension whitelist + size limit + random filename  |
| PHP in uploads     | `.htaccess` blocks `.php` execution in uploads/     |
| Config exposure    | `.htaccess` denies direct access to config files    |
| Session fixation   | `session_regenerate_id(true)` on login              |

---

## 🚀 Key Features

- **Auth**: Register, login, logout with BCrypt passwords and session flash messages
- **Upload**: Drag-and-drop file upload with client + server validation
- **Browse**: Paginated grid with search (title/description/tags) and category filter
- **Note Detail**: Full note info, download counter, AJAX like toggle, comment thread
- **Dashboard**: Stats cards (uploads, downloads, likes, comments) + editable table
- **Edit/Delete**: Owner-only operations with server-side user verification
- **Profile**: Name, bio, password update
- **Responsive**: Works on mobile, tablet, and desktop

---

## ❓ Troubleshooting

| Problem                  | Fix                                                           |
|--------------------------|---------------------------------------------------------------|
| Blank page               | Enable PHP error display in `php.ini` or add `ini_set('display_errors',1)` |
| DB connection failed     | Check DB_USER/DB_PASS in `config/db.php`                     |
| Upload not working       | Check `uploads/` folder exists and is writable (chmod 755)   |
| 404 on pages             | Make sure you copied to htdocs and Apache is running         |
| Session not working      | Ensure `session.start()` isn't called twice                  |
# noteshare
