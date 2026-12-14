<?php
error_reporting(E_ALL);
ini_set('display_errors', '0');
require 'eventconfig.php';
require 'eventmania.php';

if (!empty($_POST['_b64_form'])) {
	$decodedPost = [];
	parse_str(base64_decode($_POST['_b64_form']), $decodedPost);
	if (is_array($decodedPost)) {
		$_POST = array_merge($_POST, $decodedPost);
	}
	unset($_POST['_b64_form']);
}

$returnArr = array("ResponseCode" => "500", "Result" => "false", "title" => "Error!", "message" => "Something went wrong", "action" => "dashboard.php");

function ensureUtf8mb4Schema($event) {
	try {
		$colCheck = $event->query("SHOW FULL COLUMNS FROM `tbl_event` WHERE Field = 'term_and_condition'");
		if ($colCheck && ($col = $colCheck->fetch_assoc())) {
			if (strpos((string)$col['Collation'], 'utf8mb4') === false) {
				try {
					$event->query("ALTER TABLE `tbl_event` DROP INDEX `idx_title`, ADD INDEX `idx_title` (`title`(191))");
				} catch (Exception $e) {}
				$event->query("ALTER TABLE `tbl_event` 
					MODIFY `title` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
					MODIFY `address` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
					MODIFY `description` LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
					MODIFY `disclaimer` LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
					MODIFY `place_name` TEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
					MODIFY `menu_description` LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
					MODIFY `headline_json` LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
					MODIFY `term_and_condition` LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL");
			}
		}
		$vCheck = $event->query("SHOW FULL COLUMNS FROM `tbl_veneu` WHERE Field = 'loc_description'");
		if ($vCheck && ($vcol = $vCheck->fetch_assoc())) {
			if (strpos((string)$vcol['Collation'], 'utf8mb4') === false) {
				$event->query("ALTER TABLE `tbl_veneu` 
					MODIFY `loc_title` VARCHAR(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
					MODIFY `loc_description` LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
					MODIFY `loc_open_close` LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
					MODIFY `loc_customer_headlines` LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
					MODIFY `loc_days_json` LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL");
			}
		}
	} catch (Exception $e) {}
}

if (isset($_POST['type'])) {
	try {
	if (empty($_SESSION['utf8mb4_checked'])) {
		ensureUtf8mb4Schema($event);
		$_SESSION['utf8mb4_checked'] = 1;
	}
	if ($_POST['type'] == 'login') {
		$username = $_POST['username'];
		$password = $_POST['password'];


		$h = new Eventmania();

		$count = $h->eventlogin($username, $password, 'admin');
		if ($count != 0) {
			$_SESSION['eventname'] = $username;
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Login Successfully!", "message" => "welcome admin!!", "action" => "dashboard.php");
		} else {
			$returnArr = array("ResponseCode" => "200", "Result" => "false", "title" => "Please Use Valid Data!!", "message" => "Invalid Data!!", "action" => "admin.php");
		}
	} else if ($_POST['type'] == 'add_code') {
		$okey = $_POST['status'];
		$title = $event->real_escape_string($_POST['title']);


		$table = "tbl_code";
		$field_values = array("ccode", "status");
		$data_values = array("$title", "$okey");

		$h = new Eventmania();
		$check = $h->eventinsertdata($field_values, $data_values, $table);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Country Code Add Successfully!!", "message" => "Country Code section!", "action" => "list_code.php");
		}
	} else if ($_POST['type'] == 'update_status') {
		$id = (int)$_POST['id'];
		$status = $event->real_escape_string($_POST['status']);
		$coll_type = $_POST['coll_type'];

		if ($coll_type == 'user') {
			$table = "tbl_user";
			$field = "status=" . $status . "";
			$where = "where id=" . $id . "";
			$h = new Eventmania();
			$check = $h->eventupdateData_single($field, $table, $where);
			if ($check == 1) {
				$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "User Status Change Successfully!!", "message" => "User section!", "action" => "userlist.php");
			}
		} else if ($coll_type == 'venue') {
			$table = "tbl_veneu";
			$field = "loc_status='" . $status . "'";
			$where = "where loc_id=" . $id . "";
			$h = new Eventmania();
			$check = $h->eventupdateData_single($field, $table, $where);
			if ($check == 1) {
				$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Venue Status Changed Successfully!!", "message" => "Venue section!", "action" => "list_venue.php");
			}
		} else if ($coll_type == 'event') {
			$table = "tbl_event";
			$field = "status=" . (int)$status . "";
			$where = "where id=" . $id . "";
			$h = new Eventmania();
			$check = $h->eventupdateData_single($field, $table, $where);
			if ($check == 1) {
				$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Event Status Changed Successfully!!", "message" => "Event section!", "action" => "list_events.php");
			}
		} else if ($coll_type == 'blog') {
			$table = "tbl_blog";
			$field = "status=" . (int)$status . "";
			$where = "where id=" . $id . "";
			$h = new Eventmania();
			$check = $h->eventupdateData_single($field, $table, $where);
			if ($check == 1) {
				$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Blog Status Updated!", "message" => "Blog section!", "action" => "list_blog.php");
			}
		} else if ($coll_type == 'type') {
			$table = "tbl_type_price";
			$field = "status=" . (int)$status . "";
			$where = "where id=" . $id . "";
			$h = new Eventmania();
			$check = $h->eventupdateData_single($field, $table, $where);
			if ($check == 1) {
				$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Ticket Tier Status Updated!", "message" => "Ticket & Price section!", "action" => "list_type.php");
			}
		} else {
			$returnArr = array("ResponseCode" => "200", "Result" => "false", "title" => "Option Not There!!", "message" => "Error!!", "action" => "dashboard.php");
		}
	} else if ($_POST['type'] == 'update_event_priority') {
		if (empty($_SESSION['eventname'])) {
			$returnArr = array("ResponseCode" => "401", "Result" => "false", "title" => "Unauthorized!", "message" => "Please sign in as admin.", "action" => "admin.php");
		} else {
			$id = (int)($_POST['id'] ?? 0);
			$priority = (int)($_POST['priority'] ?? 0);
			if ($id <= 0 || $priority <= 0) {
				$returnArr = array("ResponseCode" => "400", "Result" => "false", "title" => "Invalid Priority!", "message" => "Please enter a priority number of 1 or higher.", "action" => "list_events.php");
			} else {
				$ok = $event->query("UPDATE tbl_event SET priority = $priority, updated_at = NOW() WHERE id = $id");
				if ($ok) {
					$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Priority Updated!", "message" => "Event #$id priority set to #$priority.", "action" => "list_events.php");
				} else {
					$returnArr = array("ResponseCode" => "500", "Result" => "false", "title" => "Update Failed!", "message" => "Could not update priority.", "action" => "list_events.php");
				}
			}
		}
	} else if ($_POST['type'] == 'update_venue_priority') {
		if (empty($_SESSION['eventname'])) {
			$returnArr = array("ResponseCode" => "401", "Result" => "false", "title" => "Unauthorized!", "message" => "Please sign in as admin.", "action" => "admin.php");
		} else {
			$id = (int)($_POST['id'] ?? 0);
			$priority = (int)($_POST['priority'] ?? 0);
			if ($id <= 0 || $priority <= 0) {
				$returnArr = array("ResponseCode" => "400", "Result" => "false", "title" => "Invalid Priority!", "message" => "Please enter a priority number of 1 or higher.", "action" => "list_venue.php");
			} else {
				$ok = $event->query("UPDATE tbl_veneu SET priority = $priority, loc_updated_on = NOW() WHERE loc_id = $id");
				if ($ok) {
					$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Priority Updated!", "message" => "Venue #$id priority set to #$priority.", "action" => "list_venue.php");
				} else {
					$returnArr = array("ResponseCode" => "500", "Result" => "false", "title" => "Update Failed!", "message" => "Could not update venue priority.", "action" => "list_venue.php");
				}
			}
		}
	} else if ($_POST['type'] == 'save_seo_page') {
		if (empty($_SESSION['eventname'])) {
			$returnArr = array("ResponseCode" => "401", "Result" => "false", "title" => "Unauthorized!", "message" => "Please sign in as admin.", "action" => "admin.php");
		} else {
			$pageKey = preg_replace('/[^a-z0-9_-]/', '', strtolower(trim((string)($_POST['page_key'] ?? ''))));
			if ($pageKey === '') {
				$returnArr = array("ResponseCode" => "400", "Result" => "false", "title" => "Invalid Page!", "message" => "Missing page key.", "action" => "seo_settings.php");
			} else {
				$seo = cg_extract_seo_post($event)['raw'];
				$stmt = $event->prepare("UPDATE tbl_seo_pages SET meta_title=?, meta_description=?, meta_keywords=?, og_title=?, og_description=?, og_image=?, canonical_url=?, meta_robots=? WHERE page_key=?");
				$stmt->bind_param("sssssssss", $seo['meta_title'], $seo['meta_description'], $seo['meta_keywords'], $seo['og_title'], $seo['og_description'], $seo['og_image'], $seo['canonical_url'], $seo['meta_robots'], $pageKey);
				if ($stmt->execute()) {
					$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "SEO Saved!", "message" => "SEO settings updated for '$pageKey'.", "action" => "seo_settings.php?page=" . urlencode($pageKey));
				} else {
					$returnArr = array("ResponseCode" => "500", "Result" => "false", "title" => "Error!", "message" => "Could not save SEO settings.", "action" => "seo_settings.php?page=" . urlencode($pageKey));
				}
			}
		}
	} else if ($_POST['type'] == 'add_blog') {
		if (empty($_SESSION['eventname'])) {
			$returnArr = array("ResponseCode" => "401", "Result" => "false", "title" => "Unauthorized!", "message" => "Please sign in as admin.", "action" => "admin.php");
		} else {
			$titleRaw    = trim((string)($_POST['title'] ?? ''));
			$categoryRaw = trim((string)($_POST['category'] ?? 'Nightlife Guide'));
			$excerptRaw  = trim((string)($_POST['excerpt'] ?? ''));
			$contentRaw  = trim((string)($_POST['content'] ?? ''));
			$authorRaw   = trim((string)($_POST['author'] ?? 'ClubGo Editorial'));
			if ($authorRaw === '') $authorRaw = 'ClubGo Editorial';
			$readTimeRaw = trim((string)($_POST['read_time'] ?? ''));
			if ($readTimeRaw === '') {
				$wordCount = str_word_count(strip_tags($contentRaw));
				$readTimeRaw = max(1, (int)ceil($wordCount / 200)) . ' min read';
			}
			$tagsRaw     = trim((string)($_POST['tags'] ?? ''));
			$statusVal   = isset($_POST['status']) ? (int)$_POST['status'] : 1;
			$featuredVal = isset($_POST['is_featured']) ? (int)$_POST['is_featured'] : 0;
			$pubDateRaw  = (isset($_POST['published_at']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($_POST['published_at']))) ? trim($_POST['published_at']) : date('Y-m-d');

			if ($titleRaw === '' || $contentRaw === '') {
				$returnArr = array("ResponseCode" => "400", "Result" => "false", "title" => "Missing Fields!", "message" => "Title and content are required.", "action" => "add_blog.php");
			} else {
				$coverPath = '';
				if (!empty($_FILES['cover_img']['name']) && !empty($_FILES['cover_img']['tmp_name'])) {
					$ext = strtolower(pathinfo($_FILES['cover_img']['name'], PATHINFO_EXTENSION));
					if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
						$dir = dirname(dirname(__FILE__)) . '/images/blog/';
						if (!is_dir($dir)) @mkdir($dir, 0755, true);
						$fname = uniqid('blog_') . '.' . $ext;
						if (move_uploaded_file($_FILES['cover_img']['tmp_name'], $dir . $fname)) {
							$coverPath = 'images/blog/' . $fname;
						}
					}
				}
				if ($featuredVal === 1) {
					$event->query("UPDATE tbl_blog SET is_featured = 0");
				}
				$slugSeed = trim((string)($_POST['seo_slug'] ?? '')) !== '' ? trim((string)$_POST['seo_slug']) : $titleRaw;
				$slugVal = cg_unique_slug($event, 'tbl_blog', 'id', $slugSeed, 0);
				$seo = cg_extract_seo_post($event)['raw'];
				$stmt = $event->prepare("INSERT INTO tbl_blog (title, slug, category, excerpt, content, cover_img, author, read_time, tags, is_featured, status, published_at, meta_title, meta_description, meta_keywords, og_title, og_description, og_image, canonical_url, meta_robots) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
				$stmt->bind_param("sssssssssiisssssssss", $titleRaw, $slugVal, $categoryRaw, $excerptRaw, $contentRaw, $coverPath, $authorRaw, $readTimeRaw, $tagsRaw, $featuredVal, $statusVal, $pubDateRaw, $seo['meta_title'], $seo['meta_description'], $seo['meta_keywords'], $seo['og_title'], $seo['og_description'], $seo['og_image'], $seo['canonical_url'], $seo['meta_robots']);
				if ($stmt->execute()) {
					$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Blog Published!", "message" => "Blog post added successfully.", "action" => "list_blog.php");
				} else {
					$returnArr = array("ResponseCode" => "500", "Result" => "false", "title" => "Error!", "message" => "Could not save blog post.", "action" => "add_blog.php");
				}
			}
		}
	} else if ($_POST['type'] == 'edit_blog') {
		if (empty($_SESSION['eventname'])) {
			$returnArr = array("ResponseCode" => "401", "Result" => "false", "title" => "Unauthorized!", "message" => "Please sign in as admin.", "action" => "admin.php");
		} else {
			$id          = (int)($_POST['id'] ?? 0);
			$titleRaw    = trim((string)($_POST['title'] ?? ''));
			$categoryRaw = trim((string)($_POST['category'] ?? 'Nightlife Guide'));
			$excerptRaw  = trim((string)($_POST['excerpt'] ?? ''));
			$contentRaw  = trim((string)($_POST['content'] ?? ''));
			$authorRaw   = trim((string)($_POST['author'] ?? 'ClubGo Editorial'));
			if ($authorRaw === '') $authorRaw = 'ClubGo Editorial';
			$readTimeRaw = trim((string)($_POST['read_time'] ?? ''));
			if ($readTimeRaw === '') {
				$wordCount = str_word_count(strip_tags($contentRaw));
				$readTimeRaw = max(1, (int)ceil($wordCount / 200)) . ' min read';
			}
			$tagsRaw     = trim((string)($_POST['tags'] ?? ''));
			$statusVal   = isset($_POST['status']) ? (int)$_POST['status'] : 1;
			$featuredVal = isset($_POST['is_featured']) ? (int)$_POST['is_featured'] : 0;
			$pubDateRaw  = (isset($_POST['published_at']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($_POST['published_at']))) ? trim($_POST['published_at']) : date('Y-m-d');

			if ($id <= 0 || $titleRaw === '' || $contentRaw === '') {
				$returnArr = array("ResponseCode" => "400", "Result" => "false", "title" => "Missing Fields!", "message" => "Invalid blog post data.", "action" => "list_blog.php");
			} else {
				$coverPath = '';
				if (!empty($_FILES['cover_img']['name']) && !empty($_FILES['cover_img']['tmp_name'])) {
					$ext = strtolower(pathinfo($_FILES['cover_img']['name'], PATHINFO_EXTENSION));
					if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
						$dir = dirname(dirname(__FILE__)) . '/images/blog/';
						if (!is_dir($dir)) @mkdir($dir, 0755, true);
						$fname = uniqid('blog_') . '.' . $ext;
						if (move_uploaded_file($_FILES['cover_img']['tmp_name'], $dir . $fname)) {
							$coverPath = 'images/blog/' . $fname;
						}
					}
				}
				if ($featuredVal === 1) {
					$event->query("UPDATE tbl_blog SET is_featured = 0 WHERE id != $id");
				}
				$slugSeed = trim((string)($_POST['seo_slug'] ?? '')) !== '' ? trim((string)$_POST['seo_slug']) : $titleRaw;
				$slugVal = cg_unique_slug($event, 'tbl_blog', 'id', $slugSeed, $id);
				$seo = cg_extract_seo_post($event)['raw'];
				if ($coverPath !== '') {
					$stmt = $event->prepare("UPDATE tbl_blog SET title=?, slug=?, category=?, excerpt=?, content=?, cover_img=?, author=?, read_time=?, tags=?, is_featured=?, status=?, published_at=?, meta_title=?, meta_description=?, meta_keywords=?, og_title=?, og_description=?, og_image=?, canonical_url=?, meta_robots=? WHERE id=?");
					$stmt->bind_param("sssssssssiisssssssssi", $titleRaw, $slugVal, $categoryRaw, $excerptRaw, $contentRaw, $coverPath, $authorRaw, $readTimeRaw, $tagsRaw, $featuredVal, $statusVal, $pubDateRaw, $seo['meta_title'], $seo['meta_description'], $seo['meta_keywords'], $seo['og_title'], $seo['og_description'], $seo['og_image'], $seo['canonical_url'], $seo['meta_robots'], $id);
				} else {
					$stmt = $event->prepare("UPDATE tbl_blog SET title=?, slug=?, category=?, excerpt=?, content=?, author=?, read_time=?, tags=?, is_featured=?, status=?, published_at=?, meta_title=?, meta_description=?, meta_keywords=?, og_title=?, og_description=?, og_image=?, canonical_url=?, meta_robots=? WHERE id=?");
					$stmt->bind_param("ssssssssiisssssssssi", $titleRaw, $slugVal, $categoryRaw, $excerptRaw, $contentRaw, $authorRaw, $readTimeRaw, $tagsRaw, $featuredVal, $statusVal, $pubDateRaw, $seo['meta_title'], $seo['meta_description'], $seo['meta_keywords'], $seo['og_title'], $seo['og_description'], $seo['og_image'], $seo['canonical_url'], $seo['meta_robots'], $id);
				}
				if ($stmt->execute()) {
					$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Blog Updated!", "message" => "Blog post updated successfully.", "action" => "list_blog.php");
				} else {
					$returnArr = array("ResponseCode" => "500", "Result" => "false", "title" => "Error!", "message" => "Could not update blog post.", "action" => "list_blog.php");
				}
			}
		}
	} else if ($_POST['type'] == 'blog_delete') {
		if (empty($_SESSION['eventname'])) {
			$returnArr = array("ResponseCode" => "401", "Result" => "false", "title" => "Unauthorized!", "message" => "Please sign in as admin.", "action" => "admin.php");
		} else {
			$id = (int)($_POST['id'] ?? 0);
			if ($id > 0 && $event->query("DELETE FROM tbl_blog WHERE id = $id")) {
				$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Blog Deleted!", "message" => "Blog post removed successfully.", "action" => "list_blog.php");
			} else {
				$returnArr = array("ResponseCode" => "500", "Result" => "false", "title" => "Delete Failed!", "message" => "Could not delete blog post.", "action" => "list_blog.php");
			}
		}
	} else if ($_POST['type'] == 'event_delete') {
		$id = (int)$_POST['id'];
		$table = "tbl_event";
		$where = "where id=" . $id . "";
		$h = new Eventmania();
		$check = $h->eventDeleteData($where, $table);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Event Deleted Successfully!!", "message" => "Event section!", "action" => "list_events.php");
		}
	} else if ($_POST['type'] == 'venue_delete') {
		cg_ensure_venue_menu_column($event);
		$id = (int)$_POST['id'];
		$oldRow = $event->query("SELECT menu_file FROM tbl_veneu WHERE loc_id=$id LIMIT 1")->fetch_assoc();
		$table = "tbl_veneu";
		$where = "where loc_id=" . $id . "";
		$h = new Eventmania();
		$check = $h->eventDeleteData($where, $table);
		if ($check == 1) {
			if (!empty($oldRow['menu_file'])) {
				cg_delete_venue_menu_file($oldRow['menu_file']);
			}
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Venue Deleted Successfully!!", "message" => "Venue section!", "action" => "list_venue.php");
		}
	} else if ($_POST['type'] == 'delete_venue_menu') {
		cg_ensure_venue_menu_column($event);
		$venueId = (int)($_POST['venue_id'] ?? 0);
		if ($venueId <= 0) {
			$returnArr = array("ResponseCode" => "400", "Result" => "false", "title" => "Invalid Venue", "message" => "Invalid venue ID.");
		} else {
			$existingRow = $event->query("SELECT menu_file FROM tbl_veneu WHERE loc_id=$venueId LIMIT 1")->fetch_assoc();
			if (!$existingRow) {
				$returnArr = array("ResponseCode" => "404", "Result" => "false", "title" => "Not Found", "message" => "Venue not found.");
			} else {
				$oldMenuPath = (string)($existingRow['menu_file'] ?? '');
				$h = new Eventmania();
				$updated = $h->eventupdateData(array('menu_file' => ''), 'tbl_veneu', 'WHERE loc_id=' . $venueId);
				if ($updated == 1) {
					if ($oldMenuPath !== '') {
						cg_delete_venue_menu_file($oldMenuPath);
					}
					$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Menu Deleted!", "message" => "Uploaded venue menu file has been removed.");
				} else {
					$returnArr = array("ResponseCode" => "500", "Result" => "false", "title" => "Error!", "message" => "Could not remove venue menu file.");
				}
			}
		}
	} else if ($_POST['type'] == 'set_venue_main_image') {
		if (empty($_SESSION['eventname'])) {
			$returnArr = array("ResponseCode" => "401", "Result" => "false", "title" => "Unauthorized", "message" => "Admin authentication required.");
		} else {
			$vid = (int)($_POST['venue_id'] ?? 0);
			$galId = (int)($_POST['item_id'] ?? 0);
			if ($vid <= 0 || $galId <= 0) {
				$returnArr = array("ResponseCode" => "400", "Result" => "false", "title" => "Invalid Request", "message" => "Missing venue or image ID.");
			} else {
				$vRow = $event->query("SELECT loc_image FROM tbl_veneu WHERE loc_id=$vid LIMIT 1")->fetch_assoc();
				$gRow = $event->query("SELECT id, img FROM tbl_venue_gallery WHERE id=$galId AND vid=$vid LIMIT 1")->fetch_assoc();
				if (!$vRow || !$gRow) {
					$returnArr = array("ResponseCode" => "404", "Result" => "false", "title" => "Not Found", "message" => "Venue image not found.");
				} else {
					$oldMain = trim((string)($vRow['loc_image'] ?? ''));
					$newMain = trim((string)($gRow['img'] ?? ''));
					$escNew = $event->real_escape_string($newMain);
					$event->query("UPDATE tbl_veneu SET loc_image='$escNew' WHERE loc_id=$vid");
					if ($oldMain !== '' && $oldMain !== $newMain) {
						$escOld = $event->real_escape_string($oldMain);
						$event->query("UPDATE tbl_venue_gallery SET img='$escOld' WHERE id=$galId");
					} else {
						$event->query("DELETE FROM tbl_venue_gallery WHERE id=$galId");
					}
					$returnArr = array(
						"ResponseCode" => "200",
						"Result"       => "true",
						"title"        => "Main Photo Updated",
						"message"      => "Selected photo is now the main venue image.",
						"new_main"     => $newMain,
						"old_main"     => $oldMain,
					);
				}
			}
		}
	} else if ($_POST['type'] == 'get_venue_menu_preview') {
		if (empty($_SESSION['eventname'])) {
			$returnArr = array("ResponseCode" => "401", "Result" => "false", "title" => "Unauthorized", "message" => "Admin authentication required.");
		} else {
			$vid = (int)($_POST['vid'] ?? $_POST['venue_id'] ?? 0);
			$payload = cg_get_venue_menu_preview_payload($event, $vid);
			$returnArr = array_merge(array(
				"ResponseCode" => "200",
				"Result"       => "true",
			), $payload);
		}
	} else if ($_POST['type'] == 'delete_album_photo') {
		if (empty($_SESSION['eventname'])) {
			$returnArr = array("ResponseCode" => "401", "Result" => "false", "title" => "Unauthorized", "message" => "Admin authentication required.");
		} else {
			cg_ensure_dress_code_tables($event);
			cg_ensure_event_floor_plan_table($event);
			$entityType = trim((string)($_POST['entity_type'] ?? ''));
			$itemId     = (int)($_POST['item_id'] ?? 0);
			$entityId   = (int)($_POST['entity_id'] ?? 0);
			$deleted    = false;
			$oldImg     = '';
			$promotedId = 0;
			$promotedImg = '';

			if ($entityType === 'venue_main' && $entityId > 0) {
				$vRow = $event->query("SELECT loc_image FROM tbl_veneu WHERE loc_id=$entityId LIMIT 1")->fetch_assoc();
				if ($vRow && !empty($vRow['loc_image'])) {
					$oldImg = trim((string)$vRow['loc_image']);
					$nextGal = $event->query("SELECT id, img FROM tbl_venue_gallery WHERE vid=$entityId ORDER BY id ASC LIMIT 1")->fetch_assoc();
					if ($nextGal && !empty($nextGal['img'])) {
						$promotedId  = (int)$nextGal['id'];
						$promotedImg = trim((string)$nextGal['img']);
						$escProm = $event->real_escape_string($promotedImg);
						$deleted = (bool)$event->query("UPDATE tbl_veneu SET loc_image='$escProm' WHERE loc_id=$entityId");
						if ($deleted) {
							$event->query("DELETE FROM tbl_venue_gallery WHERE id=$promotedId");
						}
					} else {
						$deleted = (bool)$event->query("UPDATE tbl_veneu SET loc_image='' WHERE loc_id=$entityId");
					}
				}
			} elseif ($entityType === 'event_main' && $entityId > 0) {
				$eRow = $event->query("SELECT img FROM tbl_event WHERE id=$entityId LIMIT 1")->fetch_assoc();
				if ($eRow && !empty($eRow['img'])) {
					$oldImg = trim((string)$eRow['img']);
					$nextGal = $event->query("SELECT id, img FROM tbl_gallery WHERE eid=$entityId ORDER BY id ASC LIMIT 1")->fetch_assoc();
					if ($nextGal && !empty($nextGal['img'])) {
						$promotedId  = (int)$nextGal['id'];
						$promotedImg = trim((string)$nextGal['img']);
						$escProm = $event->real_escape_string($promotedImg);
						$deleted = (bool)$event->query("UPDATE tbl_event SET img='$escProm' WHERE id=$entityId");
						if ($deleted) {
							$event->query("DELETE FROM tbl_gallery WHERE id=$promotedId");
						}
					} else {
						$deleted = (bool)$event->query("UPDATE tbl_event SET img='' WHERE id=$entityId");
					}
				}
			} elseif ($entityType === 'event_cover_main' && $entityId > 0) {
				$eRow = $event->query("SELECT cover_img FROM tbl_event WHERE id=$entityId LIMIT 1")->fetch_assoc();
				if ($eRow && !empty($eRow['cover_img'])) {
					$oldImg = trim((string)$eRow['cover_img']);
					$nextCov = $event->query("SELECT id, img FROM tbl_cover WHERE eid=$entityId ORDER BY id ASC LIMIT 1")->fetch_assoc();
					if ($nextCov && !empty($nextCov['img'])) {
						$promotedId  = (int)$nextCov['id'];
						$promotedImg = trim((string)$nextCov['img']);
						$escProm = $event->real_escape_string($promotedImg);
						$deleted = (bool)$event->query("UPDATE tbl_event SET cover_img='$escProm' WHERE id=$entityId");
						if ($deleted) {
							$event->query("DELETE FROM tbl_cover WHERE id=$promotedId");
						}
					} else {
						$deleted = (bool)$event->query("UPDATE tbl_event SET cover_img='' WHERE id=$entityId");
					}
				}
			} elseif ($entityType === 'blog_cover' && $entityId > 0) {
				$bRow = $event->query("SELECT cover_img FROM tbl_blog WHERE id=$entityId LIMIT 1")->fetch_assoc();
				if ($bRow && !empty($bRow['cover_img'])) {
					$oldImg = trim((string)$bRow['cover_img']);
					$deleted = (bool)$event->query("UPDATE tbl_blog SET cover_img='' WHERE id=$entityId");
				}
			} elseif ($entityType === 'venue_menu' && $itemId > 0) {
				$r = $event->query("SELECT img FROM tbl_venue_menu WHERE id=$itemId LIMIT 1")->fetch_assoc();
				if ($r) {
					$oldImg = (string)($r['img'] ?? '');
					$deleted = (bool)$event->query("DELETE FROM tbl_venue_menu WHERE id=$itemId");
				}
			} elseif ($entityType === 'event_menu' && $itemId > 0) {
				$r = $event->query("SELECT img FROM tbl_menu WHERE id=$itemId LIMIT 1")->fetch_assoc();
				if ($r) {
					$oldImg = (string)($r['img'] ?? '');
					$deleted = (bool)$event->query("DELETE FROM tbl_menu WHERE id=$itemId");
				}
			} elseif ($entityType === 'event_gallery' && $itemId > 0) {
				$r = $event->query("SELECT img FROM tbl_gallery WHERE id=$itemId LIMIT 1")->fetch_assoc();
				if ($r) {
					$oldImg = (string)($r['img'] ?? '');
					$deleted = (bool)$event->query("DELETE FROM tbl_gallery WHERE id=$itemId");
				}
			} elseif ($entityType === 'venue_gallery' && $itemId > 0) {
				$r = $event->query("SELECT img FROM tbl_venue_gallery WHERE id=$itemId LIMIT 1")->fetch_assoc();
				if ($r) {
					$oldImg = (string)($r['img'] ?? '');
					$deleted = (bool)$event->query("DELETE FROM tbl_venue_gallery WHERE id=$itemId");
				}
			} elseif ($entityType === 'event_cover' && $itemId > 0) {
				$r = $event->query("SELECT img FROM tbl_cover WHERE id=$itemId LIMIT 1")->fetch_assoc();
				if ($r) {
					$oldImg = (string)($r['img'] ?? '');
					$deleted = (bool)$event->query("DELETE FROM tbl_cover WHERE id=$itemId");
				}
			} elseif ($entityType === 'event_floor') {
				if ($itemId > 0) {
					$r = $event->query("SELECT eid, img FROM tbl_event_floor_plan WHERE id=$itemId LIMIT 1")->fetch_assoc();
					if ($r) {
						$oldImg = (string)($r['img'] ?? '');
						$evIdForSync = (int)($r['eid'] ?? $entityId);
						$deleted = (bool)$event->query("DELETE FROM tbl_event_floor_plan WHERE id=$itemId");
						if ($deleted && $evIdForSync > 0) {
							$evRow = $event->query("SELECT floor_img FROM tbl_event WHERE id=$evIdForSync LIMIT 1")->fetch_assoc();
							if ($evRow && trim((string)($evRow['floor_img'] ?? '')) === trim($oldImg)) {
								$nextRow = $event->query("SELECT img FROM tbl_event_floor_plan WHERE eid=$evIdForSync AND status=1 ORDER BY sort_order ASC, id ASC LIMIT 1")->fetch_assoc();
								$nextImg = $event->real_escape_string((string)($nextRow['img'] ?? ''));
								$event->query("UPDATE tbl_event SET floor_img='$nextImg' WHERE id=$evIdForSync");
							}
						}
					}
				} elseif ($entityId > 0) {
					$evRow = $event->query("SELECT floor_img FROM tbl_event WHERE id=$entityId LIMIT 1")->fetch_assoc();
					if ($evRow && !empty($evRow['floor_img'])) {
						$oldImg = (string)$evRow['floor_img'];
						$deleted = (bool)$event->query("UPDATE tbl_event SET floor_img='' WHERE id=$entityId");
					}
				}
			} elseif ($entityType === 'event_dress') {
				if ($itemId > 0) {
					$r = $event->query("SELECT eid, img FROM tbl_event_dress_code WHERE id=$itemId LIMIT 1")->fetch_assoc();
					if ($r) {
						$oldImg = (string)($r['img'] ?? '');
						$evIdForSync = (int)($r['eid'] ?? $entityId);
						$deleted = (bool)$event->query("DELETE FROM tbl_event_dress_code WHERE id=$itemId");
						if ($deleted && $evIdForSync > 0) {
							$evRow = $event->query("SELECT dress_img FROM tbl_event WHERE id=$evIdForSync LIMIT 1")->fetch_assoc();
							if ($evRow && trim((string)($evRow['dress_img'] ?? '')) === trim($oldImg)) {
								$nextRow = $event->query("SELECT img FROM tbl_event_dress_code WHERE eid=$evIdForSync AND status=1 ORDER BY sort_order ASC, id ASC LIMIT 1")->fetch_assoc();
								$nextImg = $event->real_escape_string((string)($nextRow['img'] ?? ''));
								$event->query("UPDATE tbl_event SET dress_img='$nextImg' WHERE id=$evIdForSync");
							}
						}
					}
				} elseif ($entityId > 0) {
					$evRow = $event->query("SELECT dress_img FROM tbl_event WHERE id=$entityId LIMIT 1")->fetch_assoc();
					if ($evRow && !empty($evRow['dress_img'])) {
						$oldImg = (string)$evRow['dress_img'];
						$deleted = (bool)$event->query("UPDATE tbl_event SET dress_img='' WHERE id=$entityId");
					}
				}
			}

			if ($deleted) {
				if ($oldImg !== '') {
					// Only remove file from disk if no other DB record still references the same path
					$escCheck = $event->real_escape_string($oldImg);
					$stillUsed = false;
					$refChecks = [
						"SELECT 1 FROM tbl_event WHERE img='$escCheck' OR cover_img='$escCheck' OR dress_img='$escCheck' OR floor_img='$escCheck' LIMIT 1",
						"SELECT 1 FROM tbl_veneu WHERE loc_image='$escCheck' OR banner_image='$escCheck' LIMIT 1",
						"SELECT 1 FROM tbl_gallery WHERE img='$escCheck' LIMIT 1",
						"SELECT 1 FROM tbl_cover WHERE img='$escCheck' LIMIT 1",
						"SELECT 1 FROM tbl_venue_gallery WHERE img='$escCheck' LIMIT 1",
					];
					foreach ($refChecks as $refSql) {
						$rc = @$event->query($refSql);
						if ($rc && $rc->num_rows > 0) {
							$stillUsed = true;
							break;
						}
					}
					if (!$stillUsed) {
						cg_delete_album_image_file($oldImg);
					}
				}
				$returnArr = array(
					"ResponseCode" => "200",
					"Result"       => "true",
					"title"        => "Photo Deleted",
					"message"      => $promotedImg !== '' ? "Main photo removed and next photo promoted to Main." : "Photo removed successfully.",
					"promoted_id"  => $promotedId,
					"promoted_img" => $promotedImg,
					"promoted_url" => $promotedImg !== '' && function_exists('get_image_url') ? get_image_url($promotedImg, '') : $promotedImg,
				);
			} else {
				$returnArr = array("ResponseCode" => "404", "Result" => "false", "title" => "Not Found", "message" => "Album photo not found or already deleted.");
			}
		}
	} else if ($_POST['type'] == 'add_fcat') {
		$okey = $_POST['status'];
		$title = $event->real_escape_string($_POST['title']);


		$table = "faq_cat";
		$field_values = array("title", "status");
		$data_values = array("$title", "$okey");

		$h = new Eventmania();
		$check = $h->eventinsertdata($field_values, $data_values, $table);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "FAQ Category Add Successfully!!", "message" => "FAQ Category section!", "action" => "list_fcat.php");
		}
	} else if ($_POST['type'] == 'add_category') {
		$okey = $_POST['status'];
		$title = $event->real_escape_string($_POST['title']);
		$target_dir = dirname(dirname(__FILE__)) . "/images/category/";
		$url = "images/category/";
		$temp = explode(".", $_FILES["cat_img"]["name"]);
		$newfilename = round(microtime(true)) . '.' . end($temp);
		$target_file = $target_dir . basename($newfilename);
		$url = $url . basename($newfilename);

		$target_dirs = dirname(dirname(__FILE__)) . "/images/category/";
		$urls = "images/category/";
		$temps = explode(".", $_FILES["cover_img"]["name"]);
		$newfilenames = uniqid() . round(microtime(true)) . '.' . end($temps);
		$target_files = $target_dirs . basename($newfilenames);
		$urls = $urls . basename($newfilenames);


		move_uploaded_file($_FILES["cat_img"]["tmp_name"], $target_file);
		move_uploaded_file($_FILES["cover_img"]["tmp_name"], $target_files);
		$seoEsc = cg_extract_seo_post($event)['escaped'];
		$table = "tbl_cat";
		$field_values = array_merge(array("img", "status", "title", "cover_img"), array_keys($seoEsc));
		$data_values = array_merge(array("$url", "$okey", "$title", "$urls"), array_values($seoEsc));

		$h = new Eventmania();
		$check = $h->eventinsertdata($field_values, $data_values, $table);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Category Add Successfully!!", "message" => "Category section!", "action" => "list_category.php");
		}
	} else if ($_POST['type'] == 'edit_category') {
		$okey = $_POST['status'];
		$title = $event->real_escape_string($_POST['title']);
		$id = (int)$_POST['id'];
		$seoEsc = cg_extract_seo_post($event)['escaped'];
		$field = array_merge(array('status' => $okey, 'title' => $title), $seoEsc);
		if (!empty($_FILES["cat_img"]["name"])) {
			$target_dir = dirname(dirname(__FILE__)) . "/images/category/";
			$temp = explode(".", $_FILES["cat_img"]["name"]);
			$newfilename = round(microtime(true)) . '.' . end($temp);
			move_uploaded_file($_FILES["cat_img"]["tmp_name"], $target_dir . basename($newfilename));
			$field['img'] = "images/category/" . basename($newfilename);
		}
		if (!empty($_FILES["cover_img"]["name"])) {
			$target_dirs = dirname(dirname(__FILE__)) . "/images/category/";
			$temps = explode(".", $_FILES["cover_img"]["name"]);
			$newfilenames = uniqid() . round(microtime(true)) . '.' . end($temps);
			move_uploaded_file($_FILES["cover_img"]["tmp_name"], $target_dirs . basename($newfilenames));
			$field['cover_img'] = "images/category/" . basename($newfilenames);
		}
		$table = "tbl_cat";
		$where = "where id=" . $id;
		$h = new Eventmania();
		$check = $h->eventupdateData($field, $table, $where);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Category Update Successfully!!", "message" => "Category section!", "action" => "list_category.php");
		}
	} else if ($_POST['type'] == 'edit_code') {
		$okey = $_POST['status'];
		$title = $event->real_escape_string($_POST['title']);
		$id = $_POST['id'];
		$table = "tbl_code";
		$field = array('status' => $okey, 'ccode' => $title);
		$where = "where id=" . $id . "";
		$h = new Eventmania();
		$check = $h->eventupdateData($field, $table, $where);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Country Code Update Successfully!!", "message" => "Country Code section!", "action" => "list_code.php");
		}
	} else if ($_POST['type'] == 'edit_fcat') {
		$okey = $_POST['status'];
		$title = $event->real_escape_string($_POST['title']);
		$id = $_POST['id'];
		$table = "faq_cat";
		$field = array('status' => $okey, 'title' => $title);
		$where = "where id=" . $id . "";
		$h = new Eventmania();
		$check = $h->eventupdateData($field, $table, $where);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "FAQ Category Update Successfully!!", "message" => "FAQ Category section!", "action" => "list_fcat.php");
		}
	} else if ($_POST['type'] == 'add_coupon') {
		$ccode = $event->real_escape_string($_POST['ccode']);
		$cdate = $_POST['cdate'];
		$minamt = $_POST['minamt'];
		$ctitle = $event->real_escape_string($_POST['ctitle']);
		$subtitle = $event->real_escape_string($_POST['subtitle']);
		$cstatus = $_POST['cstatus'];
		$cvalue = $_POST['cvalue'];
		$cdesc = $event->real_escape_string($_POST['cdesc']);
		$target_dir = dirname(dirname(__FILE__)) . "/images/coupon/";
		$url = "images/coupon/";
		$temp = explode(".", $_FILES["f_up"]["name"]);
		$newfilename = round(microtime(true)) . '.' . end($temp);
		$target_file = $target_dir . basename($newfilename);
		$url = $url . basename($newfilename);

		move_uploaded_file($_FILES["f_up"]["tmp_name"], $target_file);
		$table = "tbl_coupon";
		$field_values = array("c_img", "c_desc", "c_value", "c_title", "status", "cdate", "ctitle", "min_amt", "subtitle");
		$data_values = array("$url", "$cdesc", "$cvalue", "$ccode", "$cstatus", "$cdate", "$ctitle", "$minamt", "$subtitle");

		$h = new Eventmania();
		$check = $h->eventinsertdata($field_values, $data_values, $table);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Coupon Add Successfully!!", "message" => "Coupon section!", "action" => "list_ccode.php");
		}
	} else if ($_POST['type'] == 'edit_coupon') {
		$ccode = $event->real_escape_string($_POST['ccode']);
		$id = $_POST['id'];
		$cdate = $_POST['cdate'];
		$minamt = $_POST['minamt'];
		$ctitle = $event->real_escape_string($_POST['ctitle']);
		$subtitle = $event->real_escape_string($_POST['subtitle']);
		$cstatus = $_POST['cstatus'];
		$cvalue = $_POST['cvalue'];
		$cdesc = $event->real_escape_string($_POST['cdesc'] ?? '');
		$target_dir = dirname(dirname(__FILE__)) . "/images/coupon/";
		$url = "images/coupon/";
		$temp = explode(".", $_FILES["f_up"]["name"]);
		$newfilename = round(microtime(true)) . '.' . end($temp);
		$target_file = $target_dir . basename($newfilename);
		$url = $url . basename($newfilename);
		if ($_FILES["f_up"]["name"] != '') {

			move_uploaded_file($_FILES["f_up"]["tmp_name"], $target_file);
			$table = "tbl_coupon";
			$field = array('c_img' => $url, 'c_desc' => $cdesc, 'c_value' => $cvalue, 'c_title' => $ccode, 'status' => $cstatus, 'cdate' => $cdate, 'ctitle' => $ctitle, 'min_amt' => $minamt, 'subtitle' => $subtitle);
			$where = "where id=" . $id . "";
			$h = new Eventmania();
			$check = $h->eventupdateData($field, $table, $where);

			if ($check == 1) {
				$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Coupon Update Successfully!!", "message" => "Coupon section!", "action" => "list_ccode.php");
			}
		} else {
			$table = "tbl_coupon";
			$field = array('c_desc' => $cdesc, 'c_value' => $cvalue, 'c_title' => $ccode, 'status' => $cstatus, 'cdate' => $cdate, 'ctitle' => $ctitle, 'min_amt' => $minamt, 'subtitle' => $subtitle);
			$where = "where id=" . $id . "";
			$h = new Eventmania();
			$check = $h->eventupdateData($field, $table, $where);
			if ($check == 1) {
				$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Coupon Update Successfully!!", "message" => "Coupon section!", "action" => "list_ccode.php");
			}
		}
	} else if ($_POST['type'] == 'add_page') {
		$ctitle = $event->real_escape_string($_POST['ctitle']);
		$cstatus = $_POST['cstatus'];
		$cdesc = $event->real_escape_string($_POST['cdesc']);
		$seoEsc = cg_extract_seo_post($event)['escaped'];
		$table = "tbl_page";

		$field_values = array_merge(array("description", "status", "title"), array_keys($seoEsc));
		$data_values = array_merge(array("$cdesc", "$cstatus", "$ctitle"), array_values($seoEsc));

		$h = new Eventmania();
		$check = $h->eventinsertdata($field_values, $data_values, $table);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Page Add Successfully!!", "message" => "Page section!", "action" => "list_pages.php");
		}
	} else if ($_POST['type'] == 'edit_page') {
		$id = (int)$_POST['id'];
		$ctitle = $event->real_escape_string($_POST['ctitle']);
		$cstatus = $_POST['cstatus'];
		$cdesc = $event->real_escape_string($_POST['cdesc']);
		$seoEsc = cg_extract_seo_post($event)['escaped'];

		$table = "tbl_page";
		$field = array_merge(array('description' => $cdesc, 'status' => $cstatus, 'title' => $ctitle), $seoEsc);
		$where = "where id=" . $id . "";
		$h = new Eventmania();
		$check = $h->eventupdateData($field, $table, $where);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Page Update Successfully!!", "message" => "Page section!", "action" => "list_pages.php");
		}
	} else if ($_POST['type'] == 'code_delete') {
		$id = $_POST['id'];

		$table = "tbl_code";
		$where = "where id=" . $id . "";
		$h = new Eventmania();
		$check = $h->eventDeleteData($where, $table);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Country Code Delete Successfully!!", "message" => "Country Code section!", "action" => "list_code.php");
		}
	} else if ($_POST['type'] == 'coupon_delete') {
		$id = $_POST['id'];

		$table = "tbl_coupon";
		$where = "where id=" . $id . "";
		$h = new Eventmania();
		$check = $h->eventDeleteData($where, $table);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Coupon Delete Successfully!!", "message" => "Coupon section!", "action" => "list_ccode.php");
		}
	} else if ($_POST['type'] == 'page_delete') {
		$id = $_POST['id'];

		$table = "tbl_page";
		$where = "where id=" . $id . "";
		$h = new Eventmania();
		$check = $h->eventDeleteData($where, $table);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Page Delete Successfully!!", "message" => "Page  section!", "action" => "list_pages.php");
		}
	} else if ($_POST['type'] == 'faqc_delete') {
		$id = $_POST['id'];

		$table = "faq_cat";
		$where = "where id=" . $id . "";
		$h = new Eventmania();
		$check = $h->eventDeleteData($where, $table);

		$table = "tbl_faq";
		$where = "where fid=" . $id . "";
		$h = new Eventmania();
		$h->eventDeleteData($where, $table);

		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "FAQ Category Delete Successfully!!", "message" => "FAQ Category  section!", "action" => "list_fcat.php");
		}
	} else if ($_POST['type'] == 'edit_payment') {
		$dname = mysqli_real_escape_string($event, $_POST['cname'] ?? '');
		$attributes = mysqli_real_escape_string($event, $_POST['p_attr'] ?? '');
		$ptitle = mysqli_real_escape_string($event, $_POST['ptitle'] ?? '');
		$okey = $_POST['status'] ?? '1';
		$id = (int)($_POST['id'] ?? 0);
		$p_show = $_POST['p_show'] ?? '1';
		$target_dir = dirname(dirname(__FILE__)) . "/images/payment/";
		$url = "images/payment/";
		$temp = explode(".", $_FILES["cat_img"]["name"] ?? '');
		$newfilename = round(microtime(true)) . '.' . end($temp);
		$target_file = $target_dir . basename($newfilename);
		$url = $url . basename($newfilename);
		if (!empty($_FILES["cat_img"]["name"])) {

			move_uploaded_file($_FILES["cat_img"]["tmp_name"], $target_file);
			$table = "tbl_payment_list";
			$field = array('status' => $okey, 'img' => $url, 'attributes' => $attributes, 'subtitle' => $ptitle, 'p_show' => $p_show);
			if ($dname !== '') {
				$field['title'] = $dname;
			}
			$where = "where id=" . $id . "";
			$h = new Eventmania();
			$check = $h->eventupdateData($field, $table, $where);

			if ($check == 1) {
				$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Payment Gateway Update Successfully!!", "message" => "Payment Gateway section!", "action" => "payment-list.php");
			}
		} else {
			$table = "tbl_payment_list";
			$field = array('status' => $okey, 'attributes' => $attributes, 'subtitle' => $ptitle, 'p_show' => $p_show);
			if ($dname !== '') {
				$field['title'] = $dname;
			}
			$where = "where id=" . $id . "";
			$h = new Eventmania();
			$check = $h->eventupdateData($field, $table, $where);
			if ($check == 1) {
				$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "payment Update Successfully!!", "message" => "payment section!", "action" => "payment-list.php");
			}
		}
	} else if ($_POST['type'] == 'add_faq') {
		$question = mysqli_real_escape_string($event, $_POST['question']);
		$answer = mysqli_real_escape_string($event, $_POST['answer']);
		$okey = $_POST['status'];
		$fid = $_POST['fid'];




		$table = "tbl_faq";
		$field_values = array("question", "answer", "status", "fid");
		$data_values = array("$question", "$answer", "$okey", "$fid");

		$h = new Eventmania();
		$check = $h->eventinsertdata($field_values, $data_values, $table);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Faq Add Successfully!!", "message" => "Faq section!", "action" => "list_faq.php");
		}
	} else if ($_POST['type'] == 'edit_faq') {
		$question = mysqli_real_escape_string($event, $_POST['question']);
		$answer = mysqli_real_escape_string($event, $_POST['answer']);
		$okey = $_POST['status'];
		$fid = $_POST['fid'];
		$id = $_POST['id'];

		$table = "tbl_faq";
		$field = array('question' => $question, 'status' => $okey, 'answer' => $answer, 'fid' => $fid);
		$where = "where id=" . $id . "";
		$h = new Eventmania();
		$check = $h->eventupdateData($field, $table, $where);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Faq Update Successfully!!", "message" => "Faq section!", "action" => "list_faq.php");
		}
	} else if ($_POST['type'] == 'faq_delete') {
		$id = $_POST['id'];

		$table = "tbl_faq";
		$where = "where id=" . $id . "";
		$h = new Eventmania();
		$check = $h->eventDeleteData($where, $table);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Faq Delete Successfully!!", "message" => "Faq section!", "action" => "list_faq.php");
		}
	} else if ($_POST['type'] == 'edit_setting') {
		cg_ensure_maps_key_column($event);
		$webname = mysqli_real_escape_string($event, $_POST['webname'] ?? '');
		$timezone = mysqli_real_escape_string($event, $_POST['timezone'] ?? '');
		$currency = mysqli_real_escape_string($event, $_POST['currency'] ?? '');

		$id = (int)($_POST['id'] ?? 1);

		$one_key = mysqli_real_escape_string($event, $_POST['one_key'] ?? '');

		$one_hash = mysqli_real_escape_string($event, $_POST['one_hash'] ?? '');

		$scredit = mysqli_real_escape_string($event, $_POST['scredit'] ?? '0');
		$rcredit = mysqli_real_escape_string($event, $_POST['rcredit'] ?? '0');
		$google_maps_api_key = mysqli_real_escape_string($event, trim((string)($_POST['google_maps_api_key'] ?? '')));


		$target_dir = dirname(dirname(__FILE__)) . "/images/website/";
		$url = "images/website/";
		$temp = explode(".", $_FILES["weblogo"]["name"] ?? '');
		$newfilename = round(microtime(true)) . '.' . end($temp);
		$target_file = $target_dir . basename($newfilename);
		$url = $url . basename($newfilename);
		if (!empty($_FILES["weblogo"]["name"])) {

			move_uploaded_file($_FILES["weblogo"]["tmp_name"], $target_file);
			$table = "tbl_setting";
			$field = array('timezone' => $timezone, 'weblogo' => $url, 'webname' => $webname, 'currency' => $currency, 'one_key' => $one_key, 'one_hash' => $one_hash, 'scredit' => $scredit, 'rcredit' => $rcredit, 'google_maps_api_key' => $google_maps_api_key);
			$where = "where id=" . $id . "";
			$h = new Eventmania();
			$check = $h->eventupdateData($field, $table, $where);

			if ($check == 1) {
				$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Setting Update Successfully!!", "message" => "Setting section!", "action" => "setting.php");
			}
		} else {
			$table = "tbl_setting";
			$field = array('timezone' => $timezone, 'webname' => $webname, 'currency' => $currency, 'one_key' => $one_key, 'one_hash' => $one_hash, 'scredit' => $scredit, 'rcredit' => $rcredit, 'google_maps_api_key' => $google_maps_api_key);
			$where = "where id=" . $id . "";
			$h = new Eventmania();
			$check = $h->eventupdateData($field, $table, $where);
			if ($check == 1) {
				$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Setting Update Successfully!!", "message" => "Setting section!", "action" => "setting.php");
			}
		}
	} else if ($_POST['type'] == 'edit_profile') {
		$dname = $event->real_escape_string($_POST['username'] ?? $_POST['email'] ?? '');
		$dsname = $event->real_escape_string($_POST['password'] ?? '');
		$id = (int)($_POST['id'] ?? 1);
		$table = "admin";
		$field = array('username' => $dname, 'password' => $dsname);
		$where = "where id=" . $id . "";
		$h = new Eventmania();
		$check = $h->eventupdateData($field, $table, $where);
		if ($check == 1) {
			$_SESSION['eventname'] = $dname;
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Profile Update Successfully!!", "message" => "Profile  section!", "action" => "profile.php");
		}
	} else if ($_POST['type'] == 'add_events') {
		try {
		ensureUtf8mb4Schema($event);

		$title = $event->real_escape_string($_POST['title'] ?? '');
		$rawAddress = trim((string)($_POST['address'] ?? ''));
		$description = $event->real_escape_string($_POST['cdesc'] ?? '');
		$disclaimer = $event->real_escape_string($_POST['disclaimer'] ?? '');
		$menudescription = $event->real_escape_string($_POST['menudesc'] ?? '');
		$headline_json = $event->real_escape_string($_POST['headline_list_json'] ?? '');
		$terms = $event->real_escape_string($_POST['terms'] ?? '');

		$status = $_POST['status'] ?? '1';
		$rawPlaceName = trim((string)($_POST['pname'] ?? ''));
		$sdate = $_POST['sdate'] ?? '';
		$edate = $_POST['edate'] ?? '';
		$stime = $_POST['stime'] ?? '';
		$etime = $_POST['etime'] ?? '';
		//$cid = $_POST['cid'];
		$rawLatitude = trim((string)($_POST['latitude'] ?? ''));
		$rawLongtitude = trim((string)($_POST['longtitude'] ?? ''));
		$cid = isset($_POST['cid']) ? implode(',', (array)$_POST['cid']) : '';
		$price_status = $event->real_escape_string($_POST['price_status'] ?? 'F');
		$non_booking = $event->real_escape_string($_POST['non_booking'] ?? 'FALSE');
		$user_number = $event->real_escape_string($_POST['user_number'] ?? '');
		$user_link = $event->real_escape_string($_POST['user_link'] ?? '');
		$loc_id = $_POST['loc_id'] ?? 0;
		if ($loc_id == "") {
			$loc_id = 0;
		}
		cg_fill_event_location_from_venue($event, (int)$loc_id, $rawPlaceName, $rawAddress, $rawLatitude, $rawLongtitude);
		$address = $event->real_escape_string($rawAddress);
		$place_name = $event->real_escape_string($rawPlaceName);
		$latitude = $event->real_escape_string($rawLatitude);
		$longtitude = $event->real_escape_string($rawLongtitude);
		$similar_events = isset($_POST['smiler_event_id']) ? implode(',', (array)$_POST['smiler_event_id']) : '';

		cg_ensure_dress_code_tables($event);
		cg_ensure_event_floor_plan_table($event);

		// Multi-photo uploads for Event Image, Cover Image, Dress Code, and Floor Plan
		$uploadMultiField = function ($fieldName, $relDir, $prefix, $requiredLabel = '') {
			$files = cg_normalize_files_array($_FILES[$fieldName] ?? []);
			if (empty($files)) {
				if ($requiredLabel !== '') {
					return ['ok' => false, 'paths' => [], 'message' => "Please upload at least one image for $requiredLabel."];
				}
				return ['ok' => true, 'paths' => []];
			}
			foreach ($files as $f) {
				$v = cg_validate_album_image($f);
				if (!$v['valid']) {
					return ['ok' => false, 'paths' => [], 'message' => $v['message']];
				}
			}
			$paths = [];
			foreach ($files as $f) {
				$up = cg_handle_album_image_upload($f, $relDir, $prefix);
				if (!$up['ok']) {
					foreach ($paths as $p) cg_delete_album_image_file($p);
					return ['ok' => false, 'paths' => [], 'message' => $up['message']];
				}
				$paths[] = $up['path'];
			}
			return ['ok' => true, 'paths' => $paths];
		};

		$catUp   = $uploadMultiField('cat_img', 'images/event/', 'event', 'Event Image');
		if (!$catUp['ok']) {
			echo json_encode(["ResponseCode" => "400", "Result" => "false", "title" => "Event Image Required", "message" => $catUp['message']]);
			exit;
		}
		$coverUp = $uploadMultiField('cover_img', 'images/event/', 'cover', 'Cover Image');
		if (!$coverUp['ok']) {
			foreach ($catUp['paths'] as $p) cg_delete_album_image_file($p);
			echo json_encode(["ResponseCode" => "400", "Result" => "false", "title" => "Cover Image Required", "message" => $coverUp['message']]);
			exit;
		}
		$dressUp = $uploadMultiField('dress_img', 'images/dress/', 'dress');
		if (!$dressUp['ok']) {
			foreach (array_merge($catUp['paths'], $coverUp['paths']) as $p) cg_delete_album_image_file($p);
			echo json_encode(["ResponseCode" => "400", "Result" => "false", "title" => "Invalid Dress Code Photo", "message" => $dressUp['message']]);
			exit;
		}
		$floorUp = $uploadMultiField('floor_img', 'images/floor/', 'floor');
		if (!$floorUp['ok']) {
			foreach (array_merge($catUp['paths'], $coverUp['paths'], $dressUp['paths']) as $p) cg_delete_album_image_file($p);
			echo json_encode(["ResponseCode" => "400", "Result" => "false", "title" => "Invalid Floor Plan Photo", "message" => $floorUp['message']]);
			exit;
		}

		$url  = $event->real_escape_string($catUp['paths'][0] ?? '');
		$urls = $event->real_escape_string($coverUp['paths'][0] ?? '');
		$urld = $event->real_escape_string($dressUp['paths'][0] ?? '');
		$urlf = $event->real_escape_string($floorUp['paths'][0] ?? '');

		$table = "tbl_event";
		$event_status = ($sdate >= date('Y-m-d')) ? 'Pending' : 'Completed';
		$evSlugSeed = trim((string)($_POST['seo_slug'] ?? '')) !== '' ? trim((string)$_POST['seo_slug']) : stripslashes((string)$title);
		$evSlug = cg_unique_slug($event, 'tbl_event', 'id', $evSlugSeed, 0, !empty($sdate) ? date('d-M', strtotime($sdate)) : '');
		$priority = (isset($_POST['priority']) && (int)$_POST['priority'] > 0)
			? (int)$_POST['priority']
			: ((int)$event->query("SELECT COALESCE(MAX(priority), 0) + 1 FROM tbl_event")->fetch_row()[0]);
		$seoEsc = cg_extract_seo_post($event)['escaped'];

		$field_values = array_merge(array("cid", "title", "slug", "priority", "img", "cover_img", "sdate", "stime", "etime", "address", "status", "event_status", "description", "disclaimer", "latitude", "longtitude", "place_name", "dress_img", "floor_img", "payment_type", "non_booking", "user_number", "user_link", "similer_event", "loc_id", "edate", "menu_description", "headline_json", "term_and_condition"), array_keys($seoEsc));
		$data_values = array_merge(array("$cid", "$title", "$evSlug", "$priority", "$url", "$urls", "$sdate", "$stime", "$etime", "$address", "$status", "$event_status", "$description", "$disclaimer", "$latitude", "$longtitude", "$place_name", "$urld", "$urlf", "$price_status", "$non_booking", "$user_number", "$user_link", "$similar_events", "$loc_id", "$edate", $menudescription, $headline_json, $terms), array_values($seoEsc));

		$h = new Eventmania();
		$newEventId = (int)$h->eventinsertdata_id($field_values, $data_values, $table);

		if ($newEventId > 0) {
			// Save additional Event Images (2nd..Nth) to tbl_gallery
			for ($i = 1; $i < count($catUp['paths']); $i++) {
				$st = $event->prepare("INSERT INTO tbl_gallery (img, status, eid) VALUES (?, 1, ?)");
				if ($st) { $st->bind_param('si', $catUp['paths'][$i], $newEventId); $st->execute(); $st->close(); }
			}
			// Save additional Cover Images (2nd..Nth) to tbl_cover
			for ($i = 1; $i < count($coverUp['paths']); $i++) {
				$st = $event->prepare("INSERT INTO tbl_cover (img, status, eid) VALUES (?, 1, ?)");
				if ($st) { $st->bind_param('si', $coverUp['paths'][$i], $newEventId); $st->execute(); $st->close(); }
			}
			// Save all Dress Code card photos to tbl_event_dress_code
			foreach ($dressUp['paths'] as $dIdx => $dPath) {
				$dCat = 'Dress Code';
				$st = $event->prepare("INSERT INTO tbl_event_dress_code (eid, category, img, sort_order, status) VALUES (?, ?, ?, ?, 1)");
				if ($st) { $st->bind_param('issi', $newEventId, $dCat, $dPath, $dIdx); $st->execute(); $st->close(); }
			}
			// Save all Floor Plan card photos to tbl_event_floor_plan
			foreach ($floorUp['paths'] as $fIdx => $fPath) {
				$st = $event->prepare("INSERT INTO tbl_event_floor_plan (eid, img, sort_order, status) VALUES (?, ?, ?, 1)");
				if ($st) { $st->bind_param('isi', $newEventId, $fPath, $fIdx); $st->execute(); $st->close(); }
			}

			$evMenuUp = cg_process_categorized_album_uploads($event, 'event_menu', $newEventId, 'menu_album', $_POST, $_FILES);
			if (!$evMenuUp['ok']) {
				$returnArr = array("ResponseCode" => "400", "Result" => "false", "title" => "Invalid Menu Photo", "message" => $evMenuUp['message'] ?? "Invalid menu photo.");
				echo json_encode($returnArr);
				exit;
			}
			$evDressUp = cg_process_categorized_album_uploads($event, 'event_dress', $newEventId, 'dress_album', $_POST, $_FILES);
			if (!$evDressUp['ok']) {
				$returnArr = array("ResponseCode" => "400", "Result" => "false", "title" => "Invalid Dress Code Photo", "message" => $evDressUp['message'] ?? "Invalid dress code photo.");
				echo json_encode($returnArr);
				exit;
			}
			if ($urld === '' && !empty($evDressUp['first_path'])) {
				$firstDressEsc = $event->real_escape_string($evDressUp['first_path']);
				$event->query("UPDATE tbl_event SET dress_img='$firstDressEsc' WHERE id=$newEventId");
			}
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Event Add Successfully!!", "message" => "Event section!", "action" => "list_events.php");
		}
	} catch (Exception $e) {
	// Handle the exception
	$returnArr = array("ResponseCode" => "500", "Result" => "false", "title" => "Error Occurred!!", "message" => $e->getMessage(), "action" => "list_events.php");

	} 
}else if ($_POST['type'] == 'edit_event') {
	try {
		ensureUtf8mb4Schema($event);
		$title = $event->real_escape_string($_POST['title'] ?? '');
		$id = (int)($_POST['id'] ?? 0);
		$rawAddress = trim((string)($_POST['address'] ?? ''));
		$description = $event->real_escape_string($_POST['cdesc'] ?? '');
		$disclaimer = $event->real_escape_string($_POST['disclaimer'] ?? '');
		$menudescription = $event->real_escape_string($_POST['menudesc'] ?? '');
		$headline_json = $event->real_escape_string($_POST['headline_list_json'] ?? '');
		$terms = $event->real_escape_string($_POST['terms'] ?? '');
		$status = $_POST['status'] ?? '1';
		$rawPlaceName = trim((string)($_POST['pname'] ?? ''));
		$sdate = $_POST['sdate'] ?? '';
		$edate = $_POST['edate'] ?? '';
		$stime = $_POST['stime'] ?? '';
		$etime = $_POST['etime'] ?? '';
		//$cid = $_POST['cid'];
		$loc_id = $_POST['loc_id'] ?? 0;
		if ($loc_id == "") {
			$loc_id = 0;
		}
		$rawLatitude = trim((string)($_POST['latitude'] ?? ''));
		$rawLongtitude = trim((string)($_POST['longtitude'] ?? ''));
		cg_fill_event_location_from_venue($event, (int)$loc_id, $rawPlaceName, $rawAddress, $rawLatitude, $rawLongtitude);
		$address = $event->real_escape_string($rawAddress);
		$place_name = $event->real_escape_string($rawPlaceName);
		$latitude = $event->real_escape_string($rawLatitude);
		$longtitude = $event->real_escape_string($rawLongtitude);
		$cid = isset($_POST['cid']) ? implode(',', (array)$_POST['cid']) : '';

		$price_status = $event->real_escape_string($_POST['price_status'] ?? 'F');
		$non_booking = $event->real_escape_string($_POST['non_booking'] ?? 'FALSE');
		$user_number = $event->real_escape_string($_POST['user_number'] ?? '');
		$user_link = $event->real_escape_string($_POST['user_link'] ?? '');

		$similar_events = isset($_POST['smiler_event_id']) ? implode(',', (array)$_POST['smiler_event_id']) : '';
		cg_ensure_dress_code_tables($event);
		cg_ensure_event_floor_plan_table($event);

		// Multi-photo uploads for Event Image, Cover Image, Dress Code, and Floor Plan on Edit
		$imagesSpec = [
			'cat_img'   => ['dir' => 'images/event/', 'prefix' => 'event'],
			'cover_img' => ['dir' => 'images/event/', 'prefix' => 'cover'],
			'dress_img' => ['dir' => 'images/dress/', 'prefix' => 'dress'],
			'floor_img' => ['dir' => 'images/floor/', 'prefix' => 'floor'],
		];

		$uploadedLists = ['cat_img' => [], 'cover_img' => [], 'dress_img' => [], 'floor_img' => []];
		$allMovedPaths = [];
		foreach ($imagesSpec as $key => $spec) {
			$files = cg_normalize_files_array($_FILES[$key] ?? []);
			foreach ($files as $f) {
				$v = cg_validate_album_image($f);
				if (!$v['valid']) {
					foreach ($allMovedPaths as $p) cg_delete_album_image_file($p);
					echo json_encode(["ResponseCode" => "400", "Result" => "false", "title" => "Invalid Image", "message" => $v['message']]);
					exit;
				}
			}
			foreach ($files as $f) {
				$up = cg_handle_album_image_upload($f, $spec['dir'], $spec['prefix']);
				if (!$up['ok']) {
					foreach ($allMovedPaths as $p) cg_delete_album_image_file($p);
					echo json_encode(["ResponseCode" => "400", "Result" => "false", "title" => "Upload Failed", "message" => $up['message']]);
					exit;
				}
				$uploadedLists[$key][] = $up['path'];
				$allMovedPaths[] = $up['path'];
			}
		}

		// Preserve existing legacy single dress_img / floor_img in multi-tables before replacing cover column
		$existingEvMedia = $event->query("SELECT img, cover_img, dress_img, floor_img FROM tbl_event WHERE id=$id LIMIT 1")->fetch_assoc() ?: [];
		if (!empty($uploadedLists['dress_img']) && !empty($existingEvMedia['dress_img'])) {
			$oldD = trim((string)$existingEvMedia['dress_img']);
			$escOldD = $event->real_escape_string($oldD);
			$chkD = $event->query("SELECT id FROM tbl_event_dress_code WHERE eid=$id AND img='$escOldD' LIMIT 1");
			if (!$chkD || $chkD->num_rows === 0) {
				$dCat0 = 'Dress Code';
				$st = $event->prepare("INSERT INTO tbl_event_dress_code (eid, category, img, sort_order, status) VALUES (?, ?, ?, 0, 1)");
				if ($st) { $st->bind_param('iss', $id, $dCat0, $oldD); $st->execute(); $st->close(); }
			}
		}
		if (!empty($uploadedLists['floor_img']) && !empty($existingEvMedia['floor_img'])) {
			$oldF = trim((string)$existingEvMedia['floor_img']);
			$escOldF = $event->real_escape_string($oldF);
			$chkF = $event->query("SELECT id FROM tbl_event_floor_plan WHERE eid=$id AND img='$escOldF' LIMIT 1");
			if (!$chkF || $chkF->num_rows === 0) {
				$st = $event->prepare("INSERT INTO tbl_event_floor_plan (eid, img, sort_order, status) VALUES (?, ?, 0, 1)");
				if ($st) { $st->bind_param('is', $id, $oldF); $st->execute(); $st->close(); }
			}
		}

		// Build field array
		$event_status = ($sdate >= date('Y-m-d')) ? 'Pending' : 'Completed';
		$field = array(
			'place_name' => $place_name,
			'status' => $status,
			'event_status' => $event_status,
			'title' => $title,
			'cid' => $cid,
			'sdate' => $sdate,
			'edate' => $edate,
			'stime' => $stime,
			'etime' => $etime,
			'address' => $address,
			'description' => $description,
			'disclaimer' => $disclaimer,
			'latitude' => $latitude,
			'longtitude' => $longtitude,
			"similer_event" => $similar_events,
			"loc_id" => $loc_id,
			"menu_description"=>$menudescription,
			"headline_json"=>$headline_json,
			"term_and_condition"=>$terms,
			"payment_type" => $price_status,
			"non_booking" => $non_booking,
			"user_number" => $user_number,
			"user_link" => $user_link,
		);

		// Map 1st uploaded photo of each group to the main tbl_event column
		if (!empty($uploadedLists['cat_img'][0])) {
			$field['img'] = $event->real_escape_string($uploadedLists['cat_img'][0]);
		}
		if (!empty($uploadedLists['cover_img'][0])) {
			$field['cover_img'] = $event->real_escape_string($uploadedLists['cover_img'][0]);
		}
		if (!empty($uploadedLists['dress_img'][0]) && empty($existingEvMedia['dress_img'])) {
			$field['dress_img'] = $event->real_escape_string($uploadedLists['dress_img'][0]);
		}
		if (!empty($uploadedLists['floor_img'][0]) && empty($existingEvMedia['floor_img'])) {
			$field['floor_img'] = $event->real_escape_string($uploadedLists['floor_img'][0]);
		}

		// Update SEO slug, SEO meta fields, priority + database
		if (isset($_POST['priority']) && (int)$_POST['priority'] > 0) {
			$field['priority'] = (int)$_POST['priority'];
		}
		$evSlugSeed = trim((string)($_POST['seo_slug'] ?? '')) !== '' ? trim((string)$_POST['seo_slug']) : stripslashes((string)$title);
		$field['slug'] = cg_unique_slug($event, 'tbl_event', 'id', $evSlugSeed, (int)$id, !empty($sdate) ? date('d-M', strtotime($sdate)) : '');
		$field = array_merge($field, cg_extract_seo_post($event)['escaped']);
		$table = "tbl_event";
		$where = "where id=" . $id;
		$h = new Eventmania();
		$check = $h->eventupdateData($field, $table, $where);

		if ($check == 1) {
			// Save additional Event Images (2nd..Nth) into tbl_gallery
			for ($i = 1; $i < count($uploadedLists['cat_img']); $i++) {
				$st = $event->prepare("INSERT INTO tbl_gallery (img, status, eid) VALUES (?, 1, ?)");
				if ($st) { $st->bind_param('si', $uploadedLists['cat_img'][$i], $id); $st->execute(); $st->close(); }
			}
			// Save additional Cover Images (2nd..Nth) into tbl_cover
			for ($i = 1; $i < count($uploadedLists['cover_img']); $i++) {
				$st = $event->prepare("INSERT INTO tbl_cover (img, status, eid) VALUES (?, 1, ?)");
				if ($st) { $st->bind_param('si', $uploadedLists['cover_img'][$i], $id); $st->execute(); $st->close(); }
			}
			// Save ALL newly uploaded Dress Code card photos into tbl_event_dress_code
			foreach ($uploadedLists['dress_img'] as $dIdx => $dPath) {
				$dCat = 'Dress Code';
				$ord = 10 + $dIdx;
				$st = $event->prepare("INSERT INTO tbl_event_dress_code (eid, category, img, sort_order, status) VALUES (?, ?, ?, ?, 1)");
				if ($st) { $st->bind_param('issi', $id, $dCat, $dPath, $ord); $st->execute(); $st->close(); }
			}
			// Save ALL newly uploaded Floor Plan card photos into tbl_event_floor_plan
			foreach ($uploadedLists['floor_img'] as $fIdx => $fPath) {
				$ord = 10 + $fIdx;
				$st = $event->prepare("INSERT INTO tbl_event_floor_plan (eid, img, sort_order, status) VALUES (?, ?, ?, 1)");
				if ($st) { $st->bind_param('isi', $id, $fPath, $ord); $st->execute(); $st->close(); }
			}

			$evMenuUp = cg_process_categorized_album_uploads($event, 'event_menu', $id, 'menu_album', $_POST, $_FILES);
			if (!$evMenuUp['ok']) {
				$returnArr = array("ResponseCode" => "400", "Result" => "false", "title" => "Invalid Menu Photo", "message" => $evMenuUp['message'] ?? "Invalid menu photo.");
				echo json_encode($returnArr);
				exit;
			}
			$evDressUp = cg_process_categorized_album_uploads($event, 'event_dress', $id, 'dress_album', $_POST, $_FILES);
			if (!$evDressUp['ok']) {
				$returnArr = array("ResponseCode" => "400", "Result" => "false", "title" => "Invalid Dress Code Photo", "message" => $evDressUp['message'] ?? "Invalid dress code photo.");
				echo json_encode($returnArr);
				exit;
			}
			if (!empty($evDressUp['first_path'])) {
				$curDressRow = $event->query("SELECT dress_img FROM tbl_event WHERE id=$id LIMIT 1")->fetch_assoc();
				if (empty($curDressRow['dress_img'])) {
					$firstDressEsc = $event->real_escape_string($evDressUp['first_path']);
					$event->query("UPDATE tbl_event SET dress_img='$firstDressEsc' WHERE id=$id");
				}
			}
			$returnArr = array(
				"ResponseCode" => "200",
				"Result" => "true",
				"title" => "Event Update Successfully!!",
				"message" => "Event section!",
				"action" => "list_events.php"
			);
		} else {
			$table = "tbl_event";
			$field = array('place_name' => $place_name, 'status' => $status, 'title' => $title, 'cid' => $cid, 'sdate' => $sdate, 'stime' => $stime, 'etime' => $etime, 'address' => $address, 'description' => $description, 'disclaimer' => $disclaimer, 'latitude' => $latitude, 'longtitude' => $longtitude);
			$where = "where id=" . $id . "";
			$h = new Eventmania();
			$check = $h->eventupdateData($field, $table, $where);
			if ($check == 1) {
				$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Event Update Successfully!!", "message" => "Event section!", "action" => "list_events.php");
			}
		}
	} catch (Exception $e) {
		$returnArr = array("ResponseCode" => "500", "Result" => "false", "title" => "Error Occurred!!", "message" => $e->getMessage(), "action" => "list_events.php");
	}
	} else if ($_POST['type'] == 'add_gallery') {
		$okey = $_POST['status'];
		$eid = $_POST['eid'];
		$target_dir = dirname(dirname(__FILE__)) . "/images/gallery/";
		$url = "images/gallery/";
		$temp = explode(".", $_FILES["cat_img"]["name"]);
		$newfilename = round(microtime(true)) . '.' . end($temp);
		$target_file = $target_dir . basename($newfilename);
		$url = $url . basename($newfilename);

		move_uploaded_file($_FILES["cat_img"]["tmp_name"], $target_file);
		$table = "tbl_gallery";
		$field_values = array("img", "status", "eid");
		$data_values = array("$url", "$okey", "$eid");

		$h = new Eventmania();
		$check = $h->eventinsertdata($field_values, $data_values, $table);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Gallery Add Successfully!!", "message" => "Gallery section!", "action" => "list_gallery.php");
		}
	} else if ($_POST['type'] == 'add_cover') {
		$okey = $_POST['status'];
		$eid = $_POST['eid'];
		$target_dir = dirname(dirname(__FILE__)) . "/images/cover/";
		$url = "images/cover/";
		$temp = explode(".", $_FILES["cat_img"]["name"]);
		$newfilename = round(microtime(true)) . '.' . end($temp);
		$target_file = $target_dir . basename($newfilename);
		$url = $url . basename($newfilename);

		move_uploaded_file($_FILES["cat_img"]["tmp_name"], $target_file);
		$table = "tbl_cover";
		$field_values = array("img", "status", "eid");
		$data_values = array("$url", "$okey", "$eid");

		$h = new Eventmania();
		$check = $h->eventinsertdata($field_values, $data_values, $table);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Cover Image Add Successfully!!", "message" => "Cover Image section!", "action" => "list_cover.php");
		}
	} else if ($_POST['type'] == 'add_sponsore') {
		$okey = $_POST['status'];
		$eid = $_POST['eid'];
		$title = $event->real_escape_string($_POST['title']);
		$target_dir = dirname(dirname(__FILE__)) . "/images/sponsore/";
		$url = "images/sponsore/";
		$temp = explode(".", $_FILES["cat_img"]["name"]);
		$newfilename = round(microtime(true)) . '.' . end($temp);
		$target_file = $target_dir . basename($newfilename);
		$url = $url . basename($newfilename);

		move_uploaded_file($_FILES["cat_img"]["tmp_name"], $target_file);
		$table = "tbl_sponsore";
		$field_values = array("img", "status", "eid", "title");
		$data_values = array("$url", "$okey", "$eid", "$title");

		$h = new Eventmania();
		$check = $h->eventinsertdata($field_values, $data_values, $table);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Sponsore Add Successfully!!", "message" => "Sponsore section!", "action" => "list_sponsore.php");
		}
	} else if ($_POST['type'] == 'add_type') {
		$okey = $event->real_escape_string($_POST['status'] ?? '1');
		$etype = "";
		$tlimit = $event->real_escape_string($_POST['tlimit'] ?? '0');

		$name = $event->real_escape_string($_POST['name'] ?? '');
		$detail = $event->real_escape_string($_POST['detail'] ?? '');
		$entrytype = $event->real_escape_string($_POST['entrytype'] ?? 'single');

		// Single Entry Fields
		$price = $event->real_escape_string($_POST['price'] ?? 0);
		$discount_price = $event->real_escape_string($_POST['discount_price'] ?? '');
		$ticket_description = $event->real_escape_string($_POST['ticket_description'] ?? '');
		$single_name = $event->real_escape_string($_POST['single_name'] ?? '');

		// Couple Entry Fields
		$t_price_c = $event->real_escape_string($_POST['t_price_c'] ?? '');
		$discount_price_c = $event->real_escape_string($_POST['discount_price_c'] ?? '');
		$ticket_description_c = $event->real_escape_string($_POST['ticket_description_c'] ?? '');

		// Female Fields
		$t_price_f = $event->real_escape_string($_POST['t_price_f'] ?? '');
		$discount_price_f = $event->real_escape_string($_POST['discount_price_f'] ?? '');
		$ticket_description_f = $event->real_escape_string($_POST['ticket_description_f'] ?? '');

		// Male Fields
		$t_price_m = $event->real_escape_string($_POST['t_price_m'] ?? '');
		$discount_price_m = $event->real_escape_string($_POST['discount_price_m'] ?? '');
		$ticket_description_m = $event->real_escape_string($_POST['ticket_description_m'] ?? '');

		// Other Fields
		cg_ensure_ratio_columns($event);
		$ratio_couples_raw = $_POST['ratio_couples'] ?? '';
		$min_stag_raw = $_POST['min_stag_qty'] ?? '';
		$max_stag_raw = $_POST['max_stag_qty'] ?? '';
		$couple_ratio = $event->real_escape_string($_POST['couple_ratio'] ?? '');
		$tstarttime = $event->real_escape_string($_POST['t_start_time'] ?? '');
		$tendtime = $event->real_escape_string($_POST['t_end_time'] ?? '');

		if ($entrytype == "couple") {
			$price = 0;
			$discount_price = '';
			$ticket_description = '';
			$single_name = '';
		}
		if ($entrytype == "single") {
			$t_price_c = '';
			$discount_price_c = '';
			$ticket_description_c = '';
			$t_price_f = '';
			$discount_price_f = '';
			$ticket_description_f = '';
			$t_price_m = '';
			$discount_price_m = '';
			$ticket_description_m = '';

		}

		// Validate discount prices and couple/stag ratio (mandatory only for Couple entry type)
		$discountErr = null;
		$ratioErr = null;
		$ratioValidation = [
			'valid'        => true,
			'couple_ratio' => '',
			'min_stag_qty' => 0,
			'max_stag_qty' => 0,
		];
		if ($entrytype == "single") {
			$discountErr = cg_validate_discount_pair($price, $discount_price, 'Discount Price');
		} else {
			$discountErr = cg_validate_discount_pair($t_price_c, $discount_price_c, 'Discount Price for Couple')
				?? cg_validate_discount_pair($t_price_f, $discount_price_f, 'Discount Price for Female')
				?? cg_validate_discount_pair($t_price_m, $discount_price_m, 'Discount Price for Male');
			$ratioValidation = cg_validate_admin_ratio_config($ratio_couples_raw, $min_stag_raw, $max_stag_raw, $_POST['couple_ratio'] ?? '');
			$ratioErr = $ratioValidation['valid'] ? null : ($ratioValidation['message'] ?? 'Invalid Couple Ratio.');
		}
		$eidMissing = empty($_POST['eid']);

		if ($eidMissing) {
			$returnArr = array(
				"ResponseCode" => "400",
				"Result" => "false",
				"title" => "Event Required",
				"message" => "Please select at least one event.",
			);
		} else if ($discountErr !== null || $ratioErr !== null) {
			$returnArr = array(
				"ResponseCode" => "400",
				"Result" => "false",
				"title" => $discountErr !== null ? "Invalid Discount Price" : "Invalid Couple Ratio",
				"message" => $discountErr ?? $ratioErr,
			);
		} else {
			$couple_ratio = $event->real_escape_string($ratioValidation['couple_ratio']);
			$min_stag_qty = (int)$ratioValidation['min_stag_qty'];
			$max_stag_qty = (int)$ratioValidation['max_stag_qty'];
			// Normalize zero discount values to empty string
			if (cg_parse_price($discount_price) <= 0) $discount_price = '';
			if (cg_parse_price($discount_price_c) <= 0) $discount_price_c = '';
			if (cg_parse_price($discount_price_f) <= 0) $discount_price_f = '';
			if (cg_parse_price($discount_price_m) <= 0) $discount_price_m = '';

		$table = "tbl_type_price";
		$field_values = array(
			"status",
			"eid",
			"type",
			"price",
			"tlimit",
			"couple_ratio",
			"min_stag_qty",
			"max_stag_qty",
			"entry_type",
			"name",
			"details",
			"start_time",
			"end_time",
			"discount_price",
			"couple_price",
			"discount_couple_price",
			"description_couple",
			"single_name",
			"female_price",
			"discount_female_price",
			"description_female",
			"male_price",
			"discount_male_price",
			"description_male",
			"description"
		);

		$all_success = true;
		$eid_array = is_array($_POST['eid']) ? $_POST['eid'] : [$_POST['eid']];
		$h = new Eventmania();


		foreach ($eid_array as $eid) {
			$data_values = array(
				"$okey",
				"$eid",
				"$etype",
				"$price",
				"$tlimit",
				"$couple_ratio",
				"$min_stag_qty",
				"$max_stag_qty",
				"$entrytype",
				"$name",
				"$detail",
				"$tstarttime",
				"$tendtime",
				"$discount_price",
				"$t_price_c",
				"$discount_price_c",
				"$ticket_description_c",
				"$single_name",
				"$t_price_f",
				"$discount_price_f",
				"$ticket_description_f",
				"$t_price_m",
				"$discount_price_m",
				"$ticket_description_m",
				"$ticket_description"
			);

			$check = $h->eventinsertdata($field_values, $data_values, $table);

			if ($check != 1) {
				$all_success = false;
				break; // stop loop if any insertion fails
			}
		}


		// Final response
		if ($all_success) {
			$returnArr = array(
				"ResponseCode" => "200",
				"Result" => "true",
				"title" => "Type & Price Added Successfully!!",
				"message" => "Type & Price added for all selected events!",
				"action" => "list_type.php"
			);
		} else {
			$returnArr = array(
				"ResponseCode" => "500",
				"Result" => "false",
				"title" => "Insertion Failed",
				"message" => "One or more entries failed to save.",
			);
		}
		}

	} else if ($_POST['type'] == 'edit_type') {
		$id = (int)($_POST['id'] ?? 0);
		$okey = $event->real_escape_string($_POST['status'] ?? '1');
		$eid = (int)($_POST['eid'] ?? 0);
		$etype = "";
		$tlimit = $event->real_escape_string($_POST['tlimit'] ?? '0');

		$name = $event->real_escape_string($_POST['name'] ?? '');
		$detail = $event->real_escape_string($_POST['detail'] ?? '');
		$entrytype = $event->real_escape_string($_POST['entrytype'] ?? 'single');

		// Single Entry Fields
		$price = $event->real_escape_string($_POST['price'] ?? 0);
		$discount_price = $event->real_escape_string($_POST['discount_price'] ?? '');
		$ticket_description = $event->real_escape_string($_POST['ticket_description'] ?? '');
		$single_name = $event->real_escape_string($_POST['single_name'] ?? '');

		// Couple Entry Fields
		$t_price_c = $event->real_escape_string($_POST['t_price_c'] ?? '');
		$discount_price_c = $event->real_escape_string($_POST['discount_price_c'] ?? '');
		$ticket_description_c = $event->real_escape_string($_POST['ticket_description_c'] ?? '');

		// Female Fields
		$t_price_f = $event->real_escape_string($_POST['t_price_f'] ?? '');
		$discount_price_f = $event->real_escape_string($_POST['discount_price_f'] ?? '');
		$ticket_description_f = $event->real_escape_string($_POST['ticket_description_f'] ?? '');

		// Male Fields
		$t_price_m = $event->real_escape_string($_POST['t_price_m'] ?? '');
		$discount_price_m = $event->real_escape_string($_POST['discount_price_m'] ?? '');
		$ticket_description_m = $event->real_escape_string($_POST['ticket_description_m'] ?? '');

		// Other Fields
		cg_ensure_ratio_columns($event);
		$ratio_couples_raw = $_POST['ratio_couples'] ?? '';
		$min_stag_raw = $_POST['min_stag_qty'] ?? '';
		$max_stag_raw = $_POST['max_stag_qty'] ?? '';
		$couple_ratio = $event->real_escape_string($_POST['couple_ratio'] ?? '');
		$tstarttime = $event->real_escape_string($_POST['t_start_time'] ?? '');
		$tendtime = $event->real_escape_string($_POST['t_end_time'] ?? '');

		if ($entrytype == "couple") {
			$price = 0;
			$discount_price = '';
			$ticket_description = '';
			$single_name = '';
		}
		if ($entrytype == "single") {
			$t_price_c = '';
			$discount_price_c = '';
			$ticket_description_c = '';
			$t_price_f = '';
			$discount_price_f = '';
			$ticket_description_f = '';
			$t_price_m = '';
			$discount_price_m = '';
			$ticket_description_m = '';
		}

		// Validate discount prices and couple/stag ratio (mandatory only for Couple entry type)
		$discountErr = null;
		$ratioErr = null;
		$ratioValidation = [
			'valid'        => true,
			'couple_ratio' => '',
			'min_stag_qty' => 0,
			'max_stag_qty' => 0,
		];
		if ($entrytype == "single") {
			$discountErr = cg_validate_discount_pair($price, $discount_price, 'Discount Price');
		} else {
			$discountErr = cg_validate_discount_pair($t_price_c, $discount_price_c, 'Discount Price for Couple')
				?? cg_validate_discount_pair($t_price_f, $discount_price_f, 'Discount Price for Female')
				?? cg_validate_discount_pair($t_price_m, $discount_price_m, 'Discount Price for Male');
			$ratioValidation = cg_validate_admin_ratio_config($ratio_couples_raw, $min_stag_raw, $max_stag_raw, $_POST['couple_ratio'] ?? '');
			$ratioErr = $ratioValidation['valid'] ? null : ($ratioValidation['message'] ?? 'Invalid Couple Ratio.');
		}

		if ($discountErr !== null || $ratioErr !== null) {
			$returnArr = array(
				"ResponseCode" => "400",
				"Result" => "false",
				"title" => $discountErr !== null ? "Invalid Discount Price" : "Invalid Couple Ratio",
				"message" => $discountErr ?? $ratioErr,
			);
		} else {
			$couple_ratio = $event->real_escape_string($ratioValidation['couple_ratio']);
			$min_stag_qty = (int)$ratioValidation['min_stag_qty'];
			$max_stag_qty = (int)$ratioValidation['max_stag_qty'];
			if (cg_parse_price($discount_price) <= 0) $discount_price = '';
			if (cg_parse_price($discount_price_c) <= 0) $discount_price_c = '';
			if (cg_parse_price($discount_price_f) <= 0) $discount_price_f = '';
			if (cg_parse_price($discount_price_m) <= 0) $discount_price_m = '';

		$table = "tbl_type_price";
		$field = array(
			'status' => $okey,
			'eid' => $eid,
			'type' => $etype,
			'price' => $price,
			'tlimit' => $tlimit,
			'couple_ratio' => $couple_ratio,
			'min_stag_qty' => $min_stag_qty,
			'max_stag_qty' => $max_stag_qty,
			'entry_type' => $entrytype,
			'name' => $name,
			'details' => $detail,
			'start_time' => $tstarttime,
			'end_time' => $tendtime,
			'discount_price' => $discount_price,
			'couple_price' => $t_price_c,
			'discount_couple_price' => $discount_price_c,
			'description_couple' => $ticket_description_c,
			'single_name' => $single_name,
			'female_price' => $t_price_f,
			'discount_female_price' => $discount_price_f,
			'description_female' => $ticket_description_f,
			'male_price' => $t_price_m,
			'discount_male_price' => $discount_price_m,
			'description_male' => $ticket_description_m,
			'description' => $ticket_description
		);
		$where = "where id=" . $id . "";
		$h = new Eventmania();
		$check = $h->eventupdateData($field, $table, $where);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Type & Price Edit Successfully!!", "message" => "Type & Price section!", "action" => "list_type.php");
		}
		}
	} else if ($_POST['type'] == 'edit_gallery') {
		$okey = $_POST['status'];
		$eid = $_POST['eid'];
		$id = $_POST['id'];
		$target_dir = dirname(dirname(__FILE__)) . "/images/gallery/";
		$url = "images/gallery/";
		$temp = explode(".", $_FILES["cat_img"]["name"]);
		$newfilename = round(microtime(true)) . '.' . end($temp);
		$target_file = $target_dir . basename($newfilename);
		$url = $url . basename($newfilename);
		if ($_FILES["cat_img"]["name"] != '') {

			move_uploaded_file($_FILES["cat_img"]["tmp_name"], $target_file);
			$table = "tbl_gallery";
			$field = array('status' => $okey, 'img' => $url, 'eid' => $eid);
			$where = "where id=" . $id . "";
			$h = new Eventmania();
			$check = $h->eventupdateData($field, $table, $where);

			if ($check == 1) {
				$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Gallery Update Successfully!!", "message" => "Gallery section!", "action" => "list_gallery.php");
			}
		} else {
			$table = "tbl_gallery";
			$field = array('status' => $okey, 'eid' => $eid);
			$where = "where id=" . $id . "";
			$h = new Eventmania();
			$check = $h->eventupdateData($field, $table, $where);
			if ($check == 1) {
				$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Gallery Update Successfully!!", "message" => "Gallery section!", "action" => "list_gallery.php");
			}
		}
	} else if ($_POST['type'] == 'edit_sponsore') {
		$okey = $_POST['status'];
		$eid = $_POST['eid'];
		$id = $_POST['id'];
		$title = $event->real_escape_string($_POST['title']);
		$target_dir = dirname(dirname(__FILE__)) . "/images/sponsore/";
		$url = "images/sponsore/";
		$temp = explode(".", $_FILES["cat_img"]["name"]);
		$newfilename = round(microtime(true)) . '.' . end($temp);
		$target_file = $target_dir . basename($newfilename);
		$url = $url . basename($newfilename);
		if ($_FILES["cat_img"]["name"] != '') {

			move_uploaded_file($_FILES["cat_img"]["tmp_name"], $target_file);
			$table = "tbl_sponsore";
			$field = array('status' => $okey, 'img' => $url, 'eid' => $eid, 'title' => $title);
			$where = "where id=" . $id . "";
			$h = new Eventmania();
			$check = $h->eventupdateData($field, $table, $where);

			if ($check == 1) {
				$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Sponsore Update Successfully!!", "message" => "Sponsore section!", "action" => "list_sponsore.php");
			}
		} else {
			$table = "tbl_sponsore";
			$field = array('status' => $okey, 'eid' => $eid, 'title' => $title);
			$where = "where id=" . $id . "";
			$h = new Eventmania();
			$check = $h->eventupdateData($field, $table, $where);
			if ($check == 1) {
				$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Sponsore Update Successfully!!", "message" => "Sponsore section!", "action" => "list_sponsore.php");
			}
		}
	} else if ($_POST['type'] == 'edit_cover') {
		$okey = $_POST['status'];
		$eid = $_POST['eid'];
		$id = $_POST['id'];
		$target_dir = dirname(dirname(__FILE__)) . "/images/cover/";
		$url = "images/cover/";
		$temp = explode(".", $_FILES["cat_img"]["name"]);
		$newfilename = round(microtime(true)) . '.' . end($temp);
		$target_file = $target_dir . basename($newfilename);
		$url = $url . basename($newfilename);
		if ($_FILES["cat_img"]["name"] != '') {

			move_uploaded_file($_FILES["cat_img"]["tmp_name"], $target_file);
			$table = "tbl_cover";
			$field = array('status' => $okey, 'img' => $url, 'eid' => $eid);
			$where = "where id=" . $id . "";
			$h = new Eventmania();
			$check = $h->eventupdateData($field, $table, $where);

			if ($check == 1) {
				$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Cover Image Update Successfully!!", "message" => "Cover Image section!", "action" => "list_cover.php");
			}
		} else {
			$table = "tbl_cover";
			$field = array('status' => $okey, 'eid' => $eid);
			$where = "where id=" . $id . "";
			$h = new Eventmania();
			$check = $h->eventupdateData($field, $table, $where);
			if ($check == 1) {
				$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Cover Image Update Successfully!!", "message" => "Cover Image section!", "action" => "list_cover.php");
			}
		}
	} else if ($_POST['type'] == 'gallery_delete') {
		$id = $_POST['id'];

		$table = "tbl_gallery";
		$where = "where id=" . $id . "";
		$h = new Eventmania();
		$check = $h->eventDeleteData($where, $table);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Gallery Delete Successfully!!", "message" => "Gallery  section!", "action" => "list_gallery.php");
		}
	} else if ($_POST['type'] == 'cover_delete') {
		$id = (int)$_POST['id'];

		$table = "tbl_cover";
		$where = "where id=" . $id . "";
		$h = new Eventmania();
		$check = $h->eventDeleteData($where, $table);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Cover Image Delete Successfully!!", "message" => "Cover Image  section!", "action" => "list_cover.php");
		}
	} else if ($_POST['type'] == 'sponsore_delete') {
		$id = $_POST['id'];

		$table = "tbl_sponsore";
		$where = "where id=" . $id . "";
		$h = new Eventmania();
		$check = $h->eventDeleteData($where, $table);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Sponsore Delete Successfully!!", "message" => "Sponsore  section!", "action" => "list_sponsore.php");
		}
	} else if ($_POST['type'] == 'type_delete') {
		$id = $_POST['id'];

		$table = "tbl_type_price";
		$where = "where id=" . $id . "";
		$h = new Eventmania();
		$check = $h->eventDeleteData($where, $table);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Type & Price Delete Successfully!!", "message" => "Type & Price  section!", "action" => "list_type.php");
		}
	} else if ($_POST['type'] == 'add_cuisines') {


		$ctitle = $event->real_escape_string($_POST['title']);

		$cstatus = $_POST['status'];

		$table = "tbl_cuisines";
		$field_values = array("name", "status");
		$data_values = array("$ctitle", "$cstatus");

		$h = new Eventmania();
		$check = $h->eventinsertdata($field_values, $data_values, $table);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "cuisines Add Successfully!!", "message" => "cuisines section!", "action" => "list_cuisines.php");
		}
	} else if ($_POST['type'] == 'edit_cuisines') {
		$id = $_POST['id'];

		$ctitle = $event->real_escape_string($_POST['title']);
		$cstatus = $_POST['status'];

		$table = "tbl_cuisines";
		$field = array('name' => $ctitle, 'status' => $cstatus);
		$where = "where id=" . $id . "";
		$h = new Eventmania();
		$check = $h->eventupdateData($field, $table, $where);

		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "cuisines Update Successfully!!", "message" => "cuisines section!", "action" => "list_cuisines.php");
		}
	} else if ($_POST['type'] == 'add_facilities') {


		$ctitle = $event->real_escape_string($_POST['title']);

		$cstatus = $_POST['status'];

		$table = "tbl_facilities";
		$field_values = array("name", "status");
		$data_values = array("$ctitle", "$cstatus");

		$h = new Eventmania();
		$check = $h->eventinsertdata($field_values, $data_values, $table);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "facilities Add Successfully!!", "message" => "facilities section!", "action" => "list_facilities.php");
		}
	} else if ($_POST['type'] == 'edit_facilities') {
		$id = $_POST['id'];

		$ctitle = $event->real_escape_string($_POST['title']);
		$cstatus = $_POST['status'];

		$table = "tbl_facilities";
		$field = array('name' => $ctitle, 'status' => $cstatus);
		$where = "where id=" . $id . "";
		$h = new Eventmania();
		$check = $h->eventupdateData($field, $table, $where);

		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "facilities Update Successfully!!", "message" => "facilities section!", "action" => "list_facilities.php");
		}
	} else if ($_POST['type'] == 'add_knowfor') {


		$ctitle = $event->real_escape_string($_POST['title']);

		$cstatus = $_POST['status'];

		$table = "tbl_known_for";
		$field_values = array("name", "status");
		$data_values = array("$ctitle", "$cstatus");

		$h = new Eventmania();
		$check = $h->eventinsertdata($field_values, $data_values, $table);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "know for Add Successfully!!", "message" => "know for section!", "action" => "list_knowfor.php");
		}
	} else if ($_POST['type'] == 'edit_knowfor') {
		$id = $_POST['id'];

		$ctitle = $event->real_escape_string($_POST['title']);
		$cstatus = $_POST['status'];

		$table = "tbl_known_for";
		$field = array('name' => $ctitle, 'status' => $cstatus);
		$where = "where id=" . $id . "";
		$h = new Eventmania();
		$check = $h->eventupdateData($field, $table, $where);

		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "know for Update Successfully!!", "message" => "know for section!", "action" => "list_knowfor.php");
		}
	} else if ($_POST['type'] == 'add_city') {


		$ctitle = $event->real_escape_string($_POST['title']);

		$cstatus = $_POST['status'];

		$table = "tbl_city";
		$field_values = array("name", "status");
		$data_values = array("$ctitle", "$cstatus");

		$h = new Eventmania();
		$check = $h->eventinsertdata($field_values, $data_values, $table);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "city Add Successfully!!", "message" => "city section!", "action" => "list_city.php");
		}
	} else if ($_POST['type'] == 'edit_city') {
		$id = $_POST['id'];

		$ctitle = $event->real_escape_string($_POST['title']);
		$cstatus = $_POST['status'];

		$table = "tbl_city";
		$field = array('name' => $ctitle, 'status' => $cstatus);
		$where = "where id=" . $id . "";
		$h = new Eventmania();
		$check = $h->eventupdateData($field, $table, $where);

		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "city Update Successfully!!", "message" => "city section!", "action" => "list_city.php");
		}
	} else if ($_POST['type'] == 'add_venue_category') {
		$ctitle = $event->real_escape_string($_POST['title']);
		$cstatus = $_POST['status'];
		$seoEsc = cg_extract_seo_post($event)['escaped'];

		$table = "tbl_venue_category";
		$field_values = array_merge(array("name", "status"), array_keys($seoEsc));
		$data_values = array_merge(array("$ctitle", "$cstatus"), array_values($seoEsc));

		$h = new Eventmania();
		$check = $h->eventinsertdata($field_values, $data_values, $table);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Venue Category Add Successfully!!", "message" => "city section!", "action" => "list_venue_category.php");
		}
	} else if ($_POST['type'] == 'edit_venue_category') {
		$id = (int)$_POST['id'];
		$ctitle = $event->real_escape_string($_POST['title']);
		$cstatus = $_POST['status'];
		$seoEsc = cg_extract_seo_post($event)['escaped'];

		$table = "tbl_venue_category";
		$field = array_merge(array('name' => $ctitle, 'status' => $cstatus), $seoEsc);
		$where = "where id=" . $id . "";
		$h = new Eventmania();
		$check = $h->eventupdateData($field, $table, $where);

		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Venue Category Update Successfully!!", "message" => "city section!", "action" => "list_venue_category.php");
		}
	} else if ($_POST['type'] == 'add_Package') {


		$ctitle = $event->real_escape_string($_POST['title']);
		$price = $event->real_escape_string($_POST['price']);

		$cstatus = $_POST['status'];

		$table = "tbl_package";
		$field_values = array("title", "price", "status");
		$data_values = array("$ctitle", "$price", "$cstatus");

		$h = new Eventmania();
		$check = $h->eventinsertdata($field_values, $data_values, $table);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "package Add Successfully!!", "message" => "package section!", "action" => "list_package.php");
		}
	} else if ($_POST['type'] == 'edit_Package') {
		$id = $_POST['id'];

		$ctitle = $event->real_escape_string($_POST['title']);
		$price = $event->real_escape_string($_POST['price']);
		$cstatus = $_POST['status'];

		$table = "tbl_package";
		$field = array('title' => $ctitle, 'price' => $price, 'status' => $cstatus);
		$where = "where id=" . $id . "";
		$h = new Eventmania();
		$check = $h->eventupdateData($field, $table, $where);

		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "package Update Successfully!!", "message" => "package section!", "action" => "list_package.php");
		}
	} else if ($_POST['type'] == 'add_Package_item') {


		$ctitle = $event->real_escape_string($_POST['title']);
		$pck_id = $event->real_escape_string($_POST['package_id']);
		$cstatus = $_POST['status'];

		$table = "tbl_package_items";
		$field_values = array("name", "package_id", "status");
		$data_values = array("$ctitle", "$pck_id", "$cstatus");

		$h = new Eventmania();
		$check = $h->eventinsertdata($field_values, $data_values, $table);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "item Add Successfully!!", "message" => "item section!", "action" => "list_package_item.php");
		}
	} else if ($_POST['type'] == 'edit_Package_item') {
		$id = $_POST['id'];

		$ctitle = $event->real_escape_string($_POST['title']);
		$pck_id = $event->real_escape_string($_POST['package_id']);
		$cstatus = $_POST['status'];

		$table = "tbl_package_items";
		$field = array('name' => $ctitle, 'package_id' => $pck_id, 'status' => $cstatus);
		$where = "where id=" . $id . "";
		$h = new Eventmania();
		$check = $h->eventupdateData($field, $table, $where);

		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "item Update Successfully!!", "message" => "item section!", "action" => "list_package_item.php");
		}
	} else if ($_POST['type'] == 'add_venue') {
		try {
		ensureUtf8mb4Schema($event);
		cg_ensure_venue_menu_column($event);
		cg_ensure_venue_location_columns($event);
		$ctitle = $event->real_escape_string($_POST['title'] ?? '');
		$vdesc = $event->real_escape_string($_POST['vdesc'] ?? '');
		$v_place_name_raw = trim((string)($_POST['pname'] ?? ''));
		if ($v_place_name_raw === '') {
			$v_place_name_raw = trim((string)($_POST['title'] ?? ''));
		}
		$v_place_name = $event->real_escape_string($v_place_name_raw);
		$v_address = $event->real_escape_string(trim((string)($_POST['loc_address'] ?? '')));
		$v_latitude = $event->real_escape_string(trim((string)($_POST['latitude'] ?? '')));
		$v_longtitude = $event->real_escape_string(trim((string)($_POST['longtitude'] ?? '')));

		//$loc_open_close = $event->real_escape_string($_POST['loc_open_close']);
		$loc_open_close = "";

		$loc_cus_headline = $event->real_escape_string($_POST['loc_cus_headline'] ?? '');
		$cid = $event->real_escape_string($_POST['cityid'] ?? '');
		$status = $event->real_escape_string($_POST['status'] ?? 'A');
		$featuredorder = (isset($_POST['featuredorder']) && $_POST['featuredorder'] !== '') ? $event->real_escape_string($_POST['featuredorder']) : '0';
		// $sdate = $event->real_escape_string($_POST['sdate']);
		// $edate = $event->real_escape_string($_POST['edate']);
		// $stime = $event->real_escape_string($_POST['stime']);
		// $etime = $event->real_escape_string($_POST['etime']);
		$sdate = "";
		$edate = "";
		$stime = "00:00:00";
		$etime = "00:00:00";

		// Handling multiple selections
		$categories = isset($_POST['cid']) ? implode(',', (array)$_POST['cid']) : '';
		$cuisines = isset($_POST['cusid']) ? implode(',', (array)$_POST['cusid']) : '';
		$facilities = isset($_POST['facid']) ? implode(',', (array)$_POST['facid']) : '';
		$known_for = isset($_POST['knowforid']) ? implode(',', (array)$_POST['knowforid']) : '';
		$packages = isset($_POST['pkgitemid']) ? implode(',', (array)$_POST['pkgitemid']) : '';
		$days = isset($_POST['daysid']) ? implode(',', (array)$_POST['daysid']) : '';
		$similar_venues = isset($_POST['similar_venue']) ? implode(',', (array)$_POST['similar_venue']) : '';

		$loc_days_json = '[]';
		if (isset($_POST['days']) && is_array($_POST['days'])) {
			$days_data = [];

			foreach ($_POST['days'] as $day => $times) {
				if (isset($times['open'])) { // If day is checked
					$days_data[$day] = [
						'start' => $times['start'] ?? '00:00',
						'end' => $times['end'] ?? '12:00'
					];
				}
			}

			// Convert to JSON and include in your insert query
			$loc_days_json = $event->real_escape_string(json_encode($days_data));
			// Add this to your INSERT query for tbl_veneu
		}

		// Handling single or multiple venue images (1st -> loc_image, extras -> tbl_venue_gallery)
		$venueUploadedPaths = [];
		if (!empty($_FILES['v_img'])) {
			$vImgFiles = cg_normalize_files_array($_FILES['v_img']);
			foreach ($vImgFiles as $vf) {
				$chk = cg_validate_album_image($vf);
				if (!$chk['valid']) {
					foreach ($venueUploadedPaths as $p) {
						cg_delete_album_image_file($p);
					}
					$returnArr = array(
						"ResponseCode" => "400",
						"Result" => "false",
						"title" => "Invalid Venue Image",
						"message" => $chk['message'] ?? "Invalid venue image uploaded."
					);
					echo json_encode($returnArr);
					exit;
				}
				$up = cg_handle_album_image_upload($vf, 'images/venue/', 'venue');
				if (!$up['ok']) {
					foreach ($venueUploadedPaths as $p) {
						cg_delete_album_image_file($p);
					}
					$returnArr = array(
						"ResponseCode" => "400",
						"Result" => "false",
						"title" => "Upload Error",
						"message" => $up['message'] ?? "Could not upload venue image."
					);
					echo json_encode($returnArr);
					exit;
				}
				$venueUploadedPaths[] = $up['path'];
			}
		}
		$image = !empty($venueUploadedPaths[0]) ? $event->real_escape_string($venueUploadedPaths[0]) : "";

		// Handling secure menu upload (PDF, JPG, JPEG, PNG <= 10 MB)
		$menuFilePath = "";
		if (!empty($_FILES['venue_menu_file']['name'])) {
			$menuUpload = cg_handle_venue_menu_upload($_FILES['venue_menu_file']);
			if (!$menuUpload['ok']) {
				$returnArr = array(
					"ResponseCode" => "400",
					"Result" => "false",
					"title" => "Invalid Menu File",
					"message" => $menuUpload['message'] ?? "Invalid menu file uploaded."
				);
				echo json_encode($returnArr);
				exit;
			}
			$menuFilePath = $event->real_escape_string($menuUpload['path']);
		}

		$table = "tbl_veneu";
		$vSlugSeed = trim((string)($_POST['seo_slug'] ?? '')) !== '' ? trim((string)$_POST['seo_slug']) : stripslashes((string)$ctitle);
		$venueSlug = cg_unique_slug($event, 'tbl_veneu', 'loc_id', $vSlugSeed, 0);
		$venuePriority = (isset($_POST['priority']) && (int)$_POST['priority'] > 0)
			? (int)$_POST['priority']
			: ((int)$event->query("SELECT COALESCE(MAX(priority), 0) + 1 FROM tbl_veneu")->fetch_row()[0]);
		$seoEsc = cg_extract_seo_post($event)['escaped'];
		$field_values = array_merge(array(
			"loc_title",
			"place_name",
			"loc_address",
			"latitude",
			"longtitude",
			"slug",
			"priority",
			"loc_description",
			"loc_open_close",
			"loc_customer_headlines",
			"loc_city_id",
			"loc_category_id",
			"loc_cuisines_id",
			"loc_facilities_id",
			"loc_known_for",
			"loc_package_id",
			"loc_days",
			"loc_similer_venue",
			"loc_from_date",
			"loc_to_date",
			"loc_start_time",
			"loc_end_time",
			"loc_status",
			"is_featured",
			"loc_image",
			"menu_file",
			"loc_days_json"
		), array_keys($seoEsc));
		$data_values = array_merge(array(
			"$ctitle",
			"$v_place_name",
			"$v_address",
			"$v_latitude",
			"$v_longtitude",
			"$venueSlug",
			"$venuePriority",
			"$vdesc",
			"$loc_open_close",
			"$loc_cus_headline",
			"$cid",
			"$categories",
			"$cuisines",
			"$facilities",
			"$known_for",
			"$packages",
			"$days",
			"$similar_venues",
			"$sdate",
			"$edate",
			"$stime",
			"$etime",
			"$status",
			"$featuredorder",
			"$image",
			"$menuFilePath",
			"$loc_days_json"
		), array_values($seoEsc));

		$h = new Eventmania();
		$newVenueId = (int)$h->eventinsertdata_id($field_values, $data_values, $table);

		if ($newVenueId > 0) {
			// Save additional uploaded venue images (2nd..Nth) into tbl_venue_gallery
			for ($vi = 1; $vi < count($venueUploadedPaths); $vi++) {
				$vGalPath = $venueUploadedPaths[$vi];
				$stVg = $event->prepare("INSERT INTO tbl_venue_gallery (img, status, vid) VALUES (?, 1, ?)");
				if ($stVg) {
					$stVg->bind_param('si', $vGalPath, $newVenueId);
					$stVg->execute();
					$stVg->close();
				}
			}
			$venMenuUp = cg_process_categorized_album_uploads($event, 'venue_menu', $newVenueId, 'menu_album', $_POST, $_FILES);
			if (!$venMenuUp['ok']) {
				$returnArr = array("ResponseCode" => "400", "Result" => "false", "title" => "Invalid Menu Photo", "message" => $venMenuUp['message'] ?? "Invalid menu photo.");
				echo json_encode($returnArr);
				exit;
			}
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Venue Added Successfully!", "message" => "Venue section!", "action" => "list_venue.php");
		} else {
			if ($menuFilePath !== '') {
				cg_delete_venue_menu_file($menuFilePath);
			}
			$returnArr = array("ResponseCode" => "500", "Result" => "false", "title" => "Error!", "message" => "Failed to add venue.", "action" => "list_venue.php");
		}
		} catch (Exception $e) {
			$returnArr = array("ResponseCode" => "500", "Result" => "false", "title" => "Error!", "message" => $e->getMessage(), "action" => "list_venue.php");
		}
	} else if ($_POST['type'] == 'edit_venue') {
		try {
		ensureUtf8mb4Schema($event);
		cg_ensure_venue_menu_column($event);
		cg_ensure_venue_location_columns($event);
		$id = (int)($_POST['venue_id'] ?? 0);

		$ctitle = $event->real_escape_string($_POST['title'] ?? '');
		$vdesc = $event->real_escape_string($_POST['vdesc'] ?? '');
		$v_place_name_raw = trim((string)($_POST['pname'] ?? ''));
		if ($v_place_name_raw === '') {
			$v_place_name_raw = trim((string)($_POST['title'] ?? ''));
		}
		$v_place_name = $event->real_escape_string($v_place_name_raw);
		$v_address = $event->real_escape_string(trim((string)($_POST['loc_address'] ?? '')));
		$v_latitude = $event->real_escape_string(trim((string)($_POST['latitude'] ?? '')));
		$v_longtitude = $event->real_escape_string(trim((string)($_POST['longtitude'] ?? '')));

		//$loc_open_close = $event->real_escape_string($_POST['loc_open_close']);
		$loc_open_close = "";

		$loc_cus_headline = $event->real_escape_string($_POST['loc_cus_headline'] ?? '');
		$cid = $event->real_escape_string($_POST['cityid'] ?? '');
		$status = $event->real_escape_string($_POST['status'] ?? 'A');
		$featuredorder = (isset($_POST['featuredorder']) && $_POST['featuredorder'] !== '') ? $event->real_escape_string($_POST['featuredorder']) : '0';
		// $sdate = $event->real_escape_string($_POST['sdate']);
		// $edate = $event->real_escape_string($_POST['edate']);
		// $stime = $event->real_escape_string($_POST['stime']);
		// $etime = $event->real_escape_string($_POST['etime']);
		$sdate = "";
		$edate = "";
		$stime = "00:00:00";
		$etime = "00:00:00";

		// Handling multiple selections
		$categories = isset($_POST['cid']) ? implode(',', (array)$_POST['cid']) : '';
		$cuisines = isset($_POST['cusid']) ? implode(',', (array)$_POST['cusid']) : '';
		$facilities = isset($_POST['facid']) ? implode(',', (array)$_POST['facid']) : '';
		$known_for = isset($_POST['knowforid']) ? implode(',', (array)$_POST['knowforid']) : '';
		$packages = isset($_POST['pkgitemid']) ? implode(',', (array)$_POST['pkgitemid']) : '';
		$days = isset($_POST['daysid']) ? implode(',', (array)$_POST['daysid']) : '';
		$similar_venues = isset($_POST['similar_venue']) ? implode(',', (array)$_POST['similar_venue']) : '';

		$loc_days_json = '[]';
		if (isset($_POST['days']) && is_array($_POST['days'])) {
			$days_data = [];

			foreach ($_POST['days'] as $day => $times) {
				if (isset($times['open'])) { // If day is checked
					$days_data[$day] = [
						'start' => $times['start'] ?? '00:00',
						'end' => $times['end'] ?? '12:00'
					];
				}
			}

			// Convert to JSON and include in your update query
			$loc_days_json = $event->real_escape_string(json_encode($days_data));
			// Add this to your UPDATE query for tbl_veneu
		}
		// Handling single or multiple venue images on Edit
		$venueEditUploadedPaths = [];
		if (!empty($_FILES['v_img'])) {
			$vImgFiles = cg_normalize_files_array($_FILES['v_img']);
			foreach ($vImgFiles as $vf) {
				$chk = cg_validate_album_image($vf);
				if (!$chk['valid']) {
					foreach ($venueEditUploadedPaths as $p) {
						cg_delete_album_image_file($p);
					}
					$returnArr = array(
						"ResponseCode" => "400",
						"Result" => "false",
						"title" => "Invalid Venue Image",
						"message" => $chk['message'] ?? "Invalid venue image uploaded."
					);
					echo json_encode($returnArr);
					exit;
				}
				$up = cg_handle_album_image_upload($vf, 'images/venue/', 'venue');
				if (!$up['ok']) {
					foreach ($venueEditUploadedPaths as $p) {
						cg_delete_album_image_file($p);
					}
					$returnArr = array(
						"ResponseCode" => "400",
						"Result" => "false",
						"title" => "Upload Error",
						"message" => $up['message'] ?? "Could not upload venue image."
					);
					echo json_encode($returnArr);
					exit;
				}
				$venueEditUploadedPaths[] = $up['path'];
			}
		}

		// Handle secure venue menu & existing main image lookup
		$existingVenueRow = $event->query("SELECT loc_image, menu_file FROM tbl_veneu WHERE loc_id=$id LIMIT 1")->fetch_assoc();
		$existingMainVenueImg = trim((string)($existingVenueRow['loc_image'] ?? ''));
		$image = "";
		$extraGalleryStartIdx = 0;
		if (!empty($venueEditUploadedPaths)) {
			if ($existingMainVenueImg === '') {
				// No existing main image: use 1st uploaded image as main, extras to gallery
				$image = $event->real_escape_string($venueEditUploadedPaths[0]);
				$extraGalleryStartIdx = 1;
			} else {
				// Preserve existing main image and add all newly uploaded images to tbl_venue_gallery
				$extraGalleryStartIdx = 0;
			}
		}

		$table = "tbl_veneu";
		$vSlugSeed = trim((string)($_POST['seo_slug'] ?? '')) !== '' ? trim((string)$_POST['seo_slug']) : stripslashes((string)$ctitle);
		$venueSlug = cg_unique_slug($event, 'tbl_veneu', 'loc_id', $vSlugSeed, (int)$id);
		$fields = array_merge(array(
			"loc_title" => $ctitle,
			"place_name" => $v_place_name,
			"loc_address" => $v_address,
			"latitude" => $v_latitude,
			"longtitude" => $v_longtitude,
			"slug" => $venueSlug,
			"loc_description" => $vdesc,
			"loc_open_close" => $loc_open_close,
			"loc_customer_headlines" => $loc_cus_headline,
			"loc_city_id" => $cid,
			"loc_category_id" => $categories,
			"loc_cuisines_id" => $cuisines,
			"loc_facilities_id" => $facilities,
			"loc_known_for" => $known_for,
			"loc_package_id" => $packages,
			"loc_days" => $days,
			"loc_similer_venue" => $similar_venues,
			"loc_from_date" => $sdate,
			"loc_to_date" => $edate,
			"loc_start_time" => $stime,
			"loc_end_time" => $etime,
			"loc_status" => $status,
			"is_featured" => $featuredorder,
			"loc_days_json" => $loc_days_json
		), cg_extract_seo_post($event)['escaped']);

		// Update priority if provided
		if (isset($_POST['priority']) && (int)$_POST['priority'] > 0) {
			$fields["priority"] = (int)$_POST['priority'];
		}

		// Update the image only if a new image is uploaded
		if (!empty($image)) {
			$fields["loc_image"] = $image;
		}

		// Handle secure venue menu upload / replace / delete
		$oldMenuFile = (string)($existingVenueRow['menu_file'] ?? '');
		$newMenuFile = '';
		$shouldDeleteOldMenu = false;

		if (!empty($_FILES['venue_menu_file']['name'])) {
			$menuUpload = cg_handle_venue_menu_upload($_FILES['venue_menu_file']);
			if (!$menuUpload['ok']) {
				$returnArr = array(
					"ResponseCode" => "400",
					"Result" => "false",
					"title" => "Invalid Menu File",
					"message" => $menuUpload['message'] ?? "Invalid menu file uploaded."
				);
				echo json_encode($returnArr);
				exit;
			}
			$newMenuFile = $menuUpload['path'];
			$fields["menu_file"] = $event->real_escape_string($newMenuFile);
			$shouldDeleteOldMenu = ($oldMenuFile !== '' && $oldMenuFile !== $newMenuFile);
		} else if (!empty($_POST['remove_menu_file']) && (string)$_POST['remove_menu_file'] === '1') {
			$fields["menu_file"] = '';
			$shouldDeleteOldMenu = ($oldMenuFile !== '');
		}

		$where = "WHERE loc_id=" . $id;
		$h = new Eventmania();
		$check = $h->eventupdateData($fields, $table, $where);

		if ($check == 1) {
			// Save newly uploaded venue images into tbl_venue_gallery
			for ($vi = $extraGalleryStartIdx; $vi < count($venueEditUploadedPaths); $vi++) {
				$vGalPath = $venueEditUploadedPaths[$vi];
				$stVg = $event->prepare("INSERT INTO tbl_venue_gallery (img, status, vid) VALUES (?, 1, ?)");
				if ($stVg) {
					$stVg->bind_param('si', $vGalPath, $id);
					$stVg->execute();
					$stVg->close();
				}
			}
			if ($shouldDeleteOldMenu) {
				cg_delete_venue_menu_file($oldMenuFile);
			}
			$venMenuUp = cg_process_categorized_album_uploads($event, 'venue_menu', $id, 'menu_album', $_POST, $_FILES);
			if (!$venMenuUp['ok']) {
				$returnArr = array("ResponseCode" => "400", "Result" => "false", "title" => "Invalid Menu Photo", "message" => $venMenuUp['message'] ?? "Invalid menu photo.");
				echo json_encode($returnArr);
				exit;
			}
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Venue Updated Successfully!", "message" => "Venue section!", "action" => "list_venue.php");
		} else {
			if ($newMenuFile !== '') {
				cg_delete_venue_menu_file($newMenuFile);
			}
			$returnArr = array("ResponseCode" => "500", "Result" => "false", "title" => "Error!", "message" => "Failed to update venue.", "action" => "list_venue.php");
		}
		} catch (Exception $e) {
			$returnArr = array("ResponseCode" => "500", "Result" => "false", "title" => "Error!", "message" => $e->getMessage(), "action" => "list_venue.php");
		}
	} else if ($_POST['type'] == 'add_menu_cat') {
		$okey = $_POST['status'];
		$title = $event->real_escape_string($_POST['title']);


		$table = "menu_category";
		$field_values = array("title", "status");
		$data_values = array("$title", "$okey");

		$h = new Eventmania();
		$check = $h->eventinsertdata($field_values, $data_values, $table);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Menu Category Add Successfully!!", "message" => "Menu Category section!", "action" => "list_menu_cat.php");
		}
	} else if ($_POST['type'] == 'edit_menu_cat') {
		$okey = $_POST['status'];
		$title = $event->real_escape_string($_POST['title']);
		$id = $_POST['id'];
		$table = "menu_category";
		$field = array('status' => $okey, 'title' => $title);
		$where = "where id=" . $id . "";
		$h = new Eventmania();
		$check = $h->eventupdateData($field, $table, $where);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Menu Category Update Successfully!!", "message" => "Menu Category section!", "action" => "list_menu_cat.php");
		}
	} else if ($_POST['type'] == 'add_menu') {
		$okey = (int)($_POST['status'] ?? 1);
		$eid = (int)($_POST['eid'] ?? 0);
		$mid = (int)($_POST['menu_cat_id'] ?? 0);
		$filesList = cg_normalize_files_array($_FILES['menu_img'] ?? []);
		if (empty($filesList)) {
			$returnArr = array("ResponseCode" => "400", "Result" => "false", "title" => "No Photos Selected", "message" => "Please select at least one menu photo.");
		} else {
			$uploadedCount = 0;
			$errMsg = '';
			foreach ($filesList as $f) {
				$up = cg_handle_album_image_upload($f, 'images/menu/', 'menu');
				if (!$up['ok']) {
					$errMsg = $up['message'] ?? 'Invalid menu image.';
					break;
				}
				$stmt = $event->prepare("INSERT INTO tbl_menu (img, status, eid, menu_cat_id) VALUES (?, ?, ?, ?)");
				if ($stmt) {
					$stmt->bind_param('siii', $up['path'], $okey, $eid, $mid);
					$stmt->execute();
					$stmt->close();
					$uploadedCount++;
				}
			}
			if ($errMsg !== '' && $uploadedCount === 0) {
				$returnArr = array("ResponseCode" => "400", "Result" => "false", "title" => "Upload Failed", "message" => $errMsg);
			} else {
				$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => $uploadedCount . " Menu Photo(s) Added!", "message" => "Menu section!", "action" => "list_menu.php");
			}
		}
	} else if ($_POST['type'] == 'edit_menu') {
		$okey = $_POST['status'];
		$eid = $_POST['eid'];
		$mid = $_POST['menu_cat_id'];
		$id = $_POST['id'];
		$target_dir = dirname(dirname(__FILE__)) . "/images/menu/";
		$url = "images/menu/";
		$temp = explode(".", $_FILES["menu_img"]["name"]);
		$newfilename = round(microtime(true)) . '.' . end($temp);
		$target_file = $target_dir . basename($newfilename);
		$url = $url . basename($newfilename);
		if ($_FILES["menu_img"]["name"] != '') {

			move_uploaded_file($_FILES["menu_img"]["tmp_name"], $target_file);
			$table = "tbl_menu";
			$field = array('status' => $okey, 'img' => $url, 'eid' => $eid, 'menu_cat_id' => $mid);
			$where = "where id=" . $id . "";
			$h = new Eventmania();
			$check = $h->eventupdateData($field, $table, $where);

			if ($check == 1) {
				$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Menu Update Successfully!!", "message" => "menu section!", "action" => "list_menu.php");
			}
		} else {
			$table = "tbl_menu";
			$field = array('status' => $okey, 'eid' => $eid, 'menu_cat_id' => $mid);
			$where = "where id=" . $id . "";
			$h = new Eventmania();
			$check = $h->eventupdateData($field, $table, $where);
			if ($check == 1) {
				$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Menu Update Successfully!!", "message" => "Menu section!", "action" => "list_menu.php");
			}
		}
	} else if ($_POST['type'] == 'add_venue_gallery') {
		$okey = $_POST['status'];
		$vid = $_POST['vid'];
		$target_dir = dirname(dirname(__FILE__)) . "/images/gallery/";
		$url = "images/gallery/";
		$temp = explode(".", $_FILES["venue_img"]["name"]);
		$newfilename = round(microtime(true)) . '.' . end($temp);
		$target_file = $target_dir . basename($newfilename);
		$url = $url . basename($newfilename);

		move_uploaded_file($_FILES["venue_img"]["tmp_name"], $target_file);
		$table = "tbl_venue_gallery";
		$field_values = array("img", "status", "vid");
		$data_values = array("$url", "$okey", "$vid");

		$h = new Eventmania();
		$check = $h->eventinsertdata($field_values, $data_values, $table);
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Gallery Add Successfully!!", "message" => "Gallery section!", "action" => "list_venue_gallery.php");
		}
	} else if ($_POST['type'] == 'edit_venue_gallery') {
		$okey = $_POST['status'];
		$vid = $_POST['vid'];
		$id = $_POST['id'];
		$target_dir = dirname(dirname(__FILE__)) . "/images/gallery/";
		$url = "images/gallery/";
		$temp = explode(".", $_FILES["venue_img"]["name"]);
		$newfilename = round(microtime(true)) . '.' . end($temp);
		$target_file = $target_dir . basename($newfilename);
		$url = $url . basename($newfilename);
		if ($_FILES["venue_img"]["name"] != '') {

			move_uploaded_file($_FILES["venue_img"]["tmp_name"], $target_file);
			$table = "tbl_venue_gallery";
			$field = array('status' => $okey, 'img' => $url, 'vid' => $vid);
			$where = "where id=" . $id . "";
			$h = new Eventmania();
			$check = $h->eventupdateData($field, $table, $where);

			if ($check == 1) {
				$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Gallery Update Successfully!!", "message" => "Gallery section!", "action" => "list_venue_gallery.php");
			}
		} else {
			$table = "tbl_venue_gallery";
			$field = array('status' => $okey, 'vid' => $vid);
			$where = "where id=" . $id . "";
			$h = new Eventmania();
			$check = $h->eventupdateData($field, $table, $where);
			if ($check == 1) {
				$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Gallery Update Successfully!!", "message" => "Gallery section!", "action" => "list_venue_gallery.php");
			}
		}
	} else if ($_POST['type'] == 'add_venue_menu') {
		$okey = (int)($_POST['status'] ?? 1);
		$vid = (int)($_POST['vid'] ?? 0);
		$mid = (int)($_POST['menu_cat_id'] ?? 0);
		$filesList = cg_normalize_files_array($_FILES['menu_img'] ?? []);
		if (empty($filesList)) {
			$returnArr = array("ResponseCode" => "400", "Result" => "false", "title" => "No Photos Selected", "message" => "Please select at least one menu photo.");
		} else {
			$uploadedCount = 0;
			$errMsg = '';
			foreach ($filesList as $f) {
				$up = cg_handle_album_image_upload($f, 'images/menu/', 'menu');
				if (!$up['ok']) {
					$errMsg = $up['message'] ?? 'Invalid menu image.';
					break;
				}
				$stmt = $event->prepare("INSERT INTO tbl_venue_menu (img, status, vid, menu_cat_id) VALUES (?, ?, ?, ?)");
				if ($stmt) {
					$stmt->bind_param('siii', $up['path'], $okey, $vid, $mid);
					$stmt->execute();
					$stmt->close();
					$uploadedCount++;
				}
			}
			if ($errMsg !== '' && $uploadedCount === 0) {
				$returnArr = array("ResponseCode" => "400", "Result" => "false", "title" => "Upload Failed", "message" => $errMsg);
			} else {
				$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => $uploadedCount . " Venue Menu Photo(s) Added!", "message" => "Menu section!", "action" => "list_venue_menu.php");
			}
		}
	} else if ($_POST['type'] == 'edit_venue_menu') {
		$okey = $_POST['status'];
		$vid = $_POST['vid'];
		$mid = $_POST['menu_cat_id'];
		$id = $_POST['id'];
		$target_dir = dirname(dirname(__FILE__)) . "/images/menu/";
		$url = "images/menu/";
		$temp = explode(".", $_FILES["menu_img"]["name"]);
		$newfilename = round(microtime(true)) . '.' . end($temp);
		$target_file = $target_dir . basename($newfilename);
		$url = $url . basename($newfilename);
		if ($_FILES["menu_img"]["name"] != '') {

			move_uploaded_file($_FILES["menu_img"]["tmp_name"], $target_file);
			$table = "tbl_venue_menu";
			$field = array('status' => $okey, 'img' => $url, 'vid' => $vid, 'menu_cat_id' => $mid);
			$where = "where id=" . $id . "";
			$h = new Eventmania();
			$check = $h->eventupdateData($field, $table, $where);

			if ($check == 1) {
				$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Menu Update Successfully!!", "message" => "menu section!", "action" => "list_venue_menu.php");
			}
		} else {
			$table = "tbl_venue_menu";
			$field = array('status' => $okey, 'vid' => $vid, 'menu_cat_id' => $mid);
			$where = "where id=" . $id . "";
			$h = new Eventmania();
			$check = $h->eventupdateData($field, $table, $where);
			if ($check == 1) {
				$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Menu Update Successfully!!", "message" => "Menu section!", "action" => "list_venue_menu.php");
			}
		}
	} else if ($_POST['type'] == 'category_delete') {
		$id = (int)$_POST['id'];
		$h = new Eventmania();
		$check = $h->eventDeleteData("where id=" . $id, "tbl_cat");
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Category Deleted Successfully!!", "message" => "Category section!", "action" => "list_category.php");
		}
	} else if ($_POST['type'] == 'menu_cat_delete') {
		$id = (int)$_POST['id'];
		$h = new Eventmania();
		$check = $h->eventDeleteData("where id=" . $id, "menu_category");
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Menu Category Deleted Successfully!!", "message" => "Menu Category section!", "action" => "list_menu_cat.php");
		}
	} else if ($_POST['type'] == 'menu_delete') {
		$id = (int)$_POST['id'];
		$h = new Eventmania();
		$check = $h->eventDeleteData("where id=" . $id, "tbl_menu");
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Event Menu Deleted Successfully!!", "message" => "Event Menu section!", "action" => "list_menu.php");
		}
	} else if ($_POST['type'] == 'venue_gallery_delete') {
		$id = (int)$_POST['id'];
		$h = new Eventmania();
		$check = $h->eventDeleteData("where id=" . $id, "tbl_venue_gallery");
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Venue Gallery Deleted Successfully!!", "message" => "Venue Gallery section!", "action" => "list_venue_gallery.php");
		}
	} else if ($_POST['type'] == 'venue_menu_delete') {
		$id = (int)$_POST['id'];
		$h = new Eventmania();
		$check = $h->eventDeleteData("where id=" . $id, "tbl_venue_menu");
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Venue Menu Deleted Successfully!!", "message" => "Venue Menu section!", "action" => "list_venue_menu.php");
		}
	} else if ($_POST['type'] == 'package_delete') {
		$id = (int)$_POST['id'];
		$h = new Eventmania();
		$check = $h->eventDeleteData("where id=" . $id, "tbl_package");
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Package Deleted Successfully!!", "message" => "Package section!", "action" => "list_package.php");
		}
	} else if ($_POST['type'] == 'package_item_delete') {
		$id = (int)$_POST['id'];
		$h = new Eventmania();
		$check = $h->eventDeleteData("where id=" . $id, "tbl_package_items");
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Package Item Deleted Successfully!!", "message" => "Package Item section!", "action" => "list_package_item.php");
		}
	} else if ($_POST['type'] == 'cuisines_delete') {
		$id = (int)$_POST['id'];
		$h = new Eventmania();
		$check = $h->eventDeleteData("where id=" . $id, "tbl_cuisines");
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Cuisine Deleted Successfully!!", "message" => "Cuisine section!", "action" => "list_cuisines.php");
		}
	} else if ($_POST['type'] == 'facilities_delete') {
		$id = (int)$_POST['id'];
		$h = new Eventmania();
		$check = $h->eventDeleteData("where id=" . $id, "tbl_facilities");
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Facility Deleted Successfully!!", "message" => "Facility section!", "action" => "list_facilities.php");
		}
	} else if ($_POST['type'] == 'knowfor_delete') {
		$id = (int)$_POST['id'];
		$h = new Eventmania();
		$check = $h->eventDeleteData("where id=" . $id, "tbl_known_for");
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Know For Deleted Successfully!!", "message" => "Know For section!", "action" => "list_knowfor.php");
		}
	} else if ($_POST['type'] == 'city_delete') {
		$id = (int)$_POST['id'];
		$h = new Eventmania();
		$check = $h->eventDeleteData("where id=" . $id, "tbl_city");
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "City Deleted Successfully!!", "message" => "City section!", "action" => "list_city.php");
		}
	} else if ($_POST['type'] == 'venue_category_delete') {
		$id = (int)$_POST['id'];
		$h = new Eventmania();
		$check = $h->eventDeleteData("where id=" . $id, "tbl_venue_category");
		if ($check == 1) {
			$returnArr = array("ResponseCode" => "200", "Result" => "true", "title" => "Venue Category Deleted Successfully!!", "message" => "Venue Category section!", "action" => "list_venue_category.php");
		}
	}
	} catch (Throwable $e) {
		$returnArr = array("ResponseCode" => "500", "Result" => "false", "title" => "Error!", "message" => $e->getMessage(), "action" => "dashboard.php");
	}
}
echo json_encode($returnArr);