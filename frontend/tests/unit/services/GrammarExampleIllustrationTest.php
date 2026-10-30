<?php

namespace frontend\tests\unit\services;

use frontend\helpers\GrammarExampleIllustration;
use PHPUnit\Framework\TestCase;
use ReflectionClass;

class GrammarExampleIllustrationTest extends TestCase
{
    /** @dataProvider semanticExampleProvider */
    public function testSelectsIllustrationBySentenceMeaning(string $example, string $expected): void
    {
        $file = GrammarExampleIllustration::resolve($example);

        $this->assertSame($expected, $file);
        $this->assertFileExists(dirname(__DIR__, 4) . '/frontend/web/images/grammar-examples/' . $file);
    }

    public function semanticExampleProvider(): array
    {
        return [
            'rainbow is not rain' => ['She saw a rainbow.', 'rainbow.svg'],
            'actual rain uses weather' => ['If it rains, we will stay home.', 'weather.svg'],
            'Sunday is not sun' => ['Do you work on Sundays?', 'work.svg'],
            'many is not man' => ['How many apples are there?', 'food.svg'],
            'student' => ['I am a student.', 'education.svg'],
            'ready' => ['They are ready.', 'ready.svg'],
            'happy' => ['She is happy.', 'happy.svg'],
        ];
    }

    public function testEveryCuratedExampleUsesAnExistingAsset(): void
    {
        $examples = (new ReflectionClass(GrammarExampleIllustration::class))->getConstant('EXACT_EXAMPLES');

        $this->assertGreaterThanOrEqual(100, count($examples));
        foreach (array_unique($examples) as $file) {
            $this->assertFileExists(dirname(__DIR__, 4) . '/frontend/web/images/grammar-examples/' . $file);
        }
    }
}
