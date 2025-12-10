<?php

return [
    'openrouter' => [
        'api_key' => env('OPENROUTER_API_KEY'),
        'model' => env('OPENROUTER_MODEL', 'arcee-ai/trinity-mini:free'),
        'base_url' => env('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1'),
        'app_url' => env('NEXT_PUBLIC_APP_URL', env('APP_URL', 'http://localhost')),
    ],
    'huggingface' => [
        'api_key' => env('HUGGING_FACE_ACCESS_TOKEN'),
        'model' => env('HUGGING_FACE_MODEL', 'allenai/Olmo-3-7B-Instruct:publicai'),
        'base_url' => env('HUGGING_FACE_BASE_URL', 'https://router.huggingface.co/v1'),
    ],
    'fallback' => [
        'template_messages' => [
            'funny' => [
                'When :prompt hits different',
                'POV: :prompt',
                'Nobody:\nAbsolutely nobody:\n:prompt:',
                ':prompt be like',
            ],
            'sarcastic' => [
                'Oh great, :prompt. Just what I needed.',
                ':prompt? Shocking. Absolutely shocking.',
                'Wow, :prompt. Never saw that coming.',
            ],
            'wholesome' => [
                ':prompt and that\'s beautiful',
                'Appreciate :prompt today',
                ':prompt makes everything better',
            ],
            'dark' => [
                ':prompt: A tragedy in 3 acts',
                'The :prompt incident',
                ':prompt (gone wrong)',
            ],
            'random' => [
                ':prompt',
                "It's :prompt time",
                ':prompt moment',
            ],
        ],
    ],
];
