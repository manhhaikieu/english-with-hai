<?php

namespace frontend\helpers;

use Yii;

final class VocabBattleI18n
{
    public static function clientMessages(): array
    {
        $keys = [
            'The request failed.',
            'Unable to load Socket.IO from {url}.',
            'Avatar of {username}',
            'Online',
            'In a match',
            'Friend offline',
            'Challenge',
            'Choose a level: A1, A2, B1, B2, C1 or C2',
            'Invitation sent',
            '{username} invited you to a {level} challenge. Accept?',
            'Room code: {code} · Send this code to your friend.',
            'YOU',
            'OPPONENT',
            'Rating {rating}',
            'First hint in 5 seconds',
            'No guesses yet.',
            'MEANING TO FIND',
            'Battle example',
            'Translation',
            'Pronunciation in the final 5 seconds',
            'Chrome needs an interaction before playing audio.',
            'Play battle pronunciation',
            '3/3 letters revealed · playing audio',
            '{count}/3 letters revealed',
            'Not correct yet — try another word.',
            'You scored! Answer: {word}',
            'Your opponent scored. Answer: {word}',
            'Time is up. Answer: {word}',
            'Correct',
            'Incorrect',
            'Connecting to the challenge service…',
            'Opponent search cancelled.',
            'Leaving will count as a loss. Are you sure?',
            'Saving the result and leaving the match…',
            'Unable to leave the match. Please try again.',
            'Rematch invitation sent. Waiting for your opponent…',
            'The realtime service is not ready.',
            'Copied',
            'You are already in another match.',
            'Finding a suitable opponent…',
            'Invalid room code.',
            'The room does not exist or has expired.',
            'You already own this room.',
            'The room owner is currently offline.',
            'You can only challenge friends or recent opponents.',
            'This friend is currently offline.',
            'This friend is already in another match.',
            'The challenge invitation has expired.',
            'Unable to accept this challenge invitation.',
            'The match is no longer active.',
            'This question has expired.',
            'Enter a word to guess.',
            'Unable to leave the match.',
            'Unable to save the match result. The system will retry.',
            'Invalid level.',
            'Unable to create a room code. Please try again.',
            'Unable to process the challenge request.',
        ];

        $messages = [];
        foreach ($keys as $key) {
            $messages[$key] = Yii::t('app', $key);
        }
        return $messages;
    }
}
