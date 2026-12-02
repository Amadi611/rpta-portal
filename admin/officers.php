<?php
require_once __DIR__.'/../config.php';
require_once __DIR__.'/../includes/date_filter.php';
require_login();
if(!in_array(role(),['admin','control_admin','driving_admin','accounts_admin','super_admin','data_entry'],true)) redirect('../dashboard.php');
$department=staff_department();
$dateFilter=date_filter_values($_GET);
$fromDate=$dateFilter['from_date'];
$toDate=$dateFilter['to_date'];
$dateFilterError=$dateFilter['error'];
$sql='SELECT u.full_name,u.username,u.role,u.created_at,o.nic,o.phone,o.email,o.position,o.department FROM users u JOIN officer_profiles o ON o.user_id=u.id';
$conditions=[];
$queryTypes='';
$queryValues=[];
if($department!==null){
	$conditions[]='o.department=?';
	$queryTypes.='s';
	$queryValues[]=$department;
}
if($fromDate!==''){
	$conditions[]='u.created_at>=?';
	$queryTypes.='s';
	$queryValues[]=$fromDate.' 00:00:00';
}
if($toDate!==''){
	$conditions[]='u.created_at<?';
	$queryTypes.='s';
	$queryValues[]=$dateFilter['to_date_exclusive'].' 00:00:00';
}
if($conditions) $sql.=' WHERE '.implode(' AND ',$conditions);
$sql.=' ORDER BY o.department,u.full_name';
$stmt=$conn->prepare($sql);
$queryError='';
$rows=[];
if(!$stmt){
	error_log('Could not prepare officer registration query: '.$conn->error);
	$queryError='Officer records could not be loaded. Please try again later.';
}elseif(!bind_query_parameters($stmt,$queryTypes,$queryValues)){
	error_log('Could not bind officer registration date filter: '.$stmt->error);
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
include '../includes/header.php';
?>
<div class="page">
    <div class="section-title"><div><h2><?=h($department?$sectionNames[$department].' Section Officers':'Officer Records')?> / Officer Registration</h2><p class="muted">Officer identities and account access for each service section.</p></div><a class="secondary-btn" href="../dashboard.php">← Dashboard</a></div>
    <?php if(isset($_GET['created'])):?><div class="notice success" role="status">Officer account created successfully.</div><?php endif;?>
    <?php if($queryError!==''):?><div class="notice danger" role="alert"><?=h($queryError)?></div><?php endif;?>
    <?php if($dateFilterError!==''):?><div class="notice danger" role="alert"><?=h($dateFilterError)?></div><?php endif;?>
    <form class="date-range-filter" method="get" aria-label="Filter officer registrations by date">
        <strong class="date-range-filter-title">Filter by date</strong>
        <label>From date<input type="date" name="from_date" value="<?=h($fromDate)?>"></label>
        <label>To date<input type="date" name="to_date" value="<?=h($toDate)?>"></label>
        <div class="date-range-filter-actions"><button class="primary-btn" type="submit">Apply</button><a class="date-range-filter-clear" href="officers.php">Clear date filter</a></div>
    </form>
    <?php if(can_register_officers()):?><div class="admin-nav"><a class="officer-create-button" href="../officer_register.php?department=control">+ Admin Officer</a><a class="officer-create-button" href="../officer_register.php?department=accounts">+ Finance Officer</a><a class="officer-create-button" href="../officer_register.php?department=driving">+ Operation Officer</a></div><?php endif;?>
    <div class="table-wrap"><table class="table"><thead><tr><th>Name</th><th>Username</th><th>Position</th><th>Section</th><th>NIC</th><th>Phone</th><th>Email</th><th>Registered</th></tr></thead><tbody>
        <?php foreach($rows as $officer):?><tr><td><?=h($officer['full_name'])?></td><td><?=h($officer['username'])?></td><td><?=h($officer['position'])?></td><td data-i18n-static><?=h($sectionNames[$officer['department']]??$officer['department'])?></td><td><?=h($officer['nic'])?></td><td><?=h($officer['phone'])?></td><td><?=h($officer['email'])?></td><td><?=h($officer['created_at'])?></td></tr><?php endforeach;?>
        <?php if(!$rows&&$queryError===''):?><tr><td colspan="8">No officer records found for this date range.</td></tr><?php endif;?>
    </tbody></table></div>
</div>
<?php include '../includes/footer.php'; ?>
