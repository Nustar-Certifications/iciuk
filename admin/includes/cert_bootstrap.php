<?php

require_once dirname(__DIR__) . '/system/main.php';
require_once __DIR__ . '/date_helpers.php';
require_once __DIR__ . '/trash_helpers.php';
require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/certification_helpers.php';
require_once __DIR__ . '/contact_enquiry_helpers.php';

$link = $con;

iciuk_cert_ensure_schema($link);
trash_ensure_columns($link);
cert_ensure_validity_years_column($link);
contact_enquiry_ensure_table($link);
