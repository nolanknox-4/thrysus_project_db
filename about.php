<?php
// about.php — the out-of-world page: what the project is, who makes it, how to find your way around.
// Every section is editable in place when logged in (site-text.php). Sections still empty are hidden
// from visitors and shown to you as "To be written" with a note on what goes there.

$active = 'about';
include 'header.php';
include 'db_config.php';
include 'site-text.php';

// slug => [heading, starting text, what to write (shown to you while empty)]
$sections = [
    'about.intro' => ['What this is',
        'The Thrysus Project is a speculative biology project imagining life on Dionysus, a world orbiting the orange dwarf star Phoebe. Its creatures, plants and ecosystems are presented as the records of a scientific survey: an archive of a world that doesn\'t exist.',
        'A short introduction to the project.'],
    'about.premise' => ['The premise', '',
        'The in-world setup: who the SOHS are, why they\'re surveying Dionysus, and how the archive came to be.'],
    'about.explore' => ['How to explore',
        "Plates are the heart of the archive: illustrated scenes of Dionysus's ecosystems, with each creature linked to its own entry.\n\nTaxa lists every kingdom and phylum, and the Cladogram shows how they're all related.\n\nThe Timeline follows life on Dionysus era by era, and the Dionysus page covers the planet itself: its star, its air and its moons.",
        'Where to start, and what each part of the site is for.'],
    'about.creator' => ['About the creator', '',
        'Who you are, how you make the art and the worldbuilding, and how long you\'ve been working on it.'],
    'about.inspirations' => ['Inspirations', '',
        'The projects, books and artists that influenced this one.'],
    'about.contact' => ['Contact & links', '',
        'Where to find you: Reddit, DeviantArt, Discord, email, or wherever you post.'],
];
?>

<div class="entry-header">
    <h1 class="entry-title">About</h1>
</div>

<!-- one column, like an entry without a sidebar -->
<div class="entry-body entry-body-full">
    <div class="entry-main-text">
        <?php foreach ($sections as $slug => [$heading, $default, $hint]) {
            if (trim(site_text($db_connect, $slug, $default)) === '' && !is_editor()) {
                continue;
            } ?>
            <div class="section-heading"><?php echo $heading; ?></div>
            <?php editable_text($db_connect, $slug, $default, 'body-text', $hint); ?>
        <?php } ?>
    </div>
</div>

<?php include 'footer.php'; ?>
