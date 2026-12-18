<?php
/**
 * CLOTHING STORE — REGISTRATION ROUTE
 * Redirects to the unified luxury authentication portal with registration tab active.
 */
$query = $_GET;
$query['tab'] = 'register';
$target = 'login?' . http_build_query($query);
header("Location: $target");
exit;
