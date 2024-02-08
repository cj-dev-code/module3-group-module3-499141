<?php
// Make a session and a mysqli connection. Add a token if needed
include 'database.php';
session_start();
if (!isset($_SESSION['token'])) $_SESSION['token'] = bin2hex(random_bytes(32)); 


// [Set user greeting text]
if (!isset($_SESSION['userid']) || !isset($_SESSION['username'])){
    $welcome_text = "Welcome, Guest!";
}
else{
    $welcome_text = "Welcome, ".htmlentities($_SESSION['username'].'!');
}
// [END]

// [HANDLE LOGOUTS]
if (isset($_POST['logout'])){
    session_destroy();
    header('Location: login.php');
    exit;
}
// [END]

// [CSRF SAFETY]
if (isset($_POST['save_story']) || isset($_POST['delete_story']) 
|| isset($_POST['save_comment']) || isset($_POST['view_story'])){
    if(!hash_equals($_SESSION['token'], $_POST['token'])){
        die("Request forgery detected");
    }
}
// [END]


// [HANDLE AUTHOR SELECTION]
if (isset($_POST['view_stories'])){
    $_SESSION['stories_by'] = $_POST['userid'];
}
if (isset($_POST['view_comments'])){
    $_SESSION['comments_by'] = $_POST['userid'];
}
// [END]

// [SELECT STORY]
if (isset($_POST['view_story'])){
    $stmt = $mysqli->prepare("select * from story where id=?");
    if (!$stmt){ printf("Query Prep Failed: %s\n", $mysqli->error); exit; }
    $stmt->bind_param('i', $_POST['story_id']); 
    $stmt->execute();
    $_SESSION['story'] = $stmt->get_result()->fetch_assoc();
    $stmt->close(); unset($_SESSION['comment']);
    $comments_available=False;
}
//[END]

// [SAVE STORY]
if (isset($_POST['save_story'])){
    // FILTER INPUT
    if (strlen($_POST['story_title']) < 1) printf("Story requires a title. Try again.");
    elseif( !filter_var($_POST['story_link'], FILTER_VALIDATE_URL)){
        printf("Invalid Link. Try again.");}
    elseif (strlen($_POST['story_body']) < 1) printf("Story requires a body. Try again.");
    
    // If the user clicked "New Story"
    elseif ($_SESSION['story']['id']==0){
        // Add a new story with the set contents.
        $stmt = $mysqli->prepare("insert into story (ownerid, title, link, body) values (?, ?, ?, ?)");
        if (!$stmt){ printf("Query Prep Failed: %s\n", $mysqli->error); exit; }
        $stmt->bind_param('isss', $_SESSION['userid'], $_POST['story_title'], $_POST['story_link'], $_POST['story_body']);$stmt->execute(); 
        $UNIQUE_3_id = $stmt->insert_id;$stmt->close();

        // Add a "New Comment" comment to the new story.        
        $stmt = $mysqli->prepare("insert into comment (ownerid, storyid, title, body) values (?, ?, ?, ?)");
        if (!$stmt){ printf("Query Prep Failed: %s\n", $mysqli->error); exit; }
        // bind_param requires variables for all but first parameter. Prepare variables.
        $root_uid = 0;$UNIQUE_3_id=$UNIQUE_3_id; $insert_title="New Comment"; $insert_body="";
        $stmt->bind_param('iiss', $root_uid, $UNIQUE_3_id, $insert_title, $insert_body);
        $stmt->execute();$stmt->close(); 
        
        // Unselect the story
        unset($_SESSION['story']);
    }
    // The user is editing a story
    else{
        // Update the current story with the set contents.
        $stmt = $mysqli->prepare("update story set title=?, link=?, body=? where id=?");
        if (!$stmt){ printf("Query Prep Failed: %s\n", $mysqli->error); exit; }
        $stmt->bind_param('sssi', $_POST['story_title'], $_POST['story_link'], $_POST['story_body'], $_SESSION['story']['id']);
        $stmt->execute();$stmt->close();
        
        // Unselect the story
        unset($_SESSION['story']);
    }
}
// [DELETE STORY]
if (isset($_POST['delete_story'])){
    // find and delete the story
    $stmt = $mysqli->prepare("delete from story where id=?");
    if (!$stmt){ printf("Query Prep Failed: %s\n", $mysqli->error); exit; }
    $stmt->bind_param('i', $_SESSION['story']['id']);
    $stmt->execute();$stmt->close();

    // Unselect the story and comment. Disable the comment section.
    unset($_SESSION['story']);unset($_SESSION['comment']);
    $comments_available = False;
}
// [END]

// [SAVE COMMENT]
if (isset($_POST['save_comment'])){
    // FILTER INPUT
    if (strlen($_POST['comment_title']) < 1) printf("Comment requires a title. Try again.");
    else if (strlen($_POST['comment_body']) < 1) printf("Comment requires a body. Try again.");

    // If the user clicked "New Comment"
    elseif ($_SESSION['comment']['ownerid']==0){ // userid=0 because root only comments "New Comment" comment.
        // Add a "New Comment" comment to the new story.
        $stmt = $mysqli->prepare("insert into comment (ownerid, storyid, title, body) values (?, ?, ?, ?)");
        if (!$stmt){ printf("Query Prep Failed: %s\n", $mysqli->error); exit; }
        // bind_param requires variables for all but first parameter. Prepare variables.
        $stmt->bind_param('iiss', $_SESSION['userid'], $_SESSION['story']['id'], $_POST['comment_title'], $_POST['comment_body']);
        $stmt->execute();$stmt->close();

        // Unselect the Comment
        unset($_SESSION['comment']);
        }
    // The user is editing a commment.
    else{
        // Update the current story with the set contents.
        $stmt = $mysqli->prepare("update comment set title=?, body=? where id=?");
        if (!$stmt){ printf("Query Prep Failed: %s\n", $mysqli->error); exit; }
        $stmt->bind_param('ssi', $_POST['comment_title'], $_POST['comment_body'], $_SESSION['comment']['id']);
        $stmt->execute();$stmt->close();

        // Unselect the Comment
        unset($_SESSION['comment']);
    }
}
// [END]
// [DELETE COMMENT]
if (isset($_POST['delete_comment'])){
    $stmt = $mysqli->prepare("delete from comment where id=?");
    if (!$stmt){ printf("Query Prep Failed: %s\n", $mysqli->error); exit; }
    $stmt->bind_param('i', $_SESSION['comment']['id']);
    $stmt->execute();$stmt->close();

    // Unselect the Comment
    unset($_SESSION['comment']);
}
// [END]

// [INITIALIZE STORY VARIABLES]
if (!isset($_SESSION['story'])){ $_SESSION['story'] = array("id"=>-1, "title"=>"No Story Selected", "link"=>"","body"=>"","ownerid"=>-1);}
// user_owns_story toggles editing page features. If a new story, True. Else, require that the story belongs to the user.
$user_owns_story = (isset($_SESSION['userid']) && (($_SESSION['story']['id']==0) || ($_SESSION['story']['ownerid']==$_SESSION['userid'])));
// [END]

// [AUTHOR MANAGEMENT]
// Get Story authors
$stmt = $mysqli->prepare("select distinct userid, username from credential join story on userid=story.ownerid");
if (!$stmt){ printf("Query Prep Failed: %s\n", $mysqli->error); exit; }
$stmt->execute(); $authors = $stmt->get_result();
// Get Comment authors
$stmt = $mysqli->prepare("select distinct userid, username from credential join comment on userid=comment.ownerid where storyid=?");
$stmt->bind_param('i', $_SESSION['story']['id']);
if (!$stmt){ printf("Query Prep Failed: %s\n", $mysqli->error); exit; }
$stmt->execute(); $c_authors = $stmt->get_result();

// If "any" story/comment author selected, set to -1.
if (!isset($_SESSION['stories_by'])){ $_SESSION['stories_by'] = -1;}
if (!isset($_SESSION['comments_by'])){ $_SESSION['comments_by'] = -1;}
// [END]

// [STORY MANAGEMENT]
// [LOAD ALL STORIES]
// Load by a specific author
if ($_SESSION['stories_by'] >= 0){
    $stmt = $mysqli->prepare("select id, title, username from credential join story on userid=story.ownerid where ownerid=?");
    if (!$stmt){ printf("Query Prep Failed: %s\n", $mysqli->error); exit; }
    $stmt->bind_param('i', $_SESSION['stories_by']);
    
    // Unselect the current story and comment;
    unlink($_SESSION['story']);
    unlink($_SESSION['comment']);
}
// Load by any author
else{
    $stmt = $mysqli->prepare("select id, title, username from credential join story on userid=story.ownerid");
    if (!$stmt){ printf("Query Prep Failed: %s\n", $mysqli->error); exit; }
    
    // Unselect the current story and comment;
    unlink($_SESSION['story']);
    unlink($_SESSION['comment']);
}
$stmt->execute(); $stories = $stmt->get_result();
// [END]
// [END STORY MANAGEMENT]



// [COMMENT MANAGEMENT]
// [LOAD COMMENTS]
// Load comments only if a story is selected
if (isset($_SESSION['story']) && ($_SESSION['story']['id'] > 0)){
    // Load comments by specific user
    if ($_SESSION['comments_by']>=0){
        //$stmt = $mysqli->prepare("select * from comment where storyid=? and (ownerid=? or ownerid=0)");
        $stmt = $mysqli->prepare("select * from credential join comment on userid=comment.ownerid where storyid=? and (ownerid=?)");
        if (!$stmt){ printf("Query Prep Failed: %s\n", $mysqli->error); exit; }
        $stmt->bind_param('ii', $_SESSION['story']['id'], $_SESSION['comments_by']);
        
    }
    // Load comments by any user
    else{
        $stmt = $mysqli->prepare("select * from credential join comment on userid=comment.ownerid where storyid=?");
        if (!$stmt){ printf("Query Prep Failed: %s\n", $mysqli->error); exit; }
        $stmt->bind_param('i', $_SESSION['story']['id']); 
    }

    $stmt->execute();$comments = $stmt->get_result();
    $stmt->close();
    
    // Enable the comment section
    $comments_available = True;
}
// If no story is selected, say so and disable the comment section
else{
$comments = array(array('id'=>-1, 'title'=>"No Story Selected"));
$comments_available = False;
}
// [END]

// [SELECT COMMENT]
if (isset($_POST['view_comment'])){
    // Get the information of the selected comment by id.
    $stmt = $mysqli->prepare("select * from comment where id=?");
    if (!$stmt){ printf("Query Prep Failed: %s\n", $mysqli->error); exit; }
    $stmt->bind_param('i', $_POST['comment_id']); $stmt->execute();
    $_SESSION['comment'] = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}
// [END]

// [INITIALIZE COMMENT DATA]
if (!isset($_SESSION['comment'])) {
    $_SESSION['comment'] = array("id"=>-1, "ownerid"=>-1, "storyid"=>-1, "title"=>"No Comment Selected", "body"=>"");
}
$user_owns_comment = (isset($_SESSION['userid']) && (($_SESSION['comment']['ownerid']==0) || ($_SESSION['comment']['ownerid']==$_SESSION['userid'])));
// [END COMMENT MANAGEMENT]
?>



<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset="utf-8">
    <link rel="stylesheet" href="styles.css" type="text/css">
    <!-- Simple News Website-->
    <title>SNWB</title>
</head>

<body>
<!-- login/logout button -->
<form action="<?php echo htmlentities($_SERVER['PHP_SELF']); ?>" method="POST">
	<p>
		<input type="submit" name = "logout" value="<?php echo (isset($_SESSION['userid'])) ? 'Logout' : 'Login';?>">
	</p>
</form>

<!-- Welcome the user -->
<p><?=$welcome_text?></p>

<!-- CREATIVE PORTION: AUTHOR SELECTION -->
<div class="box">
<!-- Select Story Author -->
<h4>SELECT STORY AUTHOR</h4>
<form method = "post" action = "<?php echo htmlentities($_SERVER['PHP_SELF']); ?>">
    <input type="hidden" name="token" value="<?php echo $_SESSION['token'];?>">
    <!-- Selection box populated with story names. -->
    <select class="select" name = "userid" MULTIPLE SIZE = 6>
        <option value = -1>Any Author</option>
        <?php foreach ($authors as $row): ?>
        <?php if ($row['userid']==0) continue; ?> <!-- Skip root. Root isn't an author.-->
        <option value = <?=$row['userid'];?>><?=htmlentities($row['username']);?></option>
        <?php endforeach; ?>
    </select>
    <input type = "submit" name = "view_stories" value = "Select">
</form>
<br>
<!-- Select Comment Author-->
<h4>SELECT COMMENT AUTHOR</h4>
<form method = "post" action = "<?php echo htmlentities($_SERVER['PHP_SELF']); ?>">
    <input type="hidden" name="token" value="<?php echo $_SESSION['token'];?>">
    <!-- Selection box populated with story names. -->
    <select class="select" name = "userid" MULTIPLE SIZE = 6>
        <option value = -1>Any Author</option>
        <?php foreach ($c_authors as $row): ?>
        <?php if ($row['userid']==0) continue; ?><!-- Skip root. Root isn't an author.-->
        <option value = <?=$row['userid'];?>><?=htmlentities($row['username']);?></option>
        <?php endforeach; ?>
    </select>
    <input type = "submit" name = "view_comments" value = "Select">
</form>

</div>
<!-- STORIES -->
<div class="box">
<h4>SELECT STORY</h4>

    <!-- Selection -->
    <form method = "post" action = "<?php echo htmlentities($_SERVER['PHP_SELF']); ?>">
        <input type="hidden" name="token" value="<?php echo $_SESSION['token'];?>">
        <!-- Selection box populated with story names. -->
        <select class="select" name = "story_id" MULTIPLE SIZE = 6>
            <?php foreach ($stories as $row): ?>
            <option value = <?=$row['id'];?>><?php echo ($row['username']=="root") ? "": '['.$row['username'].'] ';?><?=htmlentities($row['title']);?></option>
            <?php endforeach; ?>
        </select>
        <input type = "submit" name = "view_story" value = "Select">
    </form>
    <!-- Content --> 
    <form method = "post" action = "<?php echo htmlentities($_SERVER['PHP_SELF']); ?>" >
        <input type="hidden" name="token" value="<?php echo $_SESSION['token'];?>">
        <label>Title:</label><br>
        <input class='textbox' type="text" name="story_title" value="<?=htmlentities($_SESSION['story']['title']);?>" <?php echo ($user_owns_story) ? "": "readonly"; ?>><br>
        <label>Link:</label><br>
        <input class='textbox' type="text" name="story_link" value="<?=htmlentities($_SESSION['story']['link']);?>" <?php echo ($user_owns_story) ? "": "readonly"; ?>><br>
        <label>Body:</label><br>
        <textarea class="tallbox" rows=8 cols=35 style="resize: none;" name="story_body" <?php echo ($user_owns_story) ? "": "readonly"; ?>><?=htmlentities($_SESSION['story']['body']);?></textarea>
        
        <input type="submit" name="save_story" value="Save" <?php echo ($user_owns_story) ? "": "hidden"; ?>>
        <input type="submit" name="delete_story" value="Delete" <?php echo ($user_owns_story && ($_SESSION['story']['id']!=0)) ? "": "hidden"; ?>>
    </form>
</div>

<div class="box">
    <!-- COMMENTS -->
    <h4>COMMENTS</h4>
    <!-- Comment Selection--> 
    <form method = "post" action = "<?php echo htmlentities($_SERVER['PHP_SELF']); ?>">
        <input type="hidden" name="token" value="<?php echo $_SESSION['token'];?>">
        <!-- Selection box populated with comment names. -->
        <select class="select" name = "comment_id" MULTIPLE SIZE = 6>
            <?php foreach ($comments as $row): ?>
            <option value = <?=$row['id'];?>><?php echo ($row['ownerid']==0 || $row['id']==-1) ? "": '['.$row['username'].'] ';?><?=htmlentities($row['title']);?></option>
            <?php endforeach; ?>
        </select>
        <input type = "submit" name = "view_comment" value = "Select" <?php echo ($comments_available) ? "": "hidden"; ?>>
    </form>
    <!-- Comment editing --> 
    <form method = "post" action = "<?php echo htmlentities($_SERVER['PHP_SELF']); ?>">
        <input type="hidden" name="token" value="<?php echo $_SESSION['token'];?>">
        <label>Title:</label><br>
        <input class='textbox' type="text" name="comment_title" value="<?=htmlentities($_SESSION['comment']['title']);?>" <?php echo ($user_owns_comment) ? "": "readonly"; ?>><br>
        <label>Body:</label><br>
        <textarea class="tallbox" rows=10 cols=35 style="resize: none;" name="comment_body" <?php echo ($user_owns_comment) ? "": "readonly"; ?>><?=htmlentities($_SESSION['comment']['body']);?></textarea>
        <input type="submit" name="save_comment" value="Save" <?php echo ($user_owns_comment) ? "": "hidden"; ?>>
        <input type="submit" name="delete_comment" value="Delete" <?php echo ($user_owns_comment && ($_SESSION['comment']['ownerid']!=0)) ? "": "hidden"; ?>>
    </form>
</div>

</body>
</html>



