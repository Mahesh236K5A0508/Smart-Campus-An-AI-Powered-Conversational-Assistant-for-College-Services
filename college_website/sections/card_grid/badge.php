<?php
// Small cards with badges
?>
<div class="card-grid-container">
    <?php while ($c = $cards->fetch_assoc()): ?>
        <div class="card-badge animate-on-scroll">
            <?php if(!empty($c['image'])): ?>
                <img src="/college_website/uploads/<?= htmlspecialchars($c['image']) ?>" class="card-badge-img">
            <?php endif; ?>
            <div class="card-badge-code"><?= htmlspecialchars($c['title']) ?></div>
            <p><?= htmlspecialchars($c['description']) ?></p>
        </div>
    <?php endwhile; ?>
</div>