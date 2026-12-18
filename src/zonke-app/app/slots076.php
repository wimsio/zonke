<?php
declare(strict_types=1);
namespace Zonke;
function slotForm76(int $i,array $a):string {
    $asset=$a['asset']??'';
    $fields=field('sponsor','Sponsor',$a['sponsor']??'','text',false).field('headline','Message',$a['headline']??'','text',false)
        .field('destination','HTTPS destination',$a['destination']??'','url',false).field('expires','Last day',$a['expires']??'','date',false);
    if($asset!=='')$fields.='<img width="144" loading="lazy" src="'.e(url('slot-image',['id'=>$i,'v'=>$asset])).'" alt="Current advert"><label class="check"><input type="checkbox" name="remove_image" value="1"> Remove current image</label>';
    $fields.='<label>Advert image · JPEG, PNG or WebP up to 3 MiB<input type="file" name="creative" accept="image/jpeg,image/png,image/webp"></label>';
    return box('<h2>'.e(slot63($i)).'</h2>'.form('ad-save',$fields,'Save slot',['id'=>$i],true));
}
function slotImage76():never {
    if(!ready761('images'))fail(404,'Image unavailable.');
    $row=findOrFail(one('SELECT i.asset,a.expires FROM z76_slot_images i JOIN z62_ads a ON a.slot=i.slot WHERE i.slot=?',[integer(id(),1,8)]));
    if($row['expires']<gmdate('Y-m-d')&&!canAdmin(current(),'content'))fail(404,'Advert expired.');
    if(!preg_match('/^[a-f0-9]{32}$/D',$row['asset']))fail(404,'Image unavailable.');
    file63(folder63().'/'.$row['asset'],true);
}
function approval76(array $r):string {
    static $occupied=null;
    if($occupied===null){
        $occupied=[];
        foreach(all('SELECT slot,sponsor,expires FROM z62_ads WHERE expires>=UTC_DATE()') as $a)
            $occupied[$a['slot']]='Owner advert '.$a['sponsor'].' runs through '.$a['expires'].' UTC.';
        foreach(all("SELECT slot,id,state,ends,reviewed_at FROM z63_campaigns WHERE (state='live' AND ends>?) OR (state='approved' AND reviewed_at>?)",[time(),time()-172800]) as $a)
            $occupied[$a['slot']]='Campaign #'.$a['id'].' is '.($a['state']==='live'?'live':'reserved').' until '.gmdate('d M Y H:i',$a['state']==='live'?$a['ends']:$a['reviewed_at']+172800).' UTC.';
    }
    $slot=(int)$r['slot'];$free=[];
    for($i=1;$i<=8;$i++)if(!isset($occupied[$i]))$free[$i]=slot63($i);
    $msg=isset($occupied[$slot])?text(slot63($slot).' is busy. '.$occupied[$slot]):'';
    if(!$free)return $msg.text('All eight slots are occupied. This request stays pending until a position is free.');
    if($msg)$msg.=text('Confirm another position with the advertiser before approving. The package and price stay the same.');
    $fields=selectField('position','Reserve position',($msg?[''=>'Choose an available position']:[])+$free,(string)$slot);
    return $msg.form('ad-decision',hidden('op','approve').$fields,'Approve and reserve for 48 hours',['id'=>$r['id']]);
}
