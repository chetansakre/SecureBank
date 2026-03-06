<?php
// Prevent clickjacking
header("X-Frame-Options: DENY");
// Prevent MIME sniffing
header("X-Content-Type-Options: nosniff");
// XSS protection for older browsers
header("X-XSS-Protection: 1; mode=block");
// Referrer policy
header("Referrer-Policy: strict-origin-when-cross-origin");
// Content Security Policy - restrict JS/CSS sources
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:;");
