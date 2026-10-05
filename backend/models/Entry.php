<?php
/**
 * Entry Model
 *
 * Handles all database operations for activity entries
 */

require_once __DIR__ . '/../config/database.php';

class Entry {
    private PDO $db;

    private const VALID_TYPES = ['development', 'satisfaction', 'insatisfaction', 'interest'];

    private const MAX_DESCRIPTION = 5000;
    private const MAX_TAGS = 500;

    public function __construct(?PDO $db = null) {
        $this->db = $db ?? Database::getInstance();
    }

    /**
     * Get all entries with optional filters
     *
     * @param array $filters Optional filters (type, dateFrom, dateTo, search, tags)
     * @param int $limit Number of results to return
     * @param int $offset Starting offset for pagination
     * @return array List of entries
     */
    public function getAll(array $filters = [], int $limit = 100, int $offset = 0): array {
        [$where, $params] = $this->buildFilterClause($filters);

        $sql = "SELECT * FROM entries WHERE 1=1{$where} ORDER BY date DESC, created_at DESC LIMIT :limit OFFSET :offset";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Count entries matching the same filters as getAll(), ignoring limit/offset.
     * Used by the API to report the total for pagination.
     *
     * @param array $filters Optional filters (type, dateFrom, dateTo, search, tags)
     * @return int Total number of matching entries
     */
    public function getCount(array $filters = []): int {
        [$where, $params] = $this->buildFilterClause($filters);

        $stmt = $this->db->prepare("SELECT COUNT(*) FROM entries WHERE 1=1{$where}");
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->execute();

        return (int)$stmt->fetchColumn();
    }

    /**
     * Build the WHERE clause (and bound params) shared by getAll() and getCount().
     *
     * @param array $filters Optional filters (type, dateFrom, dateTo, search, tags)
     * @return array{0: string, 1: array} [sql fragment starting with " AND ...", params]
     */
    private function buildFilterClause(array $filters): array {
        $sql = '';
        $params = [];

        // Filter by type
        if (!empty($filters['type']) && in_array($filters['type'], self::VALID_TYPES)) {
            $sql .= " AND type = :type";
            $params[':type'] = $filters['type'];
        }

        // Filter by date range
        if (!empty($filters['dateFrom'])) {
            $sql .= " AND date >= :dateFrom";
            $params[':dateFrom'] = $filters['dateFrom'];
        }
        if (!empty($filters['dateTo'])) {
            $sql .= " AND date <= :dateTo";
            $params[':dateTo'] = $filters['dateTo'];
        }

        // Filter by tags (free-text substring search)
        if (!empty($filters['tags'])) {
            $sql .= " AND tags LIKE :tags";
            $params[':tags'] = '%' . $filters['tags'] . '%';
        }

        // Filter by a single exact tag (quick-filter chips). Matched on comma-delimited
        // boundaries so e.g. "EXP-F-REUNION" doesn't also match "EXP-F-REUNION-BESOINS".
        if (!empty($filters['tagExact'])) {
            $sql .= " AND (',' || REPLACE(tags, ' ', '') || ',') LIKE :tagExact ESCAPE '\\'";
            $needle = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], str_replace(' ', '', $filters['tagExact']));
            $params[':tagExact'] = '%,' . $needle . ',%';
        }

        // Full-text search (user input is quoted as literal tokens to avoid FTS5 syntax errors)
        if (!empty($filters['search'])) {
            $ftsQuery = $this->buildFtsQuery($filters['search']);
            if ($ftsQuery !== '') {
                $sql .= " AND id IN (SELECT rowid FROM entries_fts WHERE entries_fts MATCH :search)";
                $params[':search'] = $ftsQuery;
            }
        }

        return [$sql, $params];
    }

    /**
     * Get single entry by ID
     *
     * @param int $id Entry ID
     * @return array|false Entry data or false if not found
     */
    public function getById(int $id): array|false {
        $stmt = $this->db->prepare("SELECT * FROM entries WHERE id = :id");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetch();
    }

    /**
     * Create new entry
     *
     * @param array $data Entry data (date, type, description, tags)
     * @return int|false ID of created entry or false on failure
     */
    public function create(array $data): int|false {
        // Validate required fields
        if (empty($data['date']) || empty($data['type']) || empty($data['description'])) {
            return false;
        }

        // Validate type
        if (!in_array($data['type'], self::VALID_TYPES)) {
            return false;
        }

        // Validate date format and field lengths
        if (!$this->isValidDate($data['date'])) {
            return false;
        }
        if (mb_strlen($data['description']) > self::MAX_DESCRIPTION) {
            return false;
        }
        if (mb_strlen($data['tags'] ?? '') > self::MAX_TAGS) {
            return false;
        }

        $sql = "INSERT INTO entries (date, type, description, tags) VALUES (:date, :type, :description, :tags)";
        $stmt = $this->db->prepare($sql);

        $stmt->bindValue(':date', $data['date']);
        $stmt->bindValue(':type', $data['type']);
        $stmt->bindValue(':description', $data['description']);
        $stmt->bindValue(':tags', $data['tags'] ?? '');

        if ($stmt->execute()) {
            return (int)$this->db->lastInsertId();
        }

        return false;
    }

    /**
     * Update existing entry
     *
     * @param int $id Entry ID
     * @param array $data Updated entry data
     * @return bool Success status
     */
    public function update(int $id, array $data): bool {
        // Validate provided fields
        if (isset($data['type']) && !in_array($data['type'], self::VALID_TYPES)) {
            return false;
        }
        if (isset($data['date']) && !$this->isValidDate($data['date'])) {
            return false;
        }
        if (isset($data['description']) && mb_strlen($data['description']) > self::MAX_DESCRIPTION) {
            return false;
        }
        if (isset($data['tags']) && mb_strlen($data['tags']) > self::MAX_TAGS) {
            return false;
        }

        // execute() succeeds even when no row matches, so confirm the entry exists first
        if ($this->getById($id) === false) {
            return false;
        }

        $fields = [];
        $params = [':id' => $id];

        // Build dynamic update query
        foreach (['date', 'type', 'description', 'tags'] as $field) {
            if (isset($data[$field])) {
                $fields[] = "$field = :$field";
                $params[":$field"] = $data[$field];
            }
        }

        if (empty($fields)) {
            return false;
        }

        $sql = "UPDATE entries SET " . implode(', ', $fields) . " WHERE id = :id";
        $stmt = $this->db->prepare($sql);

        return $stmt->execute($params);
    }

    /**
     * Delete entry
     *
     * @param int $id Entry ID
     * @return bool Success status
     */
    public function delete(int $id): bool {
        $stmt = $this->db->prepare("DELETE FROM entries WHERE id = :id");
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        return $stmt->execute();
    }

    /**
     * Get statistics (count by type)
     *
     * @param array $filters Optional date filters
     * @return array Statistics by type
     */
    public function getStatistics(array $filters = []): array {
        $sql = "SELECT type, COUNT(*) as count FROM entries WHERE 1=1";
        $params = [];

        if (!empty($filters['dateFrom'])) {
            $sql .= " AND date >= :dateFrom";
            $params[':dateFrom'] = $filters['dateFrom'];
        }
        if (!empty($filters['dateTo'])) {
            $sql .= " AND date <= :dateTo";
            $params[':dateTo'] = $filters['dateTo'];
        }

        $sql .= " GROUP BY type";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $results = $stmt->fetchAll();
        $stats = array_fill_keys(self::VALID_TYPES, 0);

        foreach ($results as $row) {
            $stats[$row['type']] = (int)$row['count'];
        }

        return $stats;
    }

    /**
     * Get all unique tags with their usage count, most used first.
     * Powers the quick-filter chips in the UI.
     *
     * @return array<array{tag: string, count: int}>
     */
    public function getTagCounts(): array {
        $stmt = $this->db->query("SELECT tags FROM entries WHERE tags != ''");
        $counts = [];

        foreach ($stmt->fetchAll() as $row) {
            foreach (array_map('trim', explode(',', $row['tags'])) as $tag) {
                if ($tag === '') {
                    continue;
                }
                $counts[$tag] = ($counts[$tag] ?? 0) + 1;
            }
        }

        arsort($counts);

        $result = [];
        foreach ($counts as $tag => $count) {
            $result[] = ['tag' => $tag, 'count' => $count];
        }

        return $result;
    }

    /**
     * Validate a date string in strict YYYY-MM-DD format
     */
    private function isValidDate(string $date): bool {
        $parsed = DateTime::createFromFormat('Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date;
    }

    /**
     * Build a safe FTS5 query from raw user input.
     *
     * Each whitespace-separated token is wrapped in double quotes (with internal
     * quotes doubled) so FTS5 treats it as a literal string instead of query
     * syntax — preventing 500 errors on inputs like `foo"` or `AND`.
     *
     * @return string FTS5 MATCH expression, or '' if no usable token
     */
    private function buildFtsQuery(string $term): string {
        $tokens = preg_split('/\s+/', trim($term), -1, PREG_SPLIT_NO_EMPTY);
        if (empty($tokens)) {
            return '';
        }

        $quoted = array_map(
            static fn(string $t): string => '"' . str_replace('"', '""', $t) . '"',
            $tokens
        );

        return implode(' ', $quoted);
    }
}
