<?php
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: application/json; charset=utf-8');
include 'config.php';

$response = array();

// 1. SIAPKAN ARRAY KOSONG
$manual_channels = array();
$playlists = array();

// 2. CEK KONEKSI DATABASE
if ($conn->connect_error) {
    echo json_encode(["manual" => [], "playlists" => []]);
    exit();
}

// 3. AMBIL DATA MANUAL (Input Satu-Satu)
$sql_manual = "SELECT * FROM channels WHERE status='enabled' ORDER BY lcn ASC";
$res_manual = $conn->query($sql_manual);

if ($res_manual) {
    while($row = $res_manual->fetch_assoc()) {
        $manual_channels[] = array(
            "id" => $row['id'],
            "name" => $row['title'],
            "url" => $row['stream_url'],
            "logo" => $row['logo_url'],
            "category" => $row['category']
        );
    }
}

// 4. AMBIL DATA PLAYLIST (M3U)
$sql_playlist = "SELECT * FROM playlists";
$res_playlist = $conn->query($sql_playlist);

if ($res_playlist) {
    while($row = $res_playlist->fetch_assoc()) {
        $playlists[] = array(
            "source_name" => $row['name'],
            "url" => $row['url'],
            "default_category" => $row['default_category']
        );
    }
}

// 5. BUNGKUS KE DALAM FORMAT HYBRID
// Android membaca kunci "manual" dan "playlists"
$response['manual'] = $manual_channels;
$response['playlists'] = $playlists;

echo json_encode($response, JSON_PRETTY_PRINT);
?>