<?php
require_once "config.php";
require_once "auth.php";

// Only committee or admin can view attendance
if($_SESSION['position'] != 'Committee' && $_SESSION['position'] != 'Admin'){
    header("location: dashboard.php");
    exit;
}

// Search filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$where = "";
if(!empty($search)){
    $searchEscaped = mysqli_real_escape_string($link, $search);
    $where = " AND (s.studentName LIKE '%$searchEscaped%' OR s.studentID LIKE '%$searchEscaped%' OR e.eventName LIKE '%$searchEscaped%')";
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

$countQuery = "SELECT COUNT(*) as total FROM attendance a
               JOIN event_registration er ON a.registrationID = er.registrationID
               JOIN student s ON a.studentID = s.studentID
               JOIN event e ON a.eventID = e.eventID
               WHERE 1=1 $where";
$countRes = mysqli_query($link, $countQuery);
$totalRows = mysqli_fetch_assoc($countRes)['total'];
$totalPages = ceil($totalRows / $limit);

$query = "SELECT a.attendanceID, a.attendanceStatus, a.volunteer, a.points, a.checkInTime,
                 s.studentID, s.studentName, e.eventID, e.eventName, e.eventDate
          FROM attendance a
          JOIN event_registration er ON a.registrationID = er.registrationID
          JOIN student s ON a.studentID = s.studentID
          JOIN event e ON a.eventID = e.eventID
          WHERE 1=1 $where
          ORDER BY a.checkInTime DESC
          LIMIT $offset, $limit";
$result = mysqli_query($link, $query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Attendance Records - FK Student Club</title>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <script>tailwind.config = { theme: { extend: { fontFamily: { sans: ['Manrope'] }, colors: { primary: '#2563eb' } } } }</script>
    <style>body { font-family: 'Manrope', sans-serif; background: #f8fafc; }</style>
</head>
<body class="p-8">
<div class="max-w-7xl mx-auto bg-white rounded-lg shadow p-6">
    <h1 class="text-2xl font-bold mb-4">Attendance Records</h1>
    
    <!-- Search Form -->
    <form method="GET" class="mb-6 flex gap-2">
        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search by student name, ID or event name..." class="flex-1 border rounded p-2">
        <button type="submit" class="bg-primary text-white px-4 py-2 rounded">Search</button>
        <?php if($search): ?>
            <a href="view_attendance.php" class="bg-gray-300 text-gray-700 px-4 py-2 rounded">Reset</a>
        <?php endif; ?>
    </form>
    
    <?php if(mysqli_num_rows($result) > 0): ?>
        <div class="overflow-x-auto">
            <table class="w-full border-collapse border">
                <thead class="bg-gray-100">
                    <tr>
                        <th class="border p-2 text-left">Student Name</th>
                        <th class="border p-2 text-left">Student ID</th>
                        <th class="border p-2 text-left">Event</th>
                        <th class="border p-2 text-left">Event Date</th>
                        <th class="border p-2 text-left">Status</th>
                        <th class="border p-2 text-left">Volunteer</th>
                        <th class="border p-2 text-left">Points</th>
                        <th class="border p-2 text-left">Check-in Time</th>
                        <th class="border p-2 text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = mysqli_fetch_assoc($result)): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="border p-2"><?php echo htmlspecialchars($row['studentName']); ?></td>
                            <td class="border p-2"><?php echo htmlspecialchars($row['studentID']); ?></td>
                            <td class="border p-2"><?php echo htmlspecialchars($row['eventName']); ?></td>
                            <td class="border p-2"><?php echo $row['eventDate']; ?></td>
                            <td class="border p-2">
                                <span class="px-2 py-1 rounded text-xs font-bold <?php 
                                    if($row['attendanceStatus'] == 'On time') echo 'bg-green-100 text-green-700';
                                    elseif($row['attendanceStatus'] == 'Late') echo 'bg-yellow-100 text-yellow-700';
                                    else echo 'bg-red-100 text-red-700';
                                ?>"><?php echo $row['attendanceStatus']; ?></span>
                            </td>
                            <td class="border p-2"><?php echo $row['volunteer'] ? 'Yes' : 'No'; ?></td>
                            <td class="border p-2"><?php echo $row['points']; ?></td>
                            <td class="border p-2"><?php echo $row['checkInTime'] ? date('d/m/Y H:i', strtotime($row['checkInTime'])) : '-'; ?></td>
                            <td class="border p-2 text-center">
                                <a href="edit_attendance.php?id=<?php echo $row['attendanceID']; ?>" class="text-blue-600 hover:underline">Edit</a> |
                                <a href="delete_attendance.php?id=<?php echo $row['attendanceID']; ?>" class="text-red-600 hover:underline" onclick="return confirm('Delete this attendance record?')">Delete</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if($totalPages > 1): ?>
        <div class="mt-4 flex justify-between items-center">
            <span class="text-sm text-gray-500">Showing <?php echo ($offset+1); ?> – <?php echo min($offset+$limit, $totalRows); ?> of <?php echo $totalRows; ?></span>
            <div class="flex gap-2">
                <?php if($page > 1): ?>
                    <a href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>" class="px-3 py-1 border rounded hover:bg-gray-100">Previous</a>
                <?php else: ?>
                    <span class="px-3 py-1 border rounded text-gray-400">Previous</span>
                <?php endif; ?>
                <?php if($page < $totalPages): ?>
                    <a href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>" class="px-3 py-1 border rounded hover:bg-gray-100">Next</a>
                <?php else: ?>
                    <span class="px-3 py-1 border rounded text-gray-400">Next</span>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
        
    <?php else: ?>
        <div class="text-center py-8 text-gray-500">No attendance records found.</div>
    <?php endif; ?>
    
    <div class="mt-6 text-center">
        <a href="attendance_management.php" class="bg-primary text-white px-4 py-2 rounded">Back to Attendance Management</a>
        <a href="add_attendance.php" class="ml-2 bg-green-600 text-white px-4 py-2 rounded">Add New Attendance</a>
    </div>
</div>
</body>
</html>