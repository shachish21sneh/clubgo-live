<?php
if (!isset($_SESSION['eventname'])) {
	?>
	<script>
		window.location.href = "admin.php";
	</script>
<?php
    exit;
}
?>
<div class="deznav">
	<div class="deznav-scroll">
		<ul class="metismenu" id="menu">

			<li class="adm-nav-label">Overview</li>
			<li>
				<a href="dashboard.php" class="ai-icon" aria-expanded="false">
					<i class="fas fa-th-large"></i>
					<span class="nav-text">Dashboard</span>
				</a>
			</li>

			<li class="adm-nav-label">Events</li>
			<li>
				<a class="has-arrow ai-icon" href="javascript:void(0)" aria-expanded="false">
					<i class="fas fa-calendar-alt"></i>
					<span class="nav-text">Events</span>
				</a>
				<ul aria-expanded="false">
					<li><a href="add_events.php"><i class="fas fa-plus-circle"></i><span>Add Event</span></a></li>
					<li><a href="list_events.php"><i class="fas fa-list-ul"></i><span>Event List</span></a></li>
				</ul>
			</li>

			<li>
				<a class="has-arrow ai-icon" href="javascript:void(0)" aria-expanded="false">
					<i class="fas fa-ticket-alt"></i>
					<span class="nav-text">Ticket &amp; Price</span>
				</a>
				<ul aria-expanded="false">
					<li><a href="add_type.php"><i class="fas fa-plus-circle"></i><span>Add Type &amp; Price</span></a></li>
					<li><a href="list_type.php"><i class="fas fa-list-ul"></i><span>Ticket &amp; Price List</span></a></li>
				</ul>
			</li>

			<li>
				<a class="has-arrow ai-icon" href="javascript:void(0)" aria-expanded="false">
					<i class="fas fa-images"></i>
					<span class="nav-text">Cover Images</span>
				</a>
				<ul aria-expanded="false">
					<li><a href="add_cover.php"><i class="fas fa-plus-circle"></i><span>Add Cover Image</span></a></li>
					<li><a href="list_cover.php"><i class="fas fa-list-ul"></i><span>Cover Image List</span></a></li>
				</ul>
			</li>

			<li>
				<a class="has-arrow ai-icon" href="javascript:void(0)" aria-expanded="false">
					<i class="fas fa-photo-video"></i>
					<span class="nav-text">Event Gallery</span>
				</a>
				<ul aria-expanded="false">
					<li><a href="add_gallery.php"><i class="fas fa-plus-circle"></i><span>Add Gallery</span></a></li>
					<li><a href="list_gallery.php"><i class="fas fa-list-ul"></i><span>Gallery List</span></a></li>
				</ul>
			</li>

			<li>
				<a class="has-arrow ai-icon" href="javascript:void(0)" aria-expanded="false">
					<i class="fas fa-utensils"></i>
					<span class="nav-text">Event Menu</span>
				</a>
				<ul aria-expanded="false">
					<li><a href="add_menu.php"><i class="fas fa-plus-circle"></i><span>Add Menu</span></a></li>
					<li><a href="list_menu.php"><i class="fas fa-list-ul"></i><span>Menu List</span></a></li>
				</ul>
			</li>

			<li>
				<a class="has-arrow ai-icon" href="javascript:void(0)" aria-expanded="false">
					<i class="fas fa-award"></i>
					<span class="nav-text">Event Sponsors</span>
				</a>
				<ul aria-expanded="false">
					<li><a href="add_sponsore.php"><i class="fas fa-plus-circle"></i><span>Add Sponsor</span></a></li>
					<li><a href="list_sponsore.php"><i class="fas fa-list-ul"></i><span>Sponsor List</span></a></li>
				</ul>
			</li>

			<li class="adm-nav-label">Venues &amp; Packages</li>
			<li>
				<a class="has-arrow ai-icon" href="javascript:void(0)" aria-expanded="false">
					<i class="fas fa-glass-cheers"></i>
					<span class="nav-text">Venues</span>
				</a>
				<ul aria-expanded="false">
					<li><a href="add_venue.php"><i class="fas fa-plus-circle"></i><span>Add Venue</span></a></li>
					<li><a href="list_venue.php"><i class="fas fa-list-ul"></i><span>Venue List</span></a></li>
				</ul>
			</li>

			<li>
				<a class="has-arrow ai-icon" href="javascript:void(0)" aria-expanded="false">
					<i class="fas fa-images"></i>
					<span class="nav-text">Venue Gallery</span>
				</a>
				<ul aria-expanded="false">
					<li><a href="add_venue_gallery.php"><i class="fas fa-plus-circle"></i><span>Add Venue Gallery</span></a></li>
					<li><a href="list_venue_gallery.php"><i class="fas fa-list-ul"></i><span>Venue Gallery List</span></a></li>
				</ul>
			</li>

			<li>
				<a class="has-arrow ai-icon" href="javascript:void(0)" aria-expanded="false">
					<i class="fas fa-book-open"></i>
					<span class="nav-text">Venue Menu</span>
				</a>
				<ul aria-expanded="false">
					<li><a href="add_venue_menu.php"><i class="fas fa-plus-circle"></i><span>Add Venue Menu</span></a></li>
					<li><a href="list_venue_menu.php"><i class="fas fa-list-ul"></i><span>Venue Menu List</span></a></li>
				</ul>
			</li>

			<li>
				<a class="has-arrow ai-icon" href="javascript:void(0)" aria-expanded="false">
					<i class="fas fa-box-open"></i>
					<span class="nav-text">Packages</span>
				</a>
				<ul aria-expanded="false">
					<li>
						<a class="has-arrow" href="javascript:void(0)" aria-expanded="false"><i class="fas fa-boxes"></i><span>Package List</span></a>
						<ul aria-expanded="false">
							<li><a href="add_package.php"><i class="fas fa-plus-circle"></i><span>Add Package</span></a></li>
							<li><a href="list_package.php"><i class="fas fa-list-ul"></i><span>List Packages</span></a></li>
						</ul>
					</li>
					<li>
						<a class="has-arrow" href="javascript:void(0)" aria-expanded="false"><i class="fas fa-cubes"></i><span>Package Items</span></a>
						<ul aria-expanded="false">
							<li><a href="add_package_item.php"><i class="fas fa-plus-circle"></i><span>Add Item</span></a></li>
							<li><a href="list_package_item.php"><i class="fas fa-list-ul"></i><span>List Items</span></a></li>
						</ul>
					</li>
				</ul>
			</li>

			<li class="adm-nav-label">Catalog &amp; Master</li>
			<li>
				<a class="has-arrow ai-icon" href="javascript:void(0)" aria-expanded="false">
					<i class="fas fa-layer-group"></i>
					<span class="nav-text">Category</span>
				</a>
				<ul aria-expanded="false">
					<li><a href="add_category.php"><i class="fas fa-plus-circle"></i><span>Add Category</span></a></li>
					<li><a href="list_category.php"><i class="fas fa-list-ul"></i><span>Category List</span></a></li>
				</ul>
			</li>

			<li>
				<a class="has-arrow ai-icon" href="javascript:void(0)" aria-expanded="false">
					<i class="fas fa-concierge-bell"></i>
					<span class="nav-text">Menu Category</span>
				</a>
				<ul aria-expanded="false">
					<li><a href="add_menu_cat.php"><i class="fas fa-plus-circle"></i><span>Add Menu Category</span></a></li>
					<li><a href="list_menu_cat.php"><i class="fas fa-list-ul"></i><span>Menu Category List</span></a></li>
				</ul>
			</li>

			<li>
				<a class="has-arrow ai-icon" href="javascript:void(0)" aria-expanded="false">
					<i class="fas fa-sliders-h"></i>
					<span class="nav-text">Master Data</span>
				</a>
				<ul aria-expanded="false">
					<li>
						<a class="has-arrow" href="javascript:void(0)" aria-expanded="false"><i class="fas fa-utensils"></i><span>Venue Cuisines</span></a>
						<ul aria-expanded="false">
							<li><a href="add_cuisines.php"><i class="fas fa-plus-circle"></i><span>Add Cuisines</span></a></li>
							<li><a href="list_cuisines.php"><i class="fas fa-list-ul"></i><span>List Cuisines</span></a></li>
						</ul>
					</li>
					<li>
						<a class="has-arrow" href="javascript:void(0)" aria-expanded="false"><i class="fas fa-check-circle"></i><span>Venue Facilities</span></a>
						<ul aria-expanded="false">
							<li><a href="add_facilities.php"><i class="fas fa-plus-circle"></i><span>Add Facilities</span></a></li>
							<li><a href="list_facilities.php"><i class="fas fa-list-ul"></i><span>List Facilities</span></a></li>
						</ul>
					</li>
					<li>
						<a class="has-arrow" href="javascript:void(0)" aria-expanded="false"><i class="fas fa-star"></i><span>Venue Known For</span></a>
						<ul aria-expanded="false">
							<li><a href="add_knowfor.php"><i class="fas fa-plus-circle"></i><span>Add Known For</span></a></li>
							<li><a href="list_knowfor.php"><i class="fas fa-list-ul"></i><span>List Known For</span></a></li>
						</ul>
					</li>
					<li>
						<a class="has-arrow" href="javascript:void(0)" aria-expanded="false"><i class="fas fa-city"></i><span>Venue Cities</span></a>
						<ul aria-expanded="false">
							<li><a href="add_city.php"><i class="fas fa-plus-circle"></i><span>Add City</span></a></li>
							<li><a href="list_city.php"><i class="fas fa-list-ul"></i><span>List Cities</span></a></li>
						</ul>
					</li>
					<li>
						<a class="has-arrow" href="javascript:void(0)" aria-expanded="false"><i class="fas fa-tags"></i><span>Venue Category</span></a>
						<ul aria-expanded="false">
							<li><a href="add_venue_category.php"><i class="fas fa-plus-circle"></i><span>Add Venue Category</span></a></li>
							<li><a href="list_venue_category.php"><i class="fas fa-list-ul"></i><span>List Venue Category</span></a></li>
						</ul>
					</li>
				</ul>
			</li>

			<li>
				<a class="has-arrow ai-icon" href="javascript:void(0)" aria-expanded="false">
					<i class="fas fa-percent"></i>
					<span class="nav-text">Coupon Code</span>
				</a>
				<ul aria-expanded="false">
					<li><a href="add_ccode.php"><i class="fas fa-plus-circle"></i><span>Add Coupon Code</span></a></li>
					<li><a href="list_ccode.php"><i class="fas fa-list-ul"></i><span>Coupon Code List</span></a></li>
				</ul>
			</li>

			<li>
				<a class="has-arrow ai-icon" href="javascript:void(0)" aria-expanded="false">
					<i class="fas fa-globe"></i>
					<span class="nav-text">Country Code</span>
				</a>
				<ul aria-expanded="false">
					<li><a href="add_code.php"><i class="fas fa-plus-circle"></i><span>Add Country Code</span></a></li>
					<li><a href="list_code.php"><i class="fas fa-list-ul"></i><span>Country Code List</span></a></li>
				</ul>
			</li>

			<li class="adm-nav-label">Operations &amp; System</li>
			<li>
				<a href="bookingList.php" class="ai-icon" aria-expanded="false">
					<i class="fas fa-calendar-check"></i>
					<span class="nav-text">Booking List</span>
				</a>
			</li>

			<li>
				<a href="userlist.php" class="ai-icon" aria-expanded="false">
					<i class="fas fa-users"></i>
					<span class="nav-text">User List</span>
				</a>
			</li>

			<li>
				<a href="payment-list.php" class="ai-icon" aria-expanded="false">
					<i class="fas fa-credit-card"></i>
					<span class="nav-text">Payment List</span>
				</a>
			</li>

			<li>
				<a class="has-arrow ai-icon" href="javascript:void(0)" aria-expanded="false">
					<i class="fas fa-newspaper"></i>
					<span class="nav-text">Blog</span>
				</a>
				<ul aria-expanded="false">
					<li><a href="add_blog.php"><i class="fas fa-plus-circle"></i><span>Add Blog</span></a></li>
					<li><a href="list_blog.php"><i class="fas fa-list-ul"></i><span>Blog List</span></a></li>
				</ul>
			</li>

			<li>
				<a class="has-arrow ai-icon" href="javascript:void(0)" aria-expanded="false">
					<i class="fas fa-file-alt"></i>
					<span class="nav-text">Pages</span>
				</a>
				<ul aria-expanded="false">
					<li><a href="add_pages.php"><i class="fas fa-plus-circle"></i><span>Add Page</span></a></li>
					<li><a href="list_pages.php"><i class="fas fa-list-ul"></i><span>Page List</span></a></li>
				</ul>
			</li>

			<li>
				<a class="has-arrow ai-icon" href="javascript:void(0)" aria-expanded="false">
					<i class="fas fa-folder-open"></i>
					<span class="nav-text">FAQ Category</span>
				</a>
				<ul aria-expanded="false">
					<li><a href="add_fcat.php"><i class="fas fa-plus-circle"></i><span>Add FAQ Category</span></a></li>
					<li><a href="list_fcat.php"><i class="fas fa-list-ul"></i><span>FAQ Category List</span></a></li>
				</ul>
			</li>

			<li>
				<a class="has-arrow ai-icon" href="javascript:void(0)" aria-expanded="false">
					<i class="fas fa-question-circle"></i>
					<span class="nav-text">FAQ</span>
				</a>
				<ul aria-expanded="false">
					<li><a href="add_faq.php"><i class="fas fa-plus-circle"></i><span>Add FAQ</span></a></li>
					<li><a href="list_faq.php"><i class="fas fa-list-ul"></i><span>FAQ List</span></a></li>
				</ul>
			</li>

			<li>
				<a href="seo_settings.php" class="ai-icon" aria-expanded="false">
					<i class="fas fa-search"></i>
					<span class="nav-text">SEO Manager</span>
				</a>
			</li>

			<li>
				<a href="setting.php" class="ai-icon" aria-expanded="false">
					<i class="fas fa-cog"></i>
					<span class="nav-text">Settings</span>
				</a>
			</li>

		</ul>
	</div>
</div>
