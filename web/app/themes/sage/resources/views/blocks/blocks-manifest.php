<?php

// Generato da resources/scripts/blocks-manifest.js a partire dai block.json:
// non modificarlo, esegui `npm run blocks:manifest` (Vite lo fa in build e in dev).

return [
    'cards' => [
        '$schema' => 'https://schemas.wp.org/trunk/block.json',
        'apiVersion' => 3,
        'name' => 'acf/cards',
        'title' => 'Card',
        'description' => 'Griglia di card con immagine, testo e link',
        'category' => 'static-content',
        'textdomain' => 'sage',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256" fill="currentColor"><path d="M200,88V200a16,16,0,0,1-16,16H40a16,16,0,0,1-16-16V88A16,16,0,0,1,40,72H184A16,16,0,0,1,200,88Zm16-48H64a8,8,0,0,0,0,16H216V176a8,8,0,0,0,16,0V56A16,16,0,0,0,216,40Z"/></svg>',
        'keywords' => [
            'card',
            'griglia',
            'elenco',
        ],
        'supports' => [
            'anchor' => true,
            'align' => false,
        ],
        'acf' => [
            'blockVersion' => 3,
            'renderCallback' => 'App\\Blocks\\BlockRenderer::render',
        ],
    ],
    'carousel' => [
        '$schema' => 'https://schemas.wp.org/trunk/block.json',
        'apiVersion' => 3,
        'name' => 'acf/carousel',
        'title' => 'Carosello',
        'description' => 'Carosello di slide con immagine, titolo, testo e link',
        'category' => 'carousels',
        'textdomain' => 'sage',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256" fill="currentColor"><path d="M208,64V192a16,16,0,0,1-16,16H64a16,16,0,0,1-16-16V64A16,16,0,0,1,64,48H192A16,16,0,0,1,208,64Zm24-16a8,8,0,0,0-8,8V200a8,8,0,0,0,16,0V56A8,8,0,0,0,232,48ZM24,48a8,8,0,0,0-8,8V200a8,8,0,0,0,16,0V56A8,8,0,0,0,24,48Z"/></svg>',
        'keywords' => [
            'carosello',
            'slider',
            'slide',
        ],
        'supports' => [
            'anchor' => true,
            'align' => false,
        ],
        'acf' => [
            'blockVersion' => 3,
            'renderCallback' => 'App\\Blocks\\BlockRenderer::render',
        ],
    ],
    'cta' => [
        '$schema' => 'https://schemas.wp.org/trunk/block.json',
        'apiVersion' => 3,
        'name' => 'acf/cta',
        'title' => 'Call to action',
        'description' => 'Invito all\'azione con titolo, testo e pulsante',
        'category' => 'commons',
        'textdomain' => 'sage',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256" fill="currentColor"><path d="M200,72H160.2c-2.91-.17-53.62-3.74-101.91-44.24A16,16,0,0,0,32,40V200a16,16,0,0,0,26.29,12.25c37.77-31.68,77-40.76,93.71-43.3v31.72A16,16,0,0,0,159.12,214l11,7.33A16,16,0,0,0,194.5,212l11.77-44.36A48,48,0,0,0,200,72ZM179,207.89l0,.11-11-7.33V168h21.6ZM200,152H168V88h32a32,32,0,1,1,0,64Z"/></svg>',
        'keywords' => [
            'cta',
            'invito',
            'pulsante',
        ],
        'supports' => [
            'anchor' => true,
            'align' => false,
        ],
        'acf' => [
            'blockVersion' => 3,
            'renderCallback' => 'App\\Blocks\\BlockRenderer::render',
        ],
    ],
    'divider' => [
        '$schema' => 'https://schemas.wp.org/trunk/block.json',
        'apiVersion' => 3,
        'name' => 'acf/divider',
        'title' => 'Separatore',
        'description' => 'Spazio o linea fra due sezioni',
        'category' => 'dividers',
        'textdomain' => 'sage',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256" fill="currentColor"><path d="M208,32H48A16,16,0,0,0,32,48V208a16,16,0,0,0,16,16H208a16,16,0,0,0,16-16V48A16,16,0,0,0,208,32ZM184,136H72a8,8,0,0,1,0-16H184a8,8,0,0,1,0,16Z"/></svg>',
        'keywords' => [
            'separatore',
            'spazio',
            'linea',
        ],
        'supports' => [
            'anchor' => true,
            'align' => false,
        ],
        'acf' => [
            'blockVersion' => 3,
            'renderCallback' => 'App\\Blocks\\BlockRenderer::render',
        ],
    ],
    'faq' => [
        '$schema' => 'https://schemas.wp.org/trunk/block.json',
        'apiVersion' => 3,
        'name' => 'acf/faq',
        'title' => 'FAQ',
        'description' => 'Domande frequenti con risposte espandibili',
        'category' => 'commons',
        'textdomain' => 'sage',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256" fill="currentColor"><path d="M128,24A104,104,0,1,0,232,128,104.11,104.11,0,0,0,128,24Zm0,168a12,12,0,1,1,12-12A12,12,0,0,1,128,192Zm8-48.72V144a8,8,0,0,1-16,0v-8a8,8,0,0,1,8-8c13.23,0,24-9,24-20s-10.77-20-24-20-24,9-24,20v4a8,8,0,0,1-16,0v-4c0-19.85,17.94-36,40-36s40,16.15,40,36C168,125.38,154.24,139.93,136,143.28Z"/></svg>',
        'keywords' => [
            'faq',
            'domande',
            'risposte',
        ],
        'supports' => [
            'anchor' => true,
            'align' => false,
        ],
        'acf' => [
            'blockVersion' => 3,
            'renderCallback' => 'App\\Blocks\\BlockRenderer::render',
        ],
    ],
    'gallery' => [
        '$schema' => 'https://schemas.wp.org/trunk/block.json',
        'apiVersion' => 3,
        'name' => 'acf/gallery',
        'title' => 'Galleria',
        'description' => 'Griglia di immagini',
        'category' => 'static-content',
        'textdomain' => 'sage',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256" fill="currentColor"><path d="M216,40H72A16,16,0,0,0,56,56V72H40A16,16,0,0,0,24,88V200a16,16,0,0,0,16,16H184a16,16,0,0,0,16-16V184h16a16,16,0,0,0,16-16V56A16,16,0,0,0,216,40ZM172,72a12,12,0,1,1-12,12A12,12,0,0,1,172,72Zm12,128H40V88H56v80a16,16,0,0,0,16,16H184Zm32-32H72V120.69l30.34-30.35a8,8,0,0,1,11.32,0L163.31,140,189,114.34a8,8,0,0,1,11.31,0L216,130.07V168Z"/></svg>',
        'keywords' => [
            'galleria',
            'immagini',
            'foto',
        ],
        'supports' => [
            'anchor' => true,
            'align' => false,
        ],
        'acf' => [
            'blockVersion' => 3,
            'renderCallback' => 'App\\Blocks\\BlockRenderer::render',
        ],
    ],
    'hero' => [
        '$schema' => 'https://schemas.wp.org/trunk/block.json',
        'apiVersion' => 3,
        'name' => 'acf/hero',
        'title' => 'Hero',
        'description' => 'Sezione di apertura con titolo, testo, immagine e pulsanti',
        'category' => 'heroes',
        'textdomain' => 'sage',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256" fill="currentColor"><path d="M216,40H40A16,16,0,0,0,24,56V200a16,16,0,0,0,16,16H216a16,16,0,0,0,16-16V56A16,16,0,0,0,216,40ZM80,192H64a16,16,0,0,1-16-16V144a8,8,0,0,1,16,0v32H80a8,8,0,0,1,0,16ZM80,80H64v32a8,8,0,0,1-16,0V80A16,16,0,0,1,64,64H80a8,8,0,0,1,0,16Zm64,112H112a8,8,0,0,1,0-16h32a8,8,0,0,1,0,16Zm0-112H112a8,8,0,0,1,0-16h32a8,8,0,0,1,0,16Zm64,96a16,16,0,0,1-16,16H176a8,8,0,0,1,0-16h16V144a8,8,0,0,1,16,0Zm0-64a8,8,0,0,1-16,0V80H176a8,8,0,0,1,0-16h16a16,16,0,0,1,16,16Z"/></svg>',
        'keywords' => [
            'hero',
            'apertura',
            'copertina',
        ],
        'supports' => [
            'anchor' => true,
            'align' => false,
        ],
        'acf' => [
            'blockVersion' => 3,
            'renderCallback' => 'App\\Blocks\\BlockRenderer::render',
        ],
    ],
    'only-text' => [
        '$schema' => 'https://schemas.wp.org/trunk/block.json',
        'apiVersion' => 3,
        'name' => 'acf/only-text',
        'title' => 'Solo testo',
        'description' => 'Sezione testuale',
        'category' => 'static-content',
        'textdomain' => 'sage',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256" fill="currentColor"><path d="M216,40H40A16,16,0,0,0,24,56V200a16,16,0,0,0,16,16H216a16,16,0,0,0,16-16V56A16,16,0,0,0,216,40ZM176,168H80a8,8,0,0,1,0-16h96a8,8,0,0,1,0,16Zm0-32H80a8,8,0,0,1,0-16h96a8,8,0,0,1,0,16Zm0-32H80a8,8,0,0,1,0-16h96a8,8,0,0,1,0,16Z"/></svg>',
        'keywords' => [
            'contenuto',
            'paragrafo',
            'testo',
        ],
        'supports' => [
            'anchor' => true,
            'align' => false,
        ],
        'acf' => [
            'blockVersion' => 3,
            'renderCallback' => 'App\\Blocks\\BlockRenderer::render',
        ],
    ],
    'text-image' => [
        '$schema' => 'https://schemas.wp.org/trunk/block.json',
        'apiVersion' => 3,
        'name' => 'acf/text-image',
        'title' => 'Testo e immagine',
        'description' => 'Testo affiancato a un\'immagine, a sinistra o a destra',
        'category' => 'static-content',
        'textdomain' => 'sage',
        'icon' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 256 256" fill="currentColor"><path d="M248,80v96a16,16,0,0,1-16,16H140a4,4,0,0,1-4-4V68a4,4,0,0,1,4-4h92A16,16,0,0,1,248,80ZM120,48V208a8,8,0,0,1-16,0V192H24A16,16,0,0,1,8,176V80A16,16,0,0,1,24,64h80V48a8,8,0,0,1,16,0ZM88,112a8,8,0,0,0-8-8H48a8,8,0,0,0,0,16h8v24a8,8,0,0,0,16,0V120h8A8,8,0,0,0,88,112Z"/></svg>',
        'keywords' => [
            'testo',
            'immagine',
            'affiancati',
        ],
        'supports' => [
            'anchor' => true,
            'align' => false,
        ],
        'acf' => [
            'blockVersion' => 3,
            'renderCallback' => 'App\\Blocks\\BlockRenderer::render',
        ],
    ],
];
