<?php
// about.php — the out-of-world page: what the project is, who makes it, where to find them.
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
    'about.creator' => ['About the creator', '',
        'Who you are, how you make the art and the worldbuilding, and how long you\'ve been working on it.'],
    'about.inspirations' => ['Inspirations', '',
        'The projects, books and artists that influenced this one.'],
    'about.contact' => ['Contact & links', '',
        'Where to find you, one per line as Name: link, e.g. Discord: https://discord.gg/...'],
];

// Contact & links is a list, not paragraphs: each "Name: link" line becomes a button with the
// site's logo. Known sites are spotted from the link's address, then from the name; anything
// else gets a plain link icon. Logos are Simple Icons from the CDN, tinted by CSS (mask).
$link_brands = [
    'discord.gg' => 'discord', 'discord.com' => 'discord', 'reddit.com' => 'reddit',
    'deviantart.com' => 'deviantart', 'instagram.com' => 'instagram', 'youtube.com' => 'youtube',
    'youtu.be' => 'youtube', 'bsky.app' => 'bluesky', 'tumblr.com' => 'tumblr',
    'patreon.com' => 'patreon', 'artstation.com' => 'artstation', 'x.com' => 'x',
    'twitter.com' => 'x', 'tiktok.com' => 'tiktok', 'ko-fi.com' => 'kofi',
    'threads.net' => 'threads', 'github.com' => 'github', 'pinterest.com' => 'pinterest',
    'twitch.tv' => 'twitch',
];

// returns [href, icon slug] for one line's link, or null if it isn't a usable link
function contact_link($name, $url, $link_brands)
{
    $url = trim($url);
    if (preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/', $url)) {
        $url = 'mailto:' . $url; // a bare email address
    }
    if (stripos($url, 'mailto:') === 0) {
        return [$url, 'email'];
    }
    if (!preg_match('#^https?://#i', $url)) {
        return null; // only real web links, so a typo or "javascript:" can't become an href
    }
    $host = preg_replace('/^www\./', '', strtolower(parse_url($url, PHP_URL_HOST) ?? ''));
    foreach ($link_brands as $domain => $slug) {
        if ($host === $domain || str_ends_with($host, '.' . $domain)) {
            return [$url, $slug];
        }
    }
    $by_name = preg_replace('/[^a-z0-9]/', '', strtolower($name));
    return [$url, in_array($by_name, $link_brands, true) ? $by_name : 'link'];
}

function render_contact_links($db_connect, $slug, $hint, $link_brands)
{
    $raw = site_text($db_connect, $slug, '');
    $hint_text = 'One per line, as Name: link (an email address works too)';
    echo "<div class='editable'" . edit_attrs($slug, $raw, $hint_text) . ">";
    $links = [];
    foreach (text_rows($db_connect, $slug, '') as [$name, $url]) {
        if ($name === '' || ($link = contact_link($name, $url, $link_brands)) === null) continue;
        $links[] = [$name, $link[0], $link[1]];
    }
    if ($links) {
        echo "<div class='contact-links'>";
        foreach ($links as [$name, $href, $icon]) {
            $external = $icon === 'email' ? '' : " target='_blank' rel='noopener noreferrer'";
            echo "<a class='contact-link' href='" . htmlspecialchars($href, ENT_QUOTES) . "'" . $external . ">"
               . "<span class='contact-icon contact-icon-" . $icon . "'"
               . ($icon !== 'email' && $icon !== 'link' ? " style=\"--icon:url('https://cdn.jsdelivr.net/npm/simple-icons@13.21.0/icons/" . $icon . ".svg')\"" : "")
               . "></span>" . htmlspecialchars($name) . "</a>";
        }
        echo "</div>";
    } elseif (is_editor()) {
        echo "<p class='body-text placeholder'>To be written: " . htmlspecialchars($hint) . "</p>";
    }
    echo "</div>";
}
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
            <?php if ($slug === 'about.contact') {
                render_contact_links($db_connect, $slug, $hint, $link_brands);
            } else {
                editable_text($db_connect, $slug, $default, 'body-text', $hint);
            } ?>
        <?php } ?>
    </div>
</div>

<?php include 'footer.php'; ?>
