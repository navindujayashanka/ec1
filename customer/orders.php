<?php
require_once __DIR__ . '/../includes/auth.php';
require_role(['customer', 'admin', 'seller', 'rider'], 'customer/login.php');
redirect('customer/dashboard.php?tab=orders');
