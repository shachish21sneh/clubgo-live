<?php 
include 'include/top.php';
include 'include/sidebar.php';

// Single batched query for lightweight table counts + indexed ticket stats
$statsRow = $event->query("SELECT
    (SELECT COUNT(id) FROM tbl_cat) AS total_cat,
    (SELECT COUNT(id) FROM tbl_event) AS total_event,
    (SELECT COUNT(id) FROM tbl_page) AS total_page,
    (SELECT COUNT(id) FROM faq_cat) AS total_fcat,
    (SELECT COUNT(id) FROM tbl_faq) AS total_faq,
    (SELECT COUNT(id) FROM tbl_gallery) AS total_gallery,
    (SELECT COUNT(id) FROM tbl_coupon) AS total_coupon
")->fetch_assoc();

// Combined indexed query for Completed Tickets & Total Sales
$ticketStats = $event->query("SELECT COUNT(id) AS total_tickets, COALESCE(SUM(total_amt), 0) AS total_sales FROM tbl_ticket WHERE ticket_type='Completed'")->fetch_assoc();

// Cache 95k+ user count in session for 60 seconds to avoid repeated full index scans
if (!isset($_SESSION['_cg_user_cnt']) || !isset($_SESSION['_cg_user_cnt_ts']) || (time() - (int)$_SESSION['_cg_user_cnt_ts']) > 60) {
    $_SESSION['_cg_user_cnt'] = (int)$event->query("SELECT COUNT(id) FROM tbl_user")->fetch_row()[0];
    $_SESSION['_cg_user_cnt_ts'] = time();
}
$totalUsers = (int)$_SESSION['_cg_user_cnt'];
?>
        <div class="content-body">
            <!-- row -->
			<div class="container-fluid">
				<div class="form-head mb-4 d-flex flex-wrap align-items-center">
					<div class="me-auto">
						<h2 class="font-w600 mb-0">Dashboard</h2>
					</div>	
				</div>
				<div class="row">
					<div class="col-xl-12">
						<div class="row">
							<div class="col-xl-3 col-xxl-6 col-lg-6 col-sm-6">
						<div class="widget-stat card bg-warning">
							<div class="card-body  p-4">
								<div class="media">
									<span class="me-3">
										<i class="fa fa-list"></i>
									</span>
									<div class="media-body text-white text-end">
										<p class="mb-1">Total Category</p>
										<h3 class="text-white"><?php echo (int)($statsRow['total_cat'] ?? 0); ?></h3>
									</div>
								</div>
							</div>
						</div>
                    </div>
					<div class="col-xl-3 col-xxl-6 col-lg-6 col-sm-6">
						<div class="widget-stat card bg-info">
							<div class="card-body  p-4">
								<div class="media">
									<span class="me-3">
										<i class="flaticon-381-speaker"></i>
									</span>
									<div class="media-body text-white text-end">
										<p class="mb-1">Total Events</p>
										<h3 class="text-white"><?php echo (int)($statsRow['total_event'] ?? 0); ?></h3>
									</div>
								</div>
							</div>
						</div>
                    </div>
					<div class="col-xl-3 col-xxl-6 col-lg-6 col-sm-6">
						<div class="widget-stat card bg-primary">
							<div class="card-body  p-4">
								<div class="media">
									<span class="me-3">
										<i class="fa fa-list"></i>
									</span>
									<div class="media-body text-white text-end">
										<p class="mb-1">Total Pages</p>
										<h3 class="text-white"><?php echo (int)($statsRow['total_page'] ?? 0); ?></h3>
									</div>
								</div>
							</div>
						</div>
                    </div>
					<div class="col-xl-3 col-xxl-6 col-lg-6 col-sm-6">
						<div class="widget-stat card bg-danger">
							<div class="card-body  p-4">
								<div class="media">
									<span class="me-3">
										<i class="fa fa-list"></i>
									</span>
									<div class="media-body text-white text-end">
										<p class="mb-1">Total Faq Category</p>
										<h3 class="text-white"><?php echo (int)($statsRow['total_fcat'] ?? 0); ?></h3>
									</div>
								</div>
							</div>
						</div>
                    </div>
					<div class="col-xl-3 col-xxl-6 col-lg-6 col-sm-6">
						<div class="widget-stat card bg-info">
							<div class="card-body  p-4">
								<div class="media">
									<span class="me-3">
										<i class="fa fa-question-circle"></i>
									</span>
									<div class="media-body text-white text-end">
										<p class="mb-1">Total Faq </p>
										<h3 class="text-white"><?php echo (int)($statsRow['total_faq'] ?? 0); ?></h3>
									</div>
								</div>
							</div>
						</div>
                    </div>
					<div class="col-xl-3 col-xxl-6 col-lg-6 col-sm-6">
						<div class="widget-stat card bg-success">
							<div class="card-body  p-4">
								<div class="media">
									<span class="me-3">
										<i class="fa fa-users"></i>
									</span>
									<div class="media-body text-white text-end">
										<p class="mb-1">Total Users </p>
										<h3 class="text-white"><?php echo $totalUsers; ?></h3>
									</div>
								</div>
							</div>
						</div>
                    </div>
					
					<div class="col-xl-3 col-xxl-6 col-lg-6 col-sm-6">
						<div class="widget-stat card bg-warning">
							<div class="card-body  p-4">
								<div class="media">
									<span class="me-3">
										<i class="fa fa-image"></i>
									</span>
									<div class="media-body text-white text-end">
										<p class="mb-1">Total  Gallery Images</p>
										<h3 class="text-white"><?php echo (int)($statsRow['total_gallery'] ?? 0); ?></h3>
									</div>
								</div>
							</div>
						</div>
                    </div>
					
					<div class="col-xl-3 col-xxl-6 col-lg-6 col-sm-6">
						<div class="widget-stat card bg-info">
							<div class="card-body  p-4">
								<div class="media">
									<span class="me-3">
										<i class="flaticon-381-gift"></i>
									</span>
									<div class="media-body text-white text-end">
										<p class="mb-1">Total  Offers</p>
										<h3 class="text-white"><?php echo (int)($statsRow['total_coupon'] ?? 0); ?></h3>
									</div>
								</div>
							</div>
						</div>
                    </div>
					
					<div class="col-xl-3 col-xxl-6 col-lg-6 col-sm-6">
						<div class="widget-stat card bg-primary">
							<div class="card-body  p-4">
								<div class="media">
									<span class="me-3">
										<i class="fa fa-ticket"></i>
									</span>
									<div class="media-body text-white text-end">
										<p class="mb-1">Total  Tickets</p>
										<h3 class="text-white"><?php echo (int)($ticketStats['total_tickets'] ?? 0); ?></h3>
									</div>
								</div>
							</div>
						</div>
                    </div>
					
					<div class="col-xl-3 col-xxl-6 col-lg-6 col-sm-6">
						<div class="widget-stat card bg-warning">
							<div class="card-body  p-4">
								<div class="media">
									<span class="me-3">
										<i class="fa fa-ticket"></i>
									</span>
									<div class="media-body text-white text-end">
										<p class="mb-1">Total  Sales</p>
										<h3 class="text-white"><?php
										$totalSalesVal = (float)($ticketStats['total_sales'] ?? 0);
										echo ($totalSalesVal <= 0) ? '0'.$set['currency'] : number_format($totalSalesVal, 2, '.', '').$set['currency'];
										?></h3>
									</div>
								</div>
							</div>
						</div>
                    </div>
						</div>
					</div>
				</div>
            </div>
        </div>
	</div>

   <?php include 'include/footer.php';?>
</body>
</html>
