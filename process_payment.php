<?php
include 'db.php';
include 'header.php'; // header.php includes session_start() and db.php

// Ensure student is logged in
$student_id = $_SESSION['student_id'] ?? null;
if (!$student_id) {
    header("Location: login.php");
    exit;
}

// Fetch student info
$stmt = $conn->prepare("SELECT * FROM students WHERE id=?");
$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

if (!$student) {
    die("Student not found.");
}

// Fetch school account
$school_account = '';
if (!empty($student['school_name'])) {
    $stmt_school = $conn->prepare("SELECT school_account FROM schools WHERE school_name = ?");
    $stmt_school->bind_param("s", $student['school_name']);
    $stmt_school->execute();
    $school_result = $stmt_school->get_result();
    $school = $school_result->fetch_assoc();
    $school_account = $school['school_account'] ?? 'Not found';
}

// Get student email
$email = $student['email'] ?? '';

$message = '';
$payment_id = null;

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize inputs
    $fee_type = $conn->real_escape_string($_POST['fee_type'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);

    if (empty($fee_type) || $amount <= 0) {
        $message = "❌ Please select a fee type and enter a valid amount.";
    } else {
        // Insert payment into database
        $stmt = $conn->prepare("INSERT INTO payments 
            (student_id, full_name, phone_number, fee_type, amount, school_account, status, created_at, email)
            VALUES (?, ?, ?, ?, ?, ?, 'pending', NOW(), ?)");
        $stmt->bind_param(
            "isssdss",
            $student_id,
            $student['full_name'],
            $student['phone_number'],
            $fee_type,
            $amount,
            $school_account,
            $email
        );

        if ($stmt->execute()) {
            $payment_id = $conn->insert_id;
            $message = "✅ Payment submitted successfully! Your payment is pending approval.";
        } else {
            $message = "❌ Error processing payment: " . $conn->error;
        }
    }
}
?>

<div class="container mt-5">
    <?php if ($message): ?>
        <div class="alert <?php echo strpos($message, 'successfully') !== false ? 'alert-success' : 'alert-danger'; ?> text-center">
            <?php echo $message; ?>
        </div>
        <?php if ($payment_id): ?>
            <div class="text-center">
                <a href="receipt.php?payment_id=<?php echo $payment_id; ?>" class="btn btn-primary">View Receipt</a>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <h3>💳 Make a Payment</h3>
    <form action="process_payment.php" method="post">
        <input type="hidden" name="student_id" value="<?php echo $student['id']; ?>">

        <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input type="text" class="form-control" value="<?php echo htmlspecialchars($student['full_name']); ?>" readonly>
        </div>

        <div class="mb-3">
            <label class="form-label">School</label>
            <input type="text" class="form-control" value="<?php echo htmlspecialchars($student['school_name']); ?>" readonly>
        </div>

        <div class="mb-3">
            <label class="form-label">School Account Number</label>
            <input type="text" class="form-control" value="<?php echo htmlspecialchars($school_account); ?>" readonly>
        </div>

        <div class="mb-3">
            <label class="form-label">Account Number</label>
            <input type="text" class="form-control" value="<?php echo htmlspecialchars($student['account_number']); ?>" readonly>
        </div>

        <div class="mb-3">
            <label class="form-label">Phone Number</label>
            <input type="text" class="form-control" value="<?php echo htmlspecialchars($student['phone_number']); ?>" readonly>
        </div>

        <!-- Payment Inputs -->
        <div class="mb-3">
            <label class="form-label">Select Fee Type</label>
            <select name="fee_type" class="form-control" required>
                <option value="">-- Select Fee --</option>
                <option value="Registration">Registration Fee</option>
                <option value="Penalty">Penalty Fee</option>
                <option value="Monthly">Monthly Fee</option>
                <option value="Yearly">Yearly Fee</option>
                <option value="Other">Other</option>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label">Amount (Birr)</label>
            <input type="number" name="amount" class="form-control" required min="1">
        </div>

        <button type="submit" class="btn btn-success">Submit Payment</button>
    </form>

    <div class="text-center mt-3">
        <a href="dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
    </div>
</div>
