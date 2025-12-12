<?php
$servername = "localhost";
$username = "root";
$password = "root";
$dbname = "v_store";
$table = "item_sale";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) die("Connect fail: " . $conn->connect_error);
$conn->set_charset("utf8mb4");

function validate($data) {
    $err = [];

    if (empty($data["item_code"])) $err["item_code"] = "Item Code is required";
    elseif (!preg_match('/^[A-Za-z0-9]+$/', $data["item_code"]))
        $err["item_code"] = "No special characters";

    if (empty($data["item_name"])) $err["item_name"] = "Item Name is required";
    elseif (!preg_match('/^[A-Za-z0-9 ]+$/', $data["item_name"]))
        $err["item_name"] = "No special characters";

    if (empty($data["quantity"]) || !is_numeric($data["quantity"]))
        $err["quantity"] = "Quantity must be a number";

    if (empty($data["expried_date"]))
        $err["expried_date"] = "Expired date required";

    return $err;
}

$action = $_GET["action"] ?? "list";
$id = $_GET["id"] ?? null;
$errors = [];
$form = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $form = $_POST;
    $errors = validate($form);

    if (empty($errors)) {
        $item_code = $conn->real_escape_string($form["item_code"]);
        $item_name = $conn->real_escape_string($form["item_name"]);
        $quantity = $conn->real_escape_string($form["quantity"]);
        $expried_date = $conn->real_escape_string($form["expried_date"]);
        $note = $conn->real_escape_string($form["note"] ?? "");

        if ($form["action"] == "add") {
            $sql = "INSERT INTO $table (item_code, item_name, quantity, expried_date, note)
                    VALUES ('$item_code', '$item_name', '$quantity', '$expried_date', '$note')";
        } else {
            $id = (int)$form["id"];
            $sql = "UPDATE $table SET
                    item_code='$item_code',
                    item_name='$item_name',
                    quantity='$quantity',
                    expried_date='$expried_date',
                    note='$note'
                    WHERE id=$id";
        }

        $conn->query($sql);
        header("Location: index.php");
        exit;
    }
}

if ($action === "edit" && $id) {
    $sql = "SELECT * FROM $table WHERE id = " . (int)$id;
    $res = $conn->query($sql);
    $form = $res->fetch_assoc() ?? [];
}

if ($action === "delete" && $id) {
    $conn->query("DELETE FROM $table WHERE id = " . (int)$id);
    header("Location: index.php");
    exit;
}

$items = $conn->query("SELECT * FROM $table ORDER BY id DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>V_Store Manager</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
    <div class="nav-left">V_STORE</div>
    <div class="nav-right">
        <a href="index.php">Dashboard</a>
        <a class="active" href="index.php?action=list">Items</a>
    </div>
</nav>

<div class="wrapper">

<?php if ($action === "list"): ?>

    <h1>Sale Items</h1>
    <a class="btn-primary" href="index.php?action=create">+ Add Item</a>

    <table>
        <tr>
            <th>ID</th>
            <th>Item Code</th>
            <th>Item Name</th>
            <th>Quantity</th>
            <th>Expired</th>
            <th>Note</th>
            <th>Actions</th>
        </tr>

        <?php while ($row = $items->fetch_assoc()): ?>
        <tr>
            <td><?= $row["id"] ?></td>
            <td><?= $row["item_code"] ?></td>
            <td><?= $row["item_name"] ?></td>
            <td><?= $row["quantity"] ?></td>
            <td><?= $row["expried_date"] ?></td>
            <td><?= $row["note"] ?></td>
            <td>
                <a class="btn-edit" href="index.php?action=edit&id=<?= $row["id"] ?>">Edit</a>
                <a class="btn-delete" href="index.php?action=delete&id=<?= $row["id"] ?>"
                   onclick="return confirm('Delete this item?')">Delete</a>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>

<?php else: ?>

    <h2><?= $action === "create" ? "Add New Item" : "Edit Item #".$form["id"] ?></h2>

    <form method="post">
        <input type="hidden" name="action" value="<?= $action === "create" ? "add" : "edit" ?>">
        <?php if ($action === "edit"): ?>
            <input type="hidden" name="id" value="<?= $form["id"] ?>">
        <?php endif; ?>

        <label>Item Code</label>
        <input type="text" name="item_code" maxlength="6"
            value="<?= $form["item_code"] ?? "" ?>">
        <p class="err"><?= $errors["item_code"] ?? "" ?></p>

        <label>Item Name</label>
        <input type="text" name="item_name" maxlength="50"
            value="<?= $form["item_name"] ?? "" ?>">
        <p class="err"><?= $errors["item_name"] ?? "" ?></p>

        <label>Quantity</label>
        <input type="number" step="0.01" name="quantity"
            value="<?= $form["quantity"] ?? "" ?>">
        <p class="err"><?= $errors["quantity"] ?? "" ?></p>

        <label>Expired Date</label>
        <input type="date" name="expried_date"
            value="<?= $form["expried_date"] ?? "" ?>">
        <p class="err"><?= $errors["expried_date"] ?? "" ?></p>

        <label>Note</label>
        <textarea name="note"><?= $form["note"] ?? "" ?></textarea>

        <button class="btn-primary" type="submit">
            <?= $action === "create" ? "Add" : "Update" ?>
        </button>

        <a class="btn-secondary" href="index.php">Cancel</a>
    </form>

<?php endif; ?>

</div>

<!-- FOOTER -->
<footer>
    <p>© 2025 V_Store Management System — Built with PHP</p>
</footer>

</body>
</html>
