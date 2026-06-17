<?php
require_once "config.php";

require_once "sample-data.php";
 
$sql="INSERT INTO search_items (title,description,page_name,page_fav_icon_path,page_url,created_at)
VALUES(?,?,?,?,?,?)";

$stmt = $pdo->prepare($sql);

$count = 0;

foreach($sampleData as $row){
    $stmt->execute([
        $row['title'],
        $row['description'],
        $row['page_name'],
        $row['page_fav_icon_path'],
        $row['page_url'],
        $row['created_at'],
    ]);
    $count++;
}

echo $count . "Records Inserted Successfully.";