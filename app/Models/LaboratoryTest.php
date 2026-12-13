<?php

namespace App\Models;

use App\Core\Model;

class LaboratoryTest extends Model
{
    protected string $table = 'laboratory_tests';

    /**
     * Get all active laboratory tests ordered by category and name.
     *
     * @return array
     */
    public function getActiveTests(): array
    {
        $sql = "SELECT * FROM `{$this->table}` 
                WHERE `status` = 'Active' 
                ORDER BY `category` ASC, `name` ASC";

        return $this->query($sql);
    }

    /**
     * Get all distinct test categories.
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
}
