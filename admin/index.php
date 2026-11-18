<?php
session_start();
require __DIR__ . '/config.php';

$msg = '';
$BASE = realpath(__DIR__ . '/..');
$TARGETS = [
    'projects' => 'images/projects',
    'gallery'  => 'images/gallery',
];

function listFolders($dir) {
    $out = [];
    if (!is_dir($dir)) return $out;
    foreach (scandir($dir) as $f) {
        if ($f === '.' || $f === '..' || !is_dir("$dir/$f")) continue;
        $out[] = ['name' => $f, 'count' => count(glob("$dir/$f/photo*.jpg"))];
    }
    usort($out, fn($a, $b) => strcasecmp($a['name'], $b['name']));
    return $out;
}

function listPhotos($dir) {
    $files = array_map('basename', glob("$dir/*.{jpg,jpeg,png,JPG,JPEG,PNG}", GLOB_BRACE));
    natcasesort($files);
    return array_values($files);
}

function deleteTree($path) {
    if (!is_dir($path)) return false;
    foreach (scandir($path) as $f) {
        if ($f === '.' || $f === '..') continue;
        $p = "$path/$f";
        is_dir($p) ? deleteTree($p) : unlink($p);
    }
    return rmdir($path);
}

/* Returns true only if the folder exists in the given section. */
function folderExists($BASE, $TARGETS, $type, $name) {
    if (!isset($TARGETS[$type])) return false;
    foreach (listFolders($BASE . '/' . $TARGETS[$type]) as $f) {
        if ($f['name'] === $name) return true;
    }
    return false;
}

if (isset($_POST['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

if (isset($_POST['login'])) {
    if (password_verify($_POST['password'] ?? '', $PASSWORD_HASH)) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        header('Location: index.php');
        exit;
    }
    $msg = 'Wrong password.';
}

$loggedIn = !empty($_SESSION['admin']);

if ($loggedIn && isset($_POST['upload'])) {
    $type = $_POST['target'] ?? '';
    $typed = trim($_POST['new_folder'] ?? '');
    $chosen = trim($_POST['folder'] ?? '');
    $folder = preg_replace('/[^\p{L}\p{N} _\-]/u', '', $typed !== '' ? $typed : $chosen);

    if (!isset($TARGETS[$type]) || $folder === '') {
        $msg = 'Choose a section and a folder, or type a new folder name.';
    } else {
        $dir = $BASE . '/' . $TARGETS[$type] . '/' . $folder;
        if (!is_dir($dir)) mkdir($dir, 0755, true);

        $saved = 0;
        $files = $_FILES['photos'] ?? null;
        if ($files) {
            foreach ($files['tmp_name'] as $i => $tmp) {
                if ($files['error'][$i] !== UPLOAD_ERR_OK) continue;
                $info = @getimagesize($tmp);
                if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG])) continue;

                $img = $info[2] === IMAGETYPE_PNG ? imagecreatefrompng($tmp) : imagecreatefromjpeg($tmp);
                $n = 1;
                while (file_exists("$dir/photo$n.jpg")) $n++;
                imagejpeg($img, "$dir/photo$n.jpg", 90);
                imagedestroy($img);
                $saved++;
            }
        }
        $msg = "Saved $saved photo(s) to $folder.";
        if ($saved > 0) $msg .= ' Update the photo count for this album in index.html if needed.';
    }
}

if ($loggedIn && isset($_POST['delete'])) {
    $type = $_POST['target'] ?? '';
    $name = $_POST['name'] ?? '';
    if (folderExists($BASE, $TARGETS, $type, $name)) {
        $ok = deleteTree($BASE . '/' . $TARGETS[$type] . '/' . $name);
        $msg = $ok ? "Deleted folder \"$name\"." : "Could not delete \"$name\".";
    } else {
        $msg = 'Folder not found.';
    }
}

/* View mode: show the photos inside one folder. */
$viewing = null;
if ($loggedIn && isset($_GET['view'], $_GET['name'])) {
    $vType = $_GET['view'];
    $vName = $_GET['name'];
    if (folderExists($BASE, $TARGETS, $vType, $vName)) {
        $viewing = [
            'type'   => $vType,
            'name'   => $vName,
            'photos' => listPhotos($BASE . '/' . $TARGETS[$vType] . '/' . $vName),
            'web'    => '../' . $TARGETS[$vType] . '/' . rawurlencode($vName),
        ];
    } else {
        $msg = 'Folder not found.';
    }
}

$folders = [];
foreach ($TARGETS as $key => $path) {
    $folders[$key] = listFolders($BASE . '/' . $path);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1"/>
<title>Admin — SKGARITNORTE</title>
<style>
body{font-family:Arial,sans-serif;background:#f4f8f4;margin:0;padding:2rem;color:#1c2b1a}
.box{background:#fff;max-width:560px;margin:0 auto;padding:1.5rem;border-radius:12px;box-shadow:0 2px 12px rgba(0,0,0,.08)}
.box.wide{max-width:900px}
h1{font-size:1.3rem;margin-top:0}
h2{font-size:1rem;margin:1.5rem 0 .5rem}
label{display:block;margin:.8rem 0 .3rem;font-weight:bold}
input,select{width:100%;padding:.6rem;border:1px solid #ccc;border-radius:6px;box-sizing:border-box}
button{margin-top:1rem;background:#4a9e42;color:#fff;border:0;padding:.7rem 1.2rem;border-radius:6px;cursor:pointer}
.msg{padding:.7rem;background:#e8f7e7;border-radius:6px;margin-bottom:1rem}
.err{background:#fde8e8}
.logout{background:#888}
.hint{font-size:.8rem;color:#666;margin-top:.3rem}
.dd{border:1px solid #e5ece5;border-radius:8px;margin-bottom:.6rem;overflow:hidden}
.dd summary{cursor:pointer;padding:.6rem .8rem;font-weight:bold;background:#f4f8f4;list-style:none}
.dd summary::-webkit-details-marker{display:none}
.dd summary::before{content:'▸ ';display:inline-block}
.dd[open] summary::before{content:'▾ '}
.dd-row{display:flex;justify-content:space-between;align-items:center;padding:.45rem .8rem;border-top:1px solid #eef3ee;font-size:.9rem;gap:.5rem}
.dd-row .cnt{color:#666;white-space:nowrap;margin-left:auto}
.act{display:flex;gap:.4rem;align-items:center}
.act form{margin:0}
.btn-small{margin:0;padding:.3rem .6rem;font-size:.8rem;text-decoration:none;display:inline-block;border:0;border-radius:6px;color:#fff;cursor:pointer}
.view{background:#2e6e8e}
.view:hover{background:#245a74}
.del{background:#c0392b}
.del:hover{background:#a93226}
.back{display:inline-block;margin-bottom:1rem;color:#2e6e28;text-decoration:none;font-weight:bold}
.thumbs{display:grid;grid-template-columns:repeat(auto-fill,minmax(130px,1fr));gap:.75rem;margin-top:1rem}
.thumb{border:1px solid #e5ece5;border-radius:8px;overflow:hidden;background:#fafcfa}
.thumb img{width:100%;height:110px;object-fit:cover;display:block}
.thumb div{font-size:.75rem;padding:.35rem .4rem;word-break:break-all;color:#444}
</style>
</head>
<body>
<div class="box<?= $viewing ? ' wide' : '' ?>">
<?php if (!$loggedIn): ?>
    <h1>Admin login</h1>
    <?php if ($msg): ?><div class="msg err"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <form method="post">
        <label>Password</label>
        <input type="password" name="password" required>
        <button type="submit" name="login">Log in</button>
    </form>

<?php elseif ($viewing): ?>
    <a class="back" href="index.php">← Back to admin</a>
    <h1><?= htmlspecialchars($viewing['name']) ?> <span style="font-weight:normal;color:#666;font-size:.9rem">(<?= ucfirst($viewing['type']) ?>, <?= count($viewing['photos']) ?> photo(s))</span></h1>

    <?php if (!$viewing['photos']): ?>
        <p>This folder has no photos yet.</p>
    <?php endif; ?>

    <div class="thumbs">
        <?php foreach ($viewing['photos'] as $p): ?>
            <div class="thumb">
                <img src="<?= $viewing['web'] . '/' . rawurlencode($p) ?>" alt="<?= htmlspecialchars($p) ?>" loading="lazy">
                <div><?= htmlspecialchars($p) ?></div>
            </div>
        <?php endforeach; ?>
    </div>

<?php else: ?>
    <h1>Upload photos</h1>
    <?php if ($msg): ?><div class="msg"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

    <form method="post" enctype="multipart/form-data">
        <label>Section</label>
        <select name="target" id="target">
            <option value="projects">Projects</option>
            <option value="gallery">Gallery</option>
        </select>

        <label>Existing folder</label>
        <select name="folder" id="folder"></select>

        <label>Or create a new folder</label>
        <input type="text" name="new_folder" placeholder="e.g. Christmas Party 2026">
        <div class="hint">If you type a new name here, it is used instead of the dropdown.</div>

        <label>Photos (JPG or PNG)</label>
        <input type="file" name="photos[]" accept="image/jpeg,image/png" multiple required>

        <button type="submit" name="upload">Upload</button>
    </form>

    <h2>Existing folders</h2>
    <?php foreach ($folders as $key => $list): ?>
        <details class="dd">
            <summary><?= $key === 'projects' ? 'Projects' : 'Gallery' ?> (<?= count($list) ?>)</summary>
            <?php if (!$list): ?>
                <div class="dd-row"><span>No folders yet.</span></div>
            <?php endif; ?>
            <?php foreach ($list as $f): ?>
                <div class="dd-row">
                    <span><?= htmlspecialchars($f['name']) ?></span>
                    <span class="cnt"><?= $f['count'] ?> photo(s)</span>
                    <div class="act">
                        <a class="btn-small view" href="index.php?view=<?= $key ?>&name=<?= rawurlencode($f['name']) ?>">View</a>
                        <form method="post" onsubmit="return confirm('Delete the folder &quot;<?= htmlspecialchars($f['name'], ENT_QUOTES) ?>&quot; and all its photos? This cannot be undone.');">
                            <input type="hidden" name="target" value="<?= $key ?>">
                            <input type="hidden" name="name" value="<?= htmlspecialchars($f['name']) ?>">
                            <button type="submit" name="delete" class="btn-small del">Delete</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </details>
    <?php endforeach; ?>

    <form method="post" style="margin-top:1rem"><button class="logout" type="submit" name="logout">Log out</button></form>

    <script>
    const folderData = <?= json_encode($folders, JSON_UNESCAPED_UNICODE) ?>;
    const targetSel = document.getElementById('target');
    const folderSel = document.getElementById('folder');
    function fillFolders(){
        folderSel.innerHTML = '';
        const list = folderData[targetSel.value] || [];
        if (!list.length) {
            const o = document.createElement('option');
            o.value = ''; o.textContent = '(no folders yet)';
            folderSel.appendChild(o);
        }
        list.forEach(f => {
            const o = document.createElement('option');
            o.value = f.name; o.textContent = f.name + ' (' + f.count + ')';
            folderSel.appendChild(o);
        });
    }
    targetSel.addEventListener('change', fillFolders);
    fillFolders();
    </script>
<?php endif; ?>
</div>
</body>
</html>