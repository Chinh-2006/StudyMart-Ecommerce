<?php
require_once __DIR__ . '/../../config/db.php';
if (!isAdmin()) { redirect_to('auth/login.php?required=admin'); }
