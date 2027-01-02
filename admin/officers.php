<?php
require_once __DIR__.'/../config.php';
require_once __DIR__.'/../includes/admin_auth.php';
require_login();
if(!in_array(role(),['admin','control_admin','driving_admin','accounts_admin','super_admin','data_entry'],true)) redirect('../dashboard.php');
$canManageOfficerAccounts=can_register_officers();
$officerActionError='';
if($_SERVER['REQUEST_METHOD']==='POST'){
	if(!$canManageOfficerAccounts){
		http_response_code(403);
		$officerActionError='You are not allowed to deactivate officer accounts.';
	}elseif(!admin_auth_csrf_valid('officer_management_csrf',$_POST['csrf_token']??null)){
		http_response_code(400);
		$officerActionError='The request could not be verified. Refresh the page and try again.';
	}elseif(!isset($_POST['action'])||!is_string($_POST['action'])||$_POST['action']!=='deactivate'){
		http_response_code(400);
		$officerActionError='Invalid officer account action.';
	}else{
		$submittedUserId=$_POST['user_id']??null;
		$targetUserId=is_string($submittedUserId)?filter_var($submittedUserId,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]):false;
		if($targetUserId===false){
			http_response_code(400);
			$officerActionError='Select a valid officer account.';
		}elseif((int)$targetUserId===(int)($_SESSION['user']['id']??0)){
			http_response_code(400);
			$officerActionError='You cannot deactivate your own account.';
		}else{
			$deactivateStmt=$conn->prepare("UPDATE users SET is_active=0 WHERE id=? AND is_active=1 AND role IN ('control_admin','driving_admin','accounts_admin') AND EXISTS (SELECT 1 FROM officer_profiles AS op WHERE op.user_id=users.id)");
			if(!$deactivateStmt){
				error_log('Could not prepare officer account deactivation: '.$conn->error);
				$officerActionError='The officer account could not be deactivated. Please try again.';
			}elseif(!$deactivateStmt->bind_param('i',$targetUserId)){
				error_log('Could not bind officer account deactivation: '.$deactivateStmt->error);
				$officerActionError='The officer account could not be deactivated. Please try again.';
			}elseif(!$deactivateStmt->execute()){
				error_log('Could not deactivate officer account: '.$deactivateStmt->error);
				$officerActionError='The officer account could not be deactivated. Please try again.';
			}elseif($deactivateStmt->affected_rows!==1){
				$officerActionError='The officer account was not found or is already inactive.';
			}else{
				redirect('admin/officers.php?deactivated=1');
			}
		}
	}
}
$department=staff_department();
$sql="SELECT u.id,u.full_name,u.username,u.role,u.created_at,o.nic,o.phone,o.email,o.position,o.department FROM users u JOIN officer_profiles o ON o.user_id=u.id WHERE u.is_active=1 AND u.role IN ('control_admin','driving_admin','accounts_admin')";
if($department!==null) $sql.=' AND o.department=?';
$sql.=' ORDER BY u.created_at DESC,u.id DESC';
$stmt=$conn->prepare($sql);
$queryError='';
$rows=[];
if(!$stmt){
	error_log('Could not prepare officer registration query: '.$conn->error);
	$queryError='Officer records could not be loaded. Please try again later.';
}elseif($department!==null&&!$stmt->bind_param('s',$department)){
	error_log('Could not bind officer registration query parameters: '.$stmt->error);
	$queryError='Officer records could not be loaded. Please try again later.';
}elseif(!$stmt->execute()){
	error_log('Could not execute officer registration query: '.$stmt->error);
	$queryError='Officer records could not be loaded. Please try again later.';
}else{
	$rows=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}
$sectionNames=['control'=>'Admin','accounts'=>'Finance','driving'=>'Operation'];
$pageStyles=['assets/officers.css'];
$title='Officer Records';
$officerManagementCsrfToken=$canManageOfficerAccounts?admin_auth_csrf_token('officer_management_csrf'):'';
include '../includes/header.php';
?>
<div class="page">
    <div class="section-title"><div><h2><?=h($department?$sectionNames[$department].' Section Officers':'Officer Records')?> / Officer Registration</h2><p class="muted">Officer identities and account access for each service section.</p></div><a class="secondary-btn" href="../dashboard.php">← Dashboard</a></div>
    <?php if(isset($_GET['created'])):?><div class="notice success" role="status">Officer account created successfully.</div><?php endif;?>
    <?php if(isset($_GET['deactivated'])):?><div class="notice success" role="status">Officer account deactivated. Historical records have been retained.</div><?php endif;?>
    <?php if($officerActionError!==''):?><div class="notice danger" role="alert"><?=h($officerActionError)?></div><?php endif;?>
    <?php if($queryError!==''):?><div class="notice danger" role="alert"><?=h($queryError)?></div><?php endif;?>
    <?php if(can_register_officers()):?><div class="admin-nav"><a class="officer-create-button" href="../officer_register.php?department=control">+ Admin Officer</a><a class="officer-create-button" href="../officer_register.php?department=accounts">+ Finance Officer</a><a class="officer-create-button" href="../officer_register.php?department=driving">+ Operation Officer</a></div><?php endif;?>
    <div class="table-wrap"><table class="table"><thead><tr><th>Name</th><th>Username</th><th>Position</th><th>Section</th><th>NIC</th><th>Phone</th><th>Email</th><th>Registered</th><?php if($canManageOfficerAccounts):?><th>Actions</th><?php endif;?></tr></thead><tbody>
        <?php foreach($rows as $officer):?><tr><td><?=h($officer['full_name'])?></td><td><?=h($officer['username'])?></td><td><?=h($officer['position'])?></td><td data-i18n-static><?=h($sectionNames[$officer['department']]??$officer['department'])?></td><td><?=h($officer['nic'])?></td><td><?=h($officer['phone'])?></td><td><?=h($officer['email'])?></td><td><?=h($officer['created_at'])?></td><?php if($canManageOfficerAccounts):?><td><form method="post" onsubmit="return confirm('Deactivate this officer account? They will lose access, but historical records will be retained.');"><input type="hidden" name="csrf_token" value="<?=h($officerManagementCsrfToken)?>"><input type="hidden" name="action" value="deactivate"><input type="hidden" name="user_id" value="<?=(int)$officer['id']?>"><button class="danger-btn" type="submit">Deactivate</button></form></td><?php endif;?></tr><?php endforeach;?>
        <?php if(!$rows&&$queryError===''):?><tr><td colspan="<?=$canManageOfficerAccounts?9:8?>">No officer records found.</td></tr><?php endif;?>
    </tbody></table></div>
</div>
<?php include '../includes/footer.php'; ?>
