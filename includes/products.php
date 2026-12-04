<?php
// ------------------------------------------------------------
// products.php — TEMPORARY product list (Cookbook ch. 1.4: Arrays).
//
// Each shoe is an ASSOCIATIVE array (named keys), and $products is an
// array of those arrays (a multidimensional array).
// In Lesson 2 we move this into a MySQL database instead.
// ------------------------------------------------------------

$products = [
    [
        'id'        => 1,
        'name'      => 'Air Jordan 1 Retro High',
        'brand'     => 'Nike',
        'size'      => 43,
        'condition' => 'new',
        'price'     => 185000,
        'image'     => 'assets/images/placeholder.svg',
    ],
    [
        'id'        => 2,
        'name'      => 'Yeezy Boost 350 V2',
        'brand'     => 'Adidas',
        'size'      => 42,
        'condition' => 'used-excellent',
        'price'     => 140000,
        'image'     => 'assets/images/placeholder.svg',
    ],
    [
        'id'        => 3,
        'name'      => 'New Balance 550',
        'brand'     => 'New Balance',
        'size'      => 44,
        'condition' => 'new',
        'price'     => 95000,
        'image'     => 'assets/images/placeholder.svg',
    ],
    [
        'id'        => 4,
        'name'      => 'Air Force 1 Low',
        'brand'     => 'Nike',
        'size'      => 41,
        'condition' => 'used-good',
        'price'     => 55000,
        'image'     => 'assets/images/placeholder.svg',
    ],
];
