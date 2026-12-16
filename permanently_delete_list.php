<?php
	session_start();
	
	require("functions.php");
	
	if(empty($_POST['s']))
	{
		$_SESSION['page_url']=get_url();
	}
	
	record_activity("Item list edit page");
	
	$list_id=0;
	$list_info=array();
	$topic_info=array();
	
	$forum_name=get_forum_name();
	$stylesheet=get_stylesheet();
	
	$forum_logo=get_forum_logo();
	
	$init=get_initialization_status();
	
	if($init !== true || empty($_SESSION['user_id']))
	{
		die("<script type=\"text/javascript\">window.location = 'index.php'</script>");
	}
	
	$user_level=get_user_level($_SESSION['user_id']);
	
	if(!empty($_GET['id']))
	{
		$list_id=preg_replace("/[^0-9]/","",$_GET['id']);
	}
	if(!empty($_POST['list_id']))
	{
		$list_id=preg_replace("/[^0-9]/","",$_POST['list_id']);
	}
	if(empty($list_id))
	{
		die("<script type=\"text/javascript\">window.location = 'index.php'</script>");
	}
	
	$list_info=get_list_details($list_id);
	$topic_info=get_topic($list_info["Topic"]);
	
	if($user_level < 8)
	{
		die("<script type=\"text/javascript\">window.location = 'view_item_list.php?id=$list_id'</script>");
	}
	
	if(!empty($_POST['s']))
	{
		$good=false;
		
		$db=new SQLite3("/var/www/lef-db/database.sqlite",SQLITE3_OPEN_READWRITE);
		$db->exec("PRAGMA foreign_keys = On");
		
		$query=$db->prepare("DELETE FROM itemlists WHERE id = ?");
		$query->bindValue(1,$list_id,SQLITE3_INTEGER);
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
		
		if($good === true)
		{
			echo("<p><b>List deleted <span style=\"color:#00FF00;\">SUCCESSFULLY</span></b>. You can <a href=\"view_topic.php?topic_id=" . $list_info["Topic"] . "\">go back to the topic</a>, or <a href=\"index.php\">go home</a>.<br>After five seconds, you will be automatically redirected back to the topic.</p>");
			die("<script type=\"text/javascript\">setTimeout(function() { window.location = \"view_topic.php?topic_id=" . $list_info["Topic"] . "\"; },5000)</script>");
		}
		else
		{
			echo("<p><b>List deletion <span style=\"color:#FF0000;\">FAILED</span></b>. There was an <b>internal error</b>. Please try again later.</p>");
		}
	}
?>
<html>
<head>
<title><?php echo $forum_name; ?> - Delete List PERMANENTLY</title>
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
<h2>PERMANENTLY Delete List "<?php echo $list_info["Title"]; ?>"</h2>
<form method="post" action="permanently_delete_list.php">
<input type="hidden" name="list_id" value="<?php echo $list_id; ?>">
<input type="checkbox" name="s" value="y" required="required"> Confirm list removal<br><br>
<input type="submit" value="Delete list forever">
</form>
</body>
</html>