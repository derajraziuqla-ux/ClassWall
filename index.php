
<?php
session_start();

// Count page visits
$_SESSION['visits'] = ($_SESSION['visits'] ?? 0) + 1;

// Connect to database
require 'db.php';

// Get remembered name
$rememberedName = $_COOKIE['author'] ?? '';

// Process the remember name checkbox
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    if (isset($_POST['remember'])) {

        // Save name for 30 days
        setcookie('author', $_POST['author'], time() + (86400 * 30), '/');

    } else {

        // Delete the cookie if checkbox is not checked
        setcookie('author', '', time() - 3600, '/');

    }
}


// Check if the form was submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $author = trim($_POST['author']);
    $body = trim($_POST['body']);

    // Check that fields are not empty
    if ($author != '' && $body != '') {

        // Prepare SQL statement
        $sql = "INSERT INTO messages (author, body)
                VALUES (:author, :body)";

        $stmt = $pdo->prepare($sql);

        // Insert the values
        $stmt->execute([
        ':author' => $author,
        ':body' => $body
        ]);

        // Redirect after successful posting
        header("Location: index.php");
        exit;
    }
}

$search = $_GET['search'] ?? '';

if ($search != '') {

    // Search by author or message content
    $sql = "SELECT * FROM messages
            WHERE author ILIKE :search
            OR body ILIKE :search
            ORDER BY created_at DESC";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([':search' => '%' . $search . '%']);

} else {

    // Show all messages if no search keyword
    $sql = "SELECT * FROM messages ORDER BY created_at DESC";

    $stmt = $pdo->query($sql);
}

$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html>
<head>
    <title>ClassWall Message Board</title>
</head>
<body>

    <h1>ClassWall</h1>
    <p>A simple class message board.</p>

    <p>
        You have visited this page
        <?php echo $_SESSION['visits']; ?> times.
    </p>

    <hr>

    <h2>Post a Message</h2>

    <form method="POST" action="index.php">

        <label>Your Name:</label><br>
        <input
            type="text"
            name="author"
            value="<?php echo htmlspecialchars($rememberedName); ?>"
            required
        >

        <br><br>

        <label>Your Message:</label><br>
        <textarea name="body" required></textarea>

        <br><br>

        <input type="checkbox" name="remember">
        <label>Remember my name</label>

        <br><br>

        <button type="submit">Post Message</button>

    </form>

    <hr>

    <h2>Search Messages</h2>


<hr>

<h2>Class Messages</h2>

<?php foreach ($messages as $message): ?>

    <div>
        <h3>
            <?php echo htmlspecialchars($message['author'], ENT_QUOTES, 'UTF-8'); ?>
        </h3>

        <p>
            <?php echo nl2br(htmlspecialchars($message['body'], ENT_QUOTES, 'UTF-8')); ?>
        </p>

        <small>
            <?php echo $message['created_at']; ?>
        </small>
    </div>

    <hr>

<?php endforeach; ?>

    <form method="GET" action="index.php">
        <input type="text" name="search" placeholder="Search messages...">
        <button type="submit">Search</button>
    </form>

</body>
</html>
