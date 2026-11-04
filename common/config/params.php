<?php

return [
    'bsVersion' => '5.x',
    'adminEmail' => 'admin@example.com',
    'supportEmail' => 'support@example.com',
    'senderEmail' => 'noreply@example.com',
    'senderName' => 'Example.com mailer',
    'user.passwordResetTokenExpire' => 3600,
    'user.passwordMinLength' => 8,
    'languageTool' => [
        'enabled' => getenv('LANGUAGETOOL_ENABLED') === false
            ? true
            : filter_var(getenv('LANGUAGETOOL_ENABLED'), FILTER_VALIDATE_BOOLEAN),
        'endpoint' => getenv('LANGUAGETOOL_ENDPOINT') ?: 'http://127.0.0.1:8081/v2/check',
        'timeout' => max(1, (int)(getenv('LANGUAGETOOL_TIMEOUT') ?: 2)),
    ],
    'aiWriting' => [
        'enabled' => filter_var(getenv('AI_WRITING_ENABLED') ?: false, FILTER_VALIDATE_BOOLEAN),
        'endpoint' => getenv('AI_WRITING_ENDPOINT')
            ?: 'http://127.0.0.1:8091/api/v1/writing/evaluate',
        'internalApiKey' => getenv('AI_WRITING_INTERNAL_API_KEY') ?: '',
        'timeout' => max(1, (int)(getenv('AI_WRITING_TIMEOUT') ?: 15)),
    ],
    'aiApi' => [
        'enabled' => getenv('AI_API_ENABLED') === false
            ? null
            : filter_var(getenv('AI_API_ENABLED'), FILTER_VALIDATE_BOOLEAN),
        'baseUrl' => getenv('AI_API_BASE_URL') ?: 'http://127.0.0.1:8091',
        'internalApiKey' => getenv('AI_API_INTERNAL_KEY') ?: null,
        'timeout' => max(1, (int)(getenv('AI_API_TIMEOUT') ?: 30)),
        'maxAttempts' => max(1, min(3, (int)(getenv('AI_API_MAX_ATTEMPTS') ?: 2))),
    ],
    'listeningAudio' => [
        'storagePath' => getenv('LISTENING_AUDIO_STORAGE_PATH')
            ?: '@storage/private/listening-audio',
        'legacyStoragePath' => '@frontend/runtime/listening-audio',
        'model' => getenv('AI_GEMINI_TTS_MODEL') ?: 'gemini-3.8-flash-lite-tts',
        'voice' => getenv('AI_GEMINI_TTS_VOICE') ?: 'Kore',
        'language' => getenv('LISTENING_AUDIO_LANGUAGE') ?: 'en-US',
        'maxFileSize' => max(
            1024,
            (int)(getenv('LISTENING_AUDIO_MAX_FILE_SIZE') ?: 20 * 1024 * 1024)
        ),
    ],
    'speakingAudio' => [
        'storagePath' => getenv('SPEAKING_AUDIO_STORAGE_PATH')
            ?: '@storage/private/speaking-audio',
        'maxFileSize' => \common\models\SkillActivity::SPEAKING_AUDIO_MAX_FILE_SIZE,
    ],
    'courseImages' => [
        // Mount this directory as persistent storage in production.
        'storagePath' => getenv('COURSE_IMAGE_STORAGE_PATH') ?: '@storage/course-images',
        // Optional frontend origin, e.g. https://learn.example.com. Empty uses the current application.
        'publicBaseUrl' => rtrim((string)(getenv('COURSE_IMAGE_PUBLIC_BASE_URL') ?: ''), '/'),
    ],
    'brandLogo' => [
        // Mount this directory as persistent storage in production.
        'storagePath' => getenv('BRAND_LOGO_STORAGE_PATH') ?: '@storage/branding',
    ],
    'founder' => [
        'name' => trim((string)(getenv('FOUNDER_NAME') ?: '')),
        'photoPath' => trim((string)(getenv('FOUNDER_PHOTO_PATH') ?: '@storage/founder/portrait.jpg')),
        'photoUrl' => trim((string)(getenv('FOUNDER_PHOTO_URL') ?: '')),
        'instagramUrl' => trim((string)(getenv('FOUNDER_INSTAGRAM_URL') ?: '')),
        'facebookUrl' => trim((string)(getenv('FOUNDER_FACEBOOK_URL') ?: '')),
        'email' => trim((string)(getenv('FOUNDER_EMAIL') ?: '')),
        'phone' => trim((string)(getenv('FOUNDER_PHONE') ?: '')),
    ],
    'vocabularySuggestions' => [
        'datamuseEndpoint' => getenv('VOCABULARY_DATAMUSE_ENDPOINT') ?: 'https://api.datamuse.com/words',
        'dictionaryEndpoint' => getenv('VOCABULARY_DICTIONARY_ENDPOINT') ?: 'https://api.dictionaryapi.dev/api/v2/entries/en/',
        'timeout' => max(2, min(15, (int)(getenv('VOCABULARY_SOURCE_TIMEOUT') ?: 6))),
    ],
    'vocabBattle' => [
        'enabled' => getenv('VOCAB_BATTLE_ENABLED') === false
            ? true
            : filter_var(getenv('VOCAB_BATTLE_ENABLED'), FILTER_VALIDATE_BOOLEAN),
        'realtimeUrl' => trim((string)(getenv('VOCAB_BATTLE_REALTIME_URL') ?: '')),
        'internalSecret' => trim((string)(getenv('VOCAB_BATTLE_INTERNAL_SECRET') ?: '')),
        // Comma-separated courses explicitly approved as Battle question sources.
        'courseIds' => array_values(array_filter(array_map('intval', explode(',',
            getenv('VOCAB_BATTLE_COURSE_IDS') ?: '1,6'
        )))),
    ],
];
