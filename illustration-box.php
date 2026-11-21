<?php
// illustration-box.php — the "Sketches & Art" sidebar box: every illustration tied to one species, taxon or plate.
// used by entry.php (species + taxa) and plates.php. fetch first so a page can decide whether it needs a sidebar.

function subject_illustrations($db_connect, $subject_type, $subject_id)
{
    return $db_connect->execute_query(
        "SELECT id, title, image, kind, artist FROM illustrations WHERE subject_type = ? AND subject_id = ? ORDER BY created_at DESC, id DESC",
        [$subject_type, (int) $subject_id]
    )->fetch_all(MYSQLI_ASSOC);
}

function render_illustration_box($pieces)
{
    if (empty($pieces)) {
        return;
    }
    echo "<div class='info-box'>";
    echo "<div class='info-box-header'>Sketches &amp; Art</div>";
    echo "<div class='art-box-grid'>";
    foreach ($pieces as $p) {
        $label = $p['title'] . ' · ' . ucfirst($p['kind']) . ' by ' . $p['artist'];
        echo "<a class='art-box-thumb' href='illustrations.php?id=" . (int) $p['id'] . "' title='" . htmlspecialchars($label, ENT_QUOTES) . "'>";
        echo "<img src='images/" . htmlspecialchars($p['image'], ENT_QUOTES) . "' alt='" . htmlspecialchars($p['title'], ENT_QUOTES) . "' loading='lazy'>";
        echo "</a>";
    }
    echo "</div>";
    echo "</div>";
}
