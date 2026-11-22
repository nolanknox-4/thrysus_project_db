<?php
// illustrations.php — the art gallery: sketches and finished illustrations, each with its artist credit.
// no ?id= -> the grid (filterable by kind with ?kind=); ?id= -> one piece shown large with its caption.

// lives under the Gallery nav tab (key 'plates'), as its "Sketches & Art" sub-tab
$active = 'plates';
include 'db_config.php';
include 'site-text.php';

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// a link to a piece that doesn't exist answers 404 (has to be set before header.php prints anything)
if ($id > 0 && $db_connect->execute_query("SELECT 1 FROM illustrations WHERE id = ?", [$id])->num_rows === 0) {
    http_response_code(404);
}

include 'header.php';

// concept art is filed as a sketch (rough vs. finished); the caption can say what it is
$kinds = ['sketch' => 'Sketches', 'illustration' => 'Illustrations'];
$kind_label = ['sketch' => 'Sketch', 'illustration' => 'Illustration'];

// only real web links become clickable, so a typo or a "javascript:" value can't end up in an href
function safe_credit_url($url)
{
    return preg_match('#^https?://#i', trim($url ?? '')) ? trim($url) : '';
}

// "by Artist", linked to their page when one is set
function credit_html($row)
{
    $name = htmlspecialchars($row['artist']);
    $url = safe_credit_url($row['credit_url']);
    return 'by ' . ($url !== '' ? "<a href='" . htmlspecialchars($url, ENT_QUOTES) . "' target='_blank' rel='noopener noreferrer'>" . $name . "</a>" : $name);
}

// the species / taxon / plate a piece is about, as [name, link], or null
function illustration_subject($db_connect, $row)
{
    if (empty($row['subject_type']) || empty($row['subject_id'])) {
        return null;
    }
    $sid = (int) $row['subject_id'];
    if ($row['subject_type'] === 'species') {
        $s = $db_connect->execute_query("SELECT common_name FROM species WHERE id = ?", [$sid])->fetch_assoc();
        return $s ? [$s['common_name'], 'entry.php?type=species&id=' . $sid] : null;
    }
    if ($row['subject_type'] === 'taxon') {
        $t = $db_connect->execute_query("SELECT name FROM taxa WHERE id = ?", [$sid])->fetch_assoc();
        return $t ? [$t['name'], 'entry.php?id=' . $sid] : null;
    }
    $p = $db_connect->execute_query("SELECT title FROM plates WHERE id = ?", [$sid])->fetch_assoc();
    return $p ? [$p['title'], 'plates.php?id=' . $sid] : null;
}

if ($id > 0) {

    // ---- single piece ----

    $art = $db_connect->execute_query("SELECT * FROM illustrations WHERE id = ?", [$id])->fetch_assoc();

    if (!$art) {
        echo "<div class='entry-main-text'><p>Illustration not found.</p></div>";
        include 'footer.php';
        exit;
    }
    $subject = illustration_subject($db_connect, $art);
    ?>

    <div class="entry-header">
        <div class="entry-breadcrumb"><a href="plates.php">Gallery</a> &rsaquo; <a href="illustrations.php">Sketches &amp; Art</a> &rsaquo; <?php echo htmlspecialchars($art['title']); ?></div>
        <h1 class="entry-title"><?php echo htmlspecialchars($art['title']); ?></h1>
        <div class="entry-tags">
            <a class="entry-tag" href="illustrations.php?kind=<?php echo $art['kind']; ?>"><?php echo htmlspecialchars($kind_label[$art['kind']] ?? ucfirst($art['kind'])); ?></a>
            <?php if ($subject) { ?>
                <a class="entry-tag class" href="<?php echo $subject[1]; ?>"><?php echo htmlspecialchars($subject[0]); ?></a>
            <?php } ?>
        </div>
    </div>

    <div class="faceplate">
        <div class="faceplate-inner">
            <img class="faceplate-img" src="images/<?php echo htmlspecialchars($art['image']); ?>" alt="<?php echo htmlspecialchars($art['title']); ?>">
        </div>
        <div class="faceplate-caption faceplate-caption-slim">
            <div class="plate-credit-inline"><?php echo credit_html($art); ?></div>
        </div>
    </div>

    <div class="entry-body entry-body-full">
        <div class="entry-main-text">
            <?php if (trim($art['caption'] ?? '') !== '') {
                echo text_to_html($art['caption']);
            } ?>
            <?php if ($subject) { ?>
                <p class="body-text">Subject: <a href="<?php echo $subject[1]; ?>"><?php echo htmlspecialchars($subject[0]); ?> &rarr;</a></p>
            <?php } ?>
            <div class="entry-meta">
                <?php echo "DNY-I" . str_pad($id, 4, "0", STR_PAD_LEFT); ?>
                <?php if (is_editor()) { ?>
                    <a class="edit-link" href="admin.php?type=illustration&id=<?php echo $id; ?>">Edit &rarr;</a>
                <?php } ?>
            </div>
        </div>
    </div>

<?php
} else {

    // ---- gallery grid, newest first, optionally one kind only ----

    $kind = isset($kinds[$_GET['kind'] ?? '']) ? $_GET['kind'] : '';
    $pieces = $kind !== ''
        ? $db_connect->execute_query("SELECT * FROM illustrations WHERE kind = ? ORDER BY created_at DESC, id DESC", [$kind])->fetch_all(MYSQLI_ASSOC)
        : $db_connect->execute_query("SELECT * FROM illustrations ORDER BY created_at DESC, id DESC")->fetch_all(MYSQLI_ASSOC);
    $total = $db_connect->execute_query("SELECT COUNT(*) AS c FROM illustrations")->fetch_assoc()['c'];
    $art_tab = 'illustrations';
    include 'art-switch.php';
    ?>

    <div class="fauna-head">
        <div class="fauna-title">Sketches &amp; Art</div>
        <div class="fauna-sub">Sketches &amp; Illustrations</div>
        <div class="fauna-count"><?php echo (int) $total; ?> piece<?php echo (int) $total === 1 ? '' : 's'; ?> catalogued</div>
    </div>

    <div class="illus-filter">
        <a href="illustrations.php" class="<?php if ($kind === '') echo 'active'; ?>">All</a>
        <?php foreach ($kinds as $k => $label) { ?>
            <a href="illustrations.php?kind=<?php echo $k; ?>" class="<?php if ($kind === $k) echo 'active'; ?>"><?php echo htmlspecialchars($label); ?></a>
        <?php } ?>
    </div>

    <?php if (empty($pieces)) { ?>
        <div class="phylum-index">
            <div class="phylum-row" style="cursor:default;">
                <div class="phylum-body">
                    <div class="phylum-desc"><?php echo $kind !== '' ? 'Nothing of this kind yet.' : 'No illustrations catalogued yet. Add one from the admin panel.'; ?></div>
                </div>
            </div>
        </div>
    <?php } else { ?>
        <div class="plate-grid illus-grid">
            <?php foreach ($pieces as $row) { ?>
                <!-- a div, not a link, so the artist's credit link inside doesn't nest in another <a> -->
                <div class="plate-card illus-card">
                    <a class="illus-card-img" href="illustrations.php?id=<?php echo (int) $row['id']; ?>">
                        <img src="images/<?php echo htmlspecialchars($row['image']); ?>" alt="<?php echo htmlspecialchars($row['title']); ?>" loading="lazy">
                    </a>
                    <div class="plate-card-body">
                        <a class="phylum-name illus-card-title" href="illustrations.php?id=<?php echo (int) $row['id']; ?>"><?php echo htmlspecialchars($row['title']); ?></a>
                        <div class="phylum-code"><?php echo htmlspecialchars($kind_label[$row['kind']] ?? ucfirst($row['kind'])); ?> &middot; <span class="illus-credit"><?php echo credit_html($row); ?></span></div>
                    </div>
                </div>
            <?php } ?>
        </div>
    <?php } ?>

<?php
}

include 'footer.php';
?>
