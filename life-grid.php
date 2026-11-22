<?php
// life-grid.php — the creature-first view of the tree, shared by taxa.php and clade pages (entry.php).
// Organisms (species) are what's shown; clades are just the way to narrow them down. Ranks don't
// matter here: a clade can sit at any depth, and everything below it, however deep, counts as "in" it.

// every taxon, keyed by id, plus a list of each one's child ids. The tree is small, so one query
// and walking it in PHP is simpler (and faster) than a query per level.
function load_clade_tree($db_connect)
{
    $taxa = [];
    $children = [];
    foreach ($db_connect->execute_query("SELECT id, name, rank, parent_taxon_id, category, colour_hex, description FROM taxa ORDER BY name")->fetch_all(MYSQLI_ASSOC) as $t) {
        $taxa[(int) $t['id']] = $t;
    }
    foreach ($taxa as $id => $t) {
        $pid = (int) $t['parent_taxon_id'];
        if ($pid && isset($taxa[$pid])) {
            $children[$pid][] = $id;
        }
    }
    return ['taxa' => $taxa, 'children' => $children];
}

// a clade's id plus every clade nested under it, at any depth
function clade_and_descendants($tree, $id)
{
    $ids = [$id];
    $stack = [$id];
    while ($stack) {
        foreach ($tree['children'][array_pop($stack)] ?? [] as $child) {
            $ids[] = $child;
            $stack[] = $child;
        }
    }
    return $ids;
}

// the root-most clade first, down to (and including) $id
function clade_lineage($tree, $id)
{
    $path = [];
    $seen = [];
    while ($id && isset($tree['taxa'][$id]) && !isset($seen[$id])) {
        $seen[$id] = true; // guards against a parent loop typed into admin
        array_unshift($path, $tree['taxa'][$id]);
        $id = (int) $tree['taxa'][$id]['parent_taxon_id'];
    }
    return $path;
}

// every species filed anywhere under the given clade
function organisms_in_clade($db_connect, $tree, $id)
{
    $ids = clade_and_descendants($tree, $id);
    $marks = implode(',', array_fill(0, count($ids), '?'));
    return $db_connect->execute_query(
        "SELECT id, common_name, scientific_name, species_image, status, taxon_id FROM species WHERE taxon_id IN ($marks) ORDER BY common_name",
        $ids
    )->fetch_all(MYSQLI_ASSOC);
}

// how many species sit under each clade (at any depth), so empty clades can be left out
function organism_counts($db_connect, $tree)
{
    $direct = [];
    foreach ($db_connect->execute_query("SELECT taxon_id, COUNT(*) AS n FROM species WHERE taxon_id IS NOT NULL GROUP BY taxon_id")->fetch_all(MYSQLI_ASSOC) as $r) {
        $direct[(int) $r['taxon_id']] = (int) $r['n'];
    }
    $counts = [];
    foreach ($tree['taxa'] as $id => $t) {
        $n = 0;
        foreach (clade_and_descendants($tree, $id) as $d) {
            $n += $direct[$d] ?? 0;
        }
        $counts[$id] = $n;
    }
    return $counts;
}

// a row of clade chips. $link: 'taxa' (filter the browse page) or 'entry' (open the clade's page).
// Empty clades are left out unless $show_empty (a clade's own page lists all of its sub-clades).
function render_clade_chips($tree, $ids, $counts, $link = 'taxa', $all_href = '', $show_empty = false)
{
    if (!$show_empty) {
        $ids = array_values(array_filter($ids, function ($id) use ($counts) { return ($counts[$id] ?? 0) > 0; }));
    }
    if (!$ids && $all_href === '') {
        return;
    }
    echo "<div class='clade-chips'>";
    if ($all_href !== '') {
        echo "<a class='clade-chip active' href='" . htmlspecialchars($all_href, ENT_QUOTES) . "'>All</a>";
    }
    foreach ($ids as $id) {
        $t = $tree['taxa'][$id];
        $href = $link === 'entry' ? 'entry.php?id=' . $id : 'taxa.php?clade=' . $id;
        $dot = preg_match('/^#[0-9a-fA-F]{6}$/', $t['colour_hex'] ?? '') ? "<span class='clade-chip-dot' style='background:" . $t['colour_hex'] . "'></span>" : '';
        $n = (int) ($counts[$id] ?? 0);
        echo "<a class='clade-chip' href='" . $href . "'>" . $dot . htmlspecialchars($t['name'])
           . ($n > 0 ? " <span class='clade-chip-count'>" . $n . "</span>" : '') . "</a>";
    }
    echo "</div>";
}

// the grid of organism cards: picture, name (dagger if extinct), scientific name, the clade it's filed in
function render_organism_grid($tree, $organisms, $empty_text = 'Nothing catalogued here yet.')
{
    if (!$organisms) {
        echo "<p class='organism-empty'>" . htmlspecialchars($empty_text) . "</p>";
        return;
    }
    echo "<div class='plate-grid organism-grid'>";
    foreach ($organisms as $o) {
        $href = 'entry.php?type=species&id=' . (int) $o['id'];
        $clade = $tree['taxa'][(int) $o['taxon_id']]['name'] ?? '';
        echo "<a class='plate-card organism-card' href='" . $href . "'>";
        if (!empty($o['species_image'])) {
            echo "<div class='illus-card-img'><img src='images/" . htmlspecialchars($o['species_image']) . "' alt='" . htmlspecialchars($o['common_name']) . "' loading='lazy'></div>";
        } else {
            echo "<div class='illus-card-img organism-noimg'><span>No image yet</span></div>";
        }
        echo "<div class='plate-card-body'>";
        echo "<div class='phylum-name'>" . htmlspecialchars($o['common_name'])
           . ($o['status'] === 'extinct' ? " <span class='clado-dagger' title='Extinct'>&dagger;</span>" : '') . "</div>";
        if (!empty($o['scientific_name'])) {
            echo "<div class='organism-sci'>" . htmlspecialchars($o['scientific_name']) . "</div>";
        }
        if ($clade !== '') {
            echo "<div class='phylum-code'>" . htmlspecialchars($clade) . "</div>";
        }
        echo "</div></a>";
    }
    echo "</div>";
}
