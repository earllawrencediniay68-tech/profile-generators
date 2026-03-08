<?php
session_start();
require "pdo.php";

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

// Handle delete
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['delete_id'])) {
    $delete_id = (int)$_POST['delete_id'];

    $stmt = $pdo->prepare("SELECT photo FROM profiles WHERE id = :id AND user_id = :user_id");
    $stmt->execute(['id' => $delete_id, 'user_id' => $_SESSION['user_id']]);
    $row = $stmt->fetch();

    if ($row) {
        if (!empty($row['photo']) && file_exists($row['photo'])) {
            unlink($row['photo']);
        }
        $stmt = $pdo->prepare("DELETE FROM profiles WHERE id = :id AND user_id = :user_id");
        $stmt->execute(['id' => $delete_id, 'user_id' => $_SESSION['user_id']]);
    }

    header("Location: dashboard.php");
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM profiles WHERE user_id = :user_id ORDER BY created_at DESC");
$stmt->execute(['user_id' => $_SESSION['user_id']]);
$profiles = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — Profile Generator</title>
    <link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Barlow:wght@300;400;500;600;700&family=Barlow+Condensed:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg:        #0d1117;
            --surface:   #161b22;
            --surface2:  #1c2330;
            --border:    #30363d;
            --accent:    #e8a020;
            --accent2:   #f0c040;
            --blue:      #1f6feb;
            --red:       #da3633;
            --text:      #e6edf3;
            --muted:     #7d8590;
            --minor:     #f85149;
            --adult:     #3fb950;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Barlow', sans-serif;
            background-color: var(--bg);
            color: var(--text);
            min-height: 100vh;
            background-image:
                radial-gradient(ellipse at 10% 0%, rgba(31,111,235,0.08) 0%, transparent 50%),
                radial-gradient(ellipse at 90% 100%, rgba(232,160,32,0.06) 0%, transparent 50%);
        }

        /* ── TOP NAV ── */
        .navbar {
            position: sticky;
            top: 0;
            z-index: 100;
            background: rgba(13,17,23,0.92);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--border);
            padding: 0 40px;
            height: 64px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .nav-brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .nav-logo {
            width: 36px;
            height: 36px;
            background: var(--accent);
            clip-path: polygon(50% 0%, 100% 25%, 100% 75%, 50% 100%, 0% 75%, 0% 25%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
        }

        .nav-title {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 22px;
            letter-spacing: 3px;
            color: var(--text);
        }

        .nav-title span { color: var(--accent); }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .nav-user {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 6px 14px;
            background: var(--surface2);
            border: 1px solid var(--border);
            border-radius: 6px;
        }

        .nav-avatar {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--accent), var(--blue));
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Bebas Neue', sans-serif;
            font-size: 14px;
            color: var(--bg);
        }

        .nav-username {
            font-size: 14px;
            font-weight: 600;
            color: var(--text);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 18px;
            border-radius: 6px;
            font-family: 'Barlow Condensed', sans-serif;
            font-weight: 600;
            font-size: 15px;
            letter-spacing: 1px;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: all 0.2s;
        }

        .btn-primary {
            background: var(--accent);
            color: var(--bg);
        }
        .btn-primary:hover {
            background: var(--accent2);
            transform: translateY(-1px);
            box-shadow: 0 4px 20px rgba(232,160,32,0.35);
        }

        .btn-ghost {
            background: transparent;
            color: var(--muted);
            border: 1px solid var(--border);
        }
        .btn-ghost:hover {
            color: var(--red);
            border-color: var(--red);
            background: rgba(218,54,51,0.08);
        }

        /* ── MAIN LAYOUT ── */
        .main {
            max-width: 900px;
            margin: 0 auto;
            padding: 40px 24px;
        }

        /* ── STATS HEADER ── */
        .stats-bar {
            display: grid;
            grid-template-columns: 1fr auto;
            align-items: center;
            margin-bottom: 32px;
            gap: 20px;
        }

        .stats-title {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 42px;
            letter-spacing: 4px;
            line-height: 1;
        }

        .stats-title span {
            color: var(--accent);
            font-size: 48px;
        }

        .stats-sub {
            font-size: 13px;
            color: var(--muted);
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-top: 4px;
        }

        .count-badge {
            background: var(--surface2);
            border: 1px solid var(--border);
            border-radius: 8px;
            padding: 12px 24px;
            text-align: center;
        }

        .count-num {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 40px;
            color: var(--accent);
            line-height: 1;
        }

        .count-label {
            font-size: 11px;
            color: var(--muted);
            letter-spacing: 2px;
            text-transform: uppercase;
        }

        /* ── DIVIDER ── */
        .divider {
            height: 1px;
            background: linear-gradient(90deg, var(--accent) 0%, var(--border) 40%, transparent 100%);
            margin-bottom: 32px;
        }

        /* ── PROFILE CARDS ── */
        .profiles-grid {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .profile-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 10px;
            padding: 24px;
            display: flex;
            align-items: center;
            gap: 24px;
            position: relative;
            overflow: hidden;
            transition: border-color 0.25s, transform 0.2s;
            animation: slideIn 0.4s ease both;
        }

        .profile-card::before {
            content: '';
            position: absolute;
            left: 0; top: 0; bottom: 0;
            width: 3px;
            background: var(--accent);
            border-radius: 3px 0 0 3px;
            opacity: 0;
            transition: opacity 0.25s;
        }

        .profile-card:hover {
            border-color: rgba(232,160,32,0.4);
            transform: translateX(4px);
        }

        .profile-card:hover::before { opacity: 1; }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(16px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        /* stagger */
        .profile-card:nth-child(1) { animation-delay: 0.05s; }
        .profile-card:nth-child(2) { animation-delay: 0.1s; }
        .profile-card:nth-child(3) { animation-delay: 0.15s; }
        .profile-card:nth-child(4) { animation-delay: 0.2s; }

        /* ── PHOTO ── */
        .photo-wrap {
            flex-shrink: 0;
            position: relative;
        }

        .photo-wrap img {
            width: 80px;
            height: 80px;
            border-radius: 8px;
            object-fit: cover;
            border: 2px solid var(--border);
            display: block;
        }

        .no-photo {
            width: 80px;
            height: 80px;
            border-radius: 8px;
            background: var(--surface2);
            border: 2px dashed var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
        }

        .status-dot {
            position: absolute;
            bottom: -4px;
            right: -4px;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            border: 2px solid var(--surface);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 8px;
        }

        .dot-minor { background: var(--minor); }
        .dot-adult { background: var(--adult); }

        /* ── INFO ── */
        .info { flex: 1; min-width: 0; }

        .info-name {
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 22px;
            font-weight: 700;
            letter-spacing: 1px;
            color: var(--text);
            margin-bottom: 8px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .info-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            margin-bottom: 10px;
        }

        .tag {
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            padding: 3px 10px;
            border-radius: 4px;
        }

        .tag-age {
            background: rgba(31,111,235,0.15);
            color: #58a6ff;
            border: 1px solid rgba(31,111,235,0.3);
        }

        .tag-course {
            background: rgba(232,160,32,0.1);
            color: var(--accent);
            border: 1px solid rgba(232,160,32,0.25);
        }

        .tag-lang {
            background: rgba(63,185,80,0.1);
            color: #3fb950;
            border: 1px solid rgba(63,185,80,0.25);
        }

        .tag-minor {
            background: rgba(248,81,73,0.1);
            color: var(--minor);
            border: 1px solid rgba(248,81,73,0.25);
        }

        .tag-adult {
            background: rgba(63,185,80,0.1);
            color: var(--adult);
            border: 1px solid rgba(63,185,80,0.25);
        }

        .info-bio {
            font-size: 13px;
            color: var(--muted);
            line-height: 1.5;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .info-meta {
            font-size: 11px;
            color: #484f58;
            margin-top: 8px;
            letter-spacing: 1px;
        }

        /* ── DELETE BTN ── */
        .btn-delete {
            flex-shrink: 0;
            background: transparent;
            color: var(--muted);
            border: 1px solid var(--border);
            padding: 8px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 15px;
            transition: all 0.2s;
            align-self: flex-start;
        }

        .btn-delete:hover {
            background: rgba(218,54,51,0.12);
            border-color: var(--red);
            color: var(--red);
            transform: scale(1.05);
        }

        /* ── EMPTY STATE ── */
        .empty-state {
            text-align: center;
            padding: 80px 20px;
            background: var(--surface);
            border: 1px dashed var(--border);
            border-radius: 12px;
        }

        .empty-icon {
            font-size: 64px;
            margin-bottom: 16px;
            opacity: 0.4;
        }

        .empty-title {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 28px;
            letter-spacing: 3px;
            color: var(--muted);
            margin-bottom: 8px;
        }

        .empty-sub {
            font-size: 14px;
            color: #484f58;
            margin-bottom: 24px;
        }

        /* ── MODAL ── */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.75);
            backdrop-filter: blur(4px);
            z-index: 999;
            justify-content: center;
            align-items: center;
        }
        .modal-overlay.active { display: flex; }

        .modal {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 32px;
            width: 360px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.6);
            animation: modalIn 0.25s ease;
        }

        @keyframes modalIn {
            from { opacity: 0; transform: scale(0.92) translateY(10px); }
            to   { opacity: 1; transform: scale(1) translateY(0); }
        }

        .modal-icon {
            width: 52px;
            height: 52px;
            border-radius: 10px;
            background: rgba(218,54,51,0.15);
            border: 1px solid rgba(218,54,51,0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 16px;
        }

        .modal h3 {
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 20px;
            font-weight: 700;
            letter-spacing: 1px;
            margin-bottom: 8px;
        }

        .modal p { font-size: 14px; color: var(--muted); line-height: 1.5; }
        .modal strong { color: var(--text); }

        .modal-actions {
            display: flex;
            gap: 10px;
            margin-top: 24px;
        }

        .btn-cancel-modal {
            flex: 1;
            padding: 10px;
            background: var(--surface2);
            border: 1px solid var(--border);
            color: var(--muted);
            border-radius: 6px;
            cursor: pointer;
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 15px;
            font-weight: 600;
            letter-spacing: 1px;
            transition: all 0.2s;
        }
        .btn-cancel-modal:hover { color: var(--text); border-color: var(--muted); }

        .btn-confirm-modal {
            flex: 1;
            padding: 10px;
            background: var(--red);
            border: none;
            color: white;
            border-radius: 6px;
            cursor: pointer;
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 15px;
            font-weight: 600;
            letter-spacing: 1px;
            transition: all 0.2s;
        }
        .btn-confirm-modal:hover {
            background: #f85149;
            box-shadow: 0 4px 16px rgba(218,54,51,0.4);
        }

        /* ── FOOTER ── */
        .footer {
            text-align: center;
            padding: 32px;
            font-size: 12px;
            color: #30363d;
            letter-spacing: 2px;
            text-transform: uppercase;
        }
    </style>
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
    <div class="nav-brand">
        <div class="nav-logo">⬡</div>
        <div class="nav-title">PROFILE<span>GEN</span></div>
    </div>
    <div class="nav-actions">
        <div class="nav-user">
            <div class="nav-avatar"><?php echo strtoupper(substr($_SESSION['user'], 0, 1)); ?></div>
            <span class="nav-username"><?php echo htmlspecialchars($_SESSION['user']); ?></span>
        </div>
        <a href="profile.php" class="btn btn-primary">＋ New Profile</a>
        <a href="logout.php" class="btn btn-ghost">⏻ Logout</a>
    </div>
</nav>

<!-- MAIN -->
<main class="main">

    <div class="stats-bar">
        <div>
            <div class="stats-title">MY <span><?php echo count($profiles); ?></span></div>
            <div class="stats-sub">Saved Student Profiles</div>
        </div>
        <div class="count-badge">
            <div class="count-num"><?php echo count($profiles); ?></div>
            <div class="count-label">Total</div>
        </div>
    </div>

    <div class="divider"></div>

    <?php if (empty($profiles)): ?>
        <div class="empty-state">
            <div class="empty-icon">📋</div>
            <div class="empty-title">No Profiles Yet</div>
            <p class="empty-sub">Start building your student directory.</p>
            <a href="profile.php" class="btn btn-primary">＋ Create First Profile</a>
        </div>

    <?php else: ?>
        <div class="profiles-grid">
            <?php foreach ($profiles as $p): ?>
                <div class="profile-card">

                    <div class="photo-wrap">
                        <?php if (!empty($p['photo']) && file_exists($p['photo'])): ?>
                            <img src="<?php echo htmlspecialchars($p['photo']); ?>" alt="Photo">
                        <?php else: ?>
                            <div class="no-photo">👤</div>
                        <?php endif; ?>
                        <div class="status-dot <?php echo $p['age'] < 18 ? 'dot-minor' : 'dot-adult'; ?>">
                            <?php echo $p['age'] < 18 ? '!' : '✓'; ?>
                        </div>
                    </div>

                    <div class="info">
                        <div class="info-name"><?php echo htmlspecialchars($p['fullname']); ?></div>
                        <div class="info-tags">
                            <span class="tag tag-age">Age <?php echo $p['age']; ?></span>
                            <span class="tag tag-course"><?php echo htmlspecialchars($p['course']); ?></span>
                            <span class="tag tag-lang"><?php echo htmlspecialchars($p['favorite_language']); ?></span>
                            <span class="tag <?php echo $p['age'] < 18 ? 'tag-minor' : 'tag-adult'; ?>">
                                <?php echo $p['age'] < 18 ? 'Minor' : 'Adult'; ?>
                            </span>
                        </div>
                        <div class="info-bio"><?php echo htmlspecialchars($p['bio']); ?></div>
                        <div class="info-meta">Created <?php echo $p['created_at']; ?></div>
                    </div>

                    <button class="btn-delete"
                        onclick="confirmDelete(<?php echo $p['id']; ?>, '<?php echo htmlspecialchars($p['fullname'], ENT_QUOTES); ?>')">
                        🗑
                    </button>

                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</main>

<div class="footer">Profile Generator &nbsp;·&nbsp; <?php echo date('Y'); ?></div>

<!-- MODAL -->
<div class="modal-overlay" id="modalOverlay">
    <div class="modal">
        <div class="modal-icon">🗑</div>
        <h3>Delete Profile</h3>
        <p>Are you sure you want to permanently delete <strong id="modalName"></strong>'s profile? This action cannot be undone.</p>
        <form method="POST" id="deleteForm">
            <input type="hidden" name="delete_id" id="deleteId">
            <div class="modal-actions">
                <button type="button" class="btn-cancel-modal" onclick="closeModal()">Cancel</button>
                <button type="submit" class="btn-confirm-modal">Delete</button>
            </div>
        </form>
    </div>
</div>

<script>
function confirmDelete(id, name) {
    document.getElementById("deleteId").value = id;
    document.getElementById("modalName").textContent = name;
    document.getElementById("modalOverlay").classList.add("active");
}
function closeModal() {
    document.getElementById("modalOverlay").classList.remove("active");
}
document.getElementById("modalOverlay").addEventListener("click", function(e) {
    if (e.target === this) closeModal();
});
</script>

</body>
</html>