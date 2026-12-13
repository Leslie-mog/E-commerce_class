<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Initial filter query using a whitelist for ORDER BY and escaped LIKE text so search is literal.
 *
 * Independently developed:
 * - Sort options a customer actually sees: recommended, price, and name.
 * - Categories counted for the filter pills and the admin catalog.
 */
require_once __DIR__ . '/../core/db_class.php';

/** Services (products) and their categories. All queries use prepared statements. */
class ProductClass extends Database {
    /** Whitelisted sort options: key => SQL ORDER BY clause. */
    public const SORTS = [
        'recommended' => 'p.product_id',
        'price_asc'   => 'p.product_price ASC, p.product_title',
        'price_desc'  => 'p.product_price DESC, p.product_title',
        'name'        => 'p.product_title ASC',
    ];

    public function __construct() {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        parent::__construct();
    }

    public function all(): array { return $this->filter('', null, 'recommended'); }

    /**
     * Search + category filter + sort in one query.
     * $term is matched literally (LIKE wildcards escaped); $categoryId null means all categories.
     */
    public function filter(string $term, ?int $categoryId, string $sort): array {
        $order = self::SORTS[$sort] ?? self::SORTS['recommended'];
        $sql = 'SELECT p.*, c.cat_name, b.brand_name FROM sk_products p
                JOIN sk_categories c ON c.cat_id=p.product_cat
                JOIN sk_brands b ON b.brand_id=p.product_brand WHERE 1=1';
        $types = ''; $params = [];
        if ($term !== '') {
            $like = like_pattern($term);
            $sql .= ' AND (p.product_title LIKE ? OR p.product_desc LIKE ? OR p.product_keywords LIKE ? OR c.cat_name LIKE ?)';
            $types .= 'ssss'; array_push($params, $like, $like, $like, $like);
        }
        if ($categoryId !== null) { $sql .= ' AND p.product_cat=?'; $types .= 'i'; $params[] = $categoryId; }
        $stmt = $this->db->prepare($sql . ' ORDER BY ' . $order);
        if ($params) $stmt->bind_param($types, ...$params);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function find(int $id): ?array {
        $stmt = $this->db->prepare('SELECT p.*, c.cat_name, b.brand_name FROM sk_products p JOIN sk_categories c ON c.cat_id=p.product_cat JOIN sk_brands b ON b.brand_id=p.product_brand WHERE p.product_id=?');
        $stmt->bind_param('i', $id); $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: null;
    }

    /** Categories with how many services each holds (used for filter pills and admin). */
    public function categories(): array {
        return $this->db->query('SELECT c.cat_id, c.cat_name, COUNT(p.product_id) AS service_count
            FROM sk_categories c LEFT JOIN sk_products p ON p.product_cat=c.cat_id
            GROUP BY c.cat_id, c.cat_name ORDER BY c.cat_name')->fetch_all(MYSQLI_ASSOC);
    }
}
