<?php

namespace frontend\tests\unit\services;

use frontend\services\ListeningAudioService;
use PHPUnit\Framework\TestCase;
use ReflectionMethod;

class ListeningAudioServiceTest extends TestCase
{
    public function testContentHashReusesIdenticalAudioConfiguration()
    {
        $first = $this->createContentHash(
            'Hello, welcome to EnglishWithHai.',
            'Kore',
            0.75,
            'gemini-3.8-flash-lite-tts'
        );
        $second = $this->createContentHash(
            'Hello, welcome to EnglishWithHai.',
            'Kore',
            0.75,
            'gemini-3.8-flash-lite-tts'
        );

        $this->assertSame($first, $second);
        $this->assertSame(64, strlen($first));
    }

    public function testContentHashChangesWithSpeechRateVoiceOrModel()
    {
        $base = $this->createContentHash('Hello.', 'Kore', 1.0, 'tts-model');

        $this->assertNotSame($base, $this->createContentHash('Hello.', 'Kore', 0.75, 'tts-model'));
        $this->assertNotSame($base, $this->createContentHash('Hello.', 'Aoede', 1.0, 'tts-model'));
        $this->assertNotSame($base, $this->createContentHash('Hello.', 'Kore', 1.0, 'other-model'));
        $this->assertNotSame($base, $this->createContentHash('Hello again.', 'Kore', 1.0, 'tts-model'));
    }

    /**
     * @param string $transcript
     * @param string $voice
     * @param float $speechRate
     * @param string $model
     * @return string
     */
    private function createContentHash($transcript, $voice, $speechRate, $model)
    {
        $method = new ReflectionMethod(ListeningAudioService::class, 'createContentHash');
        $method->setAccessible(true);

        return $method->invoke(
            new ListeningAudioService(),
            $transcript,
            $voice,
            $speechRate,
            $model
        );
    }
}
