<?php
require_once __DIR__ . '/cli_only.php';
require_once dirname(__DIR__) . '/includes/accommodation_form_helpers.php';
ensureAccommodationApplicationsTable();
echo "Accommodation applications table ready.\n";
