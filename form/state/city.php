<?php
// --- Connect to Database ---
$conn = mysqli_connect("localhost", "root", "", "user");
if (!$conn) die("Connection failed: " . mysqli_connect_error());

// Get current state ID from URL
$current_state_id = isset($_GET['state_id']) ? (int)$_GET['state_id'] : 1;

// Handle state change
if (isset($_POST['change_state'])) {
    $current_state_id = (int)$_POST['state_id'];
    header("Location: city.php?state_id=" . $current_state_id);
    exit();
}

// Add new city
if (isset($_POST['add_city'])) {
    $city_name = trim($_POST['city_name']);
    $state_id = (int)$_POST['state_id'];
    
    if ($city_name !== '') {
        // Use prepared statement to prevent SQL injection
        $stmt = mysqli_prepare($conn, "INSERT INTO cities (city_name, state_id) VALUES (?, ?)");
        mysqli_stmt_bind_param($stmt, "si", $city_name, $state_id);
        mysqli_stmt_execute($stmt);
    }
    header("Location: city.php?state_id=" . $state_id);
    exit();
}

// Update city
if (isset($_POST['update_city'])) {
    $city_id = (int)$_POST['city_id'];
    $city_name = trim($_POST['city_name']);
    
    if ($city_name !== '') {
        $stmt = mysqli_prepare($conn, "UPDATE cities SET city_name=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, "si", $city_name, $city_id);
        mysqli_stmt_execute($stmt);
    }
    header("Location: city.php?state_id=" . $current_state_id);
    exit();
}

// Delete city
if (isset($_POST['delete_city'])) {
    $city_id = (int)$_POST['city_id'];
    
    $stmt = mysqli_prepare($conn, "DELETE FROM cities WHERE id=?");
    mysqli_stmt_bind_param($stmt, "i", $city_id);
    mysqli_stmt_execute($stmt);
    
    header("Location: city.php?state_id=" . $current_state_id);
    exit();
}

// Get all states for dropdown
$states_result = mysqli_query($conn, "SELECT * FROM states ORDER BY state_name");

// Get current state info
$current_state = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM states WHERE id = $current_state_id"));

// Get cities for current state
$cities_result = mysqli_query($conn, "SELECT * FROM cities WHERE state_id = $current_state_id ORDER BY city_name");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>City Management - <?= htmlspecialchars($current_state['state_name']) ?></title>
<style>
    body { font-family: Arial; margin: 40px; }
    input[type="text"], select { padding: 6px; margin: 5px; }
    button { padding: 6px 10px; margin: 2px; cursor: pointer; }
    table { border-collapse: collapse; width: 80%; margin-top: 20px; }
    th, td { border: 1px solid #ccc; padding: 10px; text-align: center; }
    th { background-color: #f2f2f2; }
    
    .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
    .state-selector { display: flex; align-items: center; gap: 10px; }
    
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

<div class="header">
    <h2>City</h2>
    <div class="state-selector">
        <form method="POST" style="display: inline;">
            <select name="state_id" onchange="this.form.submit()">
                <?php 
                mysqli_data_seek($states_result, 0); // Reset pointer
                while ($state = mysqli_fetch_assoc($states_result)): ?>
                    <option value="<?= $state['id'] ?>" <?= $state['id'] == $current_state_id ? 'selected' : '' ?>>
                        <?= htmlspecialchars($state['state_name']) ?> 
                        (<?= $state['status'] == 1 ? 'Visible' : 'Invisible' ?>)
                    </option>
                <?php endwhile; ?>
            </select>
            <input type="hidden" name="change_state" value="1">
        </form>
        <button onclick="openAddCityModal()">Add New City</button>
    </div>
</div>

<!-- Current State Info -->
<div style="background: #f9f9f9; padding: 15px; border-radius: 5px; margin-bottom: 20px;">
    <h3>Current State: <?= htmlspecialchars($current_state['state_name']) ?></h3>
    <p><strong>State ID:</strong> <?= $current_state['id'] ?> | 
       <strong>Status:</strong> <?= $current_state['status'] == 1 ? 'Visible' : 'Invisible' ?></p>
</div>

<!-- Cities Table -->
<h3>Cities in <?= htmlspecialchars($current_state['state_name']) ?></h3>
<?php if (mysqli_num_rows($cities_result) > 0): ?>
<table>
    <tr>
        <th>City ID</th>
        <th>City Name</th>
        <th>State ID</th>
        <th>State Name</th>
        <th>State Status</th>
        <th>Actions</th>
    </tr>
    <?php 
    mysqli_data_seek($cities_result, 0); // Reset pointer
    while ($city = mysqli_fetch_assoc($cities_result)): ?>
    <tr>
        <td><?= $city['id'] ?></td>
        <td><?= htmlspecialchars($city['city_name']) ?></td>
        <td><?= $city['state_id'] ?></td>
        <td><?= htmlspecialchars($current_state['state_name']) ?></td>
        <td><?= $current_state['status'] == 1 ? 'Visible' : 'Invisible' ?></td>
        <td>
            <button onclick="openEditCityModal(<?= $city['id'] ?>, '<?= htmlspecialchars($city['city_name']) ?>')">Edit</button>
            <button class="delete-btn" onclick="openDeleteCityModal(<?= $city['id'] ?>, '<?= htmlspecialchars($city['city_name']) ?>')">Delete</button>
        </td>
    </tr>
    <?php endwhile; ?>
</table>
<?php else: ?>
    <p>No cities found for this state. Click "Add New City" to add cities.</p>
<?php endif; ?>

<!-- Add City Modal -->
<div id="addCityModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeAddCityModal()">&times;</span>
        <h3>Add New City to <?= htmlspecialchars($current_state['state_name']) ?></h3>
        <form method="POST">
            <input type="hidden" name="state_id" value="<?= $current_state_id ?>">
            <input type="text" name="city_name" placeholder="Enter City Name" required style="width: 80%;"><br><br>
            <button type="submit" name="add_city">Add City</button>
            <button type="button" onclick="closeAddCityModal()">Cancel</button>
        </form>
    </div>
</div>

<!-- Edit City Modal -->
<div id="editCityModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeEditCityModal()">&times;</span>
        <h3>Edit City</h3>
        <form method="POST">
            <input type="hidden" name="city_id" id="edit_city_id">
            <input type="text" name="city_name" id="edit_city_name" placeholder="City Name" required style="width: 80%;"><br><br>
            <button type="submit" name="update_city">Update City</button>
            <button type="button" onclick="closeEditCityModal()">Cancel</button>
        </form>
    </div>
</div>

<!-- Delete City Confirmation Modal -->
<div id="deleteCityModal" class="modal">
    <div class="modal-content">
        <span class="close" onclick="closeDeleteCityModal()">&times;</span>
        <h3>Confirm Delete City</h3>
        <p>Are you sure you want to delete the city: <strong id="delete_city_name"></strong>?</p>
        <form method="POST" id="delete_city_form">
            <input type="hidden" name="city_id" id="delete_city_id">
            <div class="confirmation-buttons">
                <button type="submit" name="delete_city" class="confirm-delete">Yes, Delete</button>
                <button type="button" onclick="closeDeleteCityModal()" class="cancel-delete">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openAddCityModal() {
    document.getElementById('addCityModal').style.display = 'block';
}

function closeAddCityModal() {
    document.getElementById('addCityModal').style.display = 'none';
}

function openEditCityModal(cityId, cityName) {
    document.getElementById('edit_city_id').value = cityId;
    document.getElementById('edit_city_name').value = cityName;
    document.getElementById('editCityModal').style.display = 'block';
}

function closeEditCityModal() {
    document.getElementById('editCityModal').style.display = 'none';
}

function openDeleteCityModal(cityId, cityName) {
    document.getElementById('delete_city_id').value = cityId;
    document.getElementById('delete_city_name').textContent = cityName;
    document.getElementById('deleteCityModal').style.display = 'block';
}

function closeDeleteCityModal() {
    document.getElementById('deleteCityModal').style.display = 'none';
}

// Close modal if clicked outside
window.onclick = function(event) {
    if (event.target == document.getElementById('addCityModal')) {
        closeAddCityModal();
    }
    if (event.target == document.getElementById('editCityModal')) {
        closeEditCityModal();
    }
    if (event.target == document.getElementById('deleteCityModal')) {
        closeDeleteCityModal();
    }
}
</script>

</body>
</html>