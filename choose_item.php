<?php
	session_start();
	
	require("functions.php");
	
	if(empty($_POST['s']))
	{
		$_SESSION['page_url']=get_url();
	}
	
	record_activity("Item list edit page");
	
	$item_id=0;
	$item_name="";
	$tentative_users=array();
	$committed_users=array();
	$list_id=0;
	$list_info=array();
	$topic_info=array();
	
	$user_list=get_all_users();
	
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
		$item_id=preg_replace("/[^0-9]/","",$_GET['id']);
	}
	if(!empty($_POST['item_id']))
	{
		$item_id=preg_replace("/[^0-9]/","",$_POST['item_id']);
	}
	if(empty($item_id))
	{
		die("<script type=\"text/javascript\">window.location = 'index.php'</script>");
	}
	
	$db=new SQLite3("/var/www/lef-db/database.sqlite",SQLITE3_OPEN_READONLY);
			
	$query=$db->prepare("SELECT name,listid,tentativeusers,committedusers FROM itemlistitems WHERE id = ?");
	$query->bindValue(1,$item_id,SQLITE3_INTEGER);
	$results=$query->execute();
	while($result=$results->fetchArray(SQLITE3_ASSOC))
	{
		$item_name=$result["Name"];
		$list_id=$result["ListID"];
		$tentative_users=unserialize($result["TentativeUsers"]);
		$committed_users=unserialize($result["CommittedUsers"]);
	}
	$results->finalize();
	$query->close();
	
	$db->close();
	
	if(empty($list_id))
	{
		die("<script type=\"text/javascript\">window.location = 'index.php'</script>");
	}
	
	$list_info=get_list_details($list_id);
	$topic_info=get_topic($list_info["Topic"]);
	
	$forum_info=array();
	
	$db=new SQLite3("/var/www/lef-db/database.sqlite",SQLITE3_OPEN_READONLY);
			
	$query=$db->prepare("SELECT postlevel,postoverride FROM forums WHERE id = ?");
	$query->bindValue(1,$topic_info["Forum"],SQLITE3_INTEGER);
	$results=$query->execute();
	while($result=$results->fetchArray(SQLITE3_ASSOC))
	{
		$forum_info=array("PostLevel"=>$result["PostLevel"],"PostOverride"=>unserialize($result["PostOverride"]));
	}
	$results->finalize();
	$query->close();
	
	$db->close();
	
	if(($user_level < $forum_info["PostLevel"] && !in_array($_SESSION['user_id'],$forum_info["PostOverride"])) || $user_level < 6 || $topic_info["Locked"] == 1 || $topic_info["Approved"] == 0 || $topic_info["Deleted"] == 1 || $list_info["Deleted"] == 1 || $list_info["Open"] == 0)
	{
		die("<script type=\"text/javascript\">window.location = 'view_item_list.php?id=$list_id'</script>");
	}
	
	if(!empty($_POST['s']))
	{
		switch(preg_replace("/[^0-9]/","",$_POST['select']))
		{
			case 0:
			if(!empty($tentative_users[$_SESSION['user_id']]))
			{
				unset($tentative_users[$_SESSION['user_id']]);
			}
			if(!empty($committed_users[$_SESSION['user_id']]))
			{
				unset($committed_users[$_SESSION['user_id']]);
			}
			break;
			
			case 1:
			$tentative_users[$_SESSION['user_id']]=true;
			if(!empty($committed_users[$_SESSION['user_id']]))
			{
				unset($committed_users[$_SESSION['user_id']]);
			}
			break;
			
			case 2:
			if(!empty($tentative_users[$_SESSION['user_id']]))
			{
				unset($tentative_users[$_SESSION['user_id']]);
			}
			$committed_users[$_SESSION['user_id']]=true;
			break;
		}
		
		$db=new SQLite3("/var/www/lef-db/database.sqlite",SQLITE3_OPEN_READWRITE);
		
		$query=$db->prepare("UPDATE itemlistitems SET tentativeusers = ?,committedusers = ? WHERE id = ?");
		$query->bindValue(1,serialize($tentative_users),SQLITE3_TEXT);
		$query->bindValue(2,serialize($committed_users),SQLITE3_TEXT);
		$query->bindValue(3,$item_id,SQLITE3_INTEGER);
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
			
		$query=$db->prepare("UPDATE itemlists SET lastupdated = ? WHERE id = ?");
		$query->bindValue(1,time(),SQLITE3_INTEGER);
		$query->bindValue(2,$list_id,SQLITE3_INTEGER);
		$query->execute();
		$query->close();
		
		$db->close();
		
		if($good === true)
		{
			echo("<p><b>Item updated <span style=\"color:#00FF00;\">SUCCESSFULLY</span></b>. You can <a href=\"view_item_list.php?id=$list_id\">go back to the list</a>, <a href=\"view_topic.php?topic_id=" . $list_info["Topic"] . "\">go back to the topic</a>, or <a href=\"index.php\">go home</a>.<br>After five seconds, you will be automatically redirected back to the list.</p>");
			die("<script type=\"text/javascript\">setTimeout(function() { window.location = \"view_item_list.php?id=$list_id\"; },5000)</script>");
		}
		else
		{
			echo("<p><b>Item update <span style=\"color:#FF0000;\">FAILED</span></b>. There was an <b>internal error</b>. Please try again later.</p>");
		}
	}
?>
<html>
<head>
<title><?php echo $forum_name; ?> - Choose List Item</title>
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
<h2>Assign Yourself To List Item "<?php echo $item_name; ?>"</h2>
<form method="post" action="choose_item.php">
<input type="hidden" name="s" value="y">
<input type="hidden" name="item_id" value="<?php echo $item_id; ?>">
Commitment: <input type="radio" name="select" value="0" required="required"> I do not want this item | <input type="radio" name="select" value="1" required="required" <?php if(!empty($tentative_users[$_SESSION['user_id']])) { echo "checked=\"checked\""; } ?>> I tentatively want this item | <input type="radio" name="select" value="2" required="required" <?php if(!empty($committed_users[$_SESSION['user_id']])) { echo "checked=\"checked\""; } ?>> I am committed to this item<br><br>
<input type="submit" value="Pick item">
</form>
</body>
</html>