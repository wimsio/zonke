<?php
declare(strict_types=1);
// Zonke v0.2 diagnostic. CLI only. No raw exception messages or configured values.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
ini_set('display_errors', '0');
function out(string $label, string $value): void { echo $label . ': ' . $value . PHP_EOL; }
function reportError(Throwable $e): void {
    if ($e instanceof PDOException) {
        $info = $e->errorInfo ?? [];
        $code = isset($info[1]) && is_numeric($info[1]) ? (int)$info[1] : (is_numeric($e->getCode()) ? (int)$e->getCode() : 0);
        $reason = match ($code) {
            1044, 1142, 1143, 1227 => 'Database privileges insufficient',
            1045, 1698 => 'Database authentication rejected',
            1049 => 'Configured database does not exist',
            1046 => 'No database selected',
            2002, 2003, 2005 => 'Database host or socket unavailable',
            2006, 2013 => 'Database connection interrupted',
            1146 => 'Required database table missing',
            1054 => 'Required database column missing',
            1273 => 'Unsupported database collation',
            default => 'Database operation failed; contact hosting support using this numeric code',
        };
        out('Database error number', (string)$code); out('Diagnosis', $reason);
    } else { out('Diagnosis', 'Application prerequisite or configuration error (details withheld)'); }
}
out('PHP', PHP_VERSION);
foreach (['pdo_mysql','sodium','openssl','fileinfo','session'] as $ext) out($ext, extension_loaded($ext) ? 'PASS' : 'FAIL');
if (!extension_loaded('pdo_mysql')) { out('Next action', 'Enable PDO MySQL for this PHP runtime'); exit(1); }
try {
    require dirname(__DIR__) . '/app/bootstrap.php';
    \Zonke\config(); out('Private configuration', 'PASS');
} catch (Throwable $e) { reportError($e); exit(1); }
try {
    \Zonke\one('SELECT 1 AS n'); out('Database connection', 'PASS');
    $v = (string)(\Zonke\one('SELECT VERSION() AS v')['v'] ?? '');
    $family = stripos($v, 'MariaDB') !== false ? 'MariaDB' : 'MySQL-compatible';
    preg_match('/[0-9]+\.[0-9]+(?:\.[0-9]+)?/', $v, $m);
    out('Database server', $family . ' ' . ($m[0] ?? 'version unknown'));
    $tables = \Zonke\migrationTables();
    $expected = \Zonke\baselineTables();
    out('Tables', (string)count($tables));
    out('Baseline tables present', count(array_intersect($expected, $tables)) . '/' . count($expected));
    out('Required MySQL collation', \Zonke\one("SELECT COLLATION_NAME FROM information_schema.COLLATIONS WHERE COLLATION_NAME='utf8mb4_0900_ai_ci'") ? 'SUPPORTED' : 'NOT LISTED');
    if (!$tables) { out('Next action', 'Empty database: run bin/install.php'); exit(2); }
    $known = \Zonke\expectedSchemaTables();
    if (array_diff($tables, $known)) { out('Next action', 'Unrelated tables present: use a dedicated Zonke Native database; do not overwrite'); exit(2); }
    if (!in_array('schema_migrations', $tables, true)) { out('Migration history', 'MISSING'); out('Next action', 'After backup, follow fresh install or v0.1 upgrade instructions'); exit(2); }
    foreach (array_keys(\Zonke\migrationFiles()) as $version) {
        $r = \Zonke\one('SELECT state,checksum FROM schema_migrations WHERE version=?', [$version]);
        if (!$r) { out($version, 'MISSING'); continue; }
        $file = \Zonke\migrationFiles()[$version];
        $valid = is_file($file) && is_string($r['checksum']) && hash_equals(hash_file('sha256',$file),$r['checksum']);
        out($version, ($r['state'] === 'applied' ? 'APPLIED' : 'INCOMPLETE') . ($valid ? '' : ' / CHECKSUM MISMATCH'));
    }
    try { \Zonke\schemaReady(); out('Schema gate','PASS'); } catch (Throwable) { out('Schema gate','FAIL'); out('Next action','Review migration status and backup before running migration'); exit(2); }
    try { \Zonke\assertBaselineShape(); out('Baseline shape','PASS'); } catch (Throwable) { out('Baseline shape','FAIL'); exit(2); }
    $security = array_merge(\Zonke\securityTables(),array_keys(\Zonke\marketplaceManifest()));
    out('Security and marketplace tables present', count(array_intersect($security,$tables)).'/'.count($security));
    out('Next action', array_diff($security,$tables) ? 'Security tables incomplete: review installation with hosting support' : 'Database gate passes in CLI; compare web PHP version, extensions and private configuration path if browser fails');
    exit(array_diff($security,$tables) ? 2 : 0);
} catch (Throwable $e) { reportError($e); exit(1); }
