<?php
/**
 * ENTITY: PlatformManagement
 * BCE Layer : Entity
 * Stories   : #33-#42 (Platform Manager – categories, reports)
 *
 * Sole class that talks to the database for platform management features.
 * No controller or boundary file may reference Database directly.
 */
class PlatformManagement
{
    private static ?Database $db = null;

    public static function setDatabase(Database $db): void { self::$db = $db; }

    private static function db(): Database
    {
        if (self::$db === null) throw new RuntimeException('PlatformManagement: database not initialised.');
        return self::$db;
    }

    // ── Category management ─────────────────────────────────────────────────

    /**
     * Story #33 – Create a new category.
     * SQL validation: name must be unique.
     */
    public static function createCategory(string $name, string $description = ''): FraCategory
    {
        self::assertCategoryNameUnique($name);
        $id = substr(bin2hex(random_bytes(8)), 0, 16);
        self::db()->execute(
            'INSERT INTO fra_categories (id, name, description, active) VALUES (?, ?, ?, 1)',
            [$id, trim($name), trim($description)]
        );
        return self::assertCategoryExists($id);
    }

    /**
     * Story #34 – View a single category.
     * SQL validation: category must exist.
     */
    public static function assertCategoryExists(string $id): FraCategory
    {
        $row = self::db()->fetchOne('SELECT * FROM fra_categories WHERE id = ?', [$id]);
        if (!$row) throw new InvalidArgumentException('Category not found.');
        return self::fromRow($row);
    }

    /**
     * Story #35 – Update a category's name and/or description.
     * SQL validation: category must exist; new name must be unique.
     */
    public static function updateCategory(string $id, string $name = '', string $description = ''): FraCategory
    {
        $row = self::db()->fetchOne('SELECT * FROM fra_categories WHERE id = ?', [$id]);
        if (!$row) throw new InvalidArgumentException('Category not found.');

        if ($name !== '') self::assertCategoryNameUnique($name, $id);

        $sets   = [];
        $params = [];
        if ($name !== '')        { $sets[] = 'name = ?';        $params[] = trim($name); }
        if ($description !== '') { $sets[] = 'description = ?'; $params[] = trim($description); }
        if (!empty($sets)) {
            $params[] = $id;
            self::db()->execute('UPDATE fra_categories SET ' . implode(', ', $sets) . ' WHERE id = ?', $params);
        }
        return self::assertCategoryExists($id);
    }

    /**
     * Story #36 – Suspend a category.
     * SQL validation: category must exist and not already be suspended.
     */
    public static function suspendCategory(string $id): FraCategory
    {
        $row = self::db()->fetchOne('SELECT * FROM fra_categories WHERE id = ?', [$id]);
        if (!$row) throw new InvalidArgumentException('Category not found.');
        if (!$row['active']) throw new InvalidArgumentException('Category is already suspended.');
        self::db()->execute('UPDATE fra_categories SET active = 0 WHERE id = ?', [$id]);
        $row['active'] = 0;
        return self::fromRow($row);
    }

    /**
     * Story #37 – Search categories with optional filters.
     */
    public static function searchCategories(string $search = '', string $status = ''): array
    {
        $sql    = 'SELECT * FROM fra_categories WHERE 1=1';
        $params = [];
        if ($search !== '') {
            $sql     .= ' AND LOWER(name) LIKE ?';
            $params[] = '%' . strtolower($search) . '%';
        }
        if ($status === 'active')    $sql .= ' AND active = 1';
        if ($status === 'suspended') $sql .= ' AND active = 0';
        $sql .= ' ORDER BY name';
        return array_map(fn($row) => self::fromRow($row), self::db()->fetchAll($sql, $params));
    }

    // ── Reports ─────────────────────────────────────────────────────────────

    /**
     * Story #40 – Generate daily activity report.
     */
    public static function dailyReport(string $date = ''): PlatformReport
    {
        $date = $date ?: date('Y-m-d');
        return self::buildReport('Daily: ' . $date, ['date' => $date], $date . ' 00:00:00', $date . ' 23:59:59');
    }

    /**
     * Story #41 – Generate weekly activity report.
     */
    public static function weeklyReport(string $weekStart = ''): PlatformReport
    {
        if ($weekStart === '') $weekStart = date('Y-m-d', strtotime('monday this week'));
        $weekEnd = date('Y-m-d', strtotime($weekStart . ' +6 days'));
        return self::buildReport(
            'Weekly: ' . $weekStart . ' to ' . $weekEnd,
            ['week_start' => $weekStart, 'week_end' => $weekEnd],
            $weekStart . ' 00:00:00',
            $weekEnd   . ' 23:59:59'
        );
    }

    /**
     * Story #42 – Generate monthly activity report.
     */
    public static function monthlyReport(string $yearMonth = ''): PlatformReport
    {
        $yearMonth = $yearMonth ?: date('Y-m');
        $start     = $yearMonth . '-01 00:00:00';
        $end       = date('Y-m-t 23:59:59', strtotime($start));
        return self::buildReport(
            'Monthly: ' . date('F Y', strtotime($start)),
            ['year_month' => $yearMonth],
            $start,
            $end
        );
    }

    // ── Internal helpers ────────────────────────────────────────────────────

    private static function assertCategoryNameUnique(string $name, string $excludeId = ''): void
    {
        $row = self::db()->fetchOne('SELECT id FROM fra_categories WHERE LOWER(name) = ?', [strtolower(trim($name))]);
        if ($row && $row['id'] !== $excludeId)
            throw new InvalidArgumentException("Category '{$name}' already exists.");
    }

    private static function buildReport(string $period, array $extra, string $start, string $end): PlatformReport
    {
        $newFRAs = self::db()->fetchAll(
            'SELECT f.* FROM fundraising_activities f WHERE f.created_at >= ? AND f.created_at <= ?',
            [$start, $end]
        );
        $allFRAs = self::db()->fetchAll(
            'SELECT f.status, c.name AS cat FROM fundraising_activities f
             JOIN fra_categories c ON f.category_id = c.id'
        );
        $categories = self::db()->fetchAll('SELECT name FROM fra_categories WHERE active = 1 ORDER BY name');

        $byCategory = [];
        foreach ($categories as $cat) {
            $byCategory[$cat['name']] = count(array_filter($allFRAs, fn($f) => ($f['cat'] ?? '') === $cat['name']));
        }

        $totalUsers = self::db()->fetchOne('SELECT COUNT(*) AS c FROM users')['c'] ?? 0;

        return new PlatformReport(
            period:       $period,
            newFRAs:      count($newFRAs),
            activeFRAs:   count(array_filter($allFRAs, fn($f) => $f['status'] === 'Active')),
            completedFRAs:count(array_filter($allFRAs, fn($f) => $f['status'] === 'Completed')),
            totalUsers:   (int)$totalUsers,
            byCategory:   $byCategory,
            extra:        $extra,
        );
    }

    private static function fromRow(array $row): FraCategory
    {
        return new FraCategory(
            id:          $row['id'],
            name:        $row['name'],
            description: $row['description'] ?? '',
            active:      (bool)$row['active'],
            createdAt:   $row['created_at'] ?? '',
        );
    }
}

/**
 * VALUE OBJECT: FraCategory
 * BCE Layer : Entity
 * Represents a single fundraising activity category.
 */
class FraCategory
{
    public function __construct(
        public readonly string $id,
        public string          $name,
        public string          $description = '',
        public bool            $active      = true,
        public readonly string $createdAt   = '',
    ) {}

    public function toArray(): array
    {
        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'description' => $this->description,
            'active'      => $this->active,
            'created_at'  => $this->createdAt,
        ];
    }
}

/**
 * VALUE OBJECT: PlatformReport
 * BCE Layer : Entity
 * Represents a generated platform activity report.
 */
class PlatformReport
{
    public function __construct(
        public readonly string $period,
        public readonly int    $newFRAs,
        public readonly int    $activeFRAs,
        public readonly int    $completedFRAs,
        public readonly int    $totalUsers,
        public readonly array  $byCategory,
        public readonly array  $extra = [],
    ) {}

    public function toArray(): array
    {
        return array_merge([
            'period'         => $this->period,
            'new_fras'       => $this->newFRAs,
            'active_fras'    => $this->activeFRAs,
            'completed_fras' => $this->completedFRAs,
            'total_users'    => $this->totalUsers,
            'by_category'    => $this->byCategory,
        ], $this->extra);
    }
}
