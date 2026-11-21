<?php

/**
 * Escape a value for HTML text and attributes. Existing entities are kept as they are,
 * because older rows (e.g. u_page) were stored already entity-encoded.
 * A global function on purpose: templates use it everywhere as <?=e(...)?>.
 */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', false);
}
