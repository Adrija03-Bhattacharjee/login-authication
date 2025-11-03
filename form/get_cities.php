<?php
// Include database connection
include('db.php');

if (isset($_GET['state_id'])) {
    $state_id = (int)$_GET['state_id'];
    
    // Fetch cities for the selected state
    $city_query = "SELECT * FROM cities WHERE state_id = $state_id ORDER BY city_name";
    $city_result = $conn->query($city_query);
    
    $options = '<option value="">Select City</option>';
    
    if ($city_result->num_rows > 0) {
        while ($city = $city_result->fetch_assoc()) {
            $options .= "<option value='{$city['id']}'>{$city['city_name']}</option>";
        }
    } else {
        $options .= '<option value="">No cities available</option>';
    }
    
    echo $options;
}

$conn->close();
?>