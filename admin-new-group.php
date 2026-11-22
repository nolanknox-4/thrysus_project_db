<?php
// admin-new-group.php — "+ New group" under a Sits under picker (organism and group forms).
// Typing a name here creates that group inside whatever the picker has selected when you save,
// and files this entry straight into it (see sits_under() in admin.php).
?>
<div class="new-group">
    <button type="button" class="new-group-toggle" id="new-group-toggle">+ New group</button>
    <div class="new-group-field" id="new-group-field" hidden>
        <input type="text" name="new_group_name" id="new-group-name" class="compose-side" maxlength="100" placeholder="New group's name">
        <span class="new-group-hint">Made inside what's picked above, with this entry filed in it.</span>
    </div>
</div>
