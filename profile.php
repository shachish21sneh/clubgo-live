<?php 
include 'include/top.php';
include 'include/sidebar.php';
?>
        <div class="content-body">
            <!-- row -->
			<div class="container-fluid">
				<div class="form-head mb-4 d-flex flex-wrap align-items-center">
					<div class="me-auto">
						<h2 class="font-w600 mb-0">Profile  Management</h2>
						
					</div>	
					
				</div>
				<div class="row">
					
					<div class="col-xl-12 col-lg-12">
				
									<div class="card">
                            <div class="card-header">
                                <h4 class="card-title">Edit Profile </h4>
                            </div>
                            <div class="card-body">
                               <?php 
				 $admindata = $event->query("SELECT * FROM `admin`")->fetch_assoc();
				?>
                                      <form method="post" enctype="multipart/form-data">
				
                                       <div class="form-group mb-3">
                                            <label for="profileUsernameInput">Username</label>
                                            <input type="text" id="profileUsernameInput" class="form-control" name="username" required value="<?php echo htmlspecialchars($admindata['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
											<input type="hidden" name="type" value="edit_profile"/>
										<input type="hidden" name="id" value="1"/>
                                        </div>
										 
                                        
										<div class="form-group mb-3">
                                            <label for="profilePasswordInput">Password</label>
                                            <div class="position-relative">
                                                <input type="password" id="profilePasswordInput" class="form-control" name="password" value="<?php echo htmlspecialchars($admindata['password'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required autocomplete="current-password" style="padding-right: 46px;">
                                                <button type="button" id="toggleProfilePassword" aria-label="Show password" title="Show password" style="position:absolute; right:10px; top:50%; transform:translateY(-50%); border:none; background:transparent; padding:6px; cursor:pointer; color:#64748b; display:inline-flex; align-items:center; justify-content:center; border-radius:6px; transition:color 0.15s ease;">
                                                    <svg id="eyeShowIcon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                                    <svg id="eyeHideIcon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none;"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                                                </button>
                                            </div>
                                        </div>
										
										
	
										
										<div class="form-group mb-3">
                                                <button type="submit" class="btn btn-rounded btn-primary"><span class="btn-icon-start text-primary"><i class="fa fa-user"></i>
                                    </span>Edit Profile</button>
                                            </div>
                                    </form>
                                    <script>
                                    (function () {
                                        var pwdInput = document.getElementById('profilePasswordInput');
                                        var toggleBtn = document.getElementById('toggleProfilePassword');
                                        var showIcon = document.getElementById('eyeShowIcon');
                                        var hideIcon = document.getElementById('eyeHideIcon');
                                        if (!pwdInput || !toggleBtn) return;
                                        toggleBtn.addEventListener('click', function () {
                                            var isHidden = pwdInput.type === 'password';
                                            pwdInput.type = isHidden ? 'text' : 'password';
                                            if (showIcon) showIcon.style.display = isHidden ? 'none' : 'inline';
                                            if (hideIcon) hideIcon.style.display = isHidden ? 'inline' : 'none';
                                            var label = isHidden ? 'Hide password' : 'Show password';
                                            toggleBtn.setAttribute('aria-label', label);
                                            toggleBtn.setAttribute('title', label);
                                            toggleBtn.style.color = isHidden ? '#e91e63' : '#64748b';
                                        });
                                    })();
                                    </script> 
                               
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