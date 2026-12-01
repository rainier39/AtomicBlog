<?php
/*
 * Copyright © 2026 rainier39 <rainier39@proton.me>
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

// logs.php
// Displays the blog's logs.

// Only load the page if it's being requested via the index file.
if (!defined("INDEX")) exit;

if (!checkPerm(PERM_MANAGE_BLOG)) {
    $messages[] = error("error.noviewpage");
    render_page("", array(), $title);
    exit();
}

$title = lang("panel.viewlogs");

$logVars = array(
 "entries" => "",
 "count" => "",
 "pagination" => ""
);

$itemsPerPage = 25;
$logcount = $db->query("SELECT COUNT(*) FROM `logs`");
$lc = $logcount->fetch_assoc()["COUNT(*)"];
$pages = ceil($lc/$itemsPerPage);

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

$logsQuery = preparedQuery("SELECT * FROM `logs` ORDER BY `timestamp` DESC LIMIT ? OFFSET ?", array($itemsPerPage, $offset));
// If there were no log entries.
if ($lc < 1) {
    $logVars["entries"] = info("info.nologs");
}
if ($logVars["count"] == 1) {
    $logVars["count"] = lang("panel.logs.logentry", $lc);
}
else {
    $logVars["count"] = lang("panel.logs.logentries", $lc);
}

while ($log = $logsQuery->fetch_assoc()) {
    $entry = "<div class='logEntry'>%s</div>";
    
    $date = date(lang("date.date"), $log["timestamp"]);
    $time = date(lang("date.time"), $log["timestamp"]);
    $ip = htmlspecialchars($log["ip"], ENT_NOQUOTES);
    $ua = parseUserAgent($log["useragent"]);
    $useragent = "<span class='date' title='" . htmlspecialchars($log["useragent"]) . "'>{$ua["os"]}, {$ua["browser"]}</span>";

    switch ($log["logtype"]) {
        // Instances in which the targetid is a username.
        // Fallthrough intentional.
        case "login_fail":
        case "login_success":
        case "registration":
            $usernameQuery = preparedQuery("SELECT `username` FROM `accounts` WHERE `id`=?", array($log["targetid"]));
            if ($usernameQuery->num_rows < 1) {
                $username = lang("panel.logs.deleteduser");
            }
            else {
                $username = htmlspecialchars($usernameQuery->fetch_assoc()["username"], ENT_NOQUOTES);
            }
            $username = "<a href='" . makeURL("profile/{$log["targetid"]}") . "'>{$username}</a>";
            break;
        // Instances in which perpid is a username.
        // Fallthrough intentional.
        case "panel_change_password":
        case "panel_change_username":
        case "panel_blogconfig":
            $usernameQuery = preparedQuery("SELECT `username` FROM `accounts` WHERE `id`=?", array($log["perpid"]));
            if ($usernameQuery->num_rows < 1) {
                $username = lang("panel.logs.deleteduser");
            }
            else {
                $username = htmlspecialchars($usernameQuery->fetch_assoc()["username"], ENT_NOQUOTES);
            }
            $username = "<a href='" . makeURL("profile/{$log["perpid"]}") . "'>{$username}</a>";
            break;
        // Instances in which perpid is a username and content is an image filepath.
        // Fallthrough intentional.
        case "image_delete":
        case "image_upload":
            $usernameQuery = preparedQuery("SELECT `username` FROM `accounts` WHERE `id`=?", array($log["perpid"]));
            if ($usernameQuery->num_rows < 1) {
                $username = lang("panel.logs.deleteduser");
            }
            else {
                $username = htmlspecialchars($usernameQuery->fetch_assoc()["username"], ENT_NOQUOTES);
            }
            $username = "<a href='" . makeURL("profile/{$log["perpid"]}") . "'>{$username}</a>";
            $content = htmlspecialchars($log["content"], ENT_NOQUOTES);
            break;
        // Instances in which the targetid is a post, perpid is a user, content is post title.
        case "post_delete":
            $usernameQuery = preparedQuery("SELECT `username` FROM `accounts` WHERE `id`=?", array($log["perpid"]));
            if ($usernameQuery->num_rows < 1) {
                $username = lang("panel.logs.deleteduser");
            }
            else {
                $username = htmlspecialchars($usernameQuery->fetch_assoc()["username"], ENT_NOQUOTES);
            }
            $username = "<a href='" . makeURL("profile/{$log["perpid"]}") . "'>{$username}</a>";
            $postid = $log["targetid"];
            $posttitle = htmlspecialchars($log["content"], ENT_NOQUOTES);
            $posttitle = $posttitle ?: lang("panel.logs.untitledpost");
            $post = "<a href='" . makeURL("post/{$postid}") . "'>{$posttitle}</a>";
            break;
        // Instances in which the targetid is a post, perpid is a user, content is post title.
        // Fallthrough intentional.
        case "comment_edit":
        case "comment_delete":
            $usernameQuery = preparedQuery("SELECT `username` FROM `accounts` WHERE `id`=?", array($log["perpid"]));
            if ($usernameQuery->num_rows < 1) {
                $username = lang("panel.logs.deleteduser");
            }
            else {
                $username = htmlspecialchars($usernameQuery->fetch_assoc()["username"], ENT_NOQUOTES);
            }
            $username = "<a href='" . makeURL("profile/{$log["perpid"]}") . "'>{$username}</a>";
            $commentid = $log["targetid"];
            break;
        // Instances in which the targetid is a post, perpid is a user, and we need to get the post title.
        // Fallthrough intentional.
        case "post_edit":
        case "post_togglestar":
            $usernameQuery = preparedQuery("SELECT `username` FROM `accounts` WHERE `id`=?", array($log["perpid"]));
            if ($usernameQuery->num_rows < 1) {
                $username = lang("panel.logs.deleteduser");
            }
            else {
                $username = htmlspecialchars($usernameQuery->fetch_assoc()["username"], ENT_NOQUOTES);
            }
            $username = "<a href='" . makeURL("profile/{$log["perpid"]}") . "'>{$username}</a>";
            $postid = $log["targetid"];
            $titleQuery = preparedQuery("SELECT `title` FROM `posts` WHERE `id`=?", array($postid));
            if ($titleQuery->num_rows < 1) {
                $ptitle = lang("panel.logs.deleteduser");
            }
            else {
                $ptitle = htmlspecialchars($titleQuery->fetch_assoc()["title"], ENT_NOQUOTES);
            }
            $post = "<a href='" . makeURL("post/{$postid}") . "'>{$ptitle}</a>";
            break;
        // Instances in which target and perp are users.
        case "change_role":
            $perpQuery = preparedQuery("SELECT `username` FROM `accounts` WHERE `id`=?", array($log["perpid"]));
            $targetQuery = preparedQuery("SELECT `username` FROM `accounts` WHERE `id`=?", array($log["targetid"]));
            if ($perpQuery->num_rows < 1) {
                $perp = lang("panel.logs.deleteduser");
            }
            else {
                $perp = htmlspecialchars($perpQuery->fetch_assoc()["username"], ENT_NOQUOTES);
            }
            $perp = "<a href='" . makeURL("profile/{$log["perpid"]}") . "'>{$perp}</a>";
            if ($targetQuery->num_rows < 1) {
                $target = lang("panel.logs.deleteduser");
            }
            else {
                $target = htmlspecialchars($targetQuery->fetch_assoc()["username"], ENT_NOQUOTES);
            }
            $target = "<a href='" . makeURL("profile/{$log["targetid"]}") . "'>{$target}</a>";
            break;
    }
    switch ($log["logtype"]) {
        case "login_fail":
            $entry = str_replace("%s", lang("panel.logs.loginfail", array($username, $date, $time, $ip, $useragent)), $entry);
            break;
        case "login_success":
            $entry = str_replace("%s", lang("panel.logs.loginsuccess", array($username, $date, $time, $ip, $useragent)), $entry);
            break;
        case "registration":
            $entry = str_replace("%s", lang("panel.logs.register", array($username, $date, $time, $ip, $useragent)), $entry);
            break;
        case "panel_change_password":
            $entry = str_replace("%s", lang("panel.logs.passwordchange", array($username, $date, $time, $ip, $useragent)), $entry);
            break;
        case "panel_change_username":
            $entry = str_replace("%s", lang("panel.logs.usernamechange", array($username, $date, $time, $ip, $useragent)), $entry);
            break;
        case "panel_blogconfig":
            $entry = str_replace("%s", lang("panel.logs.blogconfig", array($username, $date, $time, $ip, $useragent)), $entry);
            break;
        case "image_delete":
            $entry = str_replace("%s", lang("panel.logs.imagedelete", array($content, $username, $date, $time, $ip, $useragent)), $entry);
            break;
        case "image_upload":
            $entry = str_replace("%s", lang("panel.logs.imageupload", array($content, $username, $date, $time, $ip, $useragent)), $entry);
            break;
        case "post_delete":
            $entry = str_replace("%s", lang("panel.logs.postdelete", array($post, $username, $date, $time, $ip, $useragent)), $entry);
            break;
        case "comment_edit":
            $entry = str_replace("%s", lang("panel.logs.commentedit", array($username, $commentid, $date, $time, $ip, $useragent)), $entry);
            break;
        case "comment_delete":
            $entry = str_replace("%s", lang("panel.logs.commentdelete", array($username, $commentid, $date, $time, $ip, $useragent)), $entry);
            break;
        case "post_edit":
            $entry = str_replace("%s", lang("panel.logs.postedit", array($post, $username, $date, $time, $ip, $useragent)), $entry);
            break;
        case "post_togglestar":
            $entry = str_replace("%s", lang("panel.logs.poststar", array($post, $username, $date, $time, $ip, $useragent)), $entry);
            break;
        case "change_role":
            $rolechange = explode("|", $log["content"]);
            // @ signs here in case the array key doesn't exist.
            $from = htmlspecialchars(@$rolechange[0] ?: lang("panel.logs.unknownrole"), ENT_NOQUOTES);
            $to = htmlspecialchars(@$rolechange[1] ?: lang("panel.logs.unknownrole"), ENT_NOQUOTES);
            $entry = str_replace("%s", lang("panel.logs.changerole", array($target, $perp, $to, $from, $date, $time, $ip, $useragent)), $entry);
            break;
        default:
            // This shouldn't ever show up in production.
            $entry = str_replace("%s", lang("panel.logs.default", array($log["logtype"], $log["targetid"], $log["perpid"], htmlspecialchars($log["content"], ENT_NOQUOTES), $ip, $useragent, $log["timestamp"])), $entry);
    }

    $logVars["entries"] .= $entry;
}

// Generate the pagination.
$logVars["pagination"] = generatePagination($pages, $page, "panel/logs");

render_page("panel/logs.html", $logVars, $title);

?>
