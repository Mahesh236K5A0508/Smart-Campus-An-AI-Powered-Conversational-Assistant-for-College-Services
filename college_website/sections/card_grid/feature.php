<?php
// Uses Image as Icon, Title, Description.
?>
<div class="card-grid-container">
    <?php while ($c = $cards->fetch_assoc()): ?>
        <div class="card-feature animate-on-scroll">
            <?php if(!empty($c['image'])): ?>
                <!-- Using img as icon for flexibility -->
                <img src="/college_website/uploads/<?= htmlspecialchars($c['image']) ?>" alt="" class="card-feature-icon">
            <?php endif; ?>
            <h3><?= htmlspecialchars($c['title']) ?></h3>
            <p><?= htmlspecialchars($c['description']) ?></p>
            <a href="#" class="card-feature-btn">View Document</a>
        </div>
    <?php endwhile; ?>
</div>