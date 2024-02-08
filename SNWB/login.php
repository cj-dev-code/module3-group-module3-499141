<?php
// load session
session_start();
// Make a new session token if one doesn't exist
if (!isset($_SESSION['token'])) $_SESSION['token'] = bin2hex(random_bytes(32));
?>


<!DOCTYPE html>
<html lang="en">
<head><title>Login</title></head>
<body>
    <!-- Self-Submitting Form to handle Logins -->
    <form action="<?php echo htmlentities($_SERVER['PHP_SELF']); ?>" method="POST">
        <input type="hidden" name="token" value="<?php echo $_SESSION['token'];?>">
        <p>
            <label for="username">Username:</label>
            <input type="text" name="username" id="username">
            <input type="text" name="password" id="password">
        </p>
        <p>
            <input type="submit" name="login" value="Login">
        </p>
    </form>

    <!-- Registration Re-Router -->
    <form action="register.php" method="POST">
            <input type="submit" name="register" value="Register">
    </form>
</body>
</html>


<?php
// Handles Self-Submitting Form
if (isset($_POST["login"]) && isset($_POST['username']) && isset($_POST['password'])){
    // Check for XSS
    if(!hash_equals($_SESSION['token'], $_POST['token'])){
        die("Request forgery detected");
    }
    // Get username and password from user.
    $username = $_POST['username'];
    $password = $_POST['password'];

    // [FILTER INPUT]
    if (($username == "") || ($password == "")){
        prinf("Please enter a username and password to log in.");exit;}
    if( !preg_match('/^[\w_\-]+$/', $_POST['username']) ){ echo "Invalid username";exit;}
    //https://stackoverflow.com/questions/8297995/filter-var-for-password
    // "[^27] There is no need for sanitizing your password as you need to hash it anyway." 
    // [END]

    
    // Make mysqli
    include 'database.php';

    // Get login information and inject into unique variables
    $stmt = $mysqli->prepare("select userid, username, hash from credential");
    if(!$stmt){
        printf("Query Prep Failed: %s\n", $mysqli->error);
        exit;
    }
    $stmt->execute();
    $stmt->bind_result($UNIQUE_2_userid, $UNIQUE_0_username, $UNIQUE_1_hash);

    // Find matching user credentials
    while($stmt->fetch()){
        if (($username == $UNIQUE_0_username) && password_verify($password, $UNIQUE_1_hash)){
            // Log in.
            $_SESSION['username'] = $username;
            $_SESSION['userid'] = $UNIQUE_2_userid;
            header('Location: view.php');
            $stmt->close();
            exit;
        }
    }
    // No credentials found. Say so.
    printf("Invalid username or passsword. Please try again.");
    $stmt->close();
}
?>