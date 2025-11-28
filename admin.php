<?php
include 'config.php';

// FUNGSI UPLOAD GAMBAR
function uploadLogo($file) {
    // Tentukan folder tujuan
    $target_dir = "uploads/";
    
    // Ambil ekstensi file (jpg/png)
    $imageFileType = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
    
    // Generate nama file unik (biar gak bentrok)
    $new_name = uniqid() . "." . $imageFileType;
    $target_file = $target_dir . $new_name;
    
    // Cek apakah file benar gambar
    $check = getimagesize($file["tmp_name"]);
    if($check !== false) {
        if (move_uploaded_file($file["tmp_name"], $target_file)) {
        
            return "uploads/" . $new_name; 
        }
    }
    return null;
}

// --- LOGIC 1: TAMBAH CHANNEL (DENGAN UPLOAD) ---
if (isset($_POST['add_channel'])) {
    $logo_url = $_POST['logo_url_text']; // Default ambil dari text
    
    // Jika ada file yang diupload, timpa logo_url
    if(isset($_FILES['logo_file']) && $_FILES['logo_file']['error'] == 0){
        $uploaded = uploadLogo($_FILES['logo_file']);
        if($uploaded) $logo_url = "http://".$_SERVER['SERVER_NAME'].dirname($_SERVER['PHP_SELF'])."/".$uploaded;
    }

    $stmt = $conn->prepare("INSERT INTO channels (lcn, title, category, stream_url, logo_url) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("issss", $_POST['lcn'], $_POST['title'], $_POST['category'], $_POST['stream_url'], $logo_url);
    if($stmt->execute()) header("Location: admin.php?tab=manual&msg=saved");
}

// --- LOGIC 2: EDIT CHANNEL (DENGAN UPLOAD) ---
if (isset($_POST['edit_channel'])) {
    $id = $_POST['edit_id'];
    $logo_url = $_POST['logo_url_text']; 

    if(isset($_FILES['logo_file']) && $_FILES['logo_file']['error'] == 0){
        $uploaded = uploadLogo($_FILES['logo_file']);
        if($uploaded) $logo_url = "http://".$_SERVER['SERVER_NAME'].dirname($_SERVER['PHP_SELF'])."/".$uploaded;
    }

    $stmt = $conn->prepare("UPDATE channels SET lcn=?, title=?, category=?, stream_url=?, logo_url=? WHERE id=?");
    $stmt->bind_param("issssi", $_POST['lcn'], $_POST['title'], $_POST['category'], $_POST['stream_url'], $logo_url, $id);
    
    if($stmt->execute()) header("Location: admin.php?tab=manual&msg=updated");
}

// --- LOGIC LAIN ---
if (isset($_POST['add_playlist'])) {
    $stmt = $conn->prepare("INSERT INTO playlists (name, url, default_category) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $_POST['name'], $_POST['url'], $_POST['default_category']);
    if($stmt->execute()) header("Location: admin.php?tab=playlist&msg=saved");
}

if (isset($_GET['del_channel'])) {
    $conn->query("DELETE FROM channels WHERE id=".$_GET['del_channel']);
    header("Location: admin.php?tab=manual");
}
if (isset($_GET['del_playlist'])) {
    $conn->query("DELETE FROM playlists WHERE id=".$_GET['del_playlist']);
    header("Location: admin.php?tab=playlist");
}

// --- DATA DASHBOARD ---
$total_manual = $conn->query("SELECT COUNT(*) as count FROM channels")->fetch_assoc()['count'];
$total_playlist = $conn->query("SELECT COUNT(*) as count FROM playlists")->fetch_assoc()['count'];
$active_channels = $conn->query("SELECT COUNT(*) as count FROM channels WHERE status='enabled'")->fetch_assoc()['count'];

$activeTab = isset($_GET['tab']) ? $_GET['tab'] : 'dashboard';
?>

<!DOCTYPE html>
<html lang="id" data-bs-theme="dark">
<head>
    <meta charset="UTF-8">
    <title>TV Hotel Admin</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <style>
        body { transition: 0.3s; }
        .img-preview { background: #333; padding: 2px; border-radius: 4px; object-fit: contain; }
        .card-stats { border: none; border-radius: 12px; transition: transform 0.2s; }
        .card-stats:hover { transform: translateY(-5px); }
        .bg-gradient-primary { background: linear-gradient(45deg, #4e73df, #224abe); }
        .bg-gradient-success { background: linear-gradient(45deg, #1cc88a, #13855c); }
        .bg-gradient-info { background: linear-gradient(45deg, #36b9cc, #258391); }
        
        [data-bs-theme="dark"] .modal-content { background-color: #2b2b2b; border: 1px solid #444; }
        .nav-link.active { font-weight: bold; border-bottom: 3px solid #ffc107 !important; color: #ffc107 !important;}
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg bg-body-tertiary border-bottom mb-4">
  <div class="container">
    <a class="navbar-brand fw-bold text-warning" href="#"><i class="bi bi-tv-fill"></i> MMA TV MANAGER</a>
    <button class="btn btn-outline-secondary btn-sm" onclick="toggleTheme()"><i class="bi bi-circle-half"></i> Tema</button>
  </div>
</nav>

<div class="container">
    
    <ul class="nav nav-tabs mb-4 border-bottom-0">
        <li class="nav-item"><a class="nav-link <?= $activeTab=='dashboard'?'active':'' ?>" href="?tab=dashboard"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
        <li class="nav-item"><a class="nav-link <?= $activeTab=='manual'?'active':'' ?>" href="?tab=manual"><i class="bi bi-hdd-network"></i> Channel Manual</a></li>
        <li class="nav-item"><a class="nav-link <?= $activeTab=='playlist'?'active':'' ?>" href="?tab=playlist"><i class="bi bi-link"></i> Playlist External</a></li>
    </ul>

    <?php if($activeTab == 'dashboard'): ?>
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card card-stats bg-gradient-primary text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase mb-1">Total Channel Manual</h6>
                            <h2 class="mb-0 fw-bold"><?= $total_manual ?></h2>
                        </div>
                        <i class="bi bi-broadcast fs-1 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-stats bg-gradient-success text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase mb-1">Status Aktif</h6>
                            <h2 class="mb-0 fw-bold"><?= $active_channels ?> <span class="fs-6 fw-normal">Channel Live</span></h2>
                        </div>
                        <i class="bi bi-check-circle-fill fs-1 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-stats bg-gradient-info text-white h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase mb-1">Playlist External</h6>
                            <h2 class="mb-0 fw-bold"><?= $total_playlist ?> <span class="fs-6 fw-normal">Sumber</span></h2>
                        </div>
                        <i class="bi bi-cloud-download-fill fs-1 opacity-50"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="card shadow-sm">
        <div class="card-header fw-bold"><i class="bi bi-activity"></i> Status Server</div>
        <div class="card-body">
            <p><strong>IP Server:</strong> <?= $_SERVER['SERVER_NAME'] ?></p>
            <p><strong>Lokasi Script:</strong> <?= dirname($_SERVER['PHP_SELF']) ?></p>
            <div class="alert alert-info mb-0">
                <i class="bi bi-info-circle"></i> Pastikan aplikasi Android mengarah ke: <strong>http://<?= $_SERVER['SERVER_ADDR'] ?? $_SERVER['SERVER_NAME'] ?>/tvhotel/api.php</strong>
            </div>
        </div>
    </div>
    <?php endif; ?>


    <?php if($activeTab == 'manual'): ?>
    <div class="d-flex justify-content-between mb-3">
        <h5><i class="bi bi-list-ul"></i> Kelola Channel</h5>
        <button class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#modalManual"><i class="bi bi-plus-lg"></i> Tambah Channel</button>
    </div>
    
    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center">No</th>
                            <th class="text-center">Logo</th>
                            <th>Nama Channel</th>
                            <th>Kategori</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $res = $conn->query("SELECT * FROM channels ORDER BY lcn ASC");
                        while($row = $res->fetch_assoc()): ?>
                        <tr>
                            <td class="text-center fw-bold"><?= $row['lcn'] ?></td>
                            <td class="text-center"><img src="<?= $row['logo_url'] ?: 'https://via.placeholder.com/50' ?>" width="40" height="40" class="img-preview"></td>
                            <td>
                                <div class="fw-bold"><?= htmlspecialchars($row['title']) ?></div>
                                <small class="text-muted" style="font-size:10px"><?= substr($row['stream_url'], 0, 30) ?>...</small>
                            </td>
                            <td><span class="badge bg-secondary"><?= htmlspecialchars($row['category']) ?></span></td>
                            <td><span class="badge bg-success">LIVE</span></td>
                            <td>
                                <button class="btn btn-warning btn-sm" onclick='editData(<?= json_encode($row) ?>)'><i class="bi bi-pencil-fill"></i></button>
                                <a href="?del_channel=<?= $row['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus?')"><i class="bi bi-trash-fill"></i></a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <?php endif; ?>


    <?php if($activeTab == 'playlist'): ?>
    <div class="d-flex justify-content-between mb-3">
        <h5><i class="bi bi-collection-play"></i> Sumber Playlist (M3U)</h5>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalPlaylist">+ Tambah Playlist</button>
    </div>
    <table class="table table-hover align-middle table-bordered">
        <thead class="table-light"><tr><th>Provider</th><th>URL</th><th>Kategori</th><th>Aksi</th></tr></thead>
        <tbody>
            <?php $res = $conn->query("SELECT * FROM playlists");
            while($row = $res->fetch_assoc()): ?>
            <tr>
                <td class="fw-bold"><?= htmlspecialchars($row['name']) ?></td>
                <td class="small text-truncate" style="max-width:300px"><?= $row['url'] ?></td>
                <td><?= $row['default_category'] ?></td>
                <td><a href="?del_playlist=<?= $row['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus?')"><i class="bi bi-trash"></i></a></td>
            </tr>
            <?php endwhile; ?>
        </tbody>
    </table>
    <?php endif; ?>

</div>

<div class="modal fade" id="modalManual" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" enctype="multipart/form-data"> <div class="modal-header"><h5 class="modal-title">Tambah Channel</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="row g-2">
            <div class="col-3"><label>LCN</label><input type="number" name="lcn" class="form-control" required></div>
            <div class="col-9"><label>Nama</label><input type="text" name="title" class="form-control" required></div>
        </div>
        <div class="mt-2"><label>Kategori</label><input type="text" name="category" class="form-control"></div>
        
        <div class="mt-2 p-2 border rounded bg-opacity-10 bg-secondary">
            <label class="form-label fw-bold small">Logo Channel</label>
            <div class="input-group mb-2">
                <span class="input-group-text"><i class="bi bi-upload"></i></span>
                <input type="file" name="logo_file" class="form-control" accept="image/*">
            </div>
            <div class="text-center small text-muted">- ATAU -</div>
            <input type="text" name="logo_url_text" class="form-control form-control-sm mt-2" placeholder="Paste URL Logo (http://...)">
        </div>

        <div class="mt-2"><label>Stream URL</label><input type="text" name="stream_url" class="form-control" required></div>
      </div>
      <div class="modal-footer"><button type="submit" name="add_channel" class="btn btn-success">Simpan</button></div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="modalEdit" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form method="POST" enctype="multipart/form-data">
      <div class="modal-header bg-warning text-dark"><h5 class="modal-title">Edit Channel</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <input type="hidden" name="edit_id" id="edit_id">
        <div class="row g-2">
            <div class="col-3"><label>LCN</label><input type="number" name="lcn" id="edit_lcn" class="form-control" required></div>
            <div class="col-9"><label>Nama</label><input type="text" name="title" id="edit_title" class="form-control" required></div>
        </div>
        <div class="mt-2"><label>Kategori</label><input type="text" name="category" id="edit_category" class="form-control"></div>
        
        <div class="mt-2 p-2 border rounded bg-opacity-10 bg-secondary">
            <label class="form-label fw-bold small">Ganti Logo</label>
            <input type="file" name="logo_file" class="form-control mb-2" accept="image/*">
            <label class="small">URL Saat Ini:</label>
            <input type="text" name="logo_url_text" id="edit_logo" class="form-control form-control-sm">
        </div>

        <div class="mt-2"><label>Stream URL</label><input type="text" name="stream_url" id="edit_stream" class="form-control" required></div>
      </div>
      <div class="modal-footer"><button type="submit" name="edit_channel" class="btn btn-warning">Update</button></div>
      </form>
    </div>
  </div>
</div>

<div class="modal fade" id="modalPlaylist" tabindex="-1">
    <div class="modal-dialog"><div class="modal-content">
      <form method="POST"><div class="modal-header"><h5 class="modal-title">Tambah Playlist</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-2"><label>Provider</label><input type="text" name="name" class="form-control" required></div>
        <div class="mb-2"><label>URL</label><input type="text" name="url" class="form-control" required></div>
        <div class="mb-2"><label>Def. Kategori</label><input type="text" name="default_category" class="form-control" value="Playlist"></div>
      </div>
      <div class="modal-footer"><button type="submit" name="add_playlist" class="btn btn-primary">Simpan</button></div></form>
    </div></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function editData(data) {
        document.getElementById('edit_id').value = data.id;
        document.getElementById('edit_lcn').value = data.lcn;
        document.getElementById('edit_title').value = data.title;
        document.getElementById('edit_category').value = data.category;
        document.getElementById('edit_logo').value = data.logo_url;
        document.getElementById('edit_stream').value = data.stream_url;
        new bootstrap.Modal(document.getElementById('modalEdit')).show();
    }
    
    function toggleTheme() {
        const html = document.documentElement;
        const newTheme = html.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
        html.setAttribute('data-bs-theme', newTheme);
        localStorage.setItem('theme', newTheme);
    }
    if(localStorage.getItem('theme')) document.documentElement.setAttribute('data-bs-theme', localStorage.getItem('theme'));
</script>
</body>
</html>