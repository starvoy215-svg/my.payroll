<?php
include "exam_db.php";

// Create a sample exam
$exam_title = "Sample Fill-in-the-Blanks Exam";
$exam_desc = "A collection of 10 organized fill-in-the-blank questions covering various topics.";

$query = "INSERT INTO exams (title, description) VALUES ('$exam_title', '$exam_desc')";
mysqli_query($exam_connect, $query);
$exam_id = mysqli_insert_id($exam_connect);

// Questions array: each with text and answers (comma-separated for multiple)
$questions = [
    ["The capital of France is ___.", "Paris"],
    ["Water boils at ___ degrees Celsius at sea level.", "100"],
    ["The largest planet in our solar system is ___.", "Jupiter"],
    ["The chemical symbol for gold is ___.", "Au"],
    ["Shakespeare wrote the play ___ Romeo and Juliet.", "Romeo and Juliet"],
    ["The human body has ___ bones.", "206"],
    ["The color of the sky on a clear day is ___.", "blue"],
    ["The first president of the United States was ___.", "George Washington"],
    ["The square root of 16 is ___.", "4"],
    ["The Great Wall is located in ___.", "China"]
];

foreach ($questions as $q) {
    $question_text = mysqli_real_escape_string($exam_connect, $q[0]);
    $answers = json_encode(array_map('trim', explode(',', $q[1])));
    $insert_q = "INSERT INTO questions (exam_id, question_text, blanks) VALUES ($exam_id, '$question_text', '$answers')";
    mysqli_query($exam_connect, $insert_q);
}

echo "Sample exam and 10 questions inserted successfully.";
?>