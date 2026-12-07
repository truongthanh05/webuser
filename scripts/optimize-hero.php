<?php

// Lossy web encoding only; the original artwork is kept unchanged.
$image = imagecreatefrompng(__DIR__.'/../resources/artwork/hero-source.png');
imagewebp($image, __DIR__.'/../public/images/hero.webp', 86);
imagedestroy($image);
echo 'hero.webp: '.filesize(__DIR__.'/../public/images/hero.webp')." bytes\n";
