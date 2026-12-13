<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 *
 * AI-assisted sections:
 * - Draft of the self-creating media table and the prepared queries for add, delete, and reorder.
 *
 * Independently developed:
 * - Placements for each part of the site: homepage hero, services, how it works, why, FAQ, sign-in, basket, and my orders.
 * - Rule that only the homepage hero accepts a video, with a safe fallback when a file is missing.
 */
require_once __DIR__ . '/../core/db_class.php';

/**
 * Site images and the homepage video, managed from Admin → Site images.
 * Each row has a "placement" saying which page or section it decorates.
 * Files live in images/hero/; rows live in sk_site_media.
 */
class SiteMediaClass extends Database {
    public const DIR = __DIR__ . '/../images/hero';

    /** placement key => [admin label, where it appears]. Only "home" accepts a video. */
    public const PLACEMENTS = [
        'home'     => ['Homepage hero', 'Centre arch and spinning cards at the top of the homepage. Several images crossfade; a video plays instead if uploaded.'],
        'services' => ['Services banner', 'Beside “Clean clothes. Clear prices.” at the top of the Services page.'],
        'how'      => ['How it works', 'Wide banner in the homepage “Three steps to fresh” section.'],
        'why'      => ['Why Silver Kleen', 'Photo in the dark “Local care. Better standards.” section on the homepage.'],
        'faq'      => ['FAQ', 'Photo beside the homepage questions.'],
        'auth'     => ['Sign in & register', 'Photo beside the sign-in and create-account forms.'],
        'cart'     => ['Basket & checkout', 'Banner at the top of the basket, checkout and payment pages.'],
        'account'  => ['My orders', 'Banner at the top of the customer’s order page.'],
    ];

    public function __construct() {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        parent::__construct();
        // Self-installing (and self-upgrading) so the live server needs no manual SQL import.
        $this->db->query("CREATE TABLE IF NOT EXISTS sk_site_media (
            media_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            placement VARCHAR(30) NOT NULL DEFAULT 'home',
            media_type VARCHAR(10) NOT NULL,
            file_name VARCHAR(255) NOT NULL,
            poster_name VARCHAR(255) NULL,
            alt_text VARCHAR(150) NOT NULL DEFAULT '',
            sort_order INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB");
        if (!$this->db->query("SHOW COLUMNS FROM sk_site_media LIKE 'placement'")->fetch_row()) {
            $this->db->query("ALTER TABLE sk_site_media ADD placement VARCHAR(30) NOT NULL DEFAULT 'home' AFTER media_id");
        }
    }

    public static function validPlacement(string $placement): bool {
        return isset(self::PLACEMENTS[$placement]);
    }

    /** Images for one placement, in display order. */
    public function images(string $placement = 'home'): array {
        $stmt = $this->db->prepare("SELECT * FROM sk_site_media WHERE media_type='image' AND placement=? ORDER BY sort_order, media_id");
        $stmt->bind_param('s', $placement); $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /** Number of images per placement (for the admin tabs). */
    public function counts(): array {
        $counts = array_fill_keys(array_keys(self::PLACEMENTS), 0);
        foreach ($this->db->query('SELECT placement, COUNT(*) n FROM sk_site_media GROUP BY placement') as $row) {
            if (isset($counts[$row['placement']])) $counts[$row['placement']] = (int)$row['n'];
        }
        return $counts;
    }

    public function video(): ?array {
        return $this->db->query("SELECT * FROM sk_site_media WHERE media_type='video' ORDER BY media_id DESC LIMIT 1")->fetch_assoc() ?: null;
    }

    public function find(int $id): ?array {
        $stmt = $this->db->prepare('SELECT * FROM sk_site_media WHERE media_id=?');
        $stmt->bind_param('i', $id); $stmt->execute();
        return $stmt->get_result()->fetch_assoc() ?: null;
    }

    public function add(string $type, string $file, ?string $poster, string $alt, string $placement = 'home'): int {
        $next = (int)$this->db->query('SELECT COALESCE(MAX(sort_order),0)+1 FROM sk_site_media')->fetch_row()[0];
        $stmt = $this->db->prepare('INSERT INTO sk_site_media (placement, media_type, file_name, poster_name, alt_text, sort_order) VALUES (?,?,?,?,?,?)');
        $stmt->bind_param('sssssi', $placement, $type, $file, $poster, $alt, $next); $stmt->execute();
        return (int)$stmt->insert_id;
    }

    /** Deletes the row and its files from disk. */
    public function delete(int $id): bool {
        $row = $this->find($id);
        if (!$row) return false;
        $stmt = $this->db->prepare('DELETE FROM sk_site_media WHERE media_id=?');
        $stmt->bind_param('i', $id); $stmt->execute();
        foreach ([$row['file_name'], $row['poster_name']] as $file) {
            if ($file) @unlink(self::DIR . '/' . basename($file));
        }
        return true;
    }

    /** Swaps an image with its neighbour in the same placement; $direction is -1 (earlier) or 1 (later). */
    public function move(int $id, int $direction): void {
        $row = $this->find($id);
        if (!$row) return;
        $images = $this->images($row['placement']);
        $index = array_search($id, array_map('intval', array_column($images, 'media_id')), true);
        if ($index === false) return;
        $swap = $index + ($direction < 0 ? -1 : 1);
        if (!isset($images[$swap])) return;
        [$images[$index], $images[$swap]] = [$images[$swap], $images[$index]];
        $stmt = $this->db->prepare('UPDATE sk_site_media SET sort_order=? WHERE media_id=?');
        foreach ($images as $position => $image) {
            $order = $position + 1; $mediaId = (int)$image['media_id'];
            $stmt->bind_param('ii', $order, $mediaId); $stmt->execute();
        }
    }
}

/** Public image list for a placement: [['url'=>…, 'alt'=>…], …]. Never throws. */
function site_images(string $placement): array {
    static $cache = [];
    if (isset($cache[$placement])) return $cache[$placement];
    $images = [];
    try {
        foreach ((new SiteMediaClass())->images($placement) as $image) {
            if (is_file(SiteMediaClass::DIR . '/' . basename($image['file_name']))) {
                $images[] = ['url' => base_url('images/hero/' . basename($image['file_name'])), 'alt' => $image['alt_text']];
            }
        }
    } catch (Throwable $e) {
        error_log('Silver Kleen site images: ' . $e->getMessage());
    }
    return $cache[$placement] = $images;
}

/** Homepage hero media. Never throws: falls back to the built-in artwork. */
function landing_media(): array {
    $result = ['images' => site_images('home'), 'video' => null];
    try {
        $video = (new SiteMediaClass())->video();
        if ($video && is_file(SiteMediaClass::DIR . '/' . basename($video['file_name']))) {
            $result['video'] = [
                'url' => base_url('images/hero/' . basename($video['file_name'])),
                'poster' => $video['poster_name'] ? base_url('images/hero/' . basename($video['poster_name'])) : null,
                'type' => str_ends_with($video['file_name'], '.webm') ? 'video/webm' : 'video/mp4',
            ];
        }
    } catch (Throwable $e) {
        error_log('Silver Kleen landing media: ' . $e->getMessage());
    }
    return $result;
}
