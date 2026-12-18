<?php
declare(strict_types=1);
namespace Zonke;

function clipDir62():string {return dirname(__DIR__).'/card-videos';}
function clips62():never {
    $u=user();$buyer=$u['role']==='buyer';
    if(!$buyer&&$u['role']!=='freelancer')fail(403,'This page is for buyers and freelancers.');
    // Permit a local preview only on the upload form, retaining all other directives.
    foreach(headers_list() as $header){
        if(str_starts_with(strtolower($header),'content-security-policy:') && !str_contains(strtolower($header),'media-src'))
            header(rtrim($header,'; ')."; media-src 'self' blob:");
    }
    $h=title($buyer?'Job videos':'Profile video','Choose an MP4 up to 30 seconds and 12 MiB. Use H.264 for broad browser support. Start with a clear picture and add captions. Only upload material you have permission to publish.');
    $options='';
    if($buyer){
        $jobs=array_column(all('SELECT id,title FROM jobs WHERE buyer_id=? ORDER BY id DESC',[$u['id']]),'title','id');
        $options=$jobs?selectField('target','Choose a job',$jobs):'';
    }
    if(!$buyer||$options)$h.=box(form('clip-save',$options.'<label>Video<input type="file" name="movie" required accept="video/mp4"></label><p>Uploading a replacement removes your previous clip immediately. Your usual image appears until the new clip is approved.</p><label class="check"><input type="checkbox" required name="consent" value="yes"> I have permission to share this video publicly.</label>','Submit for review',[],true,'z62-upload'));
    else $h.=linkTo('job-edit','Post your first job',[],'primary');
    $a=all('SELECT v.*,j.title FROM z62_clips v LEFT JOIN jobs j ON v.kind=\'job\' AND j.id=v.target WHERE v.owner_id=? ORDER BY v.id DESC LIMIT 21 OFFSET '.offset(),[$u['id']]);
    render('My videos',$h.rows('clips',[],$a,fn($v)=>clipBox62($v,false)));
}
function clipBox62(array $v,bool $admin):string {
    $p=['id'=>$v['id']];
    $buttons=$admin&&$v['state']==='pending'?form('clip-change',hidden('change','approve'),'Approve',$p):'';
    $buttons.=form('clip-change',hidden('change','remove').'<label class="check"><input type="checkbox" required> Confirm removal</label>','Remove',$p);
    return box('<h2>'.e($v['title']??$v['display_name']??'Profile video').'</h2>'.badge($v['state']).'<video class="z62-review" controls playsinline preload="none" src="'.e(url('clip',$p)).'"></video><div class="actions">'.$buttons.'</div>');
}
function review62():never {
    permit('jobs');
    $a=all("SELECT v.*,u.display_name,j.title FROM z62_clips v JOIN users u ON u.id=v.owner_id LEFT JOIN jobs j ON v.kind='job' AND j.id=v.target ORDER BY v.state,v.id DESC LIMIT 21 OFFSET ".offset());
    render('Video review',title('Video review','Watch each clip before approval. Check the duration, ownership, relevance and privacy of everyone shown. Remove clips that break the rules.').rows('review-clips',[],$a,fn($v)=>clipBox62($v,true)));
}
// Parse bounded ISO BMFF boxes without invoking external programs.
function duration62(string $data,bool $inside=false):float {
    $end=strlen($data);
    for($i=0,$n=0;$i+8<=$end && $n<4096;$n++){
        $len=unpack('N',$data,$i)[1];$tag=substr($data,$i+4,4);
        if($len<8||$len>$end-$i)break;
        if(!$inside && $tag==='moov')return duration62(substr($data,$i+8,$len-8),true);
        if($inside && $tag==='mvhd' && $len>=32){
            $version=ord($data[$i+8]);
            if($version>1||($version===1&&$len<40))break;
            $pos=$i+($version?28:20);
            $scale=unpack('N',$data,$pos)[1];
            $ticks=unpack($version?'J':'N',$data,$pos+4)[1];
            return $scale>0?$ticks/$scale:0;
        }
        $i+=$len;
    }
    return 0;
}
function erase62(string $name):void {
    if(!preg_match('/^[a-f0-9]{32}$/D',$name))return;
    foreach(['mp4','jpg'] as $ext){
        $file=clipDir62().'/'.$name.'.'.$ext;
        if(is_file($file))unlink($file);
    }
}
function upload62():never {
    $u=user();$uid=(int)$u['id'];$kind='talent';$target=$uid;
    rate('clip-upload',(string)$uid,8,3600);
    if($u['role']==='buyer'){
        $kind='job';$target=integer(input('target'));
        findOrFail(one('SELECT id FROM jobs WHERE buyer_id=? AND id=?',[$uid,$target]));
    }elseif($u['role']!=='freelancer')fail(403,'Access denied.');
    $f=$_FILES['movie']??[];
    if(input('consent')!=='yes'||($f['error']??1)!==UPLOAD_ERR_OK||!is_uploaded_file($f['tmp_name'])||$f['size']>12582912)fail(422,'Choose an MP4 of up to 12 MiB.');
    $file=$f['tmp_name'];
    if((new \finfo(FILEINFO_MIME_TYPE))->file($file)!=='video/mp4'||file_get_contents($file,false,null,4,4)!=='ftyp')fail(422,'Choose an MP4 video.');
    $seconds=duration62(file_get_contents($file));
    if($seconds<=0||$seconds>30)fail(422,'Please export a standard MP4 of 30 seconds or less.');
    $dir=clipDir62();$name=bin2hex(random_bytes(16));
    if(!is_dir($dir)&&!mkdir($dir,0700)&&!is_dir($dir))fail(500,'Video storage is unavailable.');
    if(!move_uploaded_file($file,$dir.'/'.$name.'.mp4'))fail(500,'Video could not be saved.');
    try{
        $poster=$_FILES['poster']??[];
        if(function_exists('imagecreatefromjpeg')&&($poster['error']??1)===0&&$poster['size']<=200000&&is_uploaded_file($poster['tmp_name'])){
            $info=@getimagesize($poster['tmp_name']);
            if($info&&$info[2]===IMAGETYPE_JPEG&&max($info[0],$info[1])<=480&&($im=@imagecreatefromjpeg($poster['tmp_name'])))imagejpeg($im,$dir.'/'.$name.'.jpg',82);
        }
        $previous=tx(function()use($kind,$target,$uid,$name){
            $old=one('SELECT filename FROM z62_clips WHERE kind=? AND target=? FOR UPDATE',[$kind,$target]);
            run('REPLACE INTO z62_clips(kind,target,owner_id,filename) VALUES(?,?,?,?)',[$kind,$target,$uid,$name]);
            team62('moderator','A card video is ready for review.');
            return $old['filename']??'';
        });
    }catch(\Throwable $e){erase62($name);throw $e;}
    erase62($previous);flash('Video submitted for review.');go('clips');
}
function change62():never {
    $u=user();$admin=canAdmin($u,'jobs');$op=enum(input('change'),['approve','remove']);
    $old=tx(function()use($u,$admin,$op){
        $v=findOrFail(one('SELECT * FROM z62_clips WHERE id=? FOR UPDATE',[id()]));
        if(!$admin&&($op!=='remove'||$v['owner_id']!=$u['id']))fail(403,'Access denied.');
        if($op==='approve'){
            if($v['state']!=='pending')fail(409,'Already reviewed.');
            run("UPDATE z62_clips SET state='live' WHERE id=?",[id()]);
        }else run('DELETE FROM z62_clips WHERE id=?',[id()]);
        if($admin)notify((int)$v['owner_id'],'Your '.$v['kind'].' video was '.($op==='approve'?'approved.':'removed. Please review the terms before uploading again.'));
        return $op==='remove'?$v['filename']:'';
    });
    erase62($old);go($admin?'review-clips':'clips');
}
function videos62(string $html):string {
    if(!preg_match_all('/<!--clip-(job|talent)-([0-9]+)-->/', $html,$match,PREG_SET_ORDER))return $html;
    $items=[];$where=[];$values=[];
    foreach($match as [, $kind,$target]){
        $where[]='(kind=? AND target=?)';$values[]=$kind;$values[]=$target;
    }
    foreach(all("SELECT id,kind,target,filename FROM z62_clips WHERE state='live' AND (".implode(' OR ',$where).')',$values) as $v)$items[$v['kind'].'-'.$v['target']]=$v;
    return preg_replace_callback('/<!--clip-((?:job|talent)-[0-9]+)-->(.*?)<!--endclip-->/s',function($m)use($items){
        $v=$items[$m[1]]??null;if(!$v)return $m[2];
        $src=url('clip',['id'=>$v['id']]);
        $poster=is_file(clipDir62().'/'.$v['filename'].'.jpg')?'<img loading="lazy" alt="" src="'.e($src.'&poster=1').'">':'';
        return '<button type="button" class="z62-play" data-video="'.e($src).'" aria-label="'.browseLabel('Play video','Lire la vidéo').'">'.$poster.'<span>▶</span></button>';
    },$html);
}
function stream62():never {
    $v=findOrFail(one('SELECT * FROM z62_clips WHERE id=?',[id()]));
    $u=current();
    if(!$u||($u['id']!=$v['owner_id']&&!canAdmin($u,'jobs'))){
        if($v['state']!=='live')fail(404,'Unavailable.');
        if($v['kind']==='job')findOrFail(one('SELECT j.id FROM jobs j JOIN categories c ON c.id=j.category_id JOIN users u ON u.id=j.buyer_id LEFT JOIN market_job_details d ON d.job_id=j.id WHERE j.id=? AND j.buyer_id=? AND '.publicJobCondition(),[$v['target'],$v['owner_id']]));
        else findOrFail(one('SELECT u.id FROM users u WHERE u.id=? AND '.talentCondition(),[$v['target']]));
    }
    $poster=isset($_GET['poster']);
    file63(clipDir62().'/'.$v['filename'].($poster?'.jpg':'.mp4'),$poster);
}
function file63(string $path,bool $poster):never {
    session_write_close();
    if(!is_file($path))fail(404,'Unavailable.');
    header('Content-Type: '.($poster?'image/jpeg':'video/mp4'));header('Cache-Control: private, no-store');header('Accept-Ranges: bytes');
    $size=filesize($path);$start=0;$end=$size-1;
    if(isset($_SERVER['HTTP_RANGE'])){
        if(!preg_match('/^bytes=(\d+)-(\d*)$/D',$_SERVER['HTTP_RANGE'],$m)||($start=(int)$m[1])>$end||($m[2]!==''&&($end=min($end,(int)$m[2]))<$start)){
            http_response_code(416);header("Content-Range: bytes */$size");exit;
        }
        http_response_code(206);header("Content-Range: bytes $start-$end/$size");
    }
    header('Content-Length: '.($end-$start+1));
    $handle=fopen($path,'rb');fseek($handle,$start);
    for($remaining=$end-$start+1;$remaining>0&&!connection_aborted();){
        $chunk=fread($handle,min($remaining,65536));if(!$chunk)break;
        echo $chunk;$remaining-=strlen($chunk);
    }
    fclose($handle);exit;
}
