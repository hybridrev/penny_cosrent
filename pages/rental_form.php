<?php
$name = $_GET["name"] ?? "";
if (is_string($name) && $name !== "") {
    header(
        "Location: costume_detail.php?name="
            . rawurlencode($name)
            . "&booking=1"
    );
    exit;
}

header("Location: ../index.php");
exit;
