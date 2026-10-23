<?php

namespace common\components;

interface GrammarCheckerInterface
{
    /**
     * @param string $answer
     * @param string $reference
     * @return array
     */
    public function analyze(string $answer, string $reference): array;
}
