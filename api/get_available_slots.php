<?php
require_once "../config/db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    echo json_encode(["status" => "error", "message" => "Invalid request"]);
    exit;
}

$therapist_id = intval($_POST["therapist_id"] ?? 0);
$date         = $_POST["date"] ?? "";
$service_id   = intval($_POST["service_id"] ?? 0);

if ($therapist_id <= 0 || $service_id <= 0 || $date === "") {
    echo json_encode(["status" => "error", "message" => "Missing parameters"]);
    exit;
}

/* Get service duration */
$svc = $conn->prepare("SELECT duration FROM services WHERE service_id = ?");
$svc->bind_param("i", $service_id);
$svc->execute();
$svc_result = $svc->get_result();

if ($svc_result->num_rows !== 1) {
    echo json_encode(["status" => "error", "message" => "Invalid service"]);
    exit;
}

$service = $svc_result->fetch_assoc();
$duration = intval($service["duration"]);
$svc->close();

/* Get therapist availability for the date */
$avail = $conn->prepare(
    "SELECT start_time, end_time 
     FROM availability 
     WHERE therapist_id = ? AND date = ?"
);
$avail->bind_param("is", $therapist_id, $date);
$avail->execute();
$avail_result = $avail->get_result();

if ($avail_result->num_rows === 0) {
    echo json_encode(["status" => "success", "slots" => []]);
    exit;
}

/* Get already booked appointments for that therapist and date */
$booked = $conn->prepare(
    "SELECT start_time, end_time 
     FROM appointments 
     WHERE therapist_id = ? 
       AND appointment_date = ?
       AND status IN ('pending','confirmed','completed')"
);
$booked->bind_param("is", $therapist_id, $date);
$booked->execute();
$booked_result = $booked->get_result();

$booked_slots = [];
while ($row = $booked_result->fetch_assoc()) {
    $booked_slots[] = $row;
}
$booked->close();

$available_slots = [];

while ($row = $avail_result->fetch_assoc()) {
    $start = strtotime($row["start_time"]);
    $end   = strtotime($row["end_time"]);

    while (($start + $duration * 60) <= $end) {
        $slot_start = date("H:i:s", $start);
        $slot_end   = date("H:i:s", $start + $duration * 60);

        $conflict = false;
        foreach ($booked_slots as $b) {
            $b_start = strtotime($b["start_time"]);
            $b_end   = strtotime($b["end_time"]);

            if (
                ($start < $b_end) &&
                (($start + $duration * 60) > $b_start)
            ) {
                $conflict = true;
                break;
            }
        }

        if (!$conflict) {
            $available_slots[] = [
                "start_time" => $slot_start,
                "end_time"   => $slot_end
            ];
        }

        $start += $duration * 60;
    }
}

echo json_encode([
    "status" => "success",
    "slots"  => $available_slots
]);

$conn->close();
?>
