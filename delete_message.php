<?php
	session_start();
	
	require("functions.php");
	
	if(empty($_POST['s']))
	{
		$_SESSION['page_url']=get_url();
	}
	
	record_activity("Private messaging system");
	
	$thread_id=0;
	$post_id=-1;
	$title="";
	$body="";
	
	$forum_name=get_forum_name();
	$stylesheet=get_stylesheet();
	
	$forum_logo=get_forum_logo();
	
	$init=get_initialization_status();
	
	if($init !== true || empty($_SESSION['user_id']))
	{
		die("<script type=\"text/javascript\">window.location = 'index.php'</script>");
	}
	
	if(!empty($_GET['thread_id']))
	{
		$thread_id=intval(preg_replace("/[^0-9]/","",$_GET['thread_id']));
	}
	if(!empty($_POST['thread_id']))
	{
		$thread_id=intval(preg_replace("/[^0-9]/","",$_POST['thread_id']));
	}
	if(empty($thread_id))
	{
		die("<script type=\"text/javascript\">window.location = 'private_messages.php'</script>");
	}
	if(isset($_GET['post_id']))
	{
		$post_id=intval(preg_replace("/[^0-9]/","",$_GET['post_id']));
	}
	if(isset($_POST['post_id']))
	{
		$post_id=intval(preg_replace("/[^0-9\-]/","",$_POST['post_id']));
	}
	
	$thread_info=get_private_message($thread_id);
	
	if($thread_info["User1"] != $_SESSION['user_id'] && $thread_info["User2"] != $_SESSION['user_id'])
	{
		die("<script type=\"text/javascript\">window.location = 'private_messages.php'</script>");
	}
	
	$post=$thread_info["Posts"][$post_id];
	
	if($post["User"] != $_SESSION['user_id'])
	{
		die("<script type=\"text/javascript\">window.location = 'view_pm.php?thread_id=$thread_id'</script>");
	}
	
	$body=$post["Text"];
	
	if(!empty($_POST['s']))
	{
		$deletion_time=time();
		
		$body.="\n\n[i]This post was deleted by [b]" . get_username($_SESSION['user_id']) . "[/b] on " . print_date($deletion_time) . ", " . print_tz_offset() . "[/i]";
		
		$thread_info["Posts"][$post_id]["Text"]=$body;
		$thread_info["Posts"][$post_id]["Deleted"]=1;
		
		$db=new SQLite3("/var/www/lef-db/database.sqlite",SQLITE3_OPEN_READWRITE);
		
		$query=$db->prepare("UPDATE privatemessages SET lastpost = ?,posts = ? WHERE threadid = ?");
		$query->bindValue(1,$deletion_time,SQLITE3_INTEGER);
		$query->bindValue(2,serialize($thread_info["Posts"]),SQLITE3_TEXT);
		$query->bindValue(3,$thread_info,SQLITE3_INTEGER);
		$result=$query->execute();
		if($result !== false)
		{
			$good=true;
		}
		else
		{
			$good=false;
		}
		$query->close();
		
		$db->close();
		
		if($good === true)
		{
			echo("<p><b>Message deleted <span style=\"color:#00FF00;\">SUCCESSFULLY</span></b>. You can <a href=\"view_pm.php?thread_id=$thread_id\">go back to the thread</a>, <a href=\"private_messages.php\">go back to your inbox</a>, or <a href=\"index.php\">go home</a>.<br>After five seconds, you will be automatically redirected to the thread.</p>");
			die("<script type=\"text/javascript\">setTimeout(function() { window.location = \"view_pm.php?thread_id=$thread_id\"; },5000)</script>");
		}
		else
		{
			echo("<p><b>Message deletion <span style=\"color:#FF0000;\">FAILED</span></b>. There was an <b>internal error</b>. Please try again later.</p>");
		}
	}
?>
<html>
<head>
<title><?php echo $forum_name; ?> - Delete Private Message</title>
<link rel="stylesheet" href="<?php echo $stylesheet; ?>">
</head>
<body>
<?php if(!empty($forum_logo)) { echo("<p><img src=\"avatars/$forum_logo\" alt=\"Low End Forum Logo\" style=\"border:0px;\"></p>"); } ?>
<h1 style="text-decoration:underline;"><?php echo $forum_name; ?></h1>
<table>
<tr>
<td><?php display_header(); ?></td>
</tr>
</table>
<h2>Delete Message In Thread "<?php echo $thread_info["Title"]; ?>"</h2>
<form method="post" action="delete_message.php">
<input type="hidden" name="thread_id" value="<?php echo $thread_id; ?>">
<input type="hidden" name="post_id" value="<?php echo $post_id; ?>">
<input type="checkbox" name="s" value="y"> Confirm deletion of this message<br><br>
<input type="submit" value="Delete message">
</form>
</body>
</html>