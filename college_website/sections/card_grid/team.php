<?php
// Assumes DB has: title (Name), subtitle (Role), description (Bio), image
?>
<div class="card-grid-container">
    <?php while ($c = $cards->fetch_assoc()): ?>
        <div class="card-team animate-on-scroll">
            <div class="card-team-img-wrapper">
                <img src="/college_website/uploads/<?= htmlspecialchars($c['image']) ?>" alt="<?= htmlspecialchars($c['title']) ?>">
            </div>
            <?php if(!empty($c['subtitle'])): ?>
                <div class="card-team-role-badge"><?= htmlspecialchars($c['subtitle']) ?></div>
            <?php endif; ?>
            <h3><?= htmlspecialchars($c['title']) ?></h3>
            <?php if(!empty($c['description'])): ?>
                <p><?= htmlspecialchars($c['description']) ?></p>
            <?php endif; ?>
        </div>
    <?php endwhile; ?>
</div>