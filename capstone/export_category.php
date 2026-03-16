<?php include 'db.php';

// 3. SET HEADERS FOR DOWNLOAD
$filename = "categories_export_" . date('Ymd') . ".csv";

// Set headers to force download as an Excel-compatible CSV file
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

// 4. CREATE FILE POINTER AND OUTPUT HEADERS
$output = fopen('php://output', 'w');

// Define the column headings (Exclude the 'Actions' column)
fputcsv($output, array('ID', 'Category Name', 'Description'));

// 5. FETCH DATA FROM DATABASE
$query = "SELECT id_category, name, description FROM tbl_category ORDER BY id_category ASC";
$result = $conn->query($query);

// 6. LOOP THROUGH DATA AND WRITE TO FILE
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        // fputcsv writes the row array to the output file
        fputcsv($output, $row);
    }
} else {
    // If no data is found
    fputcsv($output, array('No categories found.'));
}

// 7. CLEANUP AND EXIT
fclose($output);
$conn->close();
exit;

?>