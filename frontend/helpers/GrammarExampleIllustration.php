<?php

namespace frontend\helpers;

final class GrammarExampleIllustration
{
    private const EXACT_EXAMPLES = [
        'i am a student'                                        => 'education.svg',
        'they are ready'                                        => 'ready.svg',
        'she is happy'                                          => 'happy.svg',
        'there are two books'                                   => 'books.svg',
        'i see three boxes'                                     => 'boxes.svg',
        'the children are playing'                              => 'children.svg',
        'i ate an apple'                                        => 'food.svg',
        'she bought a book'                                     => 'books.svg',
        'the sun is bright'                                     => 'sun.svg',
        'this is my bag'                                        => 'bag.svg',
        'she loves her family'                                  => 'family.svg',
        'they finished their work'                              => 'work.svg',
        'he is reading now'                                     => 'reading.svg',
        'they are studying english'                             => 'studying.svg',
        'i am working from home this week'                      => 'work.svg',
        'we visited hue'                                        => 'travel.svg',
        'we visited hue yesterday'                              => 'travel.svg',
        'she watched a film'                                    => 'movie.svg',
        'they played football yesterday'                        => 'football.svg',
        'i went home late'                                      => 'home.svg',
        'she saw a rainbow'                                     => 'rainbow.svg',
        'we had lunch at noon'                                  => 'food.svg',
        'i was reading at eight'                                => 'reading.svg',
        'they were sleeping when i called'                      => 'relax.svg',
        'she was cooking dinner'                                => 'cooking.svg',
        'i will call you later'                                 => 'phone.svg',
        'we are going to travel next week'                      => 'travel.svg',
        'look at the clouds! it is going to rain'               => 'weather.svg',
        'i have lived here for three years'                     => 'home.svg',
        'she has finished her work'                             => 'ready.svg',
        'they have never visited japan'                         => 'japan.svg',
        'she has been studying all morning'                     => 'studying.svg',
        'i have been waiting for an hour'                       => 'relax.svg',
        'they have been working since monday'                   => 'work.svg',
        'they had left before i arrived'                        => 'arrived.svg',
        'she had finished when he called'                       => 'ready.svg',
        'i had never seen snow before that trip'                => 'snow.svg',
        'he had been waiting for an hour'                       => 'relax.svg',
        'they had been driving all night'                       => 'road.svg',
        'i had been studying before dinner'                     => 'studying.svg',
        'i will be working at nine'                             => 'work.svg',
        'they will be flying tomorrow'                          => 'travel.svg',
        'she will be studying this evening'                     => 'studying.svg',
        'she will have finished by friday'                      => 'ready.svg',
        'we will have arrived by noon'                          => 'arrived.svg',
        'they will have completed the course'                   => 'ready.svg',
        'by june, i will have been working here for five years' => 'work.svg',
        'she will have been studying for three hours'           => 'studying.svg',
        'they will have been travelling all day'                => 'travel.svg',
        'do you like tea'                                       => 'food.svg',
        'is she at home'                                        => 'home.svg',
        'can they swim'                                         => 'ability.svg',
        'where do you live'                                     => 'home.svg',
        'why is she late'                                       => 'time.svg',
        'when did they arrive'                                  => 'arrived.svg',
        'there are two chairs'                                  => 'workspace.svg',
        'there is a book on the desk'                           => 'workspace.svg',
        'there is some water in the bottle'                     => 'food.svg',
        'can you help me'                                       => 'ability.svg',
        'she could swim at five'                                => 'ability.svg',
        'could i open the window'                               => 'window.svg',
        'you should rest'                                       => 'relax.svg',
        'i have to leave now'                                   => 'departing.svg',
        'passengers must wear seat belts'                       => 'road.svg',
        'i need some water and a book'                          => 'food.svg',
        'i need some water'                                     => 'food.svg',
        'how many apples are there'                             => 'food.svg',
        'we do not have much time'                              => 'time.svg',
        'mai is taller than lan'                                => 'comparison.svg',
        'this is the most interesting book'                     => 'books.svg',
        'today is hotter than yesterday'                        => 'sun.svg',
        'if it rains, we will stay home'                        => 'weather.svg',
        'i will call you if i arrive early'                     => 'phone.svg',
        'if she studies, she will pass'                         => 'studying.svg',
        'the cake was made by mai'                              => 'food.svg',
        'english is spoken worldwide'                           => 'conversation.svg',
        'the rooms are cleaned every day'                       => 'cleaning.svg',
        'the man who called is my uncle'                        => 'family.svg',
        'this is the book that i bought'                        => 'books.svg',
        'the car which is outside is mine'                      => 'road.svg',
        'i work every day'                                      => 'work.svg',
        'they play football on sundays'                         => 'football.svg',
        'we live in da nang'                                    => 'home.svg',
        'we works in da nang'                                   => 'home.svg',
        'she works in a bank'                                   => 'work.svg',
        'she work in a bank'                                    => 'work.svg',
        'he watches tv at night'                                => 'movie.svg',
        'it rains a lot in july'                                => 'weather.svg',
        'she does not like coffee'                              => 'food.svg',
        'does he work here'                                     => 'work.svg',
        'they do not study on sunday'                           => 'studying.svg',
        'does she likes coffee'                                 => 'food.svg',
        'does she like coffee'                                  => 'food.svg',
        'she usually walks to work'                             => 'work.svg',
        'she walks usually to work'                             => 'work.svg',
        'he is always on time'                                  => 'time.svg',
        'they never eat late'                                   => 'food.svg',
        'do you work on sundays'                                => 'work.svg',
        'no, i don’t. i work from monday to friday'             => 'work.svg',
        'i don’t work on sunday'                                => 'work.svg',
        'do they live here'                                     => 'home.svg',
        'he does not drive to work'                             => 'road.svg',
        'she doesn’t like spicy food'                           => 'food.svg',
        'does your brother play football'                       => 'football.svg',
        'do you work here'                                      => 'work.svg',
        'are you work here'                                     => 'work.svg',

        // Common incorrect forms are shown in the lesson's “Lỗi thường gặp”
        // section. They still need an illustration matching the sentence meaning,
        // rather than falling through to a broad keyword or random fallback.
        'can you to help me'                                    => 'ability.svg',
        'he had waiting for an hour'                            => 'relax.svg',
        'he reading now'                                        => 'reading.svg',
        'i ate a apple'                                         => 'food.svg',
        'i goed home late'                                      => 'home.svg',
        'i have live here for three years'                      => 'home.svg',
        'i is a student'                                        => 'education.svg',
        'i need a water'                                        => 'food.svg',
        'i were reading at eight'                               => 'reading.svg',
        'i will have been working here for five years'          => 'work.svg',
        'i will have working here for five years'               => 'work.svg',
        'i will to call you later'                              => 'phone.svg',
        'i will working at nine'                                => 'work.svg',
        'if it will rain, we stay home'                         => 'weather.svg',
        'mai is more tall than lan'                             => 'comparison.svg',
        'she has studying all morning'                          => 'studying.svg',
        'she will has finished by friday'                       => 'ready.svg',
        'the cake was make by mai'                              => 'food.svg',
        'the man which called is my uncle'                      => 'family.svg',
        'there are two book'                                    => 'books.svg',
        'there is two chairs'                                   => 'workspace.svg',
        'they have left before i arrived'                       => 'arrived.svg',
        'this is mine bag'                                      => 'bag.svg',
        'we visit hue yesterday'                                => 'travel.svg',
        'we work in da nang'                                    => 'work.svg',
        'where you live'                                        => 'home.svg',
        'you do like tea'                                       => 'food.svg',
        'you should to rest'                                    => 'relax.svg',
    ];

    private const SEMANTIC_RULES = [
        'rainbow.svg'   => ['rainbow'],
        'education.svg' => ['student', 'school', 'teacher'],
        'ready.svg'     => ['ready', 'finished', 'completed', 'complete'],
        'happy.svg'     => ['happy', 'joy'],
        'reading.svg'   => ['reading', 'read'],
        'books.svg'     => ['book', 'books'],
        'boxes.svg'     => ['box', 'boxes'],
        'children.svg'  => ['child', 'children', 'playing'],
        'football.svg'  => ['football'],
        'movie.svg'     => ['film', 'movie'],
        'cooking.svg'   => ['cook', 'cooking', 'dinner'],
        'food.svg'      => ['apple', 'apples', 'water', 'lunch', 'coffee', 'tea', 'cake'],
        'bag.svg'       => ['bag'],
        'family.svg'    => ['family', 'uncle', 'man who', 'woman who'],
        'email.svg'     => ['email'],
        'window.svg'    => ['window'],
        'weather.svg'   => ['rain', 'rains', 'raining', 'cloud', 'clouds'],
        'sun.svg'       => ['sun', 'hot', 'hotter'],
        'japan.svg'     => ['japan'],
        'travel.svg'    => ['travel', 'travelling', 'traveling', 'flying', 'hue', 'trip'],
        'arrived.svg'   => ['arrive', 'arrived'],
        'road.svg'      => ['car', 'drive', 'driving', 'road', 'bus', 'passenger', 'passengers'],
        'phone.svg'     => ['call', 'called', 'calling'],
        'relax.svg'     => ['sleep', 'sleeping', 'rest', 'wait', 'waiting'],
        'workspace.svg' => ['chair', 'chairs', 'desk', 'office'],
        'studying.svg'  => ['study', 'studies', 'studying', 'course'],
        'work.svg'      => ['work', 'works', 'working'],
        'home.svg'      => ['home', 'room', 'rooms'],
        'ability.svg'   => ['swim', 'help me'],
        'time.svg'      => ['time', 'late', 'hour', 'morning', 'evening', 'night'],
    ];

    private const FALLBACKS = [
        'conversation.svg',
        'comparison.svg',
        'connection.svg',
        'time.svg',
    ];

    public static function resolve(string $example): string
    {
        $normalized = self::normalize($example);
        if (isset(self::EXACT_EXAMPLES[$normalized])) {
            return self::EXACT_EXAMPLES[$normalized];
        }

        foreach (self::SEMANTIC_RULES as $file => $terms) {
            foreach ($terms as $term) {
                if (self::containsWholeTerm($normalized, $term)) {
                    return $file;
                }
            }
        }

        if (str_contains($normalized, '?')) {
            return 'questions.svg';
        }

        $fallbackIndex = (int)sprintf('%u', crc32($normalized)) % count(self::FALLBACKS);
        return self::FALLBACKS[$fallbackIndex];
    }

    private static function normalize(string $example): string
    {
        $normalized = mb_strtolower(trim(str_replace(['✓', '✗'], '', $example)), 'UTF-8');
        $normalized = preg_replace('/\s+/u', ' ', $normalized);

        return rtrim($normalized, " \t\n\r\0\x0B.?!");
    }

    private static function containsWholeTerm(string $text, string $term): bool
    {
        return preg_match(
                   '/(?<![\p{L}\p{N}])' . preg_quote($term, '/') . '(?![\p{L}\p{N}])/u',
                   $text
               ) === 1;
    }
}
