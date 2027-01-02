<?php

final class SellerRatingService
{
    public function __construct(private PDO $db)
    {
    }

    public function summary(string $sellerId): array
    {
        $stmt = $this->db->prepare("
            SELECT
                COUNT(*) AS review_count,
                COALESCE(ROUND(AVG(rating), 1), 0) AS average_rating,
                SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) AS five_star,
                SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) AS four_star,
                SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) AS three_star,
                SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) AS two_star,
                SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) AS one_star
            FROM seller_reviews
            WHERE seller_id = ?
        ");
        $stmt->execute([$sellerId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'review_count' => (int) ($row['review_count'] ?? 0),
            'average_rating' => (float) ($row['average_rating'] ?? 0),
            'distribution' => [
                5 => (int) ($row['five_star'] ?? 0),
                4 => (int) ($row['four_star'] ?? 0),
                3 => (int) ($row['three_star'] ?? 0),
                2 => (int) ($row['two_star'] ?? 0),
                1 => (int) ($row['one_star'] ?? 0),
            ],
        ];
    }

    public function latest(string $sellerId, int $limit = 10): array
    {
        $limit = max(1, min(50, $limit));
        $stmt = $this->db->prepare("
            SELECT
                r.id, r.rating, r.comment, r.created_at,
                COALESCE(p.full_name, u.email) AS buyer_name,
                p.username AS buyer_username,
                p.avatar_url AS buyer_avatar
            FROM seller_reviews r
            INNER JOIN users u ON u.id = r.buyer_id
            LEFT JOIN profiles p ON p.user_id = u.id
            WHERE r.seller_id = ?
            ORDER BY r.created_at DESC
            LIMIT {$limit}
        ");
        $stmt->execute([$sellerId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function summariesForSellers(array $sellerIds): array
    {
        $ids = array_values(array_unique(array_filter(
            $sellerIds,
            static fn ($id) => is_string($id) && $id !== ''
        )));
        if (!$ids) {
            return [];
        }

        $marks = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("
            SELECT seller_id,
                   COUNT(*) AS review_count,
                   ROUND(AVG(rating), 1) AS average_rating
            FROM seller_reviews
            WHERE seller_id IN ({$marks})
            GROUP BY seller_id
        ");
        $stmt->execute($ids);

        $result = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $result[$row['seller_id']] = [
                'review_count' => (int) $row['review_count'],
                'average_rating' => (float) $row['average_rating'],
            ];
        }
        return $result;
    }
}
