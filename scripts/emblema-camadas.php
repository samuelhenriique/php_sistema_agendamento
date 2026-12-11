<?php
// Separa a pistola e a politriz da logo em camadas e tapa o lugar delas no fundo.
// Uso: php scripts/emblema-camadas.php public/images/logo-emblema.webp public/images/emblema
[$src, $out] = [$argv[1], $argv[2]];
$img = imagecreatefromwebp($src);
imagesavealpha($img, true);
$w = imagesx($img); $h = imagesy($img);
[$cx, $cy, $r] = [269, 292, 254]; // disco preto da logo

$parts = [
    'pistola' => [12,82, 50,78, 140,116, 152,128, 152,160, 126,168, 106,172, 102,200, 98,234, 52,238, 32,216, 22,170, 10,120],
    'politriz' => [452,316, 522,316, 534,334, 534,396, 444,396, 438,368],
];

$base = imagecreatetruecolor($w, $h);
imagealphablending($base, false); imagesavealpha($base, true);
imagecopy($base, $img, 0, 0, 0, 0, $w, $h);
$clear = imagecolorallocatealpha($base, 0, 0, 0, 127);
$ink = imagecolorallocatealpha($base, 6, 5, 7, 0);

foreach ($parts as $name => $poly) {
    $mask = imagecreatetruecolor($w, $h);
    imagefilledpolygon($mask, $poly, imagecolorallocate($mask, 255, 255, 255));
    $layer = imagecreatetruecolor($w, $h);
    imagealphablending($layer, false); imagesavealpha($layer, true);
    imagefill($layer, 0, 0, imagecolorallocatealpha($layer, 0, 0, 0, 127));
    for ($y = 0; $y < $h; $y++) for ($x = 0; $x < $w; $x++) {
        if (imagecolorat($mask, $x, $y) === 0) continue;
        imagesetpixel($layer, $x, $y, imagecolorat($img, $x, $y));
        imagesetpixel($base, $x, $y, hypot($x - $cx, $y - $cy) < $r ? $ink : $clear);
    }
    imagewebp($layer, "$out/$name.webp", 90);
}
imagewebp($base, "$out/base.webp", 90);
