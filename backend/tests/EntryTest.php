<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

/**
 * Unit tests for the Entry model, run against a fresh in-memory SQLite
 * database loaded from the production schema (init.sql).
 */
final class EntryTest extends TestCase
{
    private PDO $db;
    private Entry $entry;

    protected function setUp(): void
    {
        $this->db = new PDO('sqlite::memory:');
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        $schema = file_get_contents(__DIR__ . '/../database/init.sql');
        $this->assertNotFalse($schema, 'init.sql must be readable');
        $this->db->exec($schema);

        $this->entry = new Entry($this->db);
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'date' => '2026-06-30',
            'type' => 'development',
            'description' => 'Wrote tests',
            'tags' => 'php,testing',
        ], $overrides);
    }

    public function testCreateValidEntryReturnsId(): void
    {
        $id = $this->entry->create($this->validData());
        $this->assertIsInt($id);
        $this->assertGreaterThan(0, $id);
    }

    public function testCreateRejectsMissingRequiredFields(): void
    {
        $this->assertFalse($this->entry->create(['date' => '2026-06-30']));
    }

    public function testCreateRejectsInvalidType(): void
    {
        $this->assertFalse($this->entry->create($this->validData(['type' => 'bogus'])));
    }

    public function testCreateRejectsInvalidDate(): void
    {
        $this->assertFalse($this->entry->create($this->validData(['date' => '30/06/2026'])));
        $this->assertFalse($this->entry->create($this->validData(['date' => 'not-a-date'])));
    }

    public function testCreateRejectsTooLongDescription(): void
    {
        $this->assertFalse($this->entry->create($this->validData([
            'description' => str_repeat('a', 5001),
        ])));
    }

    public function testUpdateNonExistentEntryReturnsFalse(): void
    {
        $this->assertFalse($this->entry->update(99999, ['description' => 'ghost']));
    }

    public function testUpdateExistingEntry(): void
    {
        $id = $this->entry->create($this->validData());
        $this->assertTrue($this->entry->update($id, ['description' => 'Updated']));

        $row = $this->entry->getById($id);
        $this->assertSame('Updated', $row['description']);
    }

    public function testSearchWithFtsSpecialCharsDoesNotThrow(): void
    {
        $this->entry->create($this->validData(['description' => 'fixing the AND operator']));

        foreach (['AND', 'foo"', 'a OR b', '*', '()'] as $needle) {
            $results = $this->entry->getAll(['search' => $needle]);
            $this->assertIsArray($results);
        }
    }

    public function testDeleteRemovesEntry(): void
    {
        $id = $this->entry->create($this->validData());
        $this->assertTrue($this->entry->delete($id));
        $this->assertFalse($this->entry->getById($id));
    }

    public function testStatisticsCountsByType(): void
    {
        $this->entry->create($this->validData(['type' => 'development']));
        $this->entry->create($this->validData(['type' => 'development']));
        $this->entry->create($this->validData(['type' => 'satisfaction']));

        $stats = $this->entry->getStatistics();
        $this->assertSame(2, $stats['development']);
        $this->assertSame(1, $stats['satisfaction']);
        $this->assertSame(0, $stats['interest']);
    }

    public function testGetCountMatchesGetAllRegardlessOfLimit(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->entry->create($this->validData(['type' => 'development']));
        }
        $this->entry->create($this->validData(['type' => 'satisfaction']));

        $this->assertSame(6, $this->entry->getCount());
        $this->assertCount(2, $this->entry->getAll([], 2, 0));
        $this->assertSame(5, $this->entry->getCount(['type' => 'development']));
    }

    public function testGetCountRespectsSameFiltersAsGetAll(): void
    {
        $this->entry->create($this->validData(['date' => '2026-01-01']));
        $this->entry->create($this->validData(['date' => '2026-06-30']));

        $this->assertSame(1, $this->entry->getCount(['dateFrom' => '2026-06-01']));
    }

    public function testGetTagCountsSortedByUsageDescending(): void
    {
        $this->entry->create($this->validData(['tags' => 'PHP, EXP-S-SECU']));
        $this->entry->create($this->validData(['tags' => 'PHP, EXP-F-SEC-DEV']));
        $this->entry->create($this->validData(['tags' => 'PHP']));

        $counts = $this->entry->getTagCounts();
        $this->assertSame('PHP', $counts[0]['tag']);
        $this->assertSame(3, $counts[0]['count']);
    }

    public function testTagExactDoesNotMatchLongerTagWithSamePrefix(): void
    {
        $this->entry->create($this->validData(['tags' => 'RDV, EXP-F-REUNION-BESOINS']));
        $this->entry->create($this->validData(['tags' => 'RDV, EXP-F-REUNION']));

        $this->assertCount(1, $this->entry->getAll(['tagExact' => 'EXP-F-REUNION']));
        $this->assertSame(1, $this->entry->getCount(['tagExact' => 'EXP-F-REUNION']));
        $this->assertCount(1, $this->entry->getAll(['tagExact' => 'EXP-F-REUNION-BESOINS']));
    }

    public function testTagExactIgnoresSpacingAroundCommas(): void
    {
        $this->entry->create($this->validData(['tags' => 'SNYX, PHP,SECURITE']));

        $this->assertCount(1, $this->entry->getAll(['tagExact' => 'SECURITE']));
        $this->assertCount(1, $this->entry->getAll(['tagExact' => 'PHP']));
    }
}
