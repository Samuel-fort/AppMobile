CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  nom TEXT NOT NULL,
  prenom TEXT NOT NULL,
  email TEXT NOT NULL UNIQUE COLLATE NOCASE,
  password_hash TEXT NOT NULL,
  telephone TEXT NOT NULL,
  role TEXT NOT NULL DEFAULT 'membre' CHECK (role IN ('admin','membre')),
  per_page INTEGER NOT NULL DEFAULT 10 CHECK (per_page IN (10,20,50)),
  created_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS categories (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  nom TEXT NOT NULL UNIQUE COLLATE NOCASE,
  created_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS books (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  titre TEXT NOT NULL,
  auteur TEXT NOT NULL,
  annee INTEGER NULL CHECK (annee IS NULL OR (annee BETWEEN 1000 AND 2100)),
  description TEXT NOT NULL DEFAULT '',
  category_id INTEGER NOT NULL REFERENCES categories(id) ON DELETE RESTRICT,
  deleted_at TEXT NULL,
  created_at TEXT NOT NULL,
  updated_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS loans (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  book_id INTEGER NOT NULL REFERENCES books(id) ON DELETE RESTRICT,
  user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
  status TEXT NOT NULL DEFAULT 'en_attente'
    CHECK (status IN ('en_attente','en_cours','refuse','retourne','annule')),
  requested_at TEXT NOT NULL,
  decided_at TEXT NULL,
  decided_by INTEGER NULL REFERENCES users(id) ON DELETE RESTRICT,
  refusal_reason TEXT NULL,
  due_at TEXT NULL,
  returned_at TEXT NULL
);

CREATE TABLE IF NOT EXISTS audit_log (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
  action TEXT NOT NULL,
  entity TEXT NOT NULL,
  entity_id INTEGER NULL,
  details TEXT NOT NULL DEFAULT '',
  created_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS login_attempts (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  email TEXT NOT NULL,
  ip TEXT NOT NULL,
  attempted_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS password_resets (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  token_hash TEXT NOT NULL UNIQUE,
  expires_at TEXT NOT NULL,
  used_at TEXT NULL
);

CREATE UNIQUE INDEX IF NOT EXISTS ux_loans_one_open_per_book
  ON loans(book_id) WHERE status IN ('en_attente','en_cours');
CREATE INDEX IF NOT EXISTS ix_books_category ON books(category_id);
CREATE INDEX IF NOT EXISTS ix_books_deleted ON books(deleted_at);
CREATE INDEX IF NOT EXISTS ix_loans_user ON loans(user_id);
CREATE INDEX IF NOT EXISTS ix_loans_status ON loans(status);
CREATE INDEX IF NOT EXISTS ix_loans_due ON loans(due_at);
CREATE INDEX IF NOT EXISTS ix_loans_requested ON loans(requested_at);
CREATE INDEX IF NOT EXISTS ix_attempts_email_time ON login_attempts(email, attempted_at);
CREATE INDEX IF NOT EXISTS ix_attempts_ip_time ON login_attempts(ip, attempted_at);
CREATE INDEX IF NOT EXISTS ix_audit_created ON audit_log(created_at);
