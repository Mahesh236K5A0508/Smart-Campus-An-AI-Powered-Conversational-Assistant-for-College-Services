<?php
// Assumes DB title is header, description contains list items separated by <br> or similar.
// Or we treat description as plain text and just list points below.
?>
<div class="card-grid-container">
    <?php while ($c = $cards->fetch_assoc()): ?>
        <div class="card-process animate-on-scroll">
            <h3><?= htmlspecialchars($c['title']) ?></h3>
            <ul>
                <!-- If description has line breaks, split them -->
                <?php 
                $lines = explode("\n", $c['description']);
                foreach($lines as $line):
                    if(trim($line)): 
                ?>
                    <li><?= htmlspecialchars(trim($line)) ?></li>
                <?php endif; endforeach; ?>
            </ul>
        </div>
    <?php endwhile; ?>
</div>