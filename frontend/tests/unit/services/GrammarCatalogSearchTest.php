<?php

namespace frontend\tests\unit\services;

use frontend\services\GrammarLearningService;
use PHPUnit\Framework\TestCase;

class GrammarCatalogSearchTest extends TestCase
{
    /** @dataProvider normalizationProvider */
    public function testSearchNormalization(string $input, string $expected): void
    {
        $this->assertSame($expected, GrammarLearningService::normalizeSearchText($input));
    }

    public function normalizationProvider(): array
    {
        return [
            ['HIỆN TẠI', 'hien tai'],
            ['Động từ', 'dong tu'],
            ['  Present   Continuous  ', 'present continuous'],
        ];
    }
}
