<?php
/**
 * BOUNDARY: View Donation  |  Route: GET /api/donee/view_donation?id=
 * BCE Layer : Boundary
 * Role: donee  |  Story: #32
 */
require_once __DIR__ . '/../bootstrap.php';
if ($method !== 'GET') err('Method not allowed.', 405);
$s = requireRole('donee');

if (empty($_GET['id'])) err('ID is required.');

$c = new ViewDonationController();
try { ok($c->viewDonation($s['id'], $_GET['id'])->toArray()); }
catch (Exception $e) { err($e->getMessage(), 404); }
