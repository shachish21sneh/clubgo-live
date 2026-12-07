<?php 
include 'include/top.php';
include 'include/sidebar.php';
?>
        <div class="content-body">
            <!-- row -->
			<div class="container-fluid">
				<div class="form-head mb-4 d-flex flex-wrap align-items-center">
					<div class="me-auto">
						<h2 class="font-w600 mb-0">Ticket Management</h2>
						
					</div>	
					
				</div>
				<div class="row">
					
					<div class="col-xl-12 col-lg-12">
					     <div class="card">
                            <div class="card-header">
                                <h4 class="card-title">Ticket List</h4>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table id="example3" class="display">
                                        <thead>
                                            <tr>
                                                <th class="adm-col-tight">#</th>
												<th class="adm-col-tight">ID</th>
                                                <th>Event</th>
                                                <th>Customer</th>
                                                <th>Type</th>
                                                <th class="adm-nowrap">Price</th>
                                                <th class="adm-nowrap">Subtotal</th>
												<th class="adm-nowrap">Coupon</th>
												<th class="adm-col-tight">Qty</th>
                                                <th class="adm-nowrap">Tax</th>
												<th class="adm-nowrap">Wallet</th>
												<th class="adm-nowrap">Total</th>
												<th>Payment</th>
												<th class="adm-col-tight">Status</th>
                                                <th>Cancel Note</th>
                                                <th>Review</th>
                                            </tr>
                                        </thead>
                                        <tbody>
										<?php 
										$eid_filter = isset($_GET['id']) ? (int)$_GET['id'] : 0;
										$city = $event->query("SELECT t.id, t.type, t.price, t.subtotal, t.cou_amt, t.total_ticket, t.tax, t.wall_amt, t.total_amt, t.transaction_id, t.ticket_type, t.cancle_comment, t.is_review, t.total_star, t.review_comment,
												e.title AS event_title, u.name AS user_name, p.title AS payment_title
												FROM tbl_ticket t
												LEFT JOIN tbl_event e ON t.eid = e.id
												LEFT JOIN tbl_user u ON t.uid = u.id
												LEFT JOIN tbl_payment_list p ON t.p_method_id = p.id
												WHERE t.eid = $eid_filter
												ORDER BY t.id DESC");
										$i=0;
										while($row = $city->fetch_assoc())
										{
											$i = $i + 1;
											?>
                                            <tr>
                                                <td>
                                                    <?php echo $i; ?>
                                                </td>
												<td> <?php echo $row['id']; ?></td>
												<td> <?php echo htmlspecialchars($row['event_title'] ?? ''); ?></td>
                                                <td> <?php echo htmlspecialchars($row['user_name'] ?? ''); ?></td>
												<td> <?php echo htmlspecialchars($row['type'] ?? ''); ?></td>
												<td> <strong><?php echo $row['price'].$set['currency']; ?></strong></td>
												<td> <strong><?php echo $row['subtotal'].$set['currency']; ?></strong></td>
												<td> <strong><?php echo $row['cou_amt'].$set['currency']; ?></strong></td>
												<td> <strong><?php echo $row['total_ticket']; ?></strong></td>
												<td> <strong><?php echo $row['tax'].$set['currency']; ?></strong></td>
												<td> <strong><?php echo $row['wall_amt'].$set['currency']; ?></strong></td>
												<td> <strong><?php echo $row['total_amt'].$set['currency']; ?></strong></td>
												<td> <?php echo htmlspecialchars($row['payment_title'] ?? '').'<br><strong>'.htmlspecialchars($row['transaction_id'] ?? '').'</strong>'; ?></td>
												
                                              
												
                                                <td class="adm-col-tight"><?php
                                                    $tSt = trim((string)($row['ticket_type'] ?? 'Booked'));
                                                    if ($tSt === 'Cancelled') {
                                                        echo '<span class="adm-icon-badge adm-badge-cancel" title="Cancelled" data-tip="Cancelled"><i class="fa fa-times-circle"></i></span>';
                                                    } elseif ($tSt === 'Completed') {
                                                        echo '<span class="adm-icon-badge adm-badge-done" title="Completed" data-tip="Completed"><i class="fa fa-check-double"></i></span>';
                                                    } else {
                                                        echo '<span class="adm-icon-badge adm-badge-pending" title="' . htmlspecialchars($tSt) . '" data-tip="' . htmlspecialchars($tSt) . '"><i class="fa fa-clock"></i></span>';
                                                    }
                                                ?></td>
												<td> <?php echo $row['cancle_comment']; ?></td>
												<?php if($row['is_review'] == 0) {
													?>
													<td> <?php echo 'Review Not Done!'; ?></td>
													<?php 
												}else 
													{?>
												<td> <?php echo $row['total_star'].'-'.$row['review_comment']; ?></td>
													<?php } ?>												
                                            </tr>
										<?php } ?>
                                            
                                        </tbody>
                                    </table>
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