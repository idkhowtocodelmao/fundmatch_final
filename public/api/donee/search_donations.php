<?php
/**
 * BOUNDARY: Search Donations  |  Route: GET /api/donee/search_donations
 * BCE Layer : Boundary
 * Role: donee  |  Story: #31
 */
require_once __DIR__ . '/../bootstrap.php';
if ($method !== 'GET') err('Method not allowed.', 405);
$s = requireRole('donee');

$c = new SearchDonationsController();
ok(array_map(fn($d) => $d->toArray(), $c->searchDonations($s['id'], $_GET['search'] ?? '', $_GET['category'] ?? '', $_GET['status'] ?? '', $_GET['from'] ?? '', $_GET['to'] ?? '')));
