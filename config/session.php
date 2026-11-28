<?php
// config/session.php — Start PHP session (replaces JWT token auth)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}