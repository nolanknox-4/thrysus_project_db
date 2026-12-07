<?php
// glossary.php — the words the archive uses, A to Z.
// Terms are one editable block (site_text slug "glossary.terms"), one per line as "Term: definition",
// in any order: the page sorts them and groups them by first letter. Each term gets an anchor, so
// other pages can link straight to it: glossary.php#term-nivean-collapse

$active = 'glossary';
include 'header.php';
include 'db_config.php';
include 'glossary-terms.php'; // also brings in site-text.php

// the letter a term files under: A–Z, or # for anything starting with a number or symbol
function term_letter($term)
{
    $first = strtoupper(substr(ltrim($term, " \t\"'(“‘"), 0, 1));
    return ctype_alpha($first) ? $first : '#';
}

$raw = site_text($db_connect, 'glossary.terms', '');
$by_letter = [];
foreach (glossary_terms($db_connect) as [$term, $definition]) {
    $by_letter[term_letter($term)][] = [$term, $definition];
}
// A to Z, then # (numbers and symbols) last
uksort($by_letter, function ($a, $b) { return ($a === '#') <=> ($b === '#') ?: strcmp($a, $b); });
foreach ($by_letter as &$terms) {
    usort($terms, function ($a, $b) { return strnatcasecmp($a[0], $b[0]); });
}
unset($terms);
$total = array_sum(array_map('count', $by_letter));
?>

<div class="entry-header">
    <h1 class="entry-title">Glossary</h1>
    <?php if ($total) { ?>
        <div class="entry-sci"><?php echo $total; ?> term<?php echo $total === 1 ? '' : 's'; ?></div>
    <?php } ?>
</div>

<div class="entry-body entry-body-full">
    <div class="entry-main-text">

        <?php editable_text($db_connect, 'glossary.intro', '', 'body-text', 'An optional line or two above the list.'); ?>

        <?php if ($total) { ?>
            <div class="glossary-tools">
                <input class="glossary-filter" type="search" id="glossary-filter" placeholder="filter terms" aria-label="Filter terms">
                <nav class="glossary-letters" aria-label="Jump to letter">
                    <?php foreach (array_keys($by_letter) as $letter) { ?>
                        <a href="#letter-<?php echo $letter === '#' ? 'num' : $letter; ?>"><?php echo $letter; ?></a>
                    <?php } ?>
                </nav>
            </div>
        <?php } ?>

        <!-- the whole list is one editable block: click ✎ to add, change or remove terms -->
        <div class="editable"<?php echo edit_attrs('glossary.terms', $raw, 'One term per line, as  Term: definition  (any order; it sorts itself)'); ?>>
            <?php if (!$total) { ?>
                <p class="body-text <?php echo is_editor() ? 'placeholder' : ''; ?>">
                    <?php echo is_editor() ? 'No terms yet. Add them one per line, e.g. Nivean Collapse: the mass extinction that ended the Paleogian.' : 'No terms yet.'; ?>
                </p>
            <?php } ?>
            <?php foreach ($by_letter as $letter => $terms) { ?>
                <section class="glossary-group" id="letter-<?php echo $letter === '#' ? 'num' : $letter; ?>">
                    <div class="section-heading"><?php echo $letter; ?></div>
                    <dl class="glossary-list">
                        <?php foreach ($terms as [$term, $definition]) { ?>
                            <div class="glossary-item" id="<?php echo term_anchor($term); ?>">
                                <dt><a class="glossary-term" href="#<?php echo term_anchor($term); ?>"><?php echo htmlspecialchars($term); ?></a></dt>
                                <dd><?php echo htmlspecialchars($definition); ?></dd>
                            </div>
                        <?php } ?>
                    </dl>
                </section>
            <?php } ?>
            <p class="body-text glossary-nomatch" id="glossary-nomatch" hidden>No terms match.</p>
        </div>

    </div>
</div>

<?php if ($total) { ?>
<script>
// filter as you type: hides terms whose name and definition don't contain the text, and any letter left empty
(function () {
    const input = document.getElementById('glossary-filter');
    const none = document.getElementById('glossary-nomatch');
    input.addEventListener('input', function () {
        const q = input.value.trim().toLowerCase();
        let shown = 0;
        document.querySelectorAll('.glossary-group').forEach(function (group) {
            let inGroup = 0;
            group.querySelectorAll('.glossary-item').forEach(function (item) {
                const hit = q === '' || item.textContent.toLowerCase().includes(q);
                item.hidden = !hit;
                if (hit) inGroup++;
            });
            group.hidden = inGroup === 0;
            shown += inGroup;
        });
        none.hidden = shown > 0;
    });
})();
</script>
<?php } ?>

<?php include 'footer.php'; ?>
