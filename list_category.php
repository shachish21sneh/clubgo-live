<?php 
include 'include/top.php';
include 'include/sidebar.php';
?>
        <div class="content-body">
            <!-- row -->
			<div class="container-fluid">
				<div class="form-head mb-4 d-flex flex-wrap align-items-center">
					<div class="me-auto">
						<h2 class="font-w600 mb-0">Category Management</h2>
						
					</div>	
					
				</div>
				<div class="row">
					
					<div class="col-xl-12 col-lg-12">
					     <div class="card">
                            <div class="card-header">
                                <h4 class="card-title">Category List</h4>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table id="example3" class="display">
                                        <thead>
                                            <tr>
                                                <th class="adm-col-tight">#</th>
                                                <th>Title</th>
                                                <th class="adm-col-tight">Image</th>
                                                <th class="adm-col-tight">Cover</th>
                                                <th class="adm-col-tight">Status</th>
                                                <th class="adm-col-tight">Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                              <?php 
										$city = $event->query("select * from tbl_cat");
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
                                                    <?php echo $row['title']; ?>
                                                </td>
                                                
                                                <td class="align-middle">
                                                   <img src="<?php echo $row['img']; ?>" width="100" height="100"/>
                                                </td>
												<td class="align-middle">
                                                   <img src="<?php echo $row['cover_img']; ?>" width="100" height="100"/>
                                                </td>
                                                
                                               
												<?php if($row['status'] == 1) { ?>
												
                                                <td class="adm-col-tight"><span class="adm-icon-badge adm-badge-pub" title="Published" data-tip="Published"><i class="fa fa-check"></i></span></td>
												<?php } else { ?>
												
												<td class="adm-col-tight"><span class="adm-icon-badge adm-badge-unpub" title="Unpublished" data-tip="Unpublished"><i class="fa fa-eye-slash"></i></span></td>
												<?php } ?>
                                                <td>
													<div class="d-flex">
														<a href="add_category.php?id=<?php echo $row['id'];?>" class="btn btn-primary shadow btn-xs sharp me-1"><i class="fa fa-pencil"></i></a>
														<a href="javascript:void(0)" data-id="<?php echo $row['id'];?>" class="btn btn-danger shadow btn-xs sharp del" data-type="category_delete"><i class="fa fa-trash"></i></a>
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