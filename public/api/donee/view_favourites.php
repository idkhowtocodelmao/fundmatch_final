<?php
/**
 * BOUNDARY: View Favourites  |  Route: GET /api/donee/view_favourites
 * BCE Layer : Boundary
 * Role: donee  |  Story: #28
 */
require_once __DIR__ . '/../bootstrap.php';
if ($method !== 'GET') err('Method not allowed.', 405);
$s = requireRole('donee');

$c = new ViewFavouritesController();
ok(array_map(fn($f) => $f->toArray(), $c->viewFavourites($s['id'], $_GET['search'] ?? '', $_GET['category_id'] ?? '')));
