<?php

namespace frontend\tests\unit\services;

use frontend\services\ListeningPracticeService;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class ListeningPracticeServiceTest extends TestCase
{
    public function testDictationIgnoresCapitalizationAndPunctuation()
    {
        $result = $this->evaluateDictation(
            'Hi, I am Anna. I live in London.',
            'hi i am anna i live in london'
        );

        $this->assertSame(100, $result['wordAccuracy']);
        $this->assertSame([], $result['missedWords']);
        $this->assertSame([], $result['extraWords']);
    }

    public function testDictationReportsMissingWords()
    {
        $result = $this->evaluateDictation(
            'I live in London.',
            'I live London.'
        );

        $this->assertSame(75, $result['wordAccuracy']);
        $this->assertSame(['in'], $result['missedWords']);
        $this->assertSame([], $result['extraWords']);
    }

    /**
     * @param string $transcript
     * @param string $dictation
     * @return array
     */
    private function evaluateDictation($transcript, $dictation)
    {
        $method = new ReflectionMethod(ListeningPracticeService::class, 'evaluateDictation');
        $method->setAccessible(true);

        return $method->invoke(new ListeningPracticeService(), $transcript, $dictation);
    }
}
