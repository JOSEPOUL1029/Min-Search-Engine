<?php
require_once "config.php";

$startTime = microtime(true);
$query = trim($_GET['q'] ?? '');

if ($query === '') {
    die("Please enter a search term.");
}

$stop_words = ['in','the','and','at','on','is','of','for'];
$keywords = preg_split('/\s+/', $query);


$perPage = 4; 
$page = max((int)($_GET['page'] ?? 1), 1);
$offset = ($page - 1) * $perPage;

$conditions = [];
$params = [];
foreach ($keywords as $word) {
    if (!empty($word)) {
        $conditions[] = "(title ILIKE ? OR description ILIKE ?)";
        $params[] = "%$word%";
        $params[] = "%$word%";
    }
}
$whereSql = implode(" OR ", $conditions);

$countSql = "SELECT COUNT(*) FROM search_items WHERE $whereSql";
$countStmt = $pdo->prepare($countSql);
$countStmt->execute($params);
$totalResultsFound = $countStmt->fetchColumn();
$totalPages = ceil($totalResultsFound / $perPage);

$sql = "SELECT * FROM search_items
        WHERE $whereSql
        ORDER BY id DESC
        LIMIT $perPage OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

$timeTaken = round(microtime(true) - $startTime, 4);

function highlight($text, $words) {
    foreach ($words as $word) {
        if (!empty($word)) {
            $safeWord = preg_quote($word, '/');
            $text = preg_replace("/($safeWord)/i", "<mark>$1</mark>", $text);
        }
    }
    return $text;
}

function createSnippet($text, $keywords, $length = 180) {
    $text = strip_tags($text);
    $textLower = strtolower($text);
    $position = -1;
    foreach ($keywords as $word) {
        if ($word != '') {
            $pos = strpos($textLower, strtolower($word));
            if ($pos !== false) { $position = $pos; break; }
        }
    }
    if ($position != -1) {
        $start = max(0, $position - $length / 2);
        $snippet = substr($text, $start, $length);
    } else {
        $snippet = substr($text, 0, $length);
    }
    return "..." . trim($snippet) . "...";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Search Results</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
    <div class="search-bar-container">
        <a href="index.php" class="logo">Search</a>
        <form action="results.php" method="GET" class="search-form">
            <span class="search-icon">🔍</span>
            <input type="text" name="q" class="search-input" value="<?php echo htmlspecialchars($query); ?>">
        </form>
    </div>
</header>

<main>
    <p class="stats">
        About <strong><?php echo $totalResultsFound; ?></strong> results found 
        (<?php echo $timeTaken; ?> seconds)
    </p>

    <?php if ($totalResultsFound > 0): ?>
        <?php foreach ($results as $row): ?>
            <div class="result-item">
                <div class="result-header">
                    <img src="<?php echo htmlspecialchars($row['page_fav_icon_path'] ?? ''); ?>" class="favicon">
                    <a href="<?php echo htmlspecialchars($row['page_url']); ?>" class="result-url" target="_blank">
                        <?php echo htmlspecialchars($row['page_url']); ?>
                    </a>
                </div>
                <h3 class="result-title">
                    <a href="<?php echo htmlspecialchars($row['page_url']); ?>">
                        <?php echo highlight($row['title'], $keywords); ?>
                    </a>
                </h3>
                <p class="result-snippet">
                    <?php
                    $snippet = createSnippet($row['description'], $keywords);
                    echo highlight($snippet, $keywords);
                    ?>
                </p>  
            </div>
        <?php endforeach; ?>

        <div class="pagination">
           <?php
            $blockStart = floor(($page -1) /4)*4 +1;
            $blockEnd = min($blockStart + 3,$totalPages);
            ?>
            <?php if ($page > 1): ?>
                <a href="?q=<?php echo urlencode($query); ?>&page=<?php echo $page - 1; ?>" class="page-link">Prev</a>
            <?php endif; ?>

            <?php for ($i = $blockStart; $i <= $blockEnd; $i++): ?>
                <a href="?q=<?php echo urlencode($query); ?>&page=<?php echo $i; ?>" 
                   class="page-link <?php echo ($i == $page) ? 'current' : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <a href="?q=<?php echo urlencode($query);
            ?>&page=<?php echo $page + 1; ?>" class="page-link">Next</a>
            <?php endif; ?>
        </div>
        <?php else: ?>
            <p>No results found for your search.</p>
            <?php endif; ?>
        </main>
    </body>
</html>