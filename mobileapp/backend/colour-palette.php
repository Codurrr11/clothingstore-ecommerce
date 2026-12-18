<?php

function rk_mobile_colour_palette(string $name): array {
    // Match the storefront tones, with specific shades before generic colour names.
    $shades = [
        'half white' => '#f4efe4', 'off white' => '#f4efe4', 'white' => '#ffffff', 'cream' => '#f1e6cc', 'beige' => '#e4d3b4',
        'greyish blue' => '#7d93a8', 'ash' => '#b9b6b0', 'grey' => '#9a9a9a', 'gray' => '#9a9a9a', 'snuff' => '#a58a6a', 'black' => '#1d1d1d',
        'lemon yellow' => '#f3e35a', 'lime yellow' => '#d9e04a', 'mustard' => '#d1a225', 'golden yellow' => '#e5b437', 'yellow' => '#f2c94c',
        'orange' => '#ec7a2c', 'tomato red' => '#e2523b', 'red' => '#c62a2f', 'maroon' => '#6d1a24', 'wine' => '#6b1f33', 'grape' => '#5d2a4f',
        'magenta' => '#c2177b', 'rami pink' => '#d94f8a', 'baby pink' => '#f4c0cf', 'pastel pink' => '#f2c6cf', 'light pink' => '#f5c2cc',
        'peach' => '#f6b99a', 'mauve' => '#b5799b', 'pink' => '#e86a97', 'lavender' => '#b9a6d8', 'purple' => '#6b3a8c',
        'navy blue' => '#1f2f5a', 'royal blue' => '#2848a0', 'peacock blue' => '#0f6f86', 'rama blue' => '#1b8a9a', 'sky blue' => '#68b4e5',
        'ice blue' => '#cfe7f2', 'sea blue' => '#4a9fc0', 'teal' => '#14716f', 'copper sulphate' => '#1a73a8', 'blue' => '#2f6fc0',
        'mehandi' => '#7a7d2b', 'parrot green' => '#7cc242', 'pista' => '#b7d48c', 'sea green' => '#2e9e83', 'rama green' => '#16867a',
        'peacock green' => '#0f7a5f', 'bottle green' => '#0f4d33', 'army green' => '#55603a', 'neon green' => '#7cf04a', 'dark green' => '#1c5a35',
        'pachi' => '#2f8a4a', 'green' => '#2f8a4a', 'brown' => '#6b4228',
    ];

    $tones = [];
    foreach (preg_split('/\s+(?:with|and)\s+|\s*[,&]\s*/i', strtolower($name)) as $part) {
        foreach ($shades as $shade => $hex) {
            if (!str_contains($part, $shade)) continue;
            $tones[$hex] = $hex;
            break;
        }
        if (count($tones) === 2) break;
    }
    return array_values($tones);
}
