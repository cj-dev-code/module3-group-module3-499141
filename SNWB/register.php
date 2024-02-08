<?php
// make a session and a token if there isn't one already
session_start();
if (!isset($_SESSION['token'])) $_SESSION['token'] = bin2hex(random_bytes(32)); 

// make a mysqli connection
require 'database.php';


if (isset($_POST['register']) && isset($_POST['username']) && isset($_POST['password']) && isset($_POST['password_confirmation'])){
    // Detect XSS
    if(!hash_equals($_SESSION['token'], $_POST['token'])){
        die("Request forgery detected");
    }

    // Get information from form
    $username = $_POST['username'];
    $password = $_POST['password'];
    $password_confirmation = $_POST['password_confirmation'];

    // FILTER INPUT
    if (($username == "") || ($password == "")){
        prinf("Please enter a username and password to register.");
        exit;
    }
    if( !preg_match('/^[\w_\-]+$/', $username) ){
        printf("Please simplify your username and try again. Too many special characters.");
        exit;
    }
    // https://stackoverflow.com/questions/8297995/filter-var-for-password
    // "[^27] There is no need for sanitizing your password as you need to hash it anyway." 
    // [END]

    // [ENSURE USERNAME IS FREE]
    $stmt = $mysqli->prepare("select username from credential");
    if(!$stmt){
        printf("Query Prep Failed: %s\n", $mysqli->error);
        exit;
    }
    $stmt->execute(); $stmt->bind_result($UNIQUE_0_username);
    while($stmt->fetch()){
        if ($username == $UNIQUE_0_username){
            printf("We're sorry, but that username is already taken. Please try another.");
            exit;
        }
    }
    $stmt->close();
    // [END]

    // [ENSURE PASSWORDS MATCH]
    if (!($password == $password_confirmation)){
        printf("Passwords don't match! Try again!");
        $_POST = array();
        exit;
    }
    // [END]
    
    // [Hash the password and insert new credential into database]
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $mysqli->prepare("insert into credential (username, hash) values (?, ?)");
    if (!$stmt){
        printf("Query Prep Failed: %s\n", $mysqli->error);
	    exit;
    }
    $stmt->bind_param('ss', $username, $hash);$stmt->execute();
    $stmt->close();
    // [END]

    // Thank the user for registering and reroute to login page.
    printf("Thanks for registering! Now, log in.");
    header('Refresh: 2; URL=http://ec2-54-208-38-36.compute-1.amazonaws.com/module_3/login.php');
}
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
            <input type="text" name="password_confirmation" id="password_confirmation">
        </p>
        <p>
            <input type="submit" name="register" value="Register">
        </p>
    </form>
</body>
</html>
