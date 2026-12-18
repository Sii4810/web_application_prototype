<?php
require_once __DIR__ . '/db_connect.php';
require_once 'auth_check.php';

start_secure_session();
requireLogin();

$account_id = $_SESSION['account_id'];

$stmt = $conn->prepare("SELECT name, email FROM account WHERE account_id = ?");
$stmt->bind_param("i", $account_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name']);
    $email = trim($_POST['email']);

    $stmt = $conn->prepare("
        UPDATE account
        SET name = ?, email = ?
        WHERE account_id = ?
    ");

    $stmt->bind_param("ssi", $name, $email, $account_id);

    if ($stmt->execute()) {

        $_SESSION['name'] = $name;
        $_SESSION['email'] = $email;

        $message = "Profile updated successfully!";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Profile</title>

    <style>

    body{
        font-family: Arial, sans-serif;
        background:#f5f5f5;
        padding:20px;
    }

    .container{
        max-width:600px;
        margin:auto;
        background:white;
        padding:20px;
        border-radius:10px;
    }

    input{
        width:100%;
        padding:10px;
        margin-bottom:15px;
    }

    button{
        padding:10px 20px;
        background:orange;
        color:white;
        border:none;
    }

    .success{
        color:green;
    }

    </style>

</head>
<body>

<div class="container">

<h2>Edit Profile</h2>

<?php if($message): ?>
<p class="success"><?php echo $message; ?></p>
<?php endif; ?>

<form method="POST">

<label>Name</label>
<input type="text"
       name="name"
       value="<?= htmlspecialchars($user['name']) ?>"
       required>

<label>Email</label>
<input type="email"
       name="email"
       value="<?= htmlspecialchars($user['email']) ?>"
       required>

<button type="submit">
    Save Changes
</button>

</form>

<br>

<a href="member_dashboard.php">
    Back to Dashboard
</a>

</div>

</body>
</html>