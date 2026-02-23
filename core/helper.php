<?php
// helper umum, TANPA asset()
function redirect($url) {
    header("Location: $url");
    exit;
}
