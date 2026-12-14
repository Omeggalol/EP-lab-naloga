<?php

function jePrastevilo($n){
    for ($st = 2; $st * $st <= $n; $st++) {
        if ($n % $st == 0) {
            return false;
        }
    }
    return true;
}

$prastevila =[];


for ($i = 2; $i <= 1000; $i++) {
    
    if(jePrastevilo($i)){
        $vsota=0;
        $n = $i;
        
        while ($n > 0) {
            $vsota += $n%10;
            $n = (int) ($n / 10);
        }
        $prastevila[$i] = $vsota;
    }
}

arsort($prastevila);
foreach ($prastevila as $p => $vsota) {
    echo "$p\n";
}