<?php
// Stops folder browsing: anyone opening this directory is sent to the home page.
require_once __DIR__ . "/../../core/core.php";
redirect("index.php");
