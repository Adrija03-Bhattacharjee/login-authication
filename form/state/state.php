<?php
// --- Connect to Database ---
$conn = mysqli_connect("localhost", "root", "", "user");
if (!$conn) die("Connection failed: " . mysqli_connect_error());

// --- Prevent Duplicate Insert on Refresh ---
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Add new state
    if (isset($_POST['add_state'])) {
        $state_name = trim($_POST['state_name']);
        if ($state_name !== '') {
            mysqli_query($conn, "INSERT INTO states (state_name) VALUES ('$state_name')");
        }
        // Redirect after insert to prevent form resubmission on refresh
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }

    // Update state
    if (isset($_POST['update_state'])) {
        $id = $_POST['id'];
        $state_name = trim($_POST['state_name']);
        $status = $_POST['status'];
        mysqli_query($conn, "UPDATE states SET state_name='$state_name', status='$status' WHERE id='$id'");
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }

     if (isset($_POST['delete_state'])) {
        $id = (int)$_POST['state_id'];
        
        $stmt = mysqli_prepare($conn, "DELETE FROM states WHERE id=?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }

    // Add city
    if (isset($_POST['save_city'])) {
        $state_id = $_POST['state_id'];
        $city_name = trim($_POST['city_name']);
        if ($city_name !== '') {
            mysqli_query($conn, "INSERT INTO cities (city_name, state_id) VALUES ('$city_name', '$state_id')");
        }
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}

// --- Get Next ID (Last ID + 1) ---
$next_id = 1;
$fetch_last = mysqli_query($conn, "SELECT MAX(id) AS last_id FROM states");
if ($row = mysqli_fetch_assoc($fetch_last)) {
    $next_id = $row['last_id'] + 1;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>State Management</title>
<style>
    body { font-family: Arial; margin: 40px; }
    input[type="text"], select { padding: 6px; }
    button { padding: 6px 10px; margin: 2px; cursor: pointer; }
    table { border-collapse: collapse; width: 80%; margin-top: 20px; }
    th, td { border: 1px solid #ccc; padding: 10px; text-align: center; }
    th { background-color: #f2f2f2; }

    /* Modal Styling */
    .modal {
        display: none; 
        position: fixed; 
        z-index: 10;
        left: 0; top: 0;
        width: 100%; height: 100%;
        background-color: rgba(0,0,0,0.4);
    }
    .modal-content {
        background: white;
        padding: 20px;
        margin: 10% auto;
        border-radius: 8px;
        width: 350px;
        text-align: center;
        box-shadow: 0 0 10px rgba(0,0,0,0.3);
    }
    .close {
        float: right;
        color: #aaa;
        font-size: 20px;
        cursor: pointer;
    }
    
    /* Delete button styling */
    .delete-btn {
        background-color: #ff4444;
        color: white;
        border: none;
    }
    .delete-btn:hover {
        background-color: #cc0000;
    }
    
    /* Confirmation modal styling */
    .confirmation-buttons {
        margin-top: 20px;
    }
    .confirm-delete {
        background-color: #ff4444;
        color: white;
        border: none;
        padding: 8px 15px;
    }
    .confirm-delete:hover {
        background-color: #cc0000;
    }
    .cancel-delete {
        background-color: #666;
        color: white;
        border: none;
        padding: 8px 15px;
    }
    .cancel-delete:hover {
        background-color: #555;
    }
</style>
</head>
<body>

<h2>Add New State</h2>
<form method="POST">
    
    <input type="text" name="state_name" placeholder="Enter State Name" required>
    <button type="submit" name="add_state">Submit</button>
</form>

<h3>State List</h3>
<table>
    <tr>
        <th>ID</th>
        <th>State Name</th>
        <th>Status</th>
        <th>Edit</th>
        <th>Add City</th>
        <th>Delete</th>
    </tr>
    <?php
    $res = mysqli_query($conn, "SELECT * FROM states ORDER BY id DESC");
    while ($row = mysqli_fetch_assoc($res)) {
    ?>
    <tr>
        <td><?= $row['id'] ?></td>
        <td><?= htmlspecialchars($row['state_name']) ?></td>
        <td><?= $row['status'] == 1 ? 'Visible' : 'Invisible' ?></td>
        <td><button onclick="openEditModal(<?= $row['id'] ?>, '<?= htmlspecialchars($row['state_name']) ?>', <?= $row['status'] ?>)">Edit</button></td>
        <td>
            <button onclick="window.location.href='city.php?state_id=<?= $row['id'] ?>'">
                Manage Cities
            </button>
        </td>
        <td>
            <button class="delete-btn" onclick="openDeleteModal(<?= $row['id'] ?>, '<?= htmlspecialchars($row['state_name']) ?>')">
                Delete
            </button>
        </td>
    </tr>
    <?php } ?>
</table>

<!-- Edit Modal -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeEditModal()">&times;</span>
        <h3>Edit State</h3>
        <form method="POST">
            <input type="hidden" name="id" id="edit_id">
            <input type="text" name="state_name" id="edit_name" placeholder="State Name" required><br><br>
            <select name="status" id="edit_status">
                <option value="1">Visible</option>
                <option value="0">Invisible</option>
            </select><br><br>
            <button type="submit" name="update_state">Save</button>
        </form>
    </div>
</div>

<!-- Add City Modal -->
<div id="cityModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeCityModal()">&times;</span>
        <h3>Add City</h3>
        <form method="POST">
            <input type="hidden" name="state_id" id="city_state_id">
            <input type="text" name="city_name" placeholder="City Name" required><br><br>
            <button type="submit" name="save_city">Add City</button>
        </form>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeDeleteModal()">&times;</span>
        <h3>Confirm Delete</h3>
        <p>Are you sure you want to delete the state: <strong id="delete_state_name"></strong>?</p>
        <p style="color: #ff4444; font-weight: bold;">
            ⚠️ Warning: This will also delete all cities associated with this state!
        </p>
        <form method="POST" id="delete_form">
            <input type="hidden" name="state_id" id="delete_state_id">
            <div class="confirmation-buttons">
                <button type="submit" name="delete_state" class="confirm-delete">Yes, Delete</button>
                <button type="button" onclick="closeDeleteModal()" class="cancel-delete">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditModal(id, name, status) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_name').value = name;
    document.getElementById('edit_status').value = status;
    document.getElementById('editModal').style.display = 'block';
}
function closeEditModal() {
    document.getElementById('editModal').style.display = 'none';
}

function openCityModal(stateId) {
    document.getElementById('city_state_id').value = stateId;
    document.getElementById('cityModal').style.display = 'block';
}
function closeCityModal() {
    document.getElementById('cityModal').style.display = 'none';
}

function openDeleteModal(id, name) {
    document.getElementById('delete_state_id').value = id;
    document.getElementById('delete_state_name').textContent = name;
    document.getElementById('deleteModal').style.display = 'block';
}

function closeDeleteModal() {
    document.getElementById('deleteModal').style.display = 'none';
}

// close modal if clicked outside
window.onclick = function(event) {
    if (event.target == document.getElementById('editModal')) closeEditModal();
    if (event.target == document.getElementById('cityModal')) closeCityModal();
    if (event.target == document.getElementById('deleteModal')) closeDeleteModal();
}

function manageCities(stateId) {
    window.location.href = 'city.php?state_id=' + stateId;
}
</script>

</body>
</html>