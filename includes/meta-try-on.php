<?php
const RK_TRY_ON_UPLOAD_MB = 5;

function rk_meta_try_on_key(PDO $pdo): string {
    return (string)$pdo->query('SELECT api_key FROM meta_try_on_settings WHERE id = 1')->fetchColumn();
}

function rk_try_on_reference_paths(array $paths): array {
    $garments = [];
    $other = [];
    foreach (array_unique(array_filter($paths)) as $path) {
        // The catalogue pairs its model shots with a garment-only "static" view.
        if (preg_match('~(?:^|[-_ ])(?:static|folded|flat[-_ ]?lay)(?=[-_. ]|$)~i', basename($path))) {
            $garments[] = $path;
        } else {
            $other[] = $path;
        }
    }
    return array_merge($garments, $other);
}

function rk_try_on_edit_payload(string $portrait, string $garment): string {
    $interiors = [
        'a sunlit room with ivory plaster walls, a tall window with linen curtains, and a leafy plant beside a pale wood floor',
        'a quiet handloom studio with a wooden loom and shelves of folded fabric softly out of focus behind the subject',
        'a warm dressing room with a sand-coloured wall, woven baskets and a terracotta pot near the edge of a jute rug',
    ];
    $interior = $interiors[array_rand($interiors)];
    return json_encode([
        'model' => 'muse-image-1.0',
        'prompt' => 'Edit the person in image 1 into a full-length saree try-on. Use their face as photographed: retain the shape and proportions of their features, natural skin tone and texture, hairline, hairstyle and expression. Keep the original makeup and visible facial details. Use image 2 only for the clothing: match the saree colour, weave, motifs, border, pallu and blouse. If a person appears in image 2, disregard their face, hair and expression. Extend the portrait to show a natural standing pose, with the whole head, pallu, front pleats, hem and both feet in frame. '
            . "Replace the original background with a photographically realistic interior: {$interior}. "
            . 'Match the room daylight to the light already on the face in image 1. Keep background furnishings softly out of focus and clear of the saree silhouette. Ground the feet on the floor with a soft contact shadow. No beauty retouching or text.',
        'images' => [['image_url' => $portrait], ['image_url' => $garment]],
        'n' => 1,
        'size' => '1024x1536',
        'output_format' => 'png',
    ], JSON_THROW_ON_ERROR);
}
