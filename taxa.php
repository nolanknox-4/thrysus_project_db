<?php
// taxa.php — browse life on Dionysus, organisms first.
// No ?clade= : each kingdom (Animals / Plants / Decomposers) with its organisms in a grid, and chips
// for its clades. ?clade=<id> : just that clade, its lineage, chips for the clades inside it, and
// every organism filed anywhere beneath it. Clades with nothing in them yet aren't shown.

$active = 'taxa';
include 'db_config.php';
include 'kingdoms.php';
include 'life-grid.php';

$tree = load_clade_tree($db_connect);
$clade_id = isset($_GET['clade']) ? (int) $_GET['clade'] : 0;
if ($clade_id && !isset($tree['taxa'][$clade_id])) {
    http_response_code(404); // before header.php prints anything
}

include 'header.php';

$counts = organism_counts($db_connect, $tree);
$kingdoms = kingdom_labels($db_connect);

if ($clade_id && !isset($tree['taxa'][$clade_id])) {
    echo "<div class='entry-main-text'><p class='body-text'>That clade doesn't exist. <a class='edit-link' href='taxa.php'>Browse all life &rarr;</a></p></div>";
    include 'footer.php';
    exit;
}

if ($clade_id) {

    // ---- one clade ----
    $clade = $tree['taxa'][$clade_id];
    $lineage = clade_lineage($tree, $clade_id);
    $organisms = organisms_in_clade($db_connect, $tree, $clade_id);
    $gloss = KINGDOM_GLOSS[$lineage[0]['category'] ?? ''] ?? '';
    ?>
    <div class="entry-breadcrumb taxa-crumbs">
        <a href="taxa.php">All life</a>
        <?php foreach (array_slice($lineage, 0, -1) as $c) { ?>
            &rsaquo; <a href="taxa.php?clade=<?php echo (int) $c['id']; ?>"><?php echo htmlspecialchars($c['name']); ?></a>
        <?php } ?>
    </div>
    <div class="fauna-head">
        <div class="fauna-title"><?php echo htmlspecialchars($clade['name']); ?></div>
        <div class="fauna-sub"><?php echo htmlspecialchars(ucfirst($clade['rank'] ?: 'clade')); ?><?php if ($gloss !== '') echo ' · ' . htmlspecialchars($gloss); ?> · <?php echo count($organisms); ?> organism<?php echo count($organisms) === 1 ? '' : 's'; ?></div>
        <?php if (trim($clade['description'] ?? '') !== '') { ?>
            <p class="taxa-lede"><?php echo htmlspecialchars($clade['description']); ?></p>
        <?php } ?>
        <a class="edit-link taxa-readmore" href="entry.php?id=<?php echo $clade_id; ?>">About <?php echo htmlspecialchars($clade['name']); ?> &rarr;</a>
    </div>
    <?php
    render_clade_chips($tree, $tree['children'][$clade_id] ?? [], $counts);
    render_sectioned_grid($tree, $clade_id, $organisms, $counts);

} else {

    // ---- every kingdom ----
    $first = true;
    foreach ($kingdoms as $category => $name) {
        // the kingdom's top-level clade(s): no parent, filed under this category
        $roots = array_keys(array_filter($tree['taxa'], function ($t) use ($category) {
            return !$t['parent_taxon_id'] && $t['category'] === $category;
        }));
        $organisms = [];
        $chip_ids = [];
        foreach ($roots as $root) {
            $organisms = array_merge($organisms, organisms_in_clade($db_connect, $tree, $root));
            $chip_ids = array_merge($chip_ids, $tree['children'][$root] ?? []);
        }
        usort($organisms, function ($a, $b) { return strcasecmp($a['common_name'], $b['common_name']); });
        $n = count($organisms);
        $title_link = count($roots) === 1 ? 'taxa.php?clade=' . $roots[0] : '';
        ?>
        <div id="<?php echo $category; ?>" class="taxa-kingdom<?php echo $first ? ' taxa-kingdom-first' : ''; ?>">
            <div class="fauna-head">
                <div class="fauna-title">
                    <?php echo $title_link !== '' ? "<a class='taxa-title-link' href='" . $title_link . "'>" . htmlspecialchars($name) . "</a>" : htmlspecialchars($name); ?>
                </div>
                <div class="fauna-sub"><?php echo htmlspecialchars(KINGDOM_GLOSS[$category]); ?> · <?php echo $n; ?> organism<?php echo $n === 1 ? '' : 's'; ?></div>
            </div>
            <?php
            render_clade_chips($tree, $chip_ids, $counts);
            $empty = 'No ' . strtolower(KINGDOM_GLOSS[$category]) . ' catalogued yet.';
            // one kingdom group (the usual case): sectioned by its phyla; several: one plain grid
            count($roots) === 1
                ? render_sectioned_grid($tree, $roots[0], $organisms, $counts, 'taxa', $empty)
                : render_organism_grid($tree, $organisms, $empty);
            ?>
        </div>
        <?php
        $first = false;
    }

    // species with no clade (or one that's since been deleted) would otherwise vanish from the
    // page, so they get their own section until they're filed somewhere
    $known = array_keys($tree['taxa']);
    $unfiled = array_values(array_filter(
        $db_connect->execute_query("SELECT id, common_name, scientific_name, species_image, status, taxon_id FROM species ORDER BY common_name")->fetch_all(MYSQLI_ASSOC),
        function ($s) use ($known) { return !in_array((int) $s['taxon_id'], $known, true); }
    ));
    $unfiled = with_plate_spots($db_connect, $unfiled);
    if ($unfiled) { ?>
        <div id="unclassified" class="taxa-kingdom">
            <div class="fauna-head">
                <div class="fauna-title">Unclassified</div>
                <div class="fauna-sub">Not yet placed in a clade · <?php echo count($unfiled); ?> organism<?php echo count($unfiled) === 1 ? '' : 's'; ?></div>
            </div>
            <?php render_organism_grid($tree, $unfiled); ?>
        </div>
    <?php }
}

include 'footer.php';
