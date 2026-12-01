<?php
/*
 * Copyright © 2025 rainier39 <rainier39@proton.me>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

// logins.php
// Shows recent logins and login attempts.

// Only load the page if it's being requested via the index file.
if (!defined("INDEX")) exit;

// No permission check needed.

$title = lang("panel.loginlogs");

$loginsVars = array(
 "logins" => "",
 "pagination" => ""
);

$itemsPerPage = 20;
$attemptcount = preparedQuery("SELECT COUNT(*) FROM `logs` WHERE (`logtype`='login_fail' OR `logtype`='login_success') AND `targetid`=?", array($_SESSION["id"]));
$ac = $attemptcount->fetch_assoc()["COUNT(*)"];
$pages = ceil($ac/$itemsPerPage);

// Figure out what page we're on.
if (isset($url[2])) {
    $page = clamp((float)$url[2], 1, $pages);
}
// Default to first page.
else {
    $page = 1;
}

// Calculate the offset.
$offset = ($page - 1) * $itemsPerPage;

$attempts = preparedQuery("SELECT `logtype`, `ip`, `useragent`, `timestamp` FROM `logs` WHERE (`logtype`='login_fail' OR `logtype`='login_success') AND `targetid`=? ORDER BY `timestamp` DESC LIMIT ? OFFSET ?", array($_SESSION["id"], $itemsPerPage, $offset));

while ($a = $attempts->fetch_assoc()) {
    $date = date(lang("date.date"), $a["timestamp"]);
    $time = date(lang("date.time"), $a["timestamp"]);
    // Admins get to see IPs.
    if (checkPerm(PERM_MANAGE_USERS)) {
        $ip = htmlspecialchars($a["ip"]);
    }
    // Everyone else sees a redacted IP.
    else {
        $ip = htmlspecialchars(redactIP($a["ip"]));
    }
    $ua = parseUserAgent($a["useragent"]);
    $ua = "<span class='date' title='" . htmlspecialchars($a["useragent"]) . "'>{$ua["os"]}, {$ua["browser"]}</span>";
    $username = lang("panel.logs.you");
    if ($a["logtype"] == "login_success") {
        $loginsVars["logins"] .= "<div class='logEntry'>" . lang("panel.logs.loginsuccess", array($username, $date, $time, $ip, $ua)) . "</div>";
    }
    else {
        $loginsVars["logins"] .= "<div class='logEntry'>" . lang("panel.logs.loginfail", array($username, $date, $time, $ip, $ua)) . "</div>";
    }
}

// If there are no login attempts.
if ($loginsVars["logins"] == "") {
    $loginsVars["logins"] = info("info.nologs");
}

// Generate the pagination.
$loginsVars["pagination"] = generatePagination($pages, $page, "panel/logins");

render_page("panel/logins.html", $loginsVars, $title);

?>
