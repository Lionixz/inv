
<?php
function includeAndCache(string $filePath): bool
{
    $cacheTime = 86400; // 24 hours

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $absolutePath = realpath($filePath);

    if ($absolutePath === false || !is_file($absolutePath)) {
        return false;
    }

    if (
        !isset($_SESSION['cached_content'][$absolutePath]) ||
        (time() - $_SESSION['cached_content'][$absolutePath]['time'] > $cacheTime)
    ) {
        ob_start();

        include $absolutePath;

        $content = ob_get_clean();

        $_SESSION['cached_content'][$absolutePath] = [
            'content' => $content,
            'time' => time()
        ];
    } else {
        $content = $_SESSION['cached_content'][$absolutePath]['content'];
    }

    echo $content;

    return true;
}
