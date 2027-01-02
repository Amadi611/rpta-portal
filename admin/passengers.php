<?php
require_once __DIR__.'/../config.php';
require_once __DIR__.'/../includes/date_filter.php';
require_login();
if(!in_array(role(),['admin','control_admin','driving_admin','accounts_admin','super_admin','data_entry'],true)) redirect('../dashboard.php');
$department=staff_department();
$canManage=can_manage_accounts();
$error='';
$customerTypes=['Bus Owner','Bus Driver','Bus Conductor','Three-Wheeler Owner','Passenger','Bus Stand','Other'];
$clientCategories=[
	'bus_owner'=>'Bus Owner',
	'bus_driver'=>'Bus Driver',
	'bus_conductor'=>'Bus Conductor',
	'threewheel_owner'=>'Three-Wheeler Owner',
	'passenger'=>'Passenger',
	'bus_stand'=>'Bus Stand',
	'other'=>'Other'
];
$filterInput=$_GET;
if($_SERVER['REQUEST_METHOD']==='POST'){
	foreach(['from_date','to_date'] as $filterKey){
		if(array_key_exists($filterKey,$_POST)) $filterInput[$filterKey]=$_POST[$filterKey];
	}
}
$dateFilter=date_filter_values($filterInput);
$fromDate=$dateFilter['from_date'];
$toDate=$dateFilter['to_date'];
$dateFilterError=$dateFilter['error'];
$requestedType=$_GET['type']??($_POST['filter_type']??'bus_owner');
$selectedType=is_string($requestedType)&&isset($clientCategories[$requestedType])?$requestedType:'bus_owner';
if($_SERVER['REQUEST_METHOD']==='POST'){
	if(!$canManage){http_response_code(403);exit('You are not allowed to create client accounts.');}
	$name=trim($_POST['full_name']??''); $username=trim($_POST['username']??''); $password=$_POST['password']??'';
	$nic=trim($_POST['nic']??''); $phone=trim($_POST['phone']??'');
	$customerType=trim($_POST['customer_type']??''); $customerDepartment=$department??'control';
	if(!$name || !$username || !$password || !$nic || !$phone || !in_array($customerType,$customerTypes,true)){
		$error='Please complete all required fields.';
	}elseif(strlen($name)>120 || strlen($username)>80){
		$error='Name or username is too long.';
	}elseif(preg_match('/^.{6}$/us',$password)!==1){
		$error='Password must contain exactly 6 characters.';
	}else{
		$check=$conn->prepare('SELECT id FROM users WHERE username=? LIMIT 1');
		$check->bind_param('s',$username); $check->execute();
		if($check->get_result()->num_rows){
			$error='That username is already in use. Please choose another.';
		}else{
			$conn->begin_transaction();
			$hash=password_hash($password,PASSWORD_DEFAULT);
			$userStmt=$conn->prepare("INSERT INTO users(full_name,username,password_hash,role) VALUES(?,?,?,'passenger')");
			$userStmt->bind_param('sss',$name,$username,$hash);
			$created=$userStmt->execute(); $newUserId=(int)$conn->insert_id;
			if($created){
				$profileStmt=$conn->prepare('INSERT INTO passenger_profiles(user_id,nic,phone,customer_type,department) VALUES(?,?,?,?,?)');
				$profileStmt->bind_param('issss',$newUserId,$nic,$phone,$customerType,$customerDepartment);
				$created=$profileStmt->execute();
			}
			if($created){
				$conn->commit();
				$redirectParams=['created'=>'1','type'=>$selectedType];
				if($fromDate!=='') $redirectParams['from_date']=$fromDate;
				if($toDate!=='') $redirectParams['to_date']=$toDate;
				redirect('admin/passengers.php?'.http_build_query($redirectParams));
			}
			$conn->rollback(); $error='Could not create the client account. Please try again.';
		}
	}
}
$sql='SELECT u.id,u.full_name,u.username,p.nic,p.phone,p.customer_type,u.created_at FROM users u JOIN passenger_profiles p ON p.user_id=u.id WHERE u.role="passenger" AND u.is_active=1';
$queryTypes='';
$queryValues=[];
if($department!==null){
	$sql.=' AND p.department=?';
	$queryTypes.='s';
	$queryValues[]=$department;
}
if($fromDate!==''){
	$sql.=' AND u.created_at>=?';
	$queryTypes.='s';
	$queryValues[]=$fromDate.' 00:00:00';
}
if($toDate!==''){
	$sql.=' AND u.created_at<?';
	$queryTypes.='s';
	$queryValues[]=$dateFilter['to_date_exclusive'].' 00:00:00';
}
$sql.=' ORDER BY u.id DESC';
$stmt=$conn->prepare($sql);
$queryError='';
if(!$stmt){
	error_log('Could not prepare client registration query: '.$conn->error);
	$queryError='Registered clients could not be loaded. Please try again later.';
}elseif(!bind_query_parameters($stmt,$queryTypes,$queryValues)){
	error_log('Could not bind client registration date filter: '.$stmt->error);
	$queryError='Registered clients could not be loaded. Please try again later.';
}elseif(!$stmt->execute()){
	error_log('Could not execute client registration query: '.$stmt->error);
	$queryError='Registered clients could not be loaded. Please try again later.';
}
$clientsByType=array_fill_keys(array_keys($clientCategories),[]);
$clientTypeMap=[
	'bus owner'=>'bus_owner',
	'bus driver'=>'bus_driver',
	'bus conductor'=>'bus_conductor',
	'conductor'=>'bus_conductor',
	'three-wheeler owner'=>'threewheel_owner',
	'three wheeler owner'=>'threewheel_owner',
	'passenger'=>'passenger',
	'bus stand'=>'bus_stand',
	'other'=>'other',
	''=>'other'
];
$rows=$queryError===''?$stmt->get_result():false;
while($rows&&($client=$rows->fetch_assoc())){
	$normalizedClientType=strtolower(trim($client['customer_type']??''));
	$typeKey=$clientTypeMap[$normalizedClientType]??'other';
	if($normalizedClientType==='' || !isset($clientTypeMap[$normalizedClientType])) $client['customer_type']='Other';
	$clientsByType[$typeKey][]=$client;
}
$pageStyles=['assets/client-records.css'];
$title='Clients/Add Client';
include '../includes/header.php';
?>
<div class="page">
	<div class="section-title"><div><h2><?=h($department?department_label($department).' Section ':'')?>Clients/Add Client</h2><p class="muted">Browse clients by account type.</p></div><a class="secondary-btn" href="../dashboard.php">← Dashboard</a></div>
	<?php if(isset($_GET['created'])):?><div class="notice success" role="status">Client account created successfully.</div><?php endif;?>
	<?php if($error):?><div class="notice danger" role="alert"><?=h($error)?></div><?php endif;?>
	<?php if($queryError!==''):?><div class="notice danger" role="alert"><?=h($queryError)?></div><?php endif;?>
	<?php if($dateFilterError!==''):?><div class="notice danger" role="alert"><?=h($dateFilterError)?></div><?php endif;?>
	<form class="date-range-filter" method="get" aria-label="Filter registered clients by date">
		<strong class="date-range-filter-title">Filter by date</strong>
		<input type="hidden" name="type" value="<?=h($selectedType)?>">
		<label>From date<input type="date" name="from_date" value="<?=h($fromDate)?>"></label>
		<label>To date<input type="date" name="to_date" value="<?=h($toDate)?>"></label>
		<div class="date-range-filter-actions"><button class="primary-btn" type="submit">Apply</button><a class="date-range-filter-clear" href="?<?=h(http_build_query(['type'=>$selectedType]))?>">Clear date filter</a></div>
	</form>
	<nav class="client-type-cards" aria-label="Filter clients by type">
		<?php foreach($clientCategories as $typeKey=>$typeLabel):$count=count($clientsByType[$typeKey]);$typeQuery=['type'=>$typeKey];if($fromDate!=='')$typeQuery['from_date']=$fromDate;if($toDate!=='')$typeQuery['to_date']=$toDate;?>
			<a class="client-type-card <?=$selectedType===$typeKey?'selected':''?>" href="?<?=h(http_build_query($typeQuery))?>" <?=$selectedType===$typeKey?'aria-current="page"':''?>><span><?=h($typeLabel)?></span><strong><?=$count?></strong><small><?=$count===1?'client':'clients'?></small></a>
		<?php endforeach;?>
	</nav>
	<section class="client-records-panel" aria-labelledby="client-records-title">
		<h3 id="client-records-title"><?=h($clientCategories[$selectedType])?> Clients <span><?=count($clientsByType[$selectedType])?></span></h3>
		<div class="table-wrap"><table class="table"><thead><tr><th>Name</th><th>Username</th><th>Client type</th><th>NIC</th><th>Phone</th><th>Registered</th></tr></thead><tbody>
			<?php if(!$clientsByType[$selectedType]):?><tr><td colspan="6">No clients registered for this type.</td></tr><?php else:foreach($clientsByType[$selectedType] as $x):?><tr><td><?=h($x['full_name'])?></td><td><?=h($x['username'])?></td><td><?=h($x['customer_type'])?></td><td><?=h($x['nic'])?></td><td><?=h($x['phone'])?></td><td><?=h($x['created_at'])?></td></tr><?php endforeach;endif;?>
		</tbody></table></div>
	</section>
	<?php if($canManage):?><div class="form-card add-client-form"><h3>Add Client</h3><form method="post" autocomplete="off"><input type="hidden" name="filter_type" value="<?=h($selectedType)?>"><input type="hidden" name="from_date" value="<?=h($fromDate)?>"><input type="hidden" name="to_date" value="<?=h($toDate)?>"><div class="split"><div><label>Full name *</label><input name="full_name" maxlength="120" required><label>Username *</label><input name="username" maxlength="80" autocomplete="username" required><label>Password *</label><input type="password" name="password" minlength="6" maxlength="6" pattern=".{6}" title="Use exactly six characters." autocomplete="new-password" required></div><div><label>NIC *</label><input name="nic" maxlength="30" required><label>Phone *</label><input name="phone" maxlength="30" autocomplete="tel" required><label>Client type *</label><select name="customer_type" required><option value="">Select type</option><?php foreach($customerTypes as $type):?><option value="<?=h($type)?>"><?=h($type)?></option><?php endforeach;?></select></div></div><div class="btn-row"><button class="primary-btn" type="submit">Create Client Account</button></div></form></div><?php endif;?>
</div>
<?php include '../includes/footer.php'; ?>