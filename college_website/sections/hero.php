<?php
 $data = json_decode($section['content'], true); // Decode JSON content
?>
<section class="hero">
    <div class="hero-video">
        <?php if (!empty($data['video_url'])): ?>
            <video autoplay muted loop>
                <source src="<?php echo htmlspecialchars($data['video_url']); ?>" type="video/mp4">
            </video>
        <?php endif; ?>
    </div>
    <div class="hero-overlay">
        <div class="hero-content animate-on-scroll">
            <h1 class="hero-title"><?php echo htmlspecialchars($data['title']); ?></h1>
            <p class="hero-subtitle"><?php echo htmlspecialchars($data['subtitle']); ?></p>
        </div>
    </div>
</section>