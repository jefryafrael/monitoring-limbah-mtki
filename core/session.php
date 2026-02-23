<?php
if (session_status() === PHP_SESSION_NONE) {

    // SET COOKIE SESSION AGAR GLOBAL (PHP LAMA FRIENDLY)
    session_set_cookie_params(
        0,      // lifetime
        "/",    // path → GLOBAL
        "",     // domain
        false,  // secure
        true    // httponly
    );

    session_start();
}
