<?php
require_once __DIR__.'/config.php';
$sectionNames=['control'=>'Admin','accounts'=>'Finance','driving'=>'Operation'];
$rows=$conn->query("SELECT u.full_name,o.position,o.department,o.phone,o.email FROM users u JOIN officer_profiles o ON o.user_id=u.id WHERE u.is_active=1 AND u.role IN ('control_admin','driving_admin','accounts_admin') ORDER BY u.created_at DESC,u.id DESC");
$title='Officer Directory';
$pageStyles=['assets/officers.css'];
include __DIR__.'/includes/header.php';
?>
<div class="page officers-page">
    <div class="section-title"><div><h2>Officer Directory</h2><p class="muted">Contact officers by service section.</p></div><?php if(logged_in()):?><a class="secondary-btn" href="dashboard.php">← Dashboard</a><?php else:?><a class="secondary-btn" href="login.php">Login</a><?php endif;?></div>
    <div class="table-wrap"><table class="table"><thead><tr><th>Name</th><th>Position</th><th>Section</th><th>Phone</th><th>Email</th></tr></thead><tbody>
        <?php while($officer=$rows->fetch_assoc()):?><tr><td><?=h($officer['full_name'])?></td><td><?=h($officer['position'])?></td><td data-i18n-static><?=h($sectionNames[$officer['department']]??$officer['department'])?></td><td><?=h($officer['phone'])?></td><td><?=h($officer['email'])?></td></tr><?php endwhile;?>
    </tbody></table></div>
</div>
<?php include __DIR__.'/includes/footer.php'; ?>
