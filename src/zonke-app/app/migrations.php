<?php
declare(strict_types=1);
namespace Zonke;
// Recovery release: reconstructed schema from the actual 31-table export.
// Never rewrite an existing migration checksum or treat DDL as transactional.
const SCHEMA_VERSION = '003_marketplace';
function migrationFiles(): array { return ['001_baseline'=>ROOT.'/database/schema.sql','002_security'=>ROOT.'/database/migrations/002_security.sql',SCHEMA_VERSION=>ROOT.'/database/migrations/003_marketplace.sql']; }
function migrationSource(string $file): string { if(!is_file($file)||!is_readable($file))throw new \RuntimeException('Migration source file missing');$s=file_get_contents($file);if(!is_string($s)||trim($s)==='')throw new \RuntimeException('Migration source file unreadable');return $s; }
function migrationChecksum(string $file): string { return hash('sha256',migrationSource($file)); }
function sqlStatements(string $sql): array { $sql=preg_replace('/^\h*--[^\r\n]*$/m','',$sql);return array_values(array_filter(array_map('trim',preg_split('/;\s*(?:\r?\n|$)/',$sql)),fn($s)=>$s!=='')); }
function migrationTables(): array { return array_column(all('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()'),'TABLE_NAME'); }
function priorManifest(): array { static $m;if($m===null){$m=json_decode(migrationSource(ROOT.'/database/schema-manifest.json'),true,512,JSON_THROW_ON_ERROR);if(!is_array($m)||count($m)!==31)throw new \RuntimeException('Invalid recovery manifest');}return $m; }
function marketplaceManifest(): array { static $m;if($m===null){$m=json_decode(migrationSource(ROOT.'/database/marketplace-manifest.json'),true,512,JSON_THROW_ON_ERROR);if(!is_array($m)||count($m)!==10||array_intersect_key($m,priorManifest()))throw new \RuntimeException('Invalid marketplace manifest');}return $m; }
function schemaManifest(): array {return priorManifest()+marketplaceManifest();}
function securityTables(): array {return ['user_mfa','mfa_recovery_codes','admin_access','secure_mail_queue','attachment_checks'];}
function baselineTables(): array { return array_values(array_diff(array_keys(priorManifest()),securityTables())); }
function expectedSchemaTables(): array {return array_merge(array_keys(schemaManifest()),['schema_migrations']);}
function migrationRequiredTables(string $version): array {return match($version){'001_baseline'=>baselineTables(),'002_security'=>array_keys(priorManifest()),SCHEMA_VERSION=>array_keys(schemaManifest()),default=>throw new \RuntimeException('Unknown migration')};}
function normalizeRule(string $r): string {return $r==='NO ACTION'?'RESTRICT':$r;}
// All database metadata below is structural: no records, account details or values are retrieved.
function actualSchema(): array {
    $out=[];
    foreach(all('SELECT TABLE_NAME,ENGINE,TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()')as $r){$out[$r['TABLE_NAME']]=['engine'=>strtoupper((string)$r['ENGINE']),'table_type'=>$r['TABLE_TYPE'],'columns'=>[],'indexes'=>[],'foreign_keys'=>[]];}
    foreach(all('SELECT TABLE_NAME,COLUMN_NAME,DATA_TYPE,IS_NULLABLE,COLUMN_TYPE,EXTRA FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE()')as $r){$out[$r['TABLE_NAME']]['columns'][$r['COLUMN_NAME']]=['type'=>strtolower($r['DATA_TYPE']),'nullable'=>$r['IS_NULLABLE']==='YES','unsigned'=>str_contains(strtolower($r['COLUMN_TYPE']),'unsigned'),'auto'=>str_contains(strtolower($r['EXTRA']),'auto_increment')];}
    foreach(all('SELECT TABLE_NAME,INDEX_NAME,NON_UNIQUE,INDEX_TYPE,COLUMN_NAME,SUB_PART FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() ORDER BY TABLE_NAME,INDEX_NAME,SEQ_IN_INDEX')as $r){$t=$r['TABLE_NAME'];$name=$r['INDEX_NAME'];if(!isset($out[$t]['indexes'][$name]))$out[$t]['indexes'][$name]=['columns'=>[],'unique'=>(int)$r['NON_UNIQUE']===0,'fulltext'=>strtoupper($r['INDEX_TYPE'])==='FULLTEXT'];$out[$t]['indexes'][$name]['columns'][]=$r['SUB_PART']===null?$r['COLUMN_NAME']:$r['COLUMN_NAME'].'(prefix)';}
    foreach(all('SELECT k.TABLE_NAME,k.COLUMN_NAME,k.REFERENCED_TABLE_NAME,k.REFERENCED_COLUMN_NAME,k.REFERENCED_TABLE_SCHEMA,r.DELETE_RULE FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA AND r.TABLE_NAME=k.TABLE_NAME AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME WHERE k.TABLE_SCHEMA=DATABASE() AND k.REFERENCED_TABLE_SCHEMA=DATABASE() AND k.REFERENCED_TABLE_NAME IS NOT NULL')as $r){$out[$r['TABLE_NAME']]['foreign_keys'][]=['column'=>$r['COLUMN_NAME'],'table'=>$r['REFERENCED_TABLE_NAME'],'ref_column'=>$r['REFERENCED_COLUMN_NAME'],'delete'=>normalizeRule($r['DELETE_RULE'])];}
    return $out;
}
function schemaDifferences(array $actual,array $required): array {
    $issues=[];$manifest=schemaManifest();
    foreach($required as $t){$want=$manifest[$t]??null;$got=$actual[$t]??null;if(!$want||!$got){$issues[]='Missing table: '.$t;continue;}
        if(($got['engine']??'')!=='INNODB'||($got['table_type']??'')!=='BASE TABLE')$issues[]='Invalid table engine/type: '.$t;
        foreach($want['columns']as $c=>$definition){$have=$got['columns'][$c]??null;if(!$have||$have!=$definition)$issues[]='Missing or incompatible column: '.$t.'.'.$c;}
        foreach($want['indexes']as $name=>$definition){$have=$got['indexes'][$name]??null;if(!$have||$have!=$definition)$issues[]='Missing or incompatible index: '.$t.'.'.$name;}
        foreach($want['foreign_keys']as $fk){$found=false;foreach($got['foreign_keys']??[]as $have)if($have==$fk){$found=true;break;}if(!$found)$issues[]='Missing or incompatible foreign key: '.$t.'.'.$fk['column'];}
    }return $issues;
}
function assertTableShape(array $tables): void {if(!$tables)return;$issues=schemaDifferences(actualSchema(),$tables);if($issues)throw new \RuntimeException('Existing schema shape differs from recovery manifest');}
function assertBaselineShape(): void {assertTableShape(baselineTables());}
function assertCompleteShape(): void {assertTableShape(array_keys(schemaManifest()));}
function migrate(bool $statusOnly=false): array {
    $d=db();$database=one('SELECT DATABASE() n')['n'];$lock='zonke:'.substr(hash('sha256',(string)$database),0,48);
    if((int)(one('SELECT GET_LOCK(?,10) ok',[$lock])['ok']??0)!==1)throw new \RuntimeException('Migration lock unavailable');
    try {
        $existing=migrationTables();$files=migrationFiles();$known=expectedSchemaTables();
        if(function_exists(__NAMESPACE__.'\\finKnownTables'))$known=array_merge($known,finKnownTables($existing));
        if(function_exists(__NAMESPACE__.'\\wLabKnownTables'))$known=array_merge($known,wLabKnownTables($existing));
        if(array_diff($existing,$known))throw new \RuntimeException('Database contains unrelated tables; use dedicated Zonke database');
        if($statusOnly){$history=in_array('schema_migrations',$existing,true)?all('SELECT version,state,applied_at FROM schema_migrations ORDER BY version'):[];return ['history'=>$history,'tables'=>count($existing)];}
        // Verify both migration sources before any schema changes.
        $checks=[];foreach($files as $v=>$file)$checks[$v]=migrationChecksum($file);schemaManifest();
        $history=[];if(in_array('schema_migrations',$existing,true))$history=array_column(all('SELECT version,checksum,state FROM schema_migrations'),null,'version');
        if(array_diff(array_keys($history),array_keys($files)))throw new \RuntimeException('Unknown newer migration; refusing downgrade');
        foreach($history as $v=>$r)if(!is_string($r['checksum'])||!hash_equals($checks[$v],$r['checksum']))throw new \RuntimeException('Migration checksum mismatch; original history must be preserved');
        // A manually imported full baseline is adoptable; incomplete untracked baseline is not.
        if(isset($history['002_security'])&&($history['001_baseline']['state']??null)!=='applied')throw new \RuntimeException('Migration history order invalid');
        if(isset($history[SCHEMA_VERSION])&&($history['002_security']['state']??null)!=='applied')throw new \RuntimeException('Migration history order invalid');
        $present=array_values(array_intersect(array_keys(schemaManifest()),$existing));
        if($present){assertTableShape($present);if(!isset($history['001_baseline'])&&array_diff(baselineTables(),$existing))throw new \RuntimeException('Untracked partial baseline; refusing adoption');}
        if(($history['001_baseline']['state']??null)==='applied')assertBaselineShape();
        if(($history['002_security']['state']??null)==='applied')assertTableShape(migrationRequiredTables('002_security'));
        if(array_intersect(array_keys(marketplaceManifest()),$existing)&&!isset($history[SCHEMA_VERSION]))throw new \RuntimeException('Untracked marketplace schema; refusing adoption');
        if(($history[SCHEMA_VERSION]['state']??null)==='applied')assertCompleteShape();
        $d->exec("CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(80) PRIMARY KEY, checksum CHAR(64) CHARACTER SET ascii NOT NULL, state ENUM('applying','applied') NOT NULL, applied_at DATETIME NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        foreach($files as $v=>$file){
            $row=$history[$v]??null;if($row&&$row['state']==='applied')continue;
            if(!$row)run("INSERT INTO schema_migrations(version,checksum,state) VALUES (?,?,'applying')",[$v,$checks[$v]]);
            // CREATE IF NOT EXISTS, INSERT IGNORE public defaults, and original legacy mail cleanup.
            // Every statement is restartable. Public seed inserts never overwrite existing rows.
            foreach(sqlStatements(migrationSource($file))as $statement)$d->exec($statement);
            assertTableShape(migrationRequiredTables($v));
            run("UPDATE schema_migrations SET state='applied',applied_at=UTC_TIMESTAMP() WHERE version=?",[$v]);
        }
        assertCompleteShape();
        return ['history'=>all('SELECT version,state,applied_at FROM schema_migrations ORDER BY version'),'tables'=>count(migrationTables())];
    }finally{one('SELECT RELEASE_LOCK(?)',[$lock]);}
}
function schemaReady(): void {
    $checks=[];try{foreach(migrationFiles()as $v=>$f)$checks[$v]=migrationChecksum($f);}catch(\Throwable){fail(503,'Database installation files missing. Upload the database directory from the recovery package.');}
    try{$rows=all('SELECT version,checksum,state FROM schema_migrations ORDER BY version');}catch(\PDOException){fail(503,'Database unavailable or migration history missing. Open the protected Setup Studio.');}
    if(count($rows)!==count($checks))fail(503,'Database upgrade required. Open the protected Setup Studio.');
    foreach($rows as $r){$v=$r['version'];if(!isset($checks[$v])||$r['state']!=='applied'||!is_string($r['checksum'])||!hash_equals($checks[$v],$r['checksum']))fail(503,'Database migration history is incomplete or has a checksum mismatch. Open the protected Setup Studio.');}
}
