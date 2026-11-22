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
    return with_plate_spots($db_connect, $db_connect->execute_query(
        "SELECT id, common_name, scientific_name, species_image, status, taxon_id FROM species WHERE taxon_id IN ($marks) ORDER BY common_name",
        $ids
    )->fetch_all(MYSQLI_ASSOC));
}

// ---- plate close-ups ----
// An entry with no picture of its own borrows one from a plate it's pictured in: zoomed in on the
// spot where it was pinned (the hotspot placed in admin), or the whole plate if it has no pin.

// how far in a close-up zooms, as a % of the frame's width. A card is small, so it zooms further;
// an entry's wide frame shows a bit more of the creature's surroundings
const PLATE_ZOOM = 260;
const PLATE_ZOOM_HERO = 170;

// where each subject appears on a plate: [subject id => [plate_id, title, image, x, y]].
// A plate where it has a pinned spot wins over one where it's only listed.
function plate_spots($db_connect, $subject_type, $ids)
{
    $ids = array_values(array_unique(array_map('intval', $ids)));
    if (!$ids) {
        return [];
    }
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $rows = $db_connect->execute_query(
        "SELECT ps.subject_id, p.id AS plate_id, p.title, p.image, ps.x_pct AS x, ps.y_pct AS y
         FROM plate_subjects ps JOIN plates p ON p.id = ps.plate_id
         WHERE ps.subject_type = ? AND ps.subject_id IN ($marks)
         ORDER BY (ps.x_pct IS NULL OR ps.y_pct IS NULL), p.id",
        array_merge([$subject_type], $ids)
    )->fetch_all(MYSQLI_ASSOC);
    $spots = [];
    foreach ($rows as $r) {
        if (!isset($spots[(int) $r['subject_id']]) && $r['image'] !== '') {
            $spots[(int) $r['subject_id']] = $r;
        }
    }
    return $spots;
}

// adds each organism's plate spot (or null) as $o['spot'], for the cards
function with_plate_spots($db_connect, $organisms)
{
    $spots = plate_spots($db_connect, 'species', array_column($organisms, 'id'));
    foreach ($organisms as &$o) {
        $o['spot'] = $spots[(int) $o['id']] ?? null;
    }
    return $organisms;
}

// a frame showing a plate zoomed in on one spot. Background positioning does the maths: x%/y%
// lines that point of the image up with the same point of the frame, and stops at the edges.
function plate_closeup_html($spot, $class, $label, $zoom = PLATE_ZOOM)
{
    $url = image_url($spot['image']);
    if ($spot['x'] === null || $spot['y'] === null) {
        $style = "background-image:url('" . $url . "');background-size:cover;background-position:center";
    } else {
        $style = "background-image:url('" . $url . "');background-size:" . (int) $zoom . "% auto;"
               . "background-position:" . (float) $spot['x'] . "% " . (float) $spot['y'] . "%";
    }
    return "<div class='plate-closeup " . $class . "' role='img' aria-label='" . htmlspecialchars($label, ENT_QUOTES) . "' style=\"" . htmlspecialchars($style, ENT_QUOTES) . "\"></div>";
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

// The organisms under group $parent_id, split into a section per group directly inside it, so
// families sit together. Each section heading links into that group, where the same happens one
// level down. Organisms filed straight under $parent_id go last, under "Other <name>". Stays a
// plain grid when splitting wouldn't help: no sub-groups with anything in them, or only a few
// organisms in total. $link: 'taxa' (browse page) or 'entry' (clade entry pages).
const SECTION_MIN_ORGANISMS = 5;

function render_sectioned_grid($tree, $parent_id, $organisms, $counts, $link = 'taxa', $empty_text = 'Nothing catalogued here yet.')
{
    $child_ids = array_values(array_filter($tree['children'][$parent_id] ?? [], function ($id) use ($counts) {
        return ($counts[$id] ?? 0) > 0;
    }));
    if (!$child_ids || count($organisms) < SECTION_MIN_ORGANISMS) {
        render_organism_grid($tree, $organisms, $empty_text);
        return;
    }

    // which direct sub-group each organism falls under (walking up from the group it's filed in)
    $sections = array_fill_keys($child_ids, []);
    $other = [];
    foreach ($organisms as $o) {
        $home = null;
        foreach (clade_lineage($tree, (int) $o['taxon_id']) as $step) {
            if ((int) $step['parent_taxon_id'] === (int) $parent_id) {
                $home = (int) $step['id'];
                break;
            }
        }
        if ($home !== null && isset($sections[$home])) {
            $sections[$home][] = $o;
        } else {
            $other[] = $o;
        }
    }

    foreach ($sections as $id => $members) {
        $t = $tree['taxa'][$id];
        $href = $link === 'entry' ? 'entry.php?id=' . $id : 'taxa.php?clade=' . $id;
        $dot = preg_match('/^#[0-9a-fA-F]{6}$/', $t['colour_hex'] ?? '') ? $t['colour_hex'] : 'var(--border)';
        echo "<div class='organism-section'>";
        echo "<a class='organism-section-head' href='" . $href . "'>"
           . "<span class='clade-chip-dot' style='background:" . $dot . "'></span>"
           . "<span class='organism-section-name'>" . htmlspecialchars($t['name']) . "</span>"
           . "<span class='organism-section-count'>" . count($members) . "</span>"
           . "<span class='organism-section-more'>view group &rarr;</span></a>";
        render_organism_grid($tree, $members);
        echo "</div>";
    }
    if ($other) {
        $name = $tree['taxa'][$parent_id]['name'] ?? '';
        echo "<div class='organism-section'>";
        echo "<div class='organism-section-head organism-section-other'>"
           . "<span class='clade-chip-dot' style='background:transparent;border:1px solid var(--border)'></span>"
           . "<span class='organism-section-name'>Other " . htmlspecialchars($name) . "</span>"
           . "<span class='organism-section-count'>" . count($other) . "</span></div>";
        render_organism_grid($tree, $other);
        echo "</div>";
    }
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
        } elseif (!empty($o['spot'])) {
            echo "<div class='illus-card-img'>" . plate_closeup_html($o['spot'], 'plate-closeup-card', $o['common_name'] . ', from ' . $o['spot']['title']) . "</div>";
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
