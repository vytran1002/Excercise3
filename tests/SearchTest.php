<?php

use PHPUnit\Framework\TestCase;

class SearchTest extends TestCase
{
    private $search;
    private $dbMock;

    protected function setUp(): void
    {
        
        $this->dbMock = $this->createMock(PDO::class);
        $this->search = new Search($this->dbMock);
    }

    public function testSearchProductsSuccess()
    {
        $query = "laptop";
        $expectedResults = [
            ['id' => 1, 'name' => 'Laptop Pro', 'description' => 'High-end laptop', 'category_id' => 1, 'price' => 999.99],
            ['id' => 2, 'name' => 'Laptop Basic', 'description' => 'Budget laptop', 'category_id' => 1, 'price' => 499.99]
        ];

        
        $stmtMock = $this->createMock(PDOStatement::class);
        $stmtMock->method('fetchAll')->willReturn($expectedResults);
        $this->dbMock->method('prepare')->willReturn($stmtMock);

        $results = $this->search->searchProducts($query);
        $this->assertEquals($expectedResults, $results, "Search should return matching products");
    }

    public function testSearchProductsEmptyQuery()
    {
        $query = "";

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("Search query cannot be empty");
        $this->search->searchProducts($query);
    }

    public function testSearchProductsNoResults()
    {
        $query = "nonexistent";

        $stmtMock = $this->createMock(PDOStatement::class);
        $stmtMock->method('fetchAll')->willReturn([]);
        $this->dbMock->method('prepare')->willReturn($stmtMock);

        $results = $this->search->searchProducts($query);
        $this->assertEmpty($results, "Search should return empty array for no matches");
    }

    public function testSearchByCategorySuccess()
    {
        $categoryId = 1;
        $expectedResults = [
            ['id' => 1, 'name' => 'Laptop Pro', 'description' => 'High-end laptop', 'category_id' => 1, 'price' => 999.99]
        ];

        $stmtMock = $this->createMock(PDOStatement::class);
        $stmtMock->method('fetchAll')->willReturn($expectedResults);
        $this->dbMock->method('prepare')->willReturn($stmtMock);

        $results = $this->search->searchByCategory($categoryId);
        $this->assertEquals($expectedResults, $results, "Category search should return matching products");
    }

    public function testSearchByCategoryInvalidId()
    {
        $categoryId = 0;

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage("Invalid category ID");
        $this->search->searchByCategory($categoryId);
    }

    public function testSearchByCategoryNoResults()
    {
        $categoryId = 999;


        $stmtMock = $this->createMock(PDOStatement::class);
        $stmtMock->method('fetchAll')->willReturn([]);
        $this->dbMock->method('prepare')->willReturn($stmtMock);

        $results = $this->search->searchByCategory($categoryId);
        $this->assertEmpty($results, "Category search should return empty array for no matches");
    }
}


class Search
{
    private $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function searchProducts($query)
    {
        if (empty($query)) {
            throw new InvalidArgumentException("Search query cannot be empty");
        }
        $stmt = $this->db->prepare("SELECT * FROM products WHERE name LIKE ? OR description LIKE ?");
        $stmt->execute(["%$query%", "%$query%"]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function searchByCategory($categoryId)
    {
        if (!is_int($categoryId) || $categoryId <= 0) {
            throw new InvalidArgumentException("Invalid category ID");
        }
        $stmt = $this->db->prepare("SELECT * FROM products WHERE category_id = ?");
        $stmt->execute([$categoryId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>