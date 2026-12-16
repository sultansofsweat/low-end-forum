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
			
	$query=$db->prepare("SELECT modlevel,modoverride FROM forums WHERE id = ?");
	$query->bindValue(1,$topic_info["Forum"],SQLITE3_INTEGER);
	$results=$query->execute();
	while($result=$results->fetchArray(SQLITE3_ASSOC))
	{
		$forum_info=array("ModLevel"=>$result["ModLevel"],"ModOverride"=>unserialize($result["ModOverride"]));
	}
	$results->finalize();
	$query->close();
	
	$db->close();
	
	$is_modable=false;
	if($user_level >= $forum_info["ModLevel"] || in_array($_SESSION['user_id'],$forum_info["ModOverride"]) || $list_info["Creator"] == $_SESSION['user_id'])
	{
		$is_modable=true;
	}
	
	if($is_modable === false || $list_info["Deleted"] == 1)
	{
		die("<script type=\"text/javascript\">window.location = 'view_item_list.php?id=$list_id'</script>");
	}
	
	if(!empty($_POST['s']))
	{
		$users=array();
		
		foreach($_POST['users'] as $user)
		{
			$user=preg_replace("/[^0-9]/","",$user);
			if(!empty($user_list[$user]) && empty($committed_users[$user]))
			{
				$users[$user]=true;
			}
		}
		
		$tentative_users=$users;
		
		$good=false;
		
		$db=new SQLite3("/var/www/lef-db/database.sqlite",SQLITE3_OPEN_READWRITE);
		
		$query=$db->prepare("UPDATE itemlistitems SET tentativeusers = ? WHERE id = ?");
		$query->bindValue(1,serialize($tentative_users),SQLITE3_TEXT);
		$query->bindValue(2,$item_id,SQLITE3_INTEGER);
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
<title><?php echo $forum_name; ?> - Assign Users To List Item</title>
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
<h2>Assign Users To List Item "<?php echo $item_name; ?>"</h2>
<p>This will add users to the <b>tentative</b> list; only the user themselves can commit to items, for obvious reasons!</p>
<form method="post" action="assign_item.php">
<input type="hidden" name="s" value="y">
<input type="hidden" name="item_id" value="<?php echo $item_id; ?>">
<?php
	foreach(array_keys($user_list) as $user_id)
	{
		echo("<input type=\"checkbox\" name=\"users[]\" value=\"$user_id\"");
		if(!empty($committed_users[$user_id]))
		{
			echo(" disabled=\"disabled\"");
		}
		if(!empty($tentative_users[$user_id]))
		{
			echo(" checked=\"checked\"");
		}
		echo("> " . display_username($user_id) . "<br>");
	}
?>
<br>
<input type="submit" value="Assign item">
</form>
</body>
</html>