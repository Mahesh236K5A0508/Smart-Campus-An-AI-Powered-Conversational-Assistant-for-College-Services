<?php
include __DIR__ . '/header.php';

// Fetch current site settings
$settings = $conn->query("SELECT * FROM site_settings LIMIT 1")->fetch_assoc();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $site_title   = $_POST['site_title'] ?? '';
    $site_tagline = $_POST['site_tagline'] ?? '';

    if (!empty($_FILES['site_logo']['name'])) {
        $logoFile = $_FILES['site_logo'];
        $target   = __DIR__ . '/../uploads/' . basename($logoFile['name']);
        move_uploaded_file($logoFile['tmp_name'], $target);
        $site_logo_sql = ", site_logo='" . $conn->real_escape_string($logoFile['name']) . "'";
    } else {
        $site_logo_sql = '';
    }

    $conn->query("
        UPDATE site_settings SET
        site_title='"   . $conn->real_escape_string($site_title)   . "',
        site_tagline='" . $conn->real_escape_string($site_tagline) . "'
        $site_logo_sql
        LIMIT 1
    ");

    header("Location: site_settings.php?saved=1");
    exit;
}
?>

<style>
    @import url('https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=DM+Serif+Display&display=swap');

    .settings-wrapper {
        max-width: 720px;
        margin: 0 auto;
        padding: 10px 0 40px 0;
        font-family: 'DM Sans', sans-serif;
    }

    /* ── Page Title ── */
    .settings-title {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-bottom: 32px;
    }

    .settings-title-icon {
        width: 44px;
        height: 44px;
        background: #023059;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .settings-title-icon svg {
        width: 22px;
        height: 22px;
        fill: none;
        stroke: #fff;
        stroke-width: 2;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .settings-title h2 {
        font-family: 'DM Serif Display', serif;
        font-size: 1.75rem;
        color: #0f1e2d;
        font-weight: 400;
        margin: 0;
        line-height: 1.2;
    }

    .settings-title p {
        font-size: 13px;
        color: #8a9bb0;
        margin: 2px 0 0 0;
    }

    /* ── Success Banner ── */
    .success-banner {
        display: flex;
        align-items: center;
        gap: 10px;
        background: #edfaf3;
        border: 1px solid #a3e6c2;
        border-left: 4px solid #27ae60;
        border-radius: 8px;
        padding: 12px 16px;
        margin-bottom: 24px;
        font-size: 14px;
        color: #1a7a45;
        font-weight: 500;
        animation: slideDown 0.3s ease;
    }

    .success-banner svg {
        width: 18px;
        height: 18px;
        stroke: #27ae60;
        fill: none;
        stroke-width: 2.5;
        stroke-linecap: round;
        stroke-linejoin: round;
        flex-shrink: 0;
    }

    @keyframes slideDown {
        from { opacity: 0; transform: translateY(-8px); }
        to   { opacity: 1; transform: translateY(0); }
    }

    /* ── Card ── */
    .settings-card {
        background: #fff;
        border: 1px solid #e4eaf0;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 2px 16px rgba(2, 48, 89, 0.06);
        margin-bottom: 20px;
    }

    .card-section-title {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 16px 24px;
        background: #f7f9fc;
        border-bottom: 1px solid #e4eaf0;
        font-size: 12px;
        font-weight: 600;
        color: #5a7a9a;
        text-transform: uppercase;
        letter-spacing: 0.8px;
    }

    .card-section-title svg {
        width: 15px;
        height: 15px;
        stroke: #5a7a9a;
        fill: none;
        stroke-width: 2;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .card-body {
        padding: 24px;
    }

    /* ── Form Fields ── */
    .field-group {
        margin-bottom: 20px;
    }

    .field-group:last-child {
        margin-bottom: 0;
    }

    .field-group label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        color: #2c3e50;
        margin-bottom: 7px;
    }

    .field-group label span {
        font-weight: 400;
        color: #8a9bb0;
        font-size: 12px;
        margin-left: 4px;
    }

    .field-group input[type="text"] {
        width: 100%;
        padding: 10px 14px;
        border: 1.5px solid #dce4ed;
        border-radius: 8px;
        font-size: 14px;
        font-family: 'DM Sans', sans-serif;
        color: #1a2a3a;
        background: #fafcfe;
        transition: border-color 0.2s, box-shadow 0.2s;
        outline: none;
    }

    .field-group input[type="text"]:focus {
        border-color: #023059;
        background: #fff;
        box-shadow: 0 0 0 3px rgba(2, 48, 89, 0.08);
    }

    /* ── Logo Upload Area ── */
    .logo-upload-area {
        display: flex;
        align-items: center;
        gap: 20px;
        flex-wrap: wrap;
    }

    .logo-preview-box {
        width: 90px;
        height: 90px;
        border-radius: 12px;
        border: 2px solid #e4eaf0;
        overflow: hidden;
        background: #f7f9fc;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .logo-preview-box img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .logo-preview-box .no-logo-icon {
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 4px;
        color: #b0bec5;
        font-size: 11px;
    }

    .logo-preview-box .no-logo-icon svg {
        width: 28px;
        height: 28px;
        stroke: #b0bec5;
        fill: none;
        stroke-width: 1.5;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .logo-upload-right {
        flex: 1;
        min-width: 200px;
    }

    .logo-upload-right p {
        font-size: 12px;
        color: #8a9bb0;
        margin: 0 0 10px 0;
        line-height: 1.5;
    }

    .file-input-wrapper {
        position: relative;
        display: inline-block;
    }

    .file-input-wrapper input[type="file"] {
        position: absolute;
        inset: 0;
        opacity: 0;
        cursor: pointer;
        width: 100%;
        height: 100%;
    }

    .file-input-btn {
        display: inline-flex;
        align-items: center;
        gap: 7px;
        padding: 9px 16px;
        background: #fff;
        border: 1.5px solid #dce4ed;
        border-radius: 8px;
        font-size: 13px;
        font-family: 'DM Sans', sans-serif;
        font-weight: 500;
        color: #2c3e50;
        cursor: pointer;
        transition: border-color 0.2s, background 0.2s;
    }

    .file-input-btn:hover {
        border-color: #023059;
        background: #f4f7fb;
    }

    .file-input-btn svg {
        width: 15px;
        height: 15px;
        stroke: #5a7a9a;
        fill: none;
        stroke-width: 2;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    #file-name-display {
        display: block;
        font-size: 12px;
        color: #8a9bb0;
        margin-top: 6px;
    }

    /* ── Save Button ── */
    .form-footer {
        display: flex;
        justify-content: flex-end;
        padding: 16px 24px;
        background: #f7f9fc;
        border-top: 1px solid #e4eaf0;
        gap: 10px;
    }

    .btn-save {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 10px 24px;
        background: #023059;
        color: #fff;
        border: none;
        border-radius: 8px;
        font-size: 14px;
        font-family: 'DM Sans', sans-serif;
        font-weight: 600;
        cursor: pointer;
        transition: background 0.2s, transform 0.15s, box-shadow 0.2s;
        box-shadow: 0 2px 8px rgba(2, 48, 89, 0.25);
    }

    .btn-save:hover {
        background: #034d8a;
        transform: translateY(-1px);
        box-shadow: 0 4px 14px rgba(2, 48, 89, 0.3);
    }

    .btn-save:active {
        transform: translateY(0);
    }

    .btn-save svg {
        width: 16px;
        height: 16px;
        stroke: #fff;
        fill: none;
        stroke-width: 2.5;
        stroke-linecap: round;
        stroke-linejoin: round;
    }
</style>

<?php if (isset($_GET['saved'])): ?>
<div class="success-banner">
    <svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"></polyline></svg>
    Settings saved successfully. Changes are now live.
</div>
<?php endif; ?>

<div class="settings-wrapper">

    <div class="settings-title">
        <div class="settings-title-icon">
            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
        </div>
        <div>
            <h2>Site Settings</h2>
            <p>Manage your website identity and branding</p>
        </div>
    </div>

    <form method="post" enctype="multipart/form-data">

        <!-- General Info Card -->
        <div class="settings-card">
            <div class="card-section-title">
                <svg viewBox="0 0 24 24"><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="18" x2="15" y2="18"></line></svg>
                General Information
            </div>
            <div class="card-body">
                <div class="field-group">
                    <label for="site_title">Site Title <span>Displayed in browser tab and header</span></label>
                    <input type="text" id="site_title" name="site_title"
                           value="<?= htmlspecialchars($settings['site_title'] ?? '') ?>"
                           placeholder="e.g. Ideal Institute of Technology">
                </div>
                <div class="field-group">
                    <label for="site_tagline">Tagline <span>A short description of your site</span></label>
                    <input type="text" id="site_tagline" name="site_tagline"
                           value="<?= htmlspecialchars($settings['site_tagline'] ?? '') ?>"
                           placeholder="e.g. Shaping Tomorrow's Engineers">
                </div>
            </div>
        </div>

        <!-- Logo Card -->
        <div class="settings-card">
            <div class="card-section-title">
                <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                Site Logo
            </div>
            <div class="card-body">
                <div class="logo-upload-area">
                    <div class="logo-preview-box">
                        <?php if (!empty($settings['site_logo'])): ?>
                            <img src="../uploads/<?= htmlspecialchars($settings['site_logo']) ?>" alt="Logo" id="logoPreviewImg">
                        <?php else: ?>
                            <div class="no-logo-icon">
                                <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                No logo
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="logo-upload-right">
                        <p>Recommended: Square image, at least 200×200px.<br>Supported formats: JPG, PNG, SVG, WebP.</p>
                        <div class="file-input-wrapper">
                            <input type="file" name="site_logo" accept="image/*" onchange="previewLogo(event)">
                            <div class="file-input-btn">
                                <svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                Choose File
                            </div>
                        </div>
                        <span id="file-name-display">No file chosen</span>
                    </div>
                </div>
            </div>

            <div class="form-footer">
                <button type="submit" class="btn-save">
                    <svg viewBox="0 0 24 24"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                    Save Settings
                </button>
            </div>
        </div>

    </form>
</div>

<script>
    function previewLogo(event) {
        const file = event.target.files[0];
        if (!file) return;

        // Update file name display
        document.getElementById('file-name-display').textContent = file.name;

        // Live preview
        const reader = new FileReader();
        reader.onload = function(e) {
            const box = document.querySelector('.logo-preview-box');
            box.innerHTML = '<img src="' + e.target.result + '" alt="Logo Preview" id="logoPreviewImg" style="width:100%;height:100%;object-fit:cover;">';
        };
        reader.readAsDataURL(file);
    }
</script>

<?php include __DIR__ . '/footer.php'; ?>