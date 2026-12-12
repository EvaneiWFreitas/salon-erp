<?php
$faviconPath = (string) setting('salon_favicon', '');
if ($faviconPath === '') {
    $faviconPath = (string) setting('salon_logo', '');
}
$faviconUrl = $faviconPath !== '' ? upload_url($faviconPath) : null;
?>
<?php if ($faviconUrl !== null): ?>
    <link rel="icon" href="<?= e($faviconUrl) ?>">
<?php else: ?>
    <link rel="icon" href="data:image/svg+xml,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 64 64%22><rect width=%2264%22 height=%2264%22 rx=%2216%22 fill=%22%237028d8%22/><text x=%2232%22 y=%2245%22 font-family=%22Georgia,serif%22 font-size=%2238%22 fill=%22%23ffffff%22 text-anchor=%22middle%22>B</text></svg>">
<?php endif; ?>
