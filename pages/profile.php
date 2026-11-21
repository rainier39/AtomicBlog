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

// profile.php
// Display's a given user's profile.

// Only load the page if it's being requested via the index file.
if (!defined("INDEX")) exit;

$title = "";

if (!checkPerm(PERM_VIEW_PROFILE)) {
    $messages[] = error("error.noviewpage");
    render_page("", array(), $title);
    exit();
}

$profileinfo = preparedQuery("SELECT `id`, `name`, `color`, `bio`, `email`, `jointime`, `lastactive`, `namevisible`, `emailvisible`, `role` FROM `accounts` WHERE `id`=?", array($url[1] ?? ""));
$p = $profileinfo->fetch_assoc();

if ($profileinfo->num_rows < 1) {
    http_response_code(404);
    $messages[] = error("error.notfound");
    render_page("", array(), lang("error.notfound"));
    exit();
}

$comments = preparedQuery("SELECT COUNT(*) FROM `comments` WHERE `account`=?", array($p["id"]));
$posts = preparedQuery("SELECT COUNT(*) FROM `posts` WHERE `account`=?", array($p["id"]));
$comments = $comments->fetch_assoc()["COUNT(*)"];
$posts = $posts->fetch_assoc()["COUNT(*)"];

if ($p["namevisible"]) {
    $name = $p["name"];
}
else {
    $name = lang("global.anonymous");
}

if ($p["emailvisible"]) {
    $email = htmlspecialchars($p["email"], ENT_NOQUOTES);
}
else {
    // Easter egg!
    $email = "<span class='blur'>rainier39</span>@<span class='blur'>proton.me</span>";
}

if ($p["bio"]) {
    $bio = format($p["bio"]);
}
else {
    $bio = info("info.nobio");
}

$jointime = "<abbr class='date' title='" . date(lang("date.time"), $p["jointime"]) . "'>" . date(lang("date.date"), $p["jointime"]) . "</abbr>";

$lastactiveHTML = "<abbr class='date' title='" . date(lang("date.time"), $p["lastactive"]) . "'>" . date(lang("date.date"), $p["lastactive"]) . "</abbr>";

$title = lang("user.profile", htmlspecialchars($name));

$avatar = "";
$uploads = scandir("images/");
$avatars = array();
// Get all avatars.
foreach ($uploads as $u) {
    if (str_starts_with($u, "a_" . $p["id"] . ".")) {
        $avatars[] = $u;
    }
}
// Just use the first avatar we find.
if (count($avatars) > 0) {
    // Get the upload time to add as a URL parameter when showing the image to avoid an old cached version being displayed by the browser.
    $uploadTime = preparedQuery("SELECT `timestamp` FROM `logs` WHERE `content`=? ORDER BY `timestamp` DESC LIMIT 1", array("images/{$avatars[0]}"));
    if ($uploadTime->num_rows > 0) {
        $ut = $uploadTime->fetch_assoc()["timestamp"];
    }
    else {
        $ut = time();
    }
    $avatar = "<img src='" . makeURL("images/{$avatars[0]}", true) . "?{$ut}'>";
}

$profilevars = array(
 "color" => $p["color"],
 "name" => $name,
 "avatar" => $avatar,
 "bio" => $bio,
 "jointime" => $jointime,
 "lastactive" => $lastactiveHTML,
 "role" => $p["role"],
 "email" => $email,
 "comments" => $comments,
 "posts" => $posts,
 "recentposts" => ""
);

if ($posts > 0) {
    $recentPosts = preparedQuery("SELECT p.`id`, p.`title`, p.`account`, p.`starred`, p.`published`,a.`namevisible`,a.`name` FROM `posts` AS p LEFT JOIN `accounts` AS a ON p.`account`=a.`id` WHERE (published='1' AND `account`=?) ORDER BY `starttime` DESC LIMIT 6", array($p["id"]));
    $profilevars["recentposts"] = "<div class='postTiles'>";
    // Display the posts.
    while ($p = $recentPosts->fetch_assoc()) {
        $profilevars["recentposts"] .= displayPost($p);
    }
    $profilevars["recentposts"] .= "</div>";
}
else {
    $profilevars["recentposts"] = info("info.nopostsyet");
}

render_page("profile.html", $profilevars, $title);

?>
