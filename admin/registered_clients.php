<?php
require_once __DIR__.'/../config.php';
require_once __DIR__.'/../includes/date_filter.php';
require_once __DIR__.'/../includes/admin_auth.php';
require_login();
if(!in_array(role(),['admin','control_admin','driving_admin','accounts_admin','super_admin','data_entry'],true)) redirect('../dashboard.php');

$department=staff_department();
$canManage=can_manage_accounts();
$clientTypes=['Bus Owner','Bus owner','Bus Driver','Bus Conductor','Conductor','Three-Wheeler Owner','Three wheeler owner','Three-wheeler owner','Passenger','Bus Stand','Bus Stand Shop','Other'];
$departments=['control'=>'Admin Section','driving'=>'Operation Section','accounts'=>'Finance Section'];
$filterValue=$_GET['registered_on']??($_POST['registered_on']??'');
$dateFilter=date_filter_values(['from_date'=>$filterValue,'to_date'=>$filterValue]);
$selectedDate=$dateFilter['from_date'];
$dateFilterError=$dateFilter['error'];
$csrfToken=admin_auth_csrf_token('registered_clients_csrf');
$error='';
$editId=0;
$editValues=null;

if(isset($_GET['edit'])){
	$requestedEditId=is_string($_GET['edit'])?filter_var($_GET['edit'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]):false;
	if($requestedEditId===false){
		http_response_code(400);
		$error='Select a valid client record.';
	}elseif(!$canManage){
		http_response_code(403);
		$error='You are not allowed to edit client accounts.';
	}else{
		$editId=(int)$requestedEditId;
	}
}

if($_SERVER['REQUEST_METHOD']==='POST'){
	if(!$canManage){
		http_response_code(403);
		$error='You are not allowed to manage client accounts.';
	}elseif(!admin_auth_csrf_valid('registered_clients_csrf',$_POST['csrf_token']??null)){
		http_response_code(400);
		$error='The request could not be verified. Refresh the page and try again.';
	}elseif(!isset($_POST['action'])||!is_string($_POST['action'])||!in_array($_POST['action'],['edit','remove'],true)){
		http_response_code(400);
		$error='Invalid client account action.';
	}else{
		$submittedClientId=$_POST['client_id']??null;
		$clientId=is_string($submittedClientId)?filter_var($submittedClientId,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]):false;
		if($clientId===false){
			http_response_code(400);
			$error='Select a valid client record.';
		}elseif($_POST['action']==='remove'){
			$removeStmt=$conn->prepare("UPDATE users SET is_active=0 WHERE id=? AND role='passenger' AND is_active=1 AND EXISTS (SELECT 1 FROM passenger_profiles AS p WHERE p.user_id=users.id)");
			if(!$removeStmt){
				error_log('Could not prepare client account deactivation: '.$conn->error);
				$error='The client account could not be removed. Please try again.';
			}elseif(!$removeStmt->bind_param('i',$clientId)||!$removeStmt->execute()){
				error_log('Could not deactivate client account: '.$removeStmt->error);
				$error='The client account could not be removed. Please try again.';
			}elseif($removeStmt->affected_rows!==1){
				$error='The client account was not found or is already inactive.';
			}else{
				$redirectParams=['removed'=>1];
				if($selectedDate!=='') $redirectParams['registered_on']=$selectedDate;
				redirect('admin/registered_clients.php?'.http_build_query($redirectParams));
			}
		}else{
			$editId=(int)$clientId;
			$editValues=[];
			foreach(['full_name','username','nic','phone','email','address','district','customer_type','department','permit_number','vehicle_registration'] as $field){
				$value=$_POST[$field]??'';
				if(!is_string($value)){
					$error='Enter valid client details.';
					break;
				}
				$editValues[$field]=trim($value);
			}
			if($error===''&&(!$editValues['full_name']||!$editValues['username']||!$editValues['nic']||!$editValues['phone']||!$editValues['customer_type']||!isset($departments[$editValues['department']]))){
				$error='Complete all required client fields.';
			}elseif($error===''&&(strlen($editValues['full_name'])>120||strlen($editValues['username'])>80||strlen($editValues['nic'])>30||strlen($editValues['phone'])>30||strlen($editValues['email'])>120||strlen($editValues['address'])>255||strlen($editValues['district'])>80||strlen($editValues['permit_number'])>40||strlen($editValues['vehicle_registration'])>40)){
				$error='One or more client details are too long.';
			}elseif($error===''&&!in_array($editValues['customer_type'],$clientTypes,true)){
				$error='Select a valid client type.';
			}elseif($error===''&&$editValues['email']!==''&&!filter_var($editValues['email'],FILTER_VALIDATE_EMAIL)){
				$error='Enter a valid email address.';
			}else{
				if($error===''){
					$fullName=$editValues['full_name'];
					$username=$editValues['username'];
					$nic=$editValues['nic'];
					$phone=$editValues['phone'];
					$email=$editValues['email']!==''?$editValues['email']:null;
					$address=$editValues['address']!==''?$editValues['address']:null;
					$district=$editValues['district']!==''?$editValues['district']:null;
					$customerType=$editValues['customer_type'];
					$clientDepartment=$editValues['department'];
					$permitNumber=$editValues['permit_number']!==''?$editValues['permit_number']:null;
					$vehicleRegistration=$editValues['vehicle_registration']!==''?$editValues['vehicle_registration']:null;
					if(!$conn->begin_transaction()){
						error_log('Could not start client update transaction: '.$conn->error);
						$error='Client details could not be updated. Please try again.';
					}else{
						$clientCheck=$conn->prepare("SELECT u.id FROM users u JOIN passenger_profiles p ON p.user_id=u.id WHERE u.id=? AND u.role='passenger' AND u.is_active=1 FOR UPDATE");
						if(!$clientCheck){
							error_log('Could not prepare client update check: '.$conn->error);
							$error='Client details could not be updated. Please try again.';
						}elseif(!$clientCheck->bind_param('i',$clientId)||!$clientCheck->execute()){
							error_log('Could not check client account for update: '.$clientCheck->error);
							$error='Client details could not be updated. Please try again.';
						}elseif($clientCheck->get_result()->num_rows!==1){
							$error='The active client account could not be found.';
						}else{
							$usernameCheck=$conn->prepare('SELECT id FROM users WHERE username=? AND id<>? LIMIT 1');
							if(!$usernameCheck){
								error_log('Could not prepare client username check: '.$conn->error);
								$error='Client details could not be updated. Please try again.';
							}elseif(!$usernameCheck->bind_param('si',$username,$clientId)||!$usernameCheck->execute()){
								error_log('Could not check client username: '.$usernameCheck->error);
								$error='Client details could not be updated. Please try again.';
							}elseif($usernameCheck->get_result()->num_rows>0){
								$error='That username is already in use. Please choose another.';
							}else{
								$userUpdate=$conn->prepare("UPDATE users SET full_name=?,username=? WHERE id=? AND role='passenger' AND is_active=1");
								if(!$userUpdate){
									error_log('Could not prepare client account update: '.$conn->error);
									$error='Client details could not be updated. Please try again.';
								}elseif(!$userUpdate->bind_param('ssi',$fullName,$username,$clientId)||!$userUpdate->execute()){
									error_log('Could not update client account: '.$userUpdate->error);
									$error='Client details could not be updated. Please try again.';
								}else{
									$profileUpdate=$conn->prepare('UPDATE passenger_profiles SET nic=?,phone=?,email=?,address=?,district=?,customer_type=?,department=?,permit_number=?,vehicle_registration=? WHERE user_id=?');
									if(!$profileUpdate){
										error_log('Could not prepare client profile update: '.$conn->error);
										$error='Client details could not be updated. Please try again.';
									}elseif(!$profileUpdate->bind_param('sssssssssi',$nic,$phone,$email,$address,$district,$customerType,$clientDepartment,$permitNumber,$vehicleRegistration,$clientId)||!$profileUpdate->execute()){
										error_log('Could not update client profile: '.$profileUpdate->error);
										$error='Client details could not be updated. Please try again.';
									}
								}
							}
						}
						if($error!==''){
							if(!$conn->rollback()) error_log('Could not roll back client update: '.$conn->error);
						}elseif(!$conn->commit()){
							error_log('Could not commit client update: '.$conn->error);
							if(!$conn->rollback()) error_log('Could not roll back failed client update: '.$conn->error);
							$error='Client details could not be updated. Please try again.';
						}else{
							$redirectParams=['updated'=>1];
							if($selectedDate!=='') $redirectParams['registered_on']=$selectedDate;
							redirect('admin/registered_clients.php?'.http_build_query($redirectParams));
						}
					}
				}
			}
		}
	}
}

$editClient=null;
$queryError='';
if($editId>0&&$canManage){
	$editStmt=$conn->prepare("SELECT u.id,u.full_name,u.username,p.nic,p.phone,p.email,p.address,p.district,p.customer_type,p.department,p.permit_number,p.vehicle_registration FROM users u JOIN passenger_profiles p ON p.user_id=u.id WHERE u.id=? AND u.role='passenger' AND u.is_active=1 LIMIT 1");
	if(!$editStmt){
		error_log('Could not prepare registered client edit form: '.$conn->error);
		$queryError='Client details could not be loaded. Please try again later.';
	}elseif(!$editStmt->bind_param('i',$editId)||!$editStmt->execute()){
		error_log('Could not load registered client edit form: '.$editStmt->error);
		$queryError='Client details could not be loaded. Please try again later.';
	}else{
		$editClient=$editStmt->get_result()->fetch_assoc();
		if(!$editClient&&$error==='') $error='The active client account could not be found.';
	}
}

$conditions=["u.role='passenger'",'u.is_active=1'];
$queryTypes='';
$queryValues=[];
if($department!==null){
	$conditions[]='p.department=?';
	$queryTypes.='s';
	$queryValues[]=$department;
}
if($selectedDate!==''){
	$conditions[]='u.created_at>=?';
	$conditions[]='u.created_at<?';
	$queryTypes.='ss';
	$queryValues[]=$selectedDate.' 00:00:00';
	$queryValues[]=$dateFilter['to_date_exclusive'].' 00:00:00';
}
$sql='SELECT u.id,u.full_name,u.username,u.created_at,p.nic,p.phone,p.email,p.address,p.district,p.customer_type,p.department,p.permit_number,p.vehicle_registration,latest_token.token_no AS latest_token_no FROM users u JOIN passenger_profiles p ON p.user_id=u.id LEFT JOIN tokens latest_token ON latest_token.id=(SELECT t.id FROM tokens t WHERE t.user_id=u.id ORDER BY t.id DESC LIMIT 1) WHERE '.implode(' AND ',$conditions).' ORDER BY latest_token.id DESC,u.id DESC';
$stmt=$conn->prepare($sql);
$clients=[];
if(!$stmt){
	error_log('Could not prepare registered clients query: '.$conn->error);
	$queryError='Registered clients could not be loaded. Please try again later.';
}elseif(!bind_query_parameters($stmt,$queryTypes,$queryValues)){
	error_log('Could not bind registered clients query: '.$stmt->error);
	$queryError='Registered clients could not be loaded. Please try again later.';
}elseif(!$stmt->execute()){
	error_log('Could not execute registered clients query: '.$stmt->error);
	$queryError='Registered clients could not be loaded. Please try again later.';
}else{
	$clients=$stmt->get_result()->fetch_all(MYSQLI_ASSOC);
}

$pageStyles=['assets/client-records.css'];
$title='Registered Clients';
include '../includes/header.php';
?>
<div class="page">
	<div class="section-title"><div><h2>Registered Clients</h2><p class="muted">View and manage currently active client accounts.</p></div><a class="secondary-btn" href="../dashboard.php">← Dashboard</a></div>
	<?php if(isset($_GET['updated'])):?><div class="notice success" role="status">Client details updated successfully.</div><?php endif;?>
	<?php if(isset($_GET['removed'])):?><div class="notice success" role="status">Client account removed from the active list. Historical records have been retained.</div><?php endif;?>
	<?php if($error!==''):?><div class="notice danger" role="alert"><?=h($error)?></div><?php endif;?>
	<?php if($dateFilterError!==''):?><div class="notice danger" role="alert"><?=h($dateFilterError)?></div><?php endif;?>
	<?php if($queryError!==''):?><div class="notice danger" role="alert"><?=h($queryError)?></div><?php endif;?>
	<?php if($editClient&&$canManage):$formValues=$editValues??$editClient;?>
		<section class="form-card registered-client-edit-card" aria-labelledby="edit-client-title">
			<h3 id="edit-client-title">Edit Client: <?=h($editClient['full_name'])?></h3>
			<form method="post" autocomplete="off">
				<input type="hidden" name="csrf_token" value="<?=h($csrfToken)?>">
				<input type="hidden" name="action" value="edit">
				<input type="hidden" name="client_id" value="<?=(int)$editClient['id']?>">
				<input type="hidden" name="registered_on" value="<?=h($selectedDate)?>">
				<div class="split">
					<div>
						<label for="client-full-name">Full name *</label><input id="client-full-name" name="full_name" value="<?=h($formValues['full_name']??'')?>" maxlength="120" required>
						<label for="client-username">Username *</label><input id="client-username" name="username" value="<?=h($formValues['username']??'')?>" maxlength="80" required>
						<label for="client-nic">NIC *</label><input id="client-nic" name="nic" value="<?=h($formValues['nic']??'')?>" maxlength="30" required>
						<label for="client-phone">Phone *</label><input id="client-phone" name="phone" value="<?=h($formValues['phone']??'')?>" maxlength="30" required>
						<label for="client-email">Email</label><input id="client-email" type="email" name="email" value="<?=h($formValues['email']??'')?>" maxlength="120">
					</div>
					<div>
						<label for="client-address">Address</label><input id="client-address" name="address" value="<?=h($formValues['address']??'')?>" maxlength="255">
						<label for="client-district">District</label><input id="client-district" name="district" value="<?=h($formValues['district']??'')?>" maxlength="80">
						<label for="client-permit">Permit number</label><input id="client-permit" name="permit_number" value="<?=h($formValues['permit_number']??'')?>" maxlength="40">
						<label for="client-vehicle-registration">Vehicle registration</label><input id="client-vehicle-registration" name="vehicle_registration" value="<?=h($formValues['vehicle_registration']??'')?>" maxlength="40">
						<label for="client-type">Client type *</label><select id="client-type" name="customer_type" required><option value="">Select type</option><?php foreach($clientTypes as $type):?><option value="<?=h($type)?>" <?=($formValues['customer_type']??'')===$type?'selected':''?>><?=h($type)?></option><?php endforeach;?></select>
						<label for="client-department">Section *</label><select id="client-department" name="department" required><option value="">Select section</option><?php foreach($departments as $key=>$label):?><option value="<?=h($key)?>" <?=($formValues['department']??'')===$key?'selected':''?>><?=h($label)?></option><?php endforeach;?></select>
					</div>
				</div>
				<div class="btn-row"><button class="primary-btn" type="submit">Save Changes</button><a class="secondary-btn" href="registered_clients.php<?= $selectedDate!==''?'?registered_on='.rawurlencode($selectedDate):''?>">Cancel</a></div>
			</form>
		</section>
	<?php endif;?>
	<form class="date-range-filter" method="get" aria-label="Filter registered clients by registration date">
		<strong class="date-range-filter-title">Filter by registration date</strong>
		<label>Registration date<input type="date" name="registered_on" value="<?=h($selectedDate)?>"></label>
		<div class="date-range-filter-actions"><button class="primary-btn" type="submit">Apply</button><a class="date-range-filter-clear" href="registered_clients.php">Clear filter</a></div>
	</form>
	<section class="client-records-panel" aria-labelledby="registered-clients-title">
		<h3 id="registered-clients-title">All Registered Clients <span><?=count($clients)?></span></h3>
		<div class="table-wrap"><table class="table"><thead><tr><th>Latest token</th><th>Name</th><th>Username</th><th>Client type</th><th>NIC</th><th>Phone</th><th>Email</th><th>Address</th><th>District</th><th>Section</th><th>Permit number</th><th>Vehicle registration</th><th>Registered</th><?php if($canManage):?><th>Actions</th><?php endif;?></tr></thead><tbody>
			<?php if(!$clients):?><tr><td colspan="<?=$canManage?14:13?>"><?= $queryError===''?'No registered clients found.':'Client records are unavailable.'?></td></tr><?php else:foreach($clients as $client):?><tr><td class="registered-client-token"><?php if(!empty($client['latest_token_no'])):?><strong><?=h($client['latest_token_no'])?></strong><?php else:?><span class="muted">No token yet</span><?php endif;?></td><td><?=h($client['full_name'])?></td><td><?=h($client['username'])?></td><td><?=h($client['customer_type']?:'Other')?></td><td><?=h($client['nic'])?></td><td><?=h($client['phone'])?></td><td><?=h($client['email']??'')?></td><td><?=h($client['address']??'')?></td><td><?=h($client['district']??'')?></td><td><?=h($departments[$client['department']]??$client['department'])?></td><td><?=h($client['permit_number']??'')?></td><td><?=h($client['vehicle_registration']??'')?></td><td><?=h($client['created_at'])?></td><?php if($canManage):$editParams=['edit'=>(int)$client['id']];if($selectedDate!=='')$editParams['registered_on']=$selectedDate;?><td><div class="registered-client-actions"><a class="table-link" href="?<?=h(http_build_query($editParams))?>">Edit</a><form method="post" onsubmit="return confirm('Remove this client account from the active list? Historical records will be retained.');"><input type="hidden" name="csrf_token" value="<?=h($csrfToken)?>"><input type="hidden" name="action" value="remove"><input type="hidden" name="client_id" value="<?=(int)$client['id']?>"><input type="hidden" name="registered_on" value="<?=h($selectedDate)?>"><button class="danger-btn" type="submit">Remove</button></form></div></td><?php endif;?></tr><?php endforeach;endif;?>
		</tbody></table></div>
	</section>
</div>
<?php include '../includes/footer.php'; ?>
