<?php
// Title = Name, Description = Email/Phone, Image = Icon Image
?>
<div class="card-grid-container">
    <?php while ($c = $cards->fetch_assoc()): ?>
        <div class="card-contact animate-on-scroll">
            <div class="card-contact-icon-box">
                <?php if(!empty($c['image'])): ?>
                    <img src="/college_website/uploads/<?= htmlspecialchars($c['image']) ?>" style="width:24px;">
                <?php else: ?>
                    <i class="fas fa-phone"></i> <!-- Fallback -->
                <?php endif; ?>
            </div>
            <div class="card-contact-info">
                <h4><?= htmlspecialchars($c['title']) ?></h4>
                <p><?= htmlspecialchars($c['description']) ?></p>
            </div>
        </div>
    <?php endwhile; ?>
</div>