-- DevRewind Database Schema
-- SQLite database for tracking professional activities

CREATE TABLE IF NOT EXISTS entries (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    date DATE NOT NULL,
    type TEXT NOT NULL CHECK(type IN ('development', 'satisfaction', 'insatisfaction', 'interest')),
    description TEXT NOT NULL,
    tags TEXT DEFAULT '',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- Index for faster filtering
CREATE INDEX IF NOT EXISTS idx_entries_date ON entries(date DESC);
CREATE INDEX IF NOT EXISTS idx_entries_type ON entries(type);
CREATE INDEX IF NOT EXISTS idx_entries_created_at ON entries(created_at DESC);

-- Full-text search virtual table for descriptions
CREATE VIRTUAL TABLE IF NOT EXISTS entries_fts USING fts5(
    description,
    tags,
    content=entries,
    content_rowid=id
);

-- Triggers to keep FTS table synchronized
CREATE TRIGGER IF NOT EXISTS entries_ai AFTER INSERT ON entries BEGIN
    INSERT INTO entries_fts(rowid, description, tags)
    VALUES (new.id, new.description, new.tags);
END;

CREATE TRIGGER IF NOT EXISTS entries_ad AFTER DELETE ON entries BEGIN
    DELETE FROM entries_fts WHERE rowid = old.id;
END;

CREATE TRIGGER IF NOT EXISTS entries_au AFTER UPDATE ON entries BEGIN
    UPDATE entries_fts SET description = new.description, tags = new.tags
    WHERE rowid = new.id;
END;

-- Trigger to update updated_at timestamp
CREATE TRIGGER IF NOT EXISTS entries_update_timestamp
AFTER UPDATE ON entries
FOR EACH ROW
BEGIN
    UPDATE entries SET updated_at = CURRENT_TIMESTAMP WHERE id = NEW.id;
END;
