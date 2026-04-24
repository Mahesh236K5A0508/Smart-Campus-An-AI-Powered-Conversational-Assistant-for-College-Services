<?php
// We will use the loop index to generate the number 1, 2, 3...
?>
<div class="card-grid-container">
    <?php 
    $count = 0;
    while ($c = $cards->fetch_assoc()): 
        $count++;
    ?>
        <div class="card-numbered animate-on-scroll">
            <div class="card-numbered-bg-num"><?= $count ?></div>
            <h3><?= htmlspecialchars($c['title']) ?></h3>
            <p><?= htmlspecialchars($c['description']) ?></p>
        </div>
    <?php endwhile; ?>
</div>