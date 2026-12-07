<?php
require_once dirname(__DIR__) . '/includes/accommodation_form_helpers.php';

function accommodationAssert(bool $condition, string $message): void
{
    if (!$condition) {
        fwrite(STDERR, $message . PHP_EOL);
        exit(1);
    }
}

$validApplication = [
    'certification_track' => 'locally_certified',
    'application_type' => 'new',
    'application_date' => date('Y-m-d'),
    'establishment_name' => 'Sample Hotel',
    'owner_name' => 'Sample Owner',
    'address' => 'Tagum City',
    'category' => 'Hotel',
    'email' => 'owner@example.com',
    'total_rooms' => '10',
];

accommodationAssert(validateAccommodationApplication($validApplication) === [], 'Valid application was rejected.');

$invalidEmail = $validApplication;
$invalidEmail['email'] = 'not-an-email';
accommodationAssert(validateAccommodationApplication($invalidEmail) !== [], 'Invalid email was accepted.');

$invalidDate = $validApplication;
$invalidDate['application_date'] = '2026-02-31';
accommodationAssert(validateAccommodationApplication($invalidDate) !== [], 'Invalid calendar date was accepted.');

$negativeCount = $validApplication;
$negativeCount['total_rooms'] = '-1';
accommodationAssert(validateAccommodationApplication($negativeCount) !== [], 'Negative room count was accepted.');

echo "Accommodation validation smoke test passed." . PHP_EOL;
