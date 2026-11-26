<?php
require_once __DIR__ . '/cli_only.php';
require_once dirname(__DIR__) . '/includes/events_helpers.php';
ensureEventDateColumn();
echo "event_date column ready.\n";
