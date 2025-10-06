<?php
$auth = Auth::getInstance();
$auth->logout();
redirect('index.php?page=login');