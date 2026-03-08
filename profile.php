<?php
session_start();
require "pdo.php";

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

$languages = ["PHP", "JavaScript", "Python", "Java", "C++"];

$profileCreated = false;
$error = "";
$fullname = $age = $course = $favorite = $bio = "";
$photo_path = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $fullname = htmlspecialchars(trim($_POST['fullname']));
    $age      = htmlspecialchars(trim($_POST['age']));
    $course   = htmlspecialchars(trim($_POST['course']));
    $favorite = htmlspecialchars(trim($_POST['favorite']));
    $bio      = htmlspecialchars(trim($_POST['bio']));

    if (empty($fullname) || empty($age) || empty($course) || empty($bio)) {
        $error = "Please complete all fields.";
    } elseif (!is_numeric($age) || $age < 1 || $age > 120) {
        $error = "Please enter a valid age.";
    } else {

        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $file_type     = $_FILES['photo']['type'];
            $file_size     = $_FILES['photo']['size'];
            $max_size      = 2 * 1024 * 1024;

            if (!in_array($file_type, $allowed_types)) {
                $error = "Only JPG, PNG, GIF, and WEBP images are allowed.";
            } elseif ($file_size > $max_size) {
                $error = "Image must be under 2MB.";
            } else {
                $upload_dir = "uploads/";
                if (!is_dir($upload_dir)) mkdir($upload_dir, 0755, true);
                $ext      = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
                $filename = uniqid("profile_", true) . "." . $ext;
                $dest     = $upload_dir . $filename;
                if (move_uploaded_file($_FILES['photo']['tmp_name'], $dest)) {
                    $photo_path = $dest;
                } else {
                    $error = "Failed to upload image. Check folder permissions.";
                }
            }
        }

        if (empty($error)) {
            $stmt = $pdo->prepare("
                INSERT INTO profiles (user_id, fullname, age, course, favorite_language, bio, photo)
                VALUES (:user_id, :fullname, :age, :course, :favorite_language, :bio, :photo)
            ");
            $stmt->execute([
                'user_id'           => $_SESSION['user_id'],
                'fullname'          => $fullname,
                'age'               => (int)$age,
                'course'            => $course,
                'favorite_language' => $favorite,
                'bio'               => $bio,
                'photo'             => $photo_path,
            ]);
            $profileCreated = true;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>New Profile — Profile Generator</title>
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
            --adult:     #3fb950;
            --minor:     #f85149;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: 'Barlow', sans-serif;
            background-color: var(--bg);
            color: var(--text);
            min-height: 100vh;
            background-image:
                radial-gradient(ellipse at 80% 10%, rgba(232,160,32,0.07) 0%, transparent 45%),
                radial-gradient(ellipse at 10% 90%, rgba(31,111,235,0.07) 0%, transparent 45%);
        }

        /* ── NAVBAR ── */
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
        }

        .nav-title span { color: var(--accent); }

        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            background: transparent;
            border: 1px solid var(--border);
            border-radius: 6px;
            color: var(--muted);
            text-decoration: none;
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 14px;
            font-weight: 600;
            letter-spacing: 1px;
            transition: all 0.2s;
        }
        .btn-back:hover { color: var(--text); border-color: var(--muted); }

        /* ── LAYOUT ── */
        .main {
            max-width: 720px;
            margin: 0 auto;
            padding: 48px 24px 64px;
        }

        .page-header {
            margin-bottom: 32px;
        }

        .page-eyebrow {
            font-size: 11px;
            color: var(--accent);
            letter-spacing: 3px;
            text-transform: uppercase;
            margin-bottom: 6px;
        }

        .page-title {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 48px;
            letter-spacing: 4px;
            line-height: 1;
        }

        .page-sub {
            font-size: 14px;
            color: var(--muted);
            margin-top: 6px;
        }

        /* ── ALERTS ── */
        .alert {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 18px;
            border-radius: 8px;
            margin-bottom: 24px;
            font-size: 14px;
            font-weight: 500;
        }

        .alert-error {
            background: rgba(218,54,51,0.1);
            border: 1px solid rgba(218,54,51,0.3);
            color: #f85149;
        }

        .alert-success {
            background: rgba(63,185,80,0.1);
            border: 1px solid rgba(63,185,80,0.3);
            color: #3fb950;
        }

        /* ── FORM ── */
        .form-card {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            padding: 32px;
        }

        .form-section {
            margin-bottom: 28px;
        }

        .form-section-title {
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 13px;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            color: var(--muted);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-section-title::before {
            content: '';
            width: 3px;
            height: 14px;
            background: var(--accent);
            border-radius: 2px;
            display: inline-block;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .form-group {
            margin-bottom: 16px;
        }

        .form-group:last-child { margin-bottom: 0; }

        label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: var(--muted);
            margin-bottom: 8px;
        }

        input[type="text"],
        input[type="number"],
        select,
        textarea {
            width: 100%;
            padding: 11px 14px;
            background: var(--surface2);
            border: 1px solid var(--border);
            border-radius: 6px;
            color: var(--text);
            font-family: 'Barlow', sans-serif;
            font-size: 15px;
            transition: border-color 0.2s, box-shadow 0.2s;
            outline: none;
            -webkit-appearance: none;
        }

        input:focus,
        select:focus,
        textarea:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(232,160,32,0.12);
        }

        input::placeholder,
        textarea::placeholder { color: #484f58; }

        select {
            cursor: pointer;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath d='M1 1l5 5 5-5' stroke='%237d8590' stroke-width='1.5' fill='none' stroke-linecap='round'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: right 14px center;
            padding-right: 36px;
        }

        select option { background: var(--surface2); }

        textarea { resize: vertical; min-height: 100px; }

        /* ── PHOTO UPLOAD ── */
        .photo-upload-zone {
            border: 2px dashed var(--border);
            border-radius: 10px;
            padding: 28px 20px;
            text-align: center;
            cursor: pointer;
            background: var(--surface2);
            transition: all 0.25s;
            position: relative;
        }

        .photo-upload-zone:hover {
            border-color: var(--accent);
            background: rgba(232,160,32,0.04);
        }

        .photo-upload-zone input[type="file"] {
            position: absolute;
            inset: 0;
            opacity: 0;
            cursor: pointer;
            width: 100%;
            height: 100%;
        }

        .upload-icon { font-size: 36px; margin-bottom: 8px; opacity: 0.5; }

        .upload-title {
            font-family: 'Barlow Condensed', sans-serif;
            font-size: 16px;
            font-weight: 600;
            letter-spacing: 1px;
            color: var(--text);
            margin-bottom: 4px;
        }

        .upload-hint {
            font-size: 12px;
            color: var(--muted);
        }

        #previewImg {
            width: 100px;
            height: 100px;
            border-radius: 8px;
            object-fit: cover;
            margin: 0 auto 10px;
            display: none;
            border: 2px solid var(--accent);
        }

        /* ── SUBMIT ── */
        .btn-submit {
            width: 100%;
            padding: 14px;
            background: var(--accent);
            color: var(--bg);
            border: none;
            border-radius: 8px;
            font-family: 'Bebas Neue', sans-serif;
            font-size: 20px;
            letter-spacing: 4px;
            cursor: pointer;
            transition: all 0.2s;
            margin-top: 8px;
        }

        .btn-submit:hover {
            background: var(--accent2);
            transform: translateY(-2px);
            box-shadow: 0 6px 24px rgba(232,160,32,0.3);
        }

        /* ── RESULT CARD ── */
        .result-card {
            margin-top: 32px;
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: 12px;
            overflow: hidden;
            animation: fadeUp 0.5s ease;
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        .result-header {
            background: linear-gradient(135deg, var(--surface2), #1a2234);
            border-bottom: 1px solid var(--border);
            padding: 24px 28px;
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .result-avatar {
            flex-shrink: 0;
        }

        .result-avatar img {
            width: 80px;
            height: 80px;
            border-radius: 10px;
            object-fit: cover;
            border: 2px solid var(--accent);
        }

        .result-avatar-placeholder {
            width: 80px;
            height: 80px;
            border-radius: 10px;
            background: var(--bg);
            border: 2px dashed var(--border);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 36px;
        }

        .result-name {
            font-family: 'Bebas Neue', sans-serif;
            font-size: 32px;
            letter-spacing: 3px;
            line-height: 1;
            margin-bottom: 8px;
        }

        .result-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
        }

        .tag {
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            padding: 3px 10px;
            border-radius: 4px;
        }

        .tag-age   { background: rgba(31,111,235,0.15);  color: #58a6ff; border: 1px solid rgba(31,111,235,0.3); }
        .tag-course{ background: rgba(232,160,32,0.1);   color: var(--accent); border: 1px solid rgba(232,160,32,0.25); }
        .tag-lang  { background: rgba(63,185,80,0.1);    color: #3fb950; border: 1px solid rgba(63,185,80,0.25); }
        .tag-minor { background: rgba(248,81,73,0.1);    color: var(--minor); border: 1px solid rgba(248,81,73,0.25); }
        .tag-adult { background: rgba(63,185,80,0.1);    color: var(--adult); border: 1px solid rgba(63,185,80,0.25); }
        .tag-msg   { background: rgba(232,160,32,0.08);  color: var(--accent); border: 1px solid rgba(232,160,32,0.2); }

        .result-body {
            padding: 24px 28px;
        }

        .result-bio {
            font-size: 14px;
            color: var(--muted);
            line-height: 1.7;
            margin-bottom: 16px;
            padding-left: 12px;
            border-left: 3px solid var(--accent);
        }

        .result-message {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 12px 16px;
            background: rgba(232,160,32,0.06);
            border: 1px solid rgba(232,160,32,0.15);
            border-radius: 6px;
            font-size: 14px;
            color: var(--accent);
            font-weight: 500;
        }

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
    <a href="dashboard.php" class="btn-back">← Dashboard</a>
</nav>

<!-- MAIN -->
<main class="main">

    <div class="page-header">
        <div class="page-eyebrow">Student Directory</div>
        <div class="page-title">New Profile</div>
        <div class="page-sub">Fill in the details below to generate and save a student profile.</div>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-error">⚠ <?php echo $error; ?></div>
    <?php endif; ?>

    <?php if ($profileCreated): ?>
        <div class="alert alert-success">✓ Profile saved successfully!</div>
    <?php endif; ?>

    <div class="form-card">
        <form id="profileForm" method="POST" enctype="multipart/form-data">

            <!-- PHOTO -->
            <div class="form-section">
                <div class="form-section-title">Profile Photo <span style="color:#484f58;font-size:10px;margin-left:4px;">Optional · JPG/PNG/GIF/WEBP · Max 2MB</span></div>
                <div class="photo-upload-zone" id="uploadZone">
                    <input type="file" id="photo" name="photo" accept="image/*">
                    <img id="previewImg" src="" alt="Preview">
                    <div id="uploadPrompt">
                        <div class="upload-icon">📷</div>
                        <div class="upload-title">Click to upload photo</div>
                        <div class="upload-hint">Drag & drop or click to browse</div>
                    </div>
                    <div id="fileName" style="font-size:12px;color:var(--muted);margin-top:8px;"></div>
                </div>
            </div>

            <!-- PERSONAL INFO -->
            <div class="form-section">
                <div class="form-section-title">Personal Information</div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="fullname" value="<?php echo $fullname; ?>" placeholder="e.g. Juan dela Cruz">
                    </div>
                    <div class="form-group">
                        <label>Age</label>
                        <input type="number" name="age" value="<?php echo $age; ?>" placeholder="e.g. 19" min="1" max="120">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Course</label>
                        <input type="text" name="course" value="<?php echo $course; ?>" placeholder="e.g. BSIT, BSCS">
                    </div>
                    <div class="form-group">
                        <label>Favorite Language</label>
                        <select name="favorite" id="favorite">
                            <?php foreach ($languages as $lang): ?>
                                <option value="<?php echo $lang; ?>" <?php echo ($favorite == $lang) ? 'selected' : ''; ?>>
                                    <?php echo $lang; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- BIO -->
            <div class="form-section">
                <div class="form-section-title">Short Bio</div>
                <div class="form-group">
                    <label>About</label>
                    <textarea name="bio" placeholder="Write a short bio about the student..."><?php echo $bio; ?></textarea>
                </div>
            </div>

            <button type="submit" class="btn-submit">Generate &amp; Save Profile</button>

        </form>
    </div>

    <!-- RESULT -->
    <?php if ($profileCreated): ?>
        <div class="result-card">
            <div class="result-header">
                <div class="result-avatar">
                    <?php if (!empty($photo_path)): ?>
                        <img src="<?php echo htmlspecialchars($photo_path); ?>" alt="Photo">
                    <?php else: ?>
                        <div class="result-avatar-placeholder">👤</div>
                    <?php endif; ?>
                </div>
                <div>
                    <div class="result-name"><?php echo $fullname; ?></div>
                    <div class="result-tags">
                        <span class="tag tag-age">Age <?php echo $age; ?></span>
                        <span class="tag tag-course"><?php echo $course; ?></span>
                        <span class="tag tag-lang"><?php echo $favorite; ?></span>
                        <span class="tag <?php echo $age < 18 ? 'tag-minor' : 'tag-adult'; ?>">
                            <?php echo $age < 18 ? 'Minor' : 'Adult'; ?>
                        </span>
                    </div>
                </div>
            </div>
            <div class="result-body">
                <div class="result-bio"><?php echo $bio; ?></div>
                <div class="result-message">
                    💡
                    <?php if ($favorite == "PHP"): ?>
                        Great! You are ready for OOP in PHP!
                    <?php else: ?>
                        You will soon learn OOP using PHP!
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

</main>

<div class="footer">Profile Generator &nbsp;·&nbsp; <?php echo date('Y'); ?></div>

<script>
document.getElementById("photo").addEventListener("change", function() {
    const file = this.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview = document.getElementById("previewImg");
            preview.src = e.target.result;
            preview.style.display = "block";
            document.getElementById("uploadPrompt").style.display = "none";
            document.getElementById("fileName").textContent = "📎 " + file.name;
        };
        reader.readAsDataURL(file);
    }
});

document.getElementById("profileForm").addEventListener("submit", function(e) {
    const fullname = this.fullname.value.trim();
    const age      = this.age.value.trim();
    const course   = this.course.value.trim();
    const bio      = this.bio.value.trim();
    if (!fullname || !age || !course || !bio) {
        alert("Please complete all fields.");
        e.preventDefault();
    }
});
</script>

</body>
</html>