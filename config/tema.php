<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Tema Aksen Tampilan
    |--------------------------------------------------------------------------
    |
    | Semua pilihan memakai suasana terang, hangat, dan tenang. Yang berbeda
    | hanya warna aksen utama. Nilai warna dipetakan menjadi variabel CSS oleh
    | resources/views/partials/tema.blade.php sehingga layout aplikasi dan
    | landing page langsung mengikuti tema yang dipilih super admin.
    |
    */

    'default' => 'hijau_hutan',

    'pilihan' => [
        'hijau_hutan' => [
            'label' => 'Hijau Hutan',
            'deskripsi' => 'Krem ivory hangat dengan aksen hijau hutan gelap. Tema bawaan.',
            'contoh' => ['#F5EFE3', '#234B39', '#1A3A2C', '#B8874B'],
            'primer_50' => '#f0f5f0',
            'primer_100' => '#e2ece3',
            'primer_200' => '#c5d9ca',
            'primer_300' => '#9cbeaa',
            'primer_400' => '#6f9f86',
            'primer_500' => '#417a5f',
            'primer_600' => '#234b39',
            'primer_700' => '#1a3a2c',
            'primer_800' => '#153024',
            'primer_900' => '#11271d',
            'primer_950' => '#0b1a13',
        ],
        'biru_navy' => [
            'label' => 'Biru Navy',
            'deskripsi' => 'Krem hangat dengan biru navy yang tenang dan formal.',
            'contoh' => ['#F5EFE3', '#1F3A56', '#172D44', '#B08A5A'],
            'primer_50' => '#eef3f8',
            'primer_100' => '#dfe9f2',
            'primer_200' => '#c2d5e6',
            'primer_300' => '#97b6d1',
            'primer_400' => '#6691b5',
            'primer_500' => '#386c97',
            'primer_600' => '#1f3a56',
            'primer_700' => '#172d44',
            'primer_800' => '#102435',
            'primer_900' => '#0c1c2a',
            'primer_950' => '#07121b',
        ],
        'marun' => [
            'label' => 'Marun',
            'deskripsi' => 'Krem lembut dengan aksen marun yang anggun dan berwibawa.',
            'contoh' => ['#F5EFE3', '#6B2737', '#551D2A', '#B8874B'],
            'primer_50' => '#f9eff0',
            'primer_100' => '#f4e0e2',
            'primer_200' => '#e8c5ca',
            'primer_300' => '#d6a0a9',
            'primer_400' => '#bc7380',
            'primer_500' => '#9f4b5c',
            'primer_600' => '#6b2737',
            'primer_700' => '#551d2a',
            'primer_800' => '#3e131d',
            'primer_900' => '#2e0d15',
            'primer_950' => '#1e070c',
        ],
        'ungu' => [
            'label' => 'Ungu',
            'deskripsi' => 'Krem hangat dengan aksen ungu plum yang lembut dan elegan.',
            'contoh' => ['#F5EFE3', '#5B3A72', '#482C5C', '#B08A5A'],
            'primer_50' => '#f5f0f8',
            'primer_100' => '#ebe1f1',
            'primer_200' => '#d8c7e3',
            'primer_300' => '#bfa5d1',
            'primer_400' => '#a07eb8',
            'primer_500' => '#805b99',
            'primer_600' => '#5b3a72',
            'primer_700' => '#482c5c',
            'primer_800' => '#352044',
            'primer_900' => '#261630',
            'primer_950' => '#180d1f',
        ],
        'cokelat' => [
            'label' => 'Cokelat',
            'deskripsi' => 'Ivory hangat dengan aksen cokelat espresso yang natural.',
            'contoh' => ['#F5EFE3', '#5A3D2B', '#47301F', '#B8874B'],
            'primer_50' => '#f8f2eb',
            'primer_100' => '#f0e4d7',
            'primer_200' => '#e1cbb5',
            'primer_300' => '#cead8e',
            'primer_400' => '#b58a66',
            'primer_500' => '#936744',
            'primer_600' => '#5a3d2b',
            'primer_700' => '#47301f',
            'primer_800' => '#352316',
            'primer_900' => '#26180f',
            'primer_950' => '#180e08',
        ],
    ],

];
