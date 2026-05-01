<?php
session_start();
$conn = new PDO("mysql:host=localhost;dbname=student_ai_platform", "root", "");

/* API KEY (O'ZINGNIKINI QO'Y) */
$apiKey = "sk-xxxxx";

/* REGISTER */
if(isset($_POST['register'])){
    $name = $_POST['name'];
    $email = $_POST['email'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO users(name,email,password) VALUES(?,?,?)");
    $stmt->execute([$name,$email,$password]);
}

/* LOGIN */
if(isset($_POST['login'])){
    $stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
    $stmt->execute([$_POST['email']]);
    $user = $stmt->fetch();

    if($user && password_verify($_POST['password'],$user['password'])){
        $_SESSION['user'] = $user;
    }
}

/* AI TEST GENERATE */
if(isset($_POST['generate_ai'])){
    $prompt = "5 ta matematika test savoli variantlari bilan tuz (A,B,C,D)";

    $data = [
        "model" => "gpt-4o-mini",
        "messages" => [
            ["role"=>"user","content"=>$prompt]
        ]
    ];

    $options = [
        "http"=>[
            "header"=>"Content-Type: application/json\r\nAuthorization: Bearer $apiKey\r\n",
            "method"=>"POST",
            "content"=>json_encode($data)
        ]
    ];

    $context = stream_context_create($options);
    $result = file_get_contents("https://api.openai.com/v1/chat/completions", false, $context);
    $response = json_decode($result,true);

    $ai_text = $response['choices'][0]['message']['content'] ?? "Xatolik";
}

/* TEST SUBMIT */
if(isset($_POST['submit_test'])){
    $score = 0;
    $total = count($_POST['answers']);

    foreach($_POST['answers'] as $qid => $answer){
        $stmt = $conn->prepare("SELECT correct_answer FROM questions WHERE id=?");
        $stmt->execute([$qid]);
        $correct = $stmt->fetch();

        if($answer == $correct['correct_answer']){
            $score++;
        }
    }

    /* DB ga yoz */
    $stmt = $conn->prepare("INSERT INTO results(user_id,test_id,score,total_questions) VALUES(?,?,?,?)");
    $stmt->execute([$_SESSION['user']['id'],1,$score,$total]);

    $message = "Natija: $score / $total";
}

/* STATISTIKA */
$stats = [];
if(isset($_SESSION['user'])){
    $stmt = $conn->prepare("SELECT COUNT(*) as total_tests, AVG(score) as avg_score FROM results WHERE user_id=?");
    $stmt->execute([$_SESSION['user']['id']]);
    $stats = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html>
<head>
<script src="https://cdn.tailwindcss.com"></script>
<title>AI Test Platform</title>
</head>

<body class="bg-gray-100 p-5">

<div class="max-w-3xl mx-auto bg-white p-5 rounded-xl shadow">

<?php if(!isset($_SESSION['user'])): ?>

<h2 class="text-xl font-bold mb-3">Login / Register</h2>

<form method="POST" class="mb-4">
<input name="name" placeholder="Name" class="border p-2 w-full mb-2">
<input name="email" placeholder="Email" class="border p-2 w-full mb-2">
<input name="password" type="password" placeholder="Password" class="border p-2 w-full mb-2">
<button name="register" class="bg-blue-500 text-white px-4 py-2 rounded">Register</button>
</form>

<form method="POST">
<input name="email" placeholder="Email" class="border p-2 w-full mb-2">
<input name="password" type="password" placeholder="Password" class="border p-2 w-full mb-2">
<button name="login" class="bg-green-500 text-white px-4 py-2 rounded">Login</button>
</form>

<?php else: ?>

<h2 class="text-xl font-bold">Salom, <?= $_SESSION['user']['name'] ?></h2>
<a href="?logout=1" class="text-red-500">Logout</a>

<!-- STAT -->
<div class="mt-4 bg-gray-200 p-3 rounded">
<p>📊 Testlar soni: <?= $stats['total_tests'] ?? 0 ?></p>
<p>⭐ O‘rtacha ball: <?= round($stats['avg_score'] ?? 0,2) ?></p>
</div>

<!-- AI -->
<h3 class="mt-4 font-bold">🤖 AI Test Generator</h3>
<form method="POST">
<button name="generate_ai" class="bg-purple-500 text-white px-3 py-2 rounded">Generate</button>
</form>

<?php if(isset($ai_text)): ?>
<div class="bg-gray-100 p-3 mt-2"><?= nl2br($ai_text) ?></div>
<?php endif; ?>

<!-- TEST -->
<h3 class="mt-4 font-bold">📝 Test</h3>
<form method="POST">
<?php
$stmt = $conn->query("SELECT * FROM questions LIMIT 5");
foreach($stmt as $q):
?>
<p><?= $q['question'] ?></p>
<label><input type="radio" name="answers[<?= $q['id'] ?>]" value="A"> <?= $q['option_a'] ?></label><br>
<label><input type="radio" name="answers[<?= $q['id'] ?>]" value="B"> <?= $q['option_b'] ?></label><br>
<label><input type="radio" name="answers[<?= $q['id'] ?>]" value="C"> <?= $q['option_c'] ?></label><br>
<label><input type="radio" name="answers[<?= $q['id'] ?>]" value="D"> <?= $q['option_d'] ?></label><br>
<hr>
<?php endforeach; ?>

<button name="submit_test" class="bg-blue-600 text-white px-4 py-2 rounded">Yuborish</button>
</form>

<?php if(isset($message)): ?>
<div class="mt-3 bg-green-200 p-2"><?= $message ?></div>
<?php endif; ?>

<?php endif; ?>

</div>
</body>
</html>