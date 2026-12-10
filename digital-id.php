<?php
$initiative = [
    'slug' => 'digital-id',
    'slug' => 'digital-id',
    'title' => 'Digital ID',
    'hero_image' => 'national fayda.jpg',
    'hero_image_alt' => 'A staff member using Fayda identity enrollment equipment',
    'hero_description' => 'Fayda is Ethiopia’s national digital identity program. It supports identity verification for services that accept Fayda, with enrollment and use guided by the responsible authorities.',
    'images' => [
        ['file' => 'national id1.png', 'alt' => 'Fayda digital identity application interface'],
        ['file' => 'national id2.png', 'alt' => 'Fayda identity credential image'],
        ['file' => 'national id4.png', 'alt' => 'Fayda identity document and verification information'],
        ['file' => 'national fayda.jpg', 'alt' => 'A staff member using Fayda identity enrollment equipment'],
        ['file' => 'nationalid11.png', 'alt' => 'Fayda identity enrollment equipment'],
    ],
    'description' => [
        'Fayda is Ethiopia’s national digital identity program. It provides a way for a person to establish and verify their identity when accessing services that accept Fayda, helping service providers confirm identity through authorized processes.',
        'Registration, identity verification, and use of personal information are managed by the responsible Fayda authorities and authorized service providers. Check the official portal for current eligibility, enrollment locations, required documents, and support options.',
    ],
    'how_to' => [
        'To get started, visit the official Fayda National ID portal and follow its current enrollment guidance. If the authority directs you to complete registration in person, use only a designated enrollment location and bring the documents specified by the official instructions.',
        'After enrollment, use your Fayda credentials or identifier only where a service requests Fayda verification and follow that provider’s official verification steps. Protect your personal information, and do not share identity details with unofficial agents or websites.',
    ],
    'official_url' => 'https://id.gov.et/',
    'official_label' => 'Fayda National ID',
];
require __DIR__ . '/includes/initiative-page.php';
