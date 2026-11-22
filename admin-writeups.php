<?php
// admin-writeups.php — the five long write-up sections, shared by the organism and group forms.
// Folded away by default so a new entry is just name, description and where it sits; opens by
// itself when any section already has text, so nothing written is ever hidden.
$writeups = [
    'body_plan'                => ['Body plan', 'the body plan'],
    'appearance'               => ['Appearance', 'the appearance'],
    'behaviour'                => ['Behaviour', 'the behaviour'],
    'habitat_and_distribution' => ['Habitat &amp; distribution', 'the habitat and distribution'],
    'evolutionary_history'     => ['Evolutionary history', 'the evolutionary history'],
];
$written = count(array_filter(array_keys($writeups), function ($c) use ($editing) {
    return trim($editing[$c] ?? '') !== '';
}));
?>
<details class="admin-more admin-writeups"<?php if ($written > 0) echo ' open'; ?>>
    <summary>Write-up sections <span class="admin-more-note"><?php echo $written; ?> of <?php echo count($writeups); ?> written</span></summary>
    <?php foreach ($writeups as $col => [$heading, $what]) { ?>
        <div class="section-heading"><?php echo $heading; ?></div>
        <textarea name="<?php echo $col; ?>" class="compose-section" placeholder="Type <?php echo $what; ?>…"><?php echo htmlspecialchars($editing[$col] ?? ''); ?></textarea>
    <?php } ?>
</details>
