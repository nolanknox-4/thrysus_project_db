<?php
// glossary-terms.php — reading the glossary, shared by glossary.php and the search (search.php,
// search-suggest.php). The terms are one site_text block, "glossary.terms": one "Term: definition"
// per line, in any order.

require_once __DIR__ . '/site-text.php';

// every term as [term, definition], in the order they were typed
function glossary_terms($db_connect)
{
    return array_values(array_filter(
        text_rows($db_connect, 'glossary.terms', ''),
        function ($row) { return $row[0] !== ''; }
    ));
}

// "Nivean Collapse" -> "term-nivean-collapse": the term's anchor on the glossary page
function term_anchor($term)
{
    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($term)), '-');
    return 'term-' . ($slug !== '' ? $slug : substr(md5($term), 0, 8));
}

// a link straight to the term on the glossary page
function term_link($term)
{
    return 'glossary.php#' . term_anchor($term);
}
