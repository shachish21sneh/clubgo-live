<?php 
include 'include/top.php';
include 'include/sidebar.php';
?>
        <div class="content-body">
            <!-- row -->
			<div class="container-fluid">
				<div class="form-head mb-4 d-flex flex-wrap align-items-center">
					<div class="me-auto">
						<h2 class="font-w600 mb-0">Venue Menu Image Management</h2>
						
					</div>	
					
				</div>
				<div class="row">
					
					<div class="col-xl-12 col-lg-12">
					     <div class="card">
                            <div class="card-header">
                                <h4 class="card-title">Venue Menu Image List</h4>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table id="example3" class="display">
                                        <thead>
                                            <tr>
                                                <th class="adm-col-tight">#</th>
                                                <th>Venue</th>
                                                <th>Menu</th>
                                                <th class="adm-col-tight">Image</th>
                                                <th class="adm-col-tight">Status</th>
                                                <th class="adm-col-tight">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                              <?php 
										$city = $event->query("SELECT vm.id, vm.img, vm.status, v.loc_title AS venue_title, mc.title AS menu_cat_title FROM tbl_venue_menu vm LEFT JOIN tbl_veneu v ON vm.vid = v.loc_id LEFT JOIN menu_category mc ON vm.menu_cat_id = mc.id ORDER BY vm.id DESC");
										$i=0;
										while($row = $city->fetch_assoc())
										{
											$i = $i + 1;
											?>
											<tr>
                                                <td>
                                                    <?php echo $i; ?>
                                                </td>
												<td>
                                                    <?php echo htmlspecialchars($row['venue_title'] ?? '');?>
                                                </td>
												<td>
                                                    <?php echo htmlspecialchars($row['menu_cat_title'] ?? '');?>
                                                </td>
                                                
                                                <td class="align-middle">
                                                   <img src="<?php echo htmlspecialchars($row['img']); ?>" width="100" height="100" loading="lazy" decoding="async"/>
                                                </td>
												
                                                
                                               
												<?php if($row['status'] == 1) { ?>
												
                                                <td class="adm-col-tight"><span class="adm-icon-badge adm-badge-pub" title="Published" data-tip="Published"><i class="fa fa-check"></i></span></td>
												<?php } else { ?>
												
												<td class="adm-col-tight"><span class="adm-icon-badge adm-badge-unpub" title="Unpublished" data-tip="Unpublished"><i class="fa fa-eye-slash"></i></span></td>
												<?php } ?>
                                                <td>
													<div class="d-flex">
														<a href="add_venue_menu.php?id=<?php echo $row['id'];?>" class="btn btn-primary shadow btn-xs sharp me-1"><i class="fa fa-pencil"></i></a>
														<a href="javascript:void(0)" data-id="<?php echo $row['id'];?>" class="btn btn-danger shadow btn-xs sharp del" data-type="venue_menu_delete"><i class="fa fa-trash"></i></a>
													</div>												
												</td>												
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