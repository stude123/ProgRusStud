let correctAnswer = 2;

function answer(num) {
    if (num === correctAnswer) {
        fetch("result.php?type=correct");
    } else {
        fetch("result.php?type=wrong");
    }

    window.location = "result.php";
}