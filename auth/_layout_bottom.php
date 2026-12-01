<?php
// auth/_layout_bottom.php — M3's shared footer if it exists, otherwise close the page.
$__footer = __DIR__ . '/../includes/footer.php';
if (is_file($__footer)) {
    include $__footer;
} else {
    echo "</body>\n</html>\n";
}
