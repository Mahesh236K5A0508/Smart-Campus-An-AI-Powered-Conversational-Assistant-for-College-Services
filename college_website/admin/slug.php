<?php
// Converts any string into a URL-friendly slug
function makeSlug($text) {
    $text = strtolower($text);
    $text = trim($text);
    $text = preg_replace('/[^a-z0-9 ]/', '', $text); // remove symbols
    $text = preg_replace('/\s+/', '-', $text);       // spaces → -
    return $text;
}
?>
