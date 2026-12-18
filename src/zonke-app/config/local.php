<?php
declare(strict_types=1);
return array (
	'db_dsn' => 'mysql:host=localhost;dbname=***;charset=utf8mb4',
	'db_user' => '***',
	'db_password' => '***',
	'base_url' => '***',
	'private_storage_path' => '',
	
	'mail_transport' => '***',
	'smtp_host' => '***',
	'smtp_port' => 587,
	'smtp_tls' => 'starttls',
	'mail_helo' => '***',
	'secure_cookies' => true, // true on all public HTTPS deployments
    'allow_registration' => true, // enable only for access-restricted staging tests
    'sandbox_projects' => true, // nonfinancial workflow demonstration; false blocks new hiring
    'mail_from' => '***', // valid, locally configured sender for PHP mail()
	'smtp_user' => '***',
    'smtp_password' => '***',
	
    'session_idle_seconds' => 1800,
    'require_marketplace_mfa' => false, // administrators always require MFA
    'session_absolute_seconds' => 43200,


    'upload_scan_mode' => 'basic', // basic for staging; required for ClamAV
    'clamav_socket' => '/var/run/clamav/clamd.ctl',
    'max_project_upload_bytes' => 50 * 1024 * 1024,
    'max_user_upload_bytes' => 100 * 1024 * 1024,
    'max_upload_bytes' => 5 * 1024 * 1024,
);
