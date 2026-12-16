<?php
include 'db.php';
$msg = "";
if (isset($_POST['login'])) {
    $p = $conn->real_escape_string($_POST['phone']); $pw = $conn->real_escape_string($_POST['password']);
    $r = $conn->query("SELECT * FROM users WHERE phone='$p' AND password='$pw'");
    if ($r->num_rows > 0) $_SESSION['user'] = $r->fetch_assoc(); else $msg = "Invalid Login!";
}
if (isset($_GET['logout'])) { session_destroy(); header("Location: index.php"); exit(); }
if (isset($_POST['submit_enquiry'])) {
    $n = $conn->real_escape_string($_POST['full_name']); $p = $conn->real_escape_string($_POST['phone']);
    $z = $conn->real_escape_string($_POST['zone_name']); $pl = $conn->real_escape_string($_POST['selected_plan']);
    $a = $conn->real_escape_string($_POST['address']);
    $conn->query("INSERT INTO enquiries (full_name, phone, zone_name, selected_plan, address) VALUES ('$n','$p','$z','$pl','$a')");
    $msg = "Enquiry Saved!";
}
if (isset($_GET['convert_enq']) && ($_SESSION['user']['role'] ?? '') == 'admin') {
    $eid = (int)$_GET['convert_enq']; $e = $conn->query("SELECT * FROM enquiries WHERE id=$eid")->fetch_assoc();
    if ($e && $e['status'] == 'new') {
        $pp = strtolower(str_replace(' ', '', $e['full_name'])) . rand(10,99) . "@novafiber";
        $ex = date('Y-m-d', strtotime('+30 days'));
        $conn->query("INSERT INTO users (full_name, phone, password, role, zone_name, plan_name, pppoe_user, expiry_date, status) VALUES ('{$e['full_name']}','{$e['phone']}','cust123','customer','{$e['zone_name']}','{$e['selected_plan']}','$pp','$ex','active')");
        $conn->query("UPDATE enquiries SET status='converted' WHERE id=$eid");
        $msg = "Activated! PPPoE: $pp";
    }
}
if (isset($_POST['renew_plan']) && ($_SESSION['user']['role'] ?? '') == 'customer') {
    $uid = (int)$_SESSION['user']['id']; $pl = $conn->real_escape_string($_SESSION['user']['plan_name']);
    $ex = date('Y-m-d', strtotime('+30 days'));
    $conn->query("UPDATE users SET expiry_date='$ex', status='active' WHERE id=$uid");
    $conn->query("INSERT INTO invoices (user_id, plan_name, amount, payment_mode) VALUES ($uid,'$pl',699.00,'Online UPI/Card')");
    $_SESSION['user']['expiry_date'] = $ex; $_SESSION['user']['status'] = 'active';
    $msg = "Renewed till $ex!";
}
if (isset($_POST['raise_ticket']) && ($_SESSION['user']['role'] ?? '') == 'customer') {
    $uid = (int)$_SESSION['user']['id']; $iss = $conn->real_escape_string($_POST['issue']);
    $conn->query("INSERT INTO tickets (user_id, issue) VALUES ($uid,'$iss')");
    $msg = "Ticket Submitted!";
}
if (isset($_GET['resolve_tkt']) && in_array(($_SESSION['user']['role'] ?? ''), ['admin','staff'])) {
    $conn->query("UPDATE tickets SET status='Resolved' WHERE id=".(int)$_GET['resolve_tkt']);
    $msg = "Ticket Resolved!";
}
if (isset($_GET['cash_renew']) && in_array(($_SESSION['user']['role'] ?? ''), ['admin','staff'])) {
    $cid = (int)$_GET['cash_renew']; $ex = date('Y-m-d', strtotime('+30 days'));
    $conn->query("UPDATE users SET expiry_date='$ex', status='active' WHERE id=$cid");
    $conn->query("INSERT INTO invoices (user_id, plan_name, amount, payment_mode) VALUES ($cid,'Cash Renewal',699.00,'Cash Collected')");
    $msg = "Cash Logged & Renewed!";
}
if (isset($_GET['toggle_user']) && ($_SESSION['user']['role'] ?? '') == 'admin') {
    $conn->query("UPDATE users SET status = IF(status='active','suspended','active') WHERE id=".(int)$_GET['toggle_user']);
    header("Location: index.php"); exit();
}
$u = $_SESSION['user'] ?? null;
?>
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>NovaFiber ISP</title>
<style>
body{font-family:system-ui,sans-serif;background:#f1f5f9;margin:0;color:#0f172a}
header{background:#fff;padding:15px 25px;display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #cbd5e1}
.btn{padding:7px 12px;border-radius:6px;border:none;font-weight:600;cursor:pointer;background:#2563eb;color:#fff;text-decoration:none;display:inline-block;font-size:13px}
.btn-danger{background:#dc2626}.btn-success{background:#16a34a}
.box{max-width:1050px;margin:20px auto;padding:0 15px}
.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:15px;margin-bottom:20px}
.card{background:#fff;padding:20px;border-radius:10px;border:1px solid #cbd5e1;margin-bottom:15px;overflow-x:auto}
input,select,textarea{width:100%;padding:8px;margin:6px 0 12px;border:1px solid #cbd5e1;border-radius:6px;box-sizing:border-box}
table{width:100%;border-collapse:collapse;font-size:14px}th,td{padding:10px;border-bottom:1px solid #e2e8f0;text-align:left}
</style></head>
<body>
<header><strong style="color:#2563eb;font-size:20px">NovaFiber ISP</strong><?php if($u): ?><div><strong><?= strtoupper($u['role']) ?></strong> <a href="?logout=1" class="btn btn-danger">Logout</a></div><?php endif; ?></header>
<div class="box">
<?php if($msg): ?><div class="card" style="background:#dcfce7;color:#166534;font-weight:700"><?= $msg ?></div><?php endif; ?>
<?php if(!$u): ?>
<div class="grid">
  <div class="card"><h3>Portal & App Login</h3><form method="POST"><input name="phone" placeholder="Mobile" required><input type="password" name="password" placeholder="Password" required><button name="login" class="btn" style="width:100%">Sign In</button></form><p style="font-size:12px;color:#64748b">Admin: 9999999999 / admin123<br>Staff: 8888888888 / staff123<br>Customer: 7777777777 / cust123</p></div>
  <div class="card"><h3>New Connection Enquiry</h3><form method="POST"><input name="full_name" placeholder="Full Name" required><input name="phone" placeholder="Mobile" required><select name="zone_name" required><option value="">Select Zone</option><?php $zs=$conn->query("SELECT * FROM zones"); while($z=$zs->fetch_assoc()) echo "<option>{$z['zone_name']}</option>"; ?></select><select name="selected_plan"><?php $ps=$conn->query("SELECT * FROM plans"); while($p=$ps->fetch_assoc()) echo "<option>{$p['plan_name']} ({$p['speed_mbps']} Mbps)</option>"; ?></select><textarea name="address" placeholder="Address" required></textarea><button name="submit_enquiry" class="btn" style="width:100%">Submit</button></form></div>
</div>
<?php elseif($u['role'] == 'customer'): ?>
<div class="grid">
  <div class="card"><h2>My Plan</h2><p><strong>Plan:</strong> <?= $u['plan_name'] ?><br><strong>PPPoE:</strong> <?= $u['pppoe_user'] ?><br><strong>Expiry:</strong> <?= $u['expiry_date'] ?><br><strong>Status:</strong> <?= strtoupper($u['status']) ?></p><form method="POST"><button name="renew_plan" class="btn btn-success" style="width:100%">Renew Now (₹699)</button></form></div>
  <div class="card"><h3>Raise Complaint</h3><form method="POST"><textarea name="issue" placeholder="Describe issue..." required></textarea><button name="raise_ticket" class="btn" style="width:100%">Submit Ticket</button></form></div>
</div>
<div class="card"><h3>Payment Receipts</h3><table><tr><th>Receipt</th><th>Plan</th><th>Amount</th><th>Mode</th></tr><?php $invs=$conn->query("SELECT * FROM invoices WHERE user_id={$u['id']} ORDER BY id DESC"); while($i=$invs->fetch_assoc()) echo "<tr><td>#INV-{$i['id']}</td><td>{$i['plan_name']}</td><td>₹{$i['amount']}</td><td>{$i['payment_mode']}</td></tr>"; ?></table></div>
<?php elseif($u['role'] == 'staff'): ?>
<div class="card"><h3>Open Complaints</h3><table><tr><th>ID</th><th>Customer</th><th>Issue</th><th>Status</th><th>Action</th></tr><?php $tk=$conn->query("SELECT t.*,u.full_name FROM tickets t JOIN users u ON t.user_id=u.id ORDER BY t.id DESC"); while($t=$tk->fetch_assoc()){ $a=$t['status']!='Resolved'?"<a href='?resolve_tkt={$t['id']}' class='btn btn-success'>Resolve</a>":"Done"; echo "<tr><td>#{$t['id']}</td><td>{$t['full_name']}</td><td>{$t['issue']}</td><td>{$t['status']}</td><td>$a</td></tr>"; } ?></table></div>
<div class="card"><h3>Offline Cash Collection</h3><table><tr><th>Customer</th><th>Phone</th><th>Expiry</th><th>Action</th></tr><?php $cs=$conn->query("SELECT * FROM users WHERE role='customer'"); while($c=$cs->fetch_assoc()) echo "<tr><td>{$c['full_name']}</td><td>{$c['phone']}</td><td>{$c['expiry_date']}</td><td><a href='?cash_renew={$c['id']}' class='btn'>Log ₹699 Cash</a></td></tr>"; ?></table></div>
<?php elseif($u['role'] == 'admin'): ?>
<div class="card"><h3>NAT/SNAT IP Log Tracer</h3><form method="GET" style="display:flex;gap:10px"><input name="search_ip" placeholder="Public IP (103.44.192.88)" value="<?= htmlspecialchars($_GET['search_ip'] ?? '') ?>" style="margin:0"><button class="btn">Trace</button></form><table><tr><th>Time</th><th>Private IP:Port</th><th>Public IP:Port</th><th>PPPoE User</th></tr><?php $ipq=!empty($_GET['search_ip'])?"WHERE public_ip LIKE '%".$conn->real_escape_string($_GET['search_ip'])."%'":""; $lg=$conn->query("SELECT * FROM nat_logs $ipq ORDER BY id DESC"); while($l=$lg->fetch_assoc()) echo "<tr><td>{$l['logged_at']}</td><td>{$l['private_ip']}:{$l['private_port']}</td><td>{$l['public_ip']}:{$l['public_port']}</td><td><strong>{$l['pppoe_user']}</strong></td></tr>"; ?></table></div>
<div class="card"><h3>Enquiries</h3><table><tr><th>Name</th><th>Zone</th><th>Plan</th><th>Status</th><th>Action</th></tr><?php $eq=$conn->query("SELECT * FROM enquiries ORDER BY id DESC"); while($e=$eq->fetch_assoc()){ $a=$e['status']=='new'?"<a href='?convert_enq={$e['id']}' class='btn btn-success'>Activate</a>":"Active"; echo "<tr><td>{$e['full_name']}</td><td>{$e['zone_name']}</td><td>{$e['selected_plan']}</td><td>{$e['status']}</td><td>$a</td></tr>"; } ?></table></div>
<div class="card"><h3>Subscribers & PPPoE</h3><table><tr><th>Name</th><th>PPPoE</th><th>Expiry</th><th>Status</th><th>Control</th></tr><?php $us=$conn->query("SELECT * FROM users WHERE role='customer'"); while($c=$us->fetch_assoc()){ $b=$c['status']=='active'?'btn-danger':''; $t=$c['status']=='active'?'Suspend':'Activate'; echo "<tr><td>{$c['full_name']}</td><td>{$c['pppoe_user']}</td><td>{$c['expiry_date']}</td><td>{$c['status']}</td><td><a href='?toggle_user={$c['id']}' class='btn $b'>$t</a></td></tr>"; } ?></table></div>
<?php endif; ?>
</div></body></html>
