<?php
/**
 * ENTITY: Donee
 * BCE Layer : Entity
 * Stories   : #24-#32 (Donee – discover FRAs, favourites, donations)
 *
 * Sole class that talks to the database for the donee role.
 * No controller or boundary file may reference Database directly.
 */
class Donee
{
    private static ?Database $db = null;

    public static function setDatabase(Database $db): void { self::$db = $db; }

    private static function db(): Database
    {
        if (self::$db === null) throw new RuntimeException('Donee: database not initialised.');
        return self::$db;
    }

    public function __construct(
        public readonly string $id,
        public string          $title,
        public string          $description,
        public string          $categoryId,
        public string          $categoryName = '',
        public float           $goal         = 0,
        public string          $status       = 'Active',
        public string          $frId         = '',
        public string          $frName       = '',
        public int             $views        = 0,
        public int             $shortlists   = 0,
        public readonly string $createdAt    = '',
        public ?string         $endDate      = null,
    ) {}

    // ── FRA discovery ───────────────────────────────────────────────────────

    /**
     * Story #24 – Search active FRAs (donee discovery feed).
     */
    public static function searchFRAs(string $search = '', string $categoryId = ''): array
    {
        $sql    = "SELECT f.*, c.name AS category_name, u.name AS fr_name
                   FROM fundraising_activities f
                   JOIN fra_categories c ON f.category_id = c.id
                   JOIN users u ON f.fr_id = u.id
                   WHERE f.status = 'Active'";
        $params = [];
        if ($categoryId !== '') { $sql .= ' AND f.category_id = ?'; $params[] = $categoryId; }
        if ($search !== '') {
            $sql     .= ' AND (LOWER(f.title) LIKE ? OR LOWER(f.description) LIKE ?)';
            $params[] = '%' . strtolower($search) . '%';
            $params[] = '%' . strtolower($search) . '%';
        }
        $sql .= ' ORDER BY f.created_at DESC';
        return array_map(fn($row) => self::fromRow($row), self::db()->fetchAll($sql, $params));
    }

    /**
     * Story #25 – View a single active FRA and record the view.
     * SQL validation: FRA must exist and be active.
     */
    public static function viewFRA(string $id): self
    {
        $row = self::db()->fetchOne(
            "SELECT f.*, c.name AS category_name, u.name AS fr_name
             FROM fundraising_activities f
             JOIN fra_categories c ON f.category_id = c.id
             JOIN users u ON f.fr_id = u.id
             WHERE f.id = ? AND f.status = 'Active'",
            [$id]
        );
        if (!$row) throw new InvalidArgumentException('Campaign not found or not available.');
        self::db()->execute('UPDATE fundraising_activities SET views = views + 1 WHERE id = ?', [$id]);
        $row['views']++;
        return self::fromRow($row);
    }

    /**
     * Ensures the donee_favourites table exists (safe to call repeatedly).
     */
    private static function ensureFavouritesTable(): void
    {
        self::db()->execute(
            "CREATE TABLE IF NOT EXISTS `donee_favourites` (
                `donee_id` VARCHAR(16)  NOT NULL,
                `fra_id`   VARCHAR(16)  NOT NULL,
                `saved_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`donee_id`, `fra_id`),
                KEY `idx_donee_id` (`donee_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
        );
    }

    /**
     * Story #26 – Save an active FRA to favourites.
     * SQL validation: FRA must exist and be active. Duplicate saves are silently ignored.
     */
    public static function saveFavourite(string $doneeId, string $fraId): void
    {
        self::ensureFavouritesTable();
        $row = self::db()->fetchOne(
            "SELECT id FROM fundraising_activities WHERE id = ? AND status = 'Active'",
            [$fraId]
        );
        if (!$row) throw new InvalidArgumentException('Campaign not found or not available.');
        $inserted = self::db()->execute(
            'INSERT IGNORE INTO donee_favourites (donee_id, fra_id) VALUES (?, ?)',
            [$doneeId, $fraId]
        );
        if ($inserted > 0) {
            self::db()->execute('UPDATE fundraising_activities SET shortlists = shortlists + 1 WHERE id = ?', [$fraId]);
        }
    }

    /**
     * Stories #27 / #28 – Search / view saved FRAs for this donee.
     * Only returns FRAs the donee has explicitly saved via saveFavourite().
     */
    public static function searchFavourites(string $doneeId, string $search = '', string $categoryId = ''): array
    {
        self::ensureFavouritesTable();
        $sql    = "SELECT f.*, c.name AS category_name, u.name AS fr_name
                   FROM donee_favourites df
                   JOIN fundraising_activities f ON f.id = df.fra_id
                   JOIN fra_categories c ON f.category_id = c.id
                   JOIN users u ON f.fr_id = u.id
                   WHERE df.donee_id = ? AND f.status = 'Active'";
        $params = [$doneeId];
        if ($categoryId !== '') { $sql .= ' AND f.category_id = ?'; $params[] = $categoryId; }
        if ($search !== '') {
            $sql     .= ' AND (LOWER(f.title) LIKE ? OR LOWER(f.description) LIKE ?)';
            $params[] = '%' . strtolower($search) . '%';
            $params[] = '%' . strtolower($search) . '%';
        }
        $sql .= ' ORDER BY df.saved_at DESC';
        return array_map(fn($row) => self::fromRow($row), self::db()->fetchAll($sql, $params));
    }

    // ── Donations ───────────────────────────────────────────────────────────

    /**
     * Story #31 – Search a donee's past donations.
     */
    public static function searchDonations(string $doneeId, string $search = '', string $category = '', string $status = '', string $fromDate = '', string $toDate = ''): array
    {
        $sql    = 'SELECT * FROM donations WHERE donee_id = ?';
        $params = [$doneeId];
        if ($search !== '') {
            $sql     .= ' AND (LOWER(fra_title) LIKE ? OR LOWER(category) LIKE ?)';
            $params[] = '%' . strtolower($search) . '%';
            $params[] = '%' . strtolower($search) . '%';
        }
        if ($category !== '') { $sql .= ' AND category = ?';    $params[] = $category; }
        if ($status !== '')   { $sql .= ' AND status = ?';      $params[] = $status; }
        if ($fromDate !== '') { $sql .= ' AND created_at >= ?'; $params[] = $fromDate . ' 00:00:00'; }
        if ($toDate !== '')   { $sql .= ' AND created_at <= ?'; $params[] = $toDate   . ' 23:59:59'; }
        $sql .= ' ORDER BY created_at DESC';
        return array_map(fn($row) => self::donationFromRow($row), self::db()->fetchAll($sql, $params));
    }

    /**
     * Story #32 – View a single donation belonging to this donee.
     * SQL validation: donation must exist and belong to this donee.
     */
    public static function viewDonation(string $doneeId, string $id): DoneeDonation
    {
        $row = self::db()->fetchOne('SELECT * FROM donations WHERE id = ? AND donee_id = ?', [$id, $doneeId]);
        if (!$row) throw new InvalidArgumentException('Donation not found.');
        return self::donationFromRow($row);
    }

    // ── Accessors ───────────────────────────────────────────────────────────

    public function getDaysRemaining(): ?int
    {
        if (!$this->endDate) return null;
        return max(0, (int)ceil((strtotime($this->endDate) - time()) / 86400));
    }

    public function isClosed(): bool
    {
        if ($this->status === 'Completed') return true;
        if ($this->endDate && strtotime($this->endDate) < time()) return true;
        return false;
    }

    public function toArray(): array
    {
        return [
            'id'             => $this->id,
            'title'          => $this->title,
            'description'    => $this->description,
            'category_id'    => $this->categoryId,
            'category_name'  => $this->categoryName,
            'goal'           => $this->goal,
            'status'         => $this->status,
            'fr_id'          => $this->frId,
            'fr_name'        => $this->frName,
            'views'          => $this->views,
            'shortlists'     => $this->shortlists,
            'days_remaining' => $this->getDaysRemaining(),
            'is_closed'      => $this->isClosed(),
            'created_at'     => $this->createdAt,
            'end_date'       => $this->endDate,
        ];
    }

    // ── Row mappers ─────────────────────────────────────────────────────────

    private static function fromRow(array $row): self
    {
        return new self(
            id:           $row['id'],
            title:        $row['title'],
            description:  $row['description'],
            categoryId:   $row['category_id'],
            categoryName: $row['category_name'] ?? '',
            goal:         (float)$row['goal'],
            status:       $row['status'],
            frId:         $row['fr_id'],
            frName:       $row['fr_name'] ?? '',
            views:        (int)$row['views'],
            shortlists:   (int)$row['shortlists'],
            createdAt:    $row['created_at'] ?? '',
            endDate:      $row['end_date'] ?? null,
        );
    }

    private static function donationFromRow(array $row): DoneeDonation
    {
        return new DoneeDonation(
            id:        $row['id'],
            doneeId:   $row['donee_id'],
            doneeName: $row['donee_name'],
            frId:      $row['fr_id'],
            fraId:     $row['fra_id'],
            fraTitle:  $row['fra_title'],
            category:  $row['category'],
            amount:    (float)$row['amount'],
            status:    $row['status'],
            createdAt: $row['created_at'] ?? '',
        );
    }
}

/**
 * VALUE OBJECT: DoneeDonation
 * BCE Layer : Entity
 * Represents a single donation record for the donee role.
 */
class DoneeDonation
{
    public function __construct(
        public readonly string $id,
        public readonly string $doneeId,
        public readonly string $doneeName,
        public readonly string $frId,
        public readonly string $fraId,
        public readonly string $fraTitle,
        public readonly string $category,
        public readonly float  $amount,
        public readonly string $status,
        public readonly string $createdAt = '',
    ) {}

    public function toArray(): array
    {
        return [
            'id'         => $this->id,
            'donee_id'   => $this->doneeId,
            'donee_name' => $this->doneeName,
            'fr_id'      => $this->frId,
            'fra_id'     => $this->fraId,
            'fra_title'  => $this->fraTitle,
            'category'   => $this->category,
            'amount'     => $this->amount,
            'status'     => $this->status,
            'created_at' => $this->createdAt,
        ];
    }
}
