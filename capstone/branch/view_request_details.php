<?php
session_start();
include '../db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
// If the admin is viewing this, branch_id might not be in their session.
// We fetch the request by ID first to be safe.
$sql_req = "SELECT id, request_id, title, status, created_at, priority, notes, approved_at, rejected_reason, branch_id 
            FROM stock_requests 
            WHERE id = ?";
$stmt_req = $conn->prepare($sql_req);
$stmt_req->bind_param("i", $id);
$stmt_req->execute();
$request = $stmt_req->get_result()->fetch_assoc();

if (!$request) {
    echo "<p style='color:red; padding:20px;'>Error: Request #$id not found in database.</p>";
    exit;
}

// 2. Fetch Request Items
$sql_items = "SELECT p.name, sri.quantity 
              FROM stock_request_items sri 
              JOIN product p ON sri.product_id = p.id_prod 
              WHERE sri.request_id = ?";
$stmt_items = $conn->prepare($sql_items);
$stmt_items->bind_param("i", $id);
$stmt_items->execute();
$items = $stmt_items->get_result();
?>

<div style="margin-bottom: 20px; border-bottom: 2px dashed #eee; padding-bottom: 15px;">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
        <span style="font-weight: bold; font-size: 1.1em; color: #494fff;">#<?= $request['request_id'] ?></span>
        <span style="font-size: 0.85em; color: #666;"><?= date('M d, Y h:i A', strtotime($request['created_at'])) ?></span>
    </div>
    <div style="font-weight: 600; font-size: 1.2em; margin-bottom: 5px;"><?= htmlspecialchars($request['title']) ?></div>
    <div style="display: flex; gap: 10px; margin-top: 10px;">
        <span style="font-size: 12px; padding: 3px 10px; border-radius: 20px; background: #eee;">Priority: <?= ucfirst($request['priority']) ?></span>
        <span style="font-size: 12px; padding: 3px 10px; border-radius: 20px; background: #e0f2fe; color: #0369a1;">Status: <?= ucfirst($request['status']) ?></span>
    </div>
</div>

<table style="width:100%; border-collapse: collapse; font-family: sans-serif;">
    <thead>
        <tr style="border-bottom: 2px solid #333;">
            <th style="text-align: left; padding: 8px 0;">Description</th>
            <th style="text-align: right; padding: 8px 0;">Qty</th>
        </tr>
    </thead>
    <tbody>
        <?php while($row = $items->fetch_assoc()): ?>
        <tr style="border-bottom: 1px solid #eee;">
            <td style="padding: 12px 0;"><?= htmlspecialchars($row['name']) ?></td>
            <td style="padding: 12px 0; text-align: right; font-weight: bold;"><?= $row['quantity'] ?></td>
        </tr>
        <?php endwhile; ?>
    </tbody>
</table>

<?php if(!empty($request['notes'])): ?>
<div style="margin-top: 20px; padding: 10px; background: #f9fafb; border-radius: 6px; font-size: 0.9em;">
    <strong style="display: block; margin-bottom: 5px; font-size: 0.8em; color: #666; text-transform: uppercase;">Notes:</strong>
    <?= nl2br(htmlspecialchars($request['notes'])) ?>
</div>
<?php endif; ?>




<?php if ($request['status'] === 'rejected'): ?>
    <div style="margin-top: 20px; padding: 15px; background: #fef2f2; border-left: 4px solid #dc2626; border-radius: 4px;">
        <strong style="color: #991b1b; font-size: 13px;">REJECTION REASON:</strong>
        <p style="margin: 5px 0 0; color: #b91c1c;">
            <?= htmlspecialchars($request['rejected_reason'] ?? 'No reason specified.') ?>
        </p>
    </div>
<?php endif; ?>

<?php if (($request['status'] === 'approved' || $request['status'] === 'completed') && !empty($request['approved_at'])): ?>
    <div style="margin-top: 20px; padding: 10px; font-size: 12px; color: #6b7280; text-align: center; border-top: 1px solid #eee;">
        Approved on <?= date('M d, Y h:i A', strtotime($request['approved_at'])) ?>
    </div>
<?php endif; ?>



<?php 
// Add this check: Only show if status is shipped AND user is NOT an admin
if ($request['status'] === 'shipped' && $_SESSION['position'] !== 'admin'): 
?>
    <div style="margin-top: 20px; padding: 15px; background: #f0fdf4; border-radius: 8px; text-align: center; border: 1px solid #bbf7d0;">
        <p style="margin-bottom: 10px; color: #166534; font-weight: 600;">
            Items have arrived! Verify the list above then click below.
        </p>
        <a href="accept_delivery.php?id=<?= $request['id'] ?>" 
           class="btn-accept" 
           onclick="return confirm('Confirm receipt of items? This will update your local stock.')"
           style="background: #10b981; color: white; padding: 10px 20px; border-radius: 6px; text-decoration: none; display: inline-block; font-weight: bold;">
            📥 Confirm & Receive Stock
        </a>
    </div>
<?php endif; ?>

<?php if ($request['status'] === 'shipped' && $_SESSION['position'] === 'admin'): ?>
    <div style="margin-top: 20px; padding: 15px; background: #eff6ff; border-radius: 8px; text-align: center; border: 1px solid #bfdbfe;">
        <p style="margin-bottom: 0; color: #1e40af; font-weight: 600;">
            🚚 This request is currently in transit to the branch.
        </p>
    </div>
<?php endif; ?>

