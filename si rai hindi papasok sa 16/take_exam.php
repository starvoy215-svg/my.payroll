<?php
session_start();
include "exam_db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$employee_id = $_SESSION['user_id'];
$message = '';
$show_results = false;
$results_data = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['start_exam'])) {
        $exam_id = (int)$_POST['exam_id'];
        // Check if already attempted
        $check = mysqli_query($exam_connect, "SELECT id FROM attempts WHERE exam_id = $exam_id AND employee_id = $employee_id AND completed_at IS NULL");
        if (mysqli_num_rows($check) == 0) {
            mysqli_query($exam_connect, "INSERT INTO attempts (exam_id, employee_id) VALUES ($exam_id, $employee_id)");
        }
        $attempt_id = mysqli_insert_id($exam_connect) ?: mysqli_fetch_assoc($check)['id'];
        header("Location: take_exam.php?attempt=$attempt_id");
        exit();
    } elseif (isset($_POST['submit_answers'])) {
        $attempt_id = (int)$_POST['attempt_id'];
        $answers = $_POST['answers']; // array of question_id => answer
        $score = 0;
        $total = count($answers);
        $results_data = [];
        foreach ($answers as $qid => $ans) {
            $qid = (int)$qid;
            $ans = mysqli_real_escape_string($exam_connect, trim($ans));
            $query = mysqli_query($exam_connect, "SELECT question_text, blanks FROM questions WHERE id = $qid");
            $q_data = mysqli_fetch_assoc($query);
            $correct_answers = json_decode($q_data['blanks'], true);
            $is_correct = in_array(strtolower($ans), array_map('strtolower', $correct_answers));
            mysqli_query($exam_connect, "INSERT INTO answers (attempt_id, question_id, answer_text, is_correct) VALUES ($attempt_id, $qid, '$ans', " . (int)$is_correct . ")");
            if ($is_correct) $score++;
            $results_data[] = [
                'question' => $q_data['question_text'],
                'your_answer' => $ans,
                'correct_answers' => $correct_answers,
                'is_correct' => $is_correct
            ];
        }
        mysqli_query($exam_connect, "UPDATE attempts SET completed_at = NOW(), score = $score WHERE id = $attempt_id");
        $show_results = true;
    }
}

// Get available exams
$exams = mysqli_query($exam_connect, "SELECT * FROM exams");

// If taking exam
$attempt_id = $_GET['attempt'] ?? null;
$exam_data = null;
if ($attempt_id) {
    $attempt = mysqli_fetch_assoc(mysqli_query($exam_connect, "SELECT * FROM attempts WHERE id = $attempt_id AND employee_id = $employee_id"));
    if ($attempt && !$attempt['completed_at']) {
        $exam_id = $attempt['exam_id'];
        $exam_data = mysqli_fetch_assoc(mysqli_query($exam_connect, "SELECT * FROM exams WHERE id = $exam_id"));
        $questions = mysqli_query($exam_connect, "SELECT * FROM questions WHERE exam_id = $exam_id");
    } else {
        $message = "Invalid or completed attempt.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Take Exam</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .exam { margin-bottom: 20px; }
        input { margin: 5px 0; }
    </style>
</head>
<body>
    <h1>Fill in the Blanks Exam</h1>
    <?php if ($message) echo "<p>$message</p>"; ?>

    <?php if (!$attempt_id) { ?>
        <h2>Available Exams</h2>
        <?php while ($exam = mysqli_fetch_assoc($exams)) { ?>
            <div class="exam">
                <h3><?php echo $exam['title']; ?></h3>
                <p><?php echo $exam['description']; ?></p>
                <form method="POST">
                    <input type="hidden" name="exam_id" value="<?php echo $exam['id']; ?>">
                    <button type="submit" name="start_exam">Start Exam</button>
                </form>
            </div>
        <?php } ?>
    <?php } else { ?>
        <h2><?php echo $exam_data['title']; ?></h2>
        <form method="POST">
            <input type="hidden" name="attempt_id" value="<?php echo $attempt_id; ?>">
            <?php $i=1; while ($q = mysqli_fetch_assoc($questions)) { ?>
                <p><?php echo $i . ". " . $q['question_text']; ?></p>
                <input type="text" name="answers[<?php echo $q['id']; ?>]" placeholder="Fill in the blank" required>
            <?php $i++; } ?>
            <button type="submit" name="submit_answers">Submit Exam</button>
        </form>
    <?php } ?>

    <?php if ($show_results) { ?>
        <h2>Exam Results</h2>
        <p>Your Score: <?php echo $score; ?> / <?php echo $total; ?></p>
        <div>
            <?php $i=1; foreach ($results_data as $res) { ?>
                <div style="margin-bottom: 10px; padding: 10px; border: 1px solid #ccc;">
                    <p><strong><?php echo $i . ". " . $res['question']; ?></strong></p>
                    <p>Your Answer: <span style="color: <?php echo $res['is_correct'] ? 'green' : 'red'; ?>;"><?php echo htmlspecialchars($res['your_answer']); ?></span></p>
                    <p>Correct Answers: <?php echo implode(', ', $res['correct_answers']); ?></p>
                    <p><em><?php echo $res['is_correct'] ? 'Correct' : 'Incorrect'; ?></em></p>
                </div>
            <?php $i++; } ?>
        </div>
        <a href="take_exam.php">Take Another Exam</a>
    <?php } ?>
</body>
</html>