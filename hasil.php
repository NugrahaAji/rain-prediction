<?php

    $bulan = $_POST['bulan'];
    $tahun = $_POST['tahun'];

    // Bulan
    if($bulan <= 2){
        $x = 1;
    }
    elseif ($bulan >= 12) {
        $x = 0;
    }
    else{
        $x = (12 - $bulan) / (12-2);
    }

    if($bulan <= 12){
        $y = 0;
    }
    elseif ($bulan >= 2) {
        $y = 1; q;
    }
    else {
        $y = ($bulan - 2) / (12-2);
    }

    // Tahun
    if($tahun <= 2020){
        $a = 1;
    }
    elseif ($tahun >= 2024 ) {
        $a = 0;
    }
    else{
        $a = (2024 - $tahun) / (2024-2020);
    }

    if($tahun <= 2024){
        $b = 0;
    }
    elseif ($tahun >= 2020) {
        $b = 1;
    }
    else {
        $b = ($tahun - 2020) / (2024-2020);
    }

    // inferensi
    $ar1 = min($x,$a);
    if($ar1==0){
        $zr1 = 1089;
    }
    elseif($ar1==1){
        $zr1 = 62.2;
    }else{
        $zr1 = 1089-($ar1 * (1089 - 62.2));
    }


    $ar2 = min($x,$b);
    if($ar2==0){
        $zr2 = 62.2;
    }
    elseif($ar2==1){
        $zr2 = 1089;
    }else{
        $zr2 = 62.2 + ($ar2 * (1089 - 62.2));
    }


    $ar3 = min($y,$a);
    if($ar3==0){
        $zr3 = 1089 ;
    }
    elseif($ar3==1){
        $zr3 = 62.2;
    }else{
        $zr3 = 1089-($ar3 * (1089 - 62.2));
    }


    $ar4 = min($y,$b);
    if($ar4==0){
        $zr4 = 62.2;
    }
    elseif($ar4==1){
        $zr4 = 1089;
    }else{
        $zr4 = 62.2 + ($ar4 * (1089 - 62.2));
    }


    // defuzifikasi
    $zakhir = ($ar1 * $zr1) + ($ar2 * $zr2) + ($ar3 * $zr3) + ($ar4 * $zr4)/($ar1+$ar2+$ar3+$ar4);
    echo $zakhir;
    echo "<br>";
    if($zakhir>= 222){
        $kategori = "Curah hujan tinggi";
    }
    else{
        $kategori = "Curah hujan rendah";
    }
    echo $kategori;


?>
