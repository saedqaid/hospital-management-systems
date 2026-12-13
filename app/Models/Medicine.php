<?php

namespace App\Models;

use App\Core\Model;

class Medicine extends Model
{
    protected string $table = 'medicines';

    /**
     * Get all medicines with optional search and filter criteria.
     *
     * @param string|null $search Search keyword for generic_name, brand_name, or manufacturer
     * @param string|null $category Filter by category
     * @param string|null $status Filter by status
     * @param bool $lowStockOnly Filter only items with stock <= reorder_level
     * @return array
     */
    public function getMedicines(?string $search = null, ?string $category = null, ?string $status = null, bool $lowStockOnly = false): array
    {
        $sql = "SELECT * FROM `{$this->table}` WHERE 1=1";
        $params = [];

        if (!empty($search)) {
            $sql .= " AND (`generic_name` LIKE ? OR `brand_name` LIKE ? OR `manufacturer` LIKE ?)";
            $searchTerm = "%{$search}%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }

        if (!empty($category)) {
            $sql .= " AND `category` = ?";
            $params[] = $category;
        }

        if (!empty($status)) {
            $sql .= " AND `status` = ?";
            $params[] = $status;
        }

        if ($lowStockOnly) {
            $sql .= " AND `stock_quantity` <= `reorder_level` AND `status` != 'Discontinued'";
        }

        $sql .= " ORDER BY `generic_name` ASC";

        return $this->query($sql, $params);
    }

    /**
     * Get medicines whose stock quantity is at or below reorder level.
     *
     * @return array
     */
    public function getLowStock(): array
    {
        $sql = "SELECT * FROM `{$this->table}` 
                WHERE `stock_quantity` <= `reorder_level` 
                  AND `status` != 'Discontinued' 
                ORDER BY `stock_quantity` ASC, `generic_name` ASC";

        return $this->query($sql);
    }

    /**
     * Count medicines with low stock.
     *
     * @return int
     */
    public function countLowStock(): int
    {
        $sql = "SELECT COUNT(*) as total FROM `{$this->table}` 
                WHERE `stock_quantity` <= `reorder_level` 
                  AND `status` != 'Discontinued'";

        $result = $this->queryOne($sql);
        return (int)($result['total'] ?? 0);
    }

    /**
     * Get all unique categories for filtering.
     *
     * @return array
     */
    public function getCategories(): array
    {
        $sql = "SELECT DISTINCT `category` FROM `{$this->table}` 
                WHERE `category` IS NOT NULL AND `category` != '' 
                ORDER BY `category` ASC";

        $rows = $this->query($sql);
        return array_column($rows, 'category');
    }

    /**
     * Deduct stock quantity safely.
     *
     * @param int $id Medicine ID
     * @param int $quantity Quantity to deduct
     * @return bool
     */
    public function deductStock(int $id, int $quantity): bool
    {
        $sql = "UPDATE `{$this->table}` 
                SET `stock_quantity` = GREATEST(0, `stock_quantity` - ?),
                    `status` = CASE 
                        WHEN (`stock_quantity` - ?) <= 0 THEN 'Out of Stock' 
                        ELSE `status` 
                    END
                WHERE `id` = ?";

        return $this->db->execute($sql, [$quantity, $quantity, $id]);
    }
}
