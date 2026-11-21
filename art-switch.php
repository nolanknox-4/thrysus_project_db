<?php
// art-switch.php — the sub-tabs under the Plates nav tab: the plate index and the sketches/art gallery.
// set $art_tab to 'plates' or 'illustrations' before including.
?>
<div class="art-switch">
    <a href="plates.php" class="<?php if (($art_tab ?? '') === 'plates') echo 'active'; ?>">Plates</a>
    <a href="illustrations.php" class="<?php if (($art_tab ?? '') === 'illustrations') echo 'active'; ?>">Sketches &amp; Art</a>
</div>
