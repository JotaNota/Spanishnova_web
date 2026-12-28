<?php
/**
 * Fingerprint of a lesson's words, ignoring markup, spacing and punctuation.
 * It stays the same when WordPress reformats a post and changes when a person edits its text.
 */
function sn_lesson_text_sha256($html) {
    $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return hash('sha256', mb_strtolower(preg_replace('/[^\p{L}\p{N}]+/u', '', $text), 'UTF-8'));
}
