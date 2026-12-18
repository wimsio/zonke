<?php
declare(strict_types=1);
namespace Zonke;

// Fixed QR Model 2, version 8, medium error correction, byte mode, mask 0.
// No file output, network requests, image libraries or browser scripts.
final class SetupQr752 {
    private static function mul(int $a,int $b):int {
        $v=0;
        while($b){
            if($b&1)$v^=$a;
            $a=($a<<1)^(($a&128)?0x11d:0);
            $b>>=1;
        }
        return $v;
    }

    private static function stream(string $payload):string {
        if(strlen($payload)>152)throw new \LengthException('QR payload too long');
        $bits=sprintf('0100%08b',strlen($payload));
        foreach(unpack('C*',$payload) as $byte)$bits.=sprintf('%08b',$byte);
        $bytes=array_map('bindec',str_split($bits.'0000',8));
        for($i=0;count($bytes)<154;$i++)$bytes[]=($i%2)?17:236;

        // Reed-Solomon generator and four interleaved blocks.
        $gen=[1];$root=1;
        for($i=0;$i<22;$i++){
            $gen[]=0;
            for($j=$i+1;$j>0;$j--)$gen[$j]^=self::mul($gen[$j-1],$root);
            $root=self::mul($root,2);
        }
        $data=$ecc=[];
        foreach([38,38,39,39] as $size){
            $block=array_splice($bytes,0,$size);
            $data[]=$block;
            $rem=array_fill(0,22,0);
            foreach($block as $byte){
                $factor=array_shift($rem)^$byte;
                $rem[]=0;
                for($j=0;$j<22;$j++)$rem[$j]^=self::mul($gen[$j+1],$factor);
            }
            $ecc[]=$rem;
        }
        $bits='';
        foreach([$data,$ecc] as $blocks){
            for($i=0;$i<count($blocks[3]);$i++)foreach($blocks as $block)
                if(isset($block[$i]))$bits.=sprintf('%08b',$block[$i]);
        }
        return $bits;
    }

    public static function svg(string $payload):string {
        $bits=self::stream($payload);
        $grid=array_fill(0,49,array_fill(0,49,null));
        for($i=0;$i<49;$i++)$grid[$i][6]=$grid[6][$i]=1-($i%2);
        foreach([[3,3],[45,3],[3,45]] as [$cx,$cy]){
            for($x=max(0,$cx-4);$x<=min(48,$cx+4);$x++)
                for($y=max(0,$cy-4);$y<=min(48,$cy+4);$y++)
                    $grid[$y][$x]=(int)in_array(max(abs($x-$cx),abs($y-$cy)),[0,1,3],true);
        }
        foreach([[6,24],[24,6],[24,24],[24,42],[42,24],[42,42]] as [$cx,$cy]){
            for($dx=-2;$dx<=2;$dx++)for($dy=-2;$dy<=2;$dy++)
                $grid[$cy+$dy][$cx+$dx]=(int)(max(abs($dx),abs($dy))!==1);
        }
        for($i=0;$i<18;$i++){
            $a=38+$i%3;$b=intdiv($i,3);
            $grid[$a][$b]=$grid[$b][$a]=(0x85bc>>$i)&1;
        }
        $pos=[0,1,2,3,4,5,7,8];
        for($i=0;$i<15;$i++){
            $bit=(0x5412>>$i)&1;
            if($i<8)$grid[$pos[$i]][8]=$grid[8][48-$i]=$bit;
            else $grid[8][$pos[14-$i]]=$grid[34+$i][8]=$bit;
        }
        $grid[41][8]=1;
        $n=0;$up=true;
        for($right=48;$right>0;$right-=2){
            if($right===6)$right--;
            for($row=0;$row<49;$row++){
                $y=$up?48-$row:$row;
                for($x=$right;$x>=$right-1;$x--){
                    if($grid[$y][$x]!==null)continue;
                    $grid[$y][$x]=(int)$bits[$n++]^(int)(($x+$y)%2===0);
                }
            }
            $up=!$up;
        }
        if($n!==strlen($bits))throw new \LogicException('QR size mismatch');
        $path='';
        foreach($grid as $y=>$row){
            for($x=0;$x<49;){
                if(!$row[$x]){$x++;continue;}
                $start=$x;
                while($x<49&&$row[$x])$x++;
                $len=$x-$start;
                $path.='M'.($start+4).' '.($y+4).'h'.$len.'v1h-'.$len.'z';
            }
        }
        return '<svg xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Scan with your authenticator app" width="100%" height="228" viewBox="0 0 57 57" preserveAspectRatio="xMinYMid meet" shape-rendering="crispEdges"><rect width="57" height="57" fill="#fff"/><path fill="#000" d="'.$path.'"/></svg>';
    }
}

function setupPanel752(array $u,string $key):string {
    $label=rawurlencode(str_replace(':','-',$u['email']));
    $options='?secret='.$key.'&issuer=Zonke&algorithm=SHA1&digits=6&period=30';
    $prefix='otpauth://totp/Zonke:';
    if(strlen($prefix.$label.$options)>152)$label='Account-'.(int)$u['id'];
    $svg=SetupQr752::svg($prefix.$label.$options);
    return box('<h2>Set up your authenticator</h2>'
        .'<p>Open your authenticator app, add an account and choose <strong>Scan a QR code</strong>.</p>'
        .$svg.'<p>Keep this QR code and setup key private. Setup expires 10 minutes after you start.</p>'
        .'<details><summary>Using the same phone? Enter the setup key manually</summary>'
        .'<p>Add a time-based account named '.e('Zonke / '.rawurldecode($label)).'. Use SHA-1, six digits and a 30-second interval.</p>'
        .'<code class="setup-key">'.e($key).'</code></details>'
        .'<h3>Confirm setup</h3><p>Enter your password again and the six-digit code shown in your app.</p>'
        .form('mfa-enable',field('current_password','Current password','','password')
        .'<label>Authenticator code<input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required></label>',
        'Enable two-factor authentication'));
}
