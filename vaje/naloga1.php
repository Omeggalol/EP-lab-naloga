<?php

function jePrastevilo($n){
    for ($st = 2; $st * $st <= $n; $st++) {
        if ($n % $st == 0) {
            return false;
        }
    }
    return true;
}

for ($i = 2; $i <= 1000; $i++) {
    
    if(jePrastevilo($i)){
        echo "$i\n";
    }
}