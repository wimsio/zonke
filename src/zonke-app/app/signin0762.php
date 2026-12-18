<?php
declare(strict_types=1);
namespace Zonke;

// Read both values from the database, never from a submitted role or portal.
function principal762(array $row):array {
    $row['source_role']=$row['role'];
    if($row['role']==='owner'&&($row['access_role']??null)==='owner')$row['role']='admin';
    if(in_array($row['role'],['buyer','freelancer'],true))$row['access_role']='none';
    return $row;
}
function attemptField762():string {
    $token=bin2hex(random_bytes(16));
    $_SESSION['forms762'][$token]=true;
    $_SESSION['forms762']=array_slice($_SESSION['forms762'],-16,null,true);
    return hidden('attempt762',$token);
}
function consumeForm762():void {
    $key=$_POST['attempt762']??null;
    if(!is_string($key)||!isset($_SESSION['forms762'][$key]))fail(409,'This sign-in form was already used or has expired. Reload the sign-in page and try again.');
    unset($_SESSION['forms762'][$key]);
}
// Serialize the two independent limits in a fixed order. Commit failed counts
// even though the failed authentication operation itself is rolled back.
function check762(bool $factor,string $identity,callable $verify,?string &$reason=null):array {
    $result=tx(function()use($factor,$identity,$verify,&$reason){
        $now=time();
        $limits=[[$factor?'mfa-ip':'login-ip',ip(),25,900],$factor?['mfa-user',$identity,8,300]:['login-account',$identity,8,900]];
        $keys=[];
        foreach($limits as [$name,$subject,$maximum,$period]){
            $window=intdiv($now,$period);
            $key=hash('sha256',$name.'|'.$subject.'|'.$window);
            $end=($window+1)*$period;
            run('INSERT INTO rate_limits(bucket,hits,expires_at) VALUES (?,0,?) ON DUPLICATE KEY UPDATE hits=hits',[$key,gmdate('Y-m-d H:i:s',$end)]);
            $count=(int)findOrFail(one('SELECT hits FROM rate_limits WHERE bucket=? FOR UPDATE',[$key]))['hits'];
            if($count>=$maximum){
                $wait=max(1,$end-time());
                header('Retry-After: '.$wait);
                fail(429,'Too many failed '.($factor?'verification':'sign-in').' attempts. Try again in '.ceil($wait/60).' minute(s). Reload the sign-in page before trying again.');
            }
            $keys[]=$key;
        }
        run('SAVEPOINT check_signin');
        try{$user=$verify();}
        catch(HttpError $e){
            if($e->status!==401)throw $e;
            run('ROLLBACK TO SAVEPOINT check_signin');
            if($factor||in_array($reason,['credential_mismatch','account_not_found'],true)){
                run('UPDATE rate_limits SET hits=hits+1 WHERE bucket IN (?,?)',$keys);
            }
            return $e;
        }
        // Clear only this account's consecutive failures. Keep shared IP history.
        run('DELETE FROM rate_limits WHERE bucket=? OR (bucket=? AND hits=0)',[$keys[1],$keys[0]]);
        return $user;
    });
    if($result instanceof HttpError)throw $result;
    return $result;
}
